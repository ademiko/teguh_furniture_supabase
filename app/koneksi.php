<?php
/* ========================================================
 * NAMA PROYEK: TEGUH FURNITURE (NATIVE PHP)
 * DEVELOPER  : Ade Miko
 * --------------------------------------------------------
 * VERSI SUPABASE (PostgreSQL) - hanya lapisan koneksi yang
 * diganti. Logika aplikasi lain tidak diubah.
 *
 * Isi kredensial lewat Environment Variables (Vercel) atau
 * langsung ganti nilai cadangan di bawah untuk tes lokal.
 * Ambil dari: Supabase > Connect > Session pooler
 * ======================================================== */

/* ---------- Muat .env.local / .env lokal (tidak menimpa env yang sudah ada, mis. Vercel) ---------- */
if (!function_exists('tf_load_env')) {
    function tf_load_env($file) {
        if (!is_string($file) || !is_file($file) || !is_readable($file)) return;
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) return;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            if (strpos($line, '=') === false) continue;
            [$name, $value] = explode('=', $line, 2);
            $name = trim($name);
            if ($name === '') continue;
            $value = trim($value);
            // buang kutip pembungkus (Vercel CLI kadang menulis nilai dalam tanda kutip)
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last  = $value[strlen($value) - 1];
                if (($first === '"' || $first === "'") && $last === $first) {
                    $value = substr($value, 1, -1);
                }
            }
            // jangan menimpa env yang sudah di-set (mis. Environment Variables Vercel)
            $existing = getenv($name);
            if ($existing === false || $existing === '') {
                putenv($name . '=' . $value);
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}
tf_load_env(__DIR__ . '/../.env.local');
tf_load_env(__DIR__ . '/../.env');
tf_load_env(__DIR__ . '/.env.local');
tf_load_env(__DIR__ . '/.env');

$host = getenv('DB_HOST') ?: 'aws-1-ap-southeast-1.pooler.supabase.com';
$port = getenv('DB_PORT') ?: '5432';
$db   = getenv('DB_NAME') ?: 'postgres';
$user = getenv('DB_USER') ?: 'postgres.idpmgyrgkceiwothabck';
$pass = getenv('DB_PASS') ?: 'miko1312.ya';

try {
    $koneksi = new PDO(
        "pgsql:host=$host;port=$port;dbname=$db;sslmode=require",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE                   => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE        => PDO::FETCH_ASSOC,
            PDO::ATTR_STRINGIFY_FETCHES         => true,   // hasil bertipe string seperti mysqli
            PDO::PGSQL_ATTR_DISABLE_PREPARES    => true,   // aman untuk connection pooler
        ]
    );
    $koneksi->exec("SET TIME ZONE 'Asia/Jakarta'");
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

/* ---------- Fungsi pengganti mysqli_* (nama pemanggilan di kode sudah disesuaikan) ---------- */

$db_last_error = '';
$db_last_id    = 0;

function db_query($k, $sql) {
    global $db_last_error, $db_last_id;
    $db_last_error = '';
    $pk = null;

    // Pengganti mysqli_insert_id: tambahkan RETURNING <primary key> pada INSERT
    if (preg_match('/^\s*INSERT\s+INTO\s+"?([a-z_]+)"?/i', $sql, $m) && !preg_match('/\bRETURNING\b/i', $sql)) {
        $pk_map = [
            'users'               => 'id',
            'produk'              => 'id_produk',
            'opsi_produk'         => 'id_opsi',
            'keranjang'           => 'id_keranjang',
            'pesanan'             => 'id_pesanan',
            'detail_opsi_pesanan' => 'id_detail',
            'riwayat_cicilan'     => 'id_cicilan',
            'ulasan_produk'       => 'id_ulasan',
        ];
        $t = strtolower($m[1]);
        if (isset($pk_map[$t])) {
            $pk  = $pk_map[$t];
            $sql = rtrim(rtrim($sql), ';') . ' RETURNING ' . $pk;
        }
    }

    try {
        $st = $k->query($sql);
        if ($pk !== null) {
            $row = $st->fetch(PDO::FETCH_NUM);
            $db_last_id = $row ? (int)$row[0] : 0;
        }
        return $st;
    } catch (PDOException $e) {
        $db_last_error = $e->getMessage();
        return false;
    }
}

function db_fetch_assoc($result) {
    return $result ? $result->fetch(PDO::FETCH_ASSOC) : false;
}

function db_num_rows($result) {
    return $result ? $result->rowCount() : 0;
}

function db_escape($k, $str) {
    $q = $k->quote((string)$str);
    return preg_replace("/^E?'|'$/", '', $q);
}

function db_insert_id($k) {
    global $db_last_id;
    return $db_last_id;
}

function db_error($k) {
    global $db_last_error;
    return $db_last_error;
}

/* ---------- Supabase Storage Upload & Image Resolver Helper ---------- */
define('SUPABASE_STORAGE_URL', getenv('SUPABASE_URL') ?: 'https://idpmgyrgkceiwothabck.supabase.co');
define('SUPABASE_STORAGE_KEY', getenv('SUPABASE_KEY') ?: '');
define('SUPABASE_STORAGE_BUCKET', getenv('SUPABASE_BUCKET') ?: 'furnitur');

/**
 * Upload file ke Supabase Storage
 * Mengembalikan URL publik file jika berhasil, atau false jika gagal.
 */
