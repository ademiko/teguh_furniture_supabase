<?php
/* ========================================================
 * NAMA PROYEK: TEGUH FURNITURE (NATIVE PHP)
 * DEVELOPER  : Akhmad Akbar Syarifudin (NIM: 240202828)
 * KELAS      : 4IKRA - Universitas Putra Bangsa
 * --------------------------------------------------------
 * VERSI SUPABASE (PostgreSQL) - hanya lapisan koneksi yang
 * diganti. Logika aplikasi lain tidak diubah.
 *
 * Isi kredensial lewat Environment Variables (Vercel) atau
 * langsung ganti nilai cadangan di bawah untuk tes lokal.
 * Ambil dari: Supabase > Connect > Session pooler
 * ======================================================== */

$host = getenv('DB_HOST') ?: 'aws-0-eu-west-1.pooler.supabase.com';
$port = getenv('DB_PORT') ?: '5432';
$db   = getenv('DB_NAME') ?: 'postgres';
$user = getenv('DB_USER') ?: 'postgres.uuszahbjdapyvlsqnxdl';
$pass = getenv('DB_PASS') ?: 'ISI_PASSWORD_DATABASE';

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
?>