function upload_ke_supabase_storage($tmp_path, $destination_path, $mime_type = '') {
    // Tanpa key, upload pasti ditolak (403). Jangan pura-pura berhasil.
    if (SUPABASE_STORAGE_KEY === '') {
        @error_log('Supabase Storage: SUPABASE_KEY kosong; upload dilewati.');
        return false;
    }
    if (!file_exists($tmp_path)) {
        return false;
    }
    
    $file_content = file_get_contents($tmp_path);
    if ($file_content === false) {
        return false;
    }

    // Utamakan tipe asli dari ISI file (kiriman browser bisa salah/kosong)
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $deteksi = $finfo ? finfo_file($finfo, $tmp_path) : false;
        if ($finfo) { finfo_close($finfo); }
        if ($deteksi && strpos($deteksi, 'image/') === 0) {
            $mime_type = $deteksi;
        }
    }

    $clean_path = ltrim($destination_path, '/');
    $bucket = SUPABASE_STORAGE_BUCKET;
    $url = rtrim(SUPABASE_STORAGE_URL, '/') . "/storage/v1/object/$bucket/$clean_path";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $file_content);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . SUPABASE_STORAGE_KEY,
        "apikey: " . SUPABASE_STORAGE_KEY,
        "Content-Type: " . ($mime_type ?: 'application/octet-stream'),
        "x-upsert: true"
    ]);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200 || $http_code === 201) {
        return rtrim(SUPABASE_STORAGE_URL, '/') . "/storage/v1/object/public/$bucket/$clean_path";
    }

    @error_log("Supabase Storage upload gagal (HTTP $http_code) untuk $clean_path");
    return false;
}

/**
 * Simpan satu file gambar upload.
 * 1) Supabase Storage (satu-satunya penyimpanan PERMANEN di Vercel) -> URL publik penuh.
 * 2) Fallback lokal ke public/images (HANYA dev lokal; di Vercel read-only pasti gagal).
 * Mengembalikan string yang layak disimpan di DB (URL penuh atau 'produk/x'/'opsi/x'),
 * atau NULL kalau gambar tidak tersimpan permanen -> JANGAN simpan path yang tidak ada.
 */
function simpan_gambar_upload($tmp_path, $destination_path, $mime_type = '') {
    // 1) Supabase Storage
    $url = upload_ke_supabase_storage($tmp_path, $destination_path, $mime_type);
    if ($url) {
        return $url;
    }

    // 2) Fallback lokal (dev lokal)
    $clean = ltrim(str_replace('\\', '/', $destination_path), '/');
    // __DIR__ = app/ ; public = app/../public
    $target = __DIR__ . '/../public/images/' . $clean;
    $dir = dirname($target);
    if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
    if (@move_uploaded_file($tmp_path, $target) && is_file($target)) {
        return $clean;
    }
    return null;
}

/**
 * Cek apakah file upload benar-benar gambar yang bisa ditampilkan browser.
 * Mengembalikan MIME gambar (mis. 'image/jpeg') atau false jika bukan gambar valid
 * (contoh: HEIC / file rusak yang hanya diganti ekstensinya jadi .jpg).
 */
function deteksi_mime_gambar($tmp_path) {
    if (!is_file($tmp_path)) { return false; }
    $boleh = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif', 'image/svg+xml'];
    $info = @getimagesize($tmp_path);
    if ($info && !empty($info['mime']) && in_array($info['mime'], $boleh, true)) {
        return $info['mime'];
    }
    // SVG tidak dikenali getimagesize -> cek isi teksnya
    $awal = strtolower((string)@file_get_contents($tmp_path, false, null, 0, 2048));
    if (strpos($awal, '<svg') !== false) { return 'image/svg+xml'; }
    return false;
}

/**
 * Resolver URL gambar.
 * - kosong -> gambar default /images/kursi.png
 * - http(s)://... atau //... atau data:... -> dibiarkan apa adanya (mis. Supabase Storage / CDN)
 * - path lokal -> URL ABSOLUT /images/... (file harus ada di public/images atau ter-commit)
 *   mis. 'produk/x.jpg' -> /images/produk/x.jpg ; 'images/produk/x.jpg' -> /images/produk/x.jpg
 *   Jika nama file diawali dengan 'bukti_' atau 'cicilan_', otomatis diarahkan ke folder bukti/
 */
function get_image_url($path) {
    $path = trim((string)$path);
    if ($path === '') {
        return '/images/kursi.png';
    }
    // URL eksternal / protocol-relative / data URI
    if (preg_match('/^https?:\/\//i', $path) || strpos($path, '//') === 0 || preg_match('/^data:/i', $path)) {
        return $path;
    }
    $p = str_replace('\\', '/', $path);
    $p = ltrim($p, '/');
    // buang prefiks umum
    if (strpos($p, 'public/') === 0)  { $p = substr($p, 7); }
    if (strpos($p, 'app/images/') === 0) { $p = 'images/' . substr($p, 11); }
    // Jika hanya berupa nama file bukti/cicilan tanpa prefiks folder
    if (preg_match('/^(bukti_|cicilan_)/i', $p)) {
        // Pada Vercel / server hosting tanpa file lokal, langsung arahkan ke Supabase Storage
        return rtrim(SUPABASE_STORAGE_URL, '/') . '/storage/v1/object/public/' . SUPABASE_STORAGE_BUCKET . '/bukti/' . basename($p);
    }
    // sudah 'images/...' ?
    if (strpos($p, 'images/') === 0) {
        return '/' . $p;
    }
    return '/images/' . $p;
}
?>
