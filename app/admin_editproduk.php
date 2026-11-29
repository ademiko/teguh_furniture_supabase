<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN KETAT ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Tangkap ID produk yang mau diedit
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id === 0) {
    header("Location: admin_produk.php");
    exit;
}

// 🔽🔽🔽 KODE DIEDIT: LOGIKA HAPUS OPSI KHUSUS 🔽🔽🔽
if (isset($_GET['hapus_opsi'])) {
    $id_hapus = intval($_GET['hapus_opsi']);
    
    // 1. Cari nama file gambarnya dulu di database
    $query_gbr_hapus = db_query($koneksi, "SELECT gambar_opsi FROM opsi_produk WHERE id_opsi='$id_hapus'");
    if ($query_gbr_hapus && db_num_rows($query_gbr_hapus) > 0) {
        $data_gbr_hapus = db_fetch_assoc($query_gbr_hapus);
        // 2. Jika ada gambarnya, hapus file fisik lokalnya dari folder (URL Supabase dilewati; di Vercel read-only diam saja)
        $g = $data_gbr_hapus['gambar_opsi'] ?? '';
        if ($g !== '' && !preg_match('/^https?:\/\//i', $g) && file_exists("images/" . ltrim($g, '/'))) {
            @unlink("images/" . ltrim($g, '/'));
        }
    }
    
    // 3. Hapus datanya dari database
    db_query($koneksi, "DELETE FROM opsi_produk WHERE id_opsi='$id_hapus'");
    
    // 4. Refresh halaman kembali ke mode edit
    echo "<script>alert('Opsi berhasil dihapus!'); window.location.href='admin_editproduk.php?id=$id';</script>";
    exit;
}
// 🔼🔼🔼 BATAS KODE DIEDIT 🔼🔼🔼

// Pastikan folder khusus produk dan opsi tersedia di dalam public/images (hanya dev lokal; di Vercel read-only diam saja)
$img_root = __DIR__ . '/../public/images';
if (!is_dir($img_root . '/produk')) { @mkdir($img_root . '/produk', 0777, true); }
if (!is_dir($img_root . '/opsi'))   { @mkdir($img_root . '/opsi', 0777, true); }

// === LOGIKA SIMPAN PERUBAHAN (UPDATE DATA) ===
if (isset($_POST['simpan'])) {
    $nama_produk = db_escape($koneksi, $_POST['nama_produk']);
    $harga_dasar = intval($_POST['harga_dasar']);
    $deskripsi_singkat = db_escape($koneksi, $_POST['deskripsi_singkat']);
    $deskripsi_lengkap = db_escape($koneksi, $_POST['deskripsi_lengkap']);

    // 1. Update Data Produk Utama (Teks)
    db_query($koneksi, "UPDATE produk SET nama_produk='$nama_produk', harga_dasar='$harga_dasar', deskripsi_singkat='$deskripsi_singkat', deskripsi_lengkap='$deskripsi_lengkap' WHERE id_produk='$id'");

    // 2. Update Gambar Utama & Hapus Gambar Lama
    if (isset($_FILES['gambar_utama']['name']) && $_FILES['gambar_utama']['name']) {
        // Hapus file lama fisik LOKAL jika ada (URL Supabase dilewati; di Vercel read-only diam saja; objek storage tidak dihapus)
        $query_old = db_query($koneksi, "SELECT gambar_utama FROM produk WHERE id_produk='$id'");
        $data_old = db_fetch_assoc($query_old);
        $old_g = $data_old['gambar_utama'] ?? '';
        if ($old_g !== '' && !preg_match('/^https?:\/\//i', $old_g) && file_exists("images/" . ltrim($old_g, '/'))) {
            @unlink("images/" . ltrim($old_g, '/'));
        }

        // Bikin nama file baru yang rapi: paket_[id]_[namaproduk].[ext]
        $ext = pathinfo($_FILES['gambar_utama']['name'], PATHINFO_EXTENSION);
        $nama_bersih = preg_replace('/[^A-Za-z0-9]/', '_', $nama_produk); // Ubah spasi/simbol jadi underscore
        $nama_file_baru = "paket_" . $id . "_" . $nama_bersih . "_" . time() . "." . $ext;
        $path_db = "produk/" . $nama_file_baru;

        // Simpan permanen: Supabase Storage dulu, fallback lokal (dev), JANGAN menimpa gambar lama kalau gagal
        $final_path = simpan_gambar_upload($_FILES['gambar_utama']['tmp_name'], $path_db, $_FILES['gambar_utama']['type'] ?? '');

        if ($final_path) {
            db_query($koneksi, "UPDATE produk SET gambar_utama = '" . db_escape($koneksi, $final_path) . "' WHERE id_produk = '$id'");
        } else {
            // upload gagal: pertahankan gambar lama, beri peringatan
            $gambar_warn = true;
        }
    }

    // 3. Update Opsi yang sudah ada
    if (isset($_POST['id_opsi'])) {
        foreach ($_POST['id_opsi'] as $index => $id_opsi) {
            $nama_opsi = db_escape($koneksi, $_POST['nama_opsi'][$index]);
            $harga_opsi = intval($_POST['harga_opsi'][$index]);
            db_query($koneksi, "UPDATE opsi_produk SET nama_opsi = '$nama_opsi', harga_tambahan = '$harga_opsi' WHERE id_opsi = '$id_opsi'");

            $file_input_name = 'gambar_opsi_' . $id_opsi;
            if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['name']) {
                $ext = pathinfo($_FILES[$file_input_name]['name'], PATHINFO_EXTENSION);
                $nama_opsi_bersih = preg_replace('/[^A-Za-z0-9]/', '_', $nama_opsi);
                $nama_file_opsi = "opsi_paket" . $id . "_" . $nama_opsi_bersih . "_" . $id_opsi . "_" . time() . "." . $ext;
                $path_db_opsi = "opsi/" . $nama_file_opsi;

                // Simpan permanen: Supabase Storage dulu, fallback lokal (dev); kalau gagal, pertahankan gambar lama
                $final_opsi_path = simpan_gambar_upload($_FILES[$file_input_name]['tmp_name'], $path_db_opsi, $_FILES[$file_input_name]['type'] ?? '');

                if ($final_opsi_path) {
                    db_query($koneksi, "UPDATE opsi_produk SET gambar_opsi = '" . db_escape($koneksi, $final_opsi_path) . "' WHERE id_opsi = '$id_opsi'");
                } else {
                    $gambar_warn = true;
                }
            }
        }
    }

    // 4. Tambah Opsi Baru
    if (isset($_POST['nama_opsi_baru'])) {
        foreach ($_POST['nama_opsi_baru'] as $index => $nama_baru) {
            if (!empty($nama_baru)) {
                $harga_baru = intval($_POST['harga_opsi_baru'][$index]);
                
                // Simpan data teksnya dulu untuk mendapatkan ID opsi yang baru terbentuk
                db_query($koneksi, "INSERT INTO opsi_produk (id_produk, nama_opsi, harga_tambahan) VALUES ('$id', '$nama_baru', '$harga_baru')");
                $id_opsi_baru = db_insert_id($koneksi); // Ambil ID opsi barusan

                // Jika ada gambar yang diupload untuk opsi baru ini
                if (isset($_FILES['gambar_opsi_baru']['name'][$index]) && $_FILES['gambar_opsi_baru']['name'][$index]) {
                    $ext = pathinfo($_FILES['gambar_opsi_baru']['name'][$index], PATHINFO_EXTENSION);
                    $nama_opsi_bersih = preg_replace('/[^A-Za-z0-9]/', '_', $nama_baru);
                    $nama_file_opsi = "opsi_paket" . $id . "_" . $nama_opsi_bersih . "_" . $id_opsi_baru . "_" . time() . "." . $ext;
                    $path_db_opsi = "opsi/" . $nama_file_opsi;
                    
                    // Simpan permanen: Supabase Storage dulu, fallback lokal (dev); kalau gagal, biarkan gambar kosong
                    $final_opsi_baru = simpan_gambar_upload($_FILES['gambar_opsi_baru']['tmp_name'][$index], $path_db_opsi, $_FILES['gambar_opsi_baru']['type'][$index] ?? '');

                    if ($final_opsi_baru) {
                        db_query($koneksi, "UPDATE opsi_produk SET gambar_opsi = '" . db_escape($koneksi, $final_opsi_baru) . "' WHERE id_opsi = '$id_opsi_baru'");
                    } else {
                        $gambar_warn = true;
                    }
                }
            }
        }
    }

    $msg = 'Perubahan berhasil disimpan! Gambar telah di-rename secara otomatis.';
    if (!empty($gambar_warn)) {
        $msg .= '\\n\\nPERINGATAN: sebagian gambar GAGAL disimpan permanen (cek SUPABASE_KEY di Vercel / koneksi Supabase Storage). Gambar lama dipertahankan; upload ulang gambar.';
    }
    echo "<script>alert(" . json_encode($msg, JSON_UNESCAPED_UNICODE) . "); window.location.href='admin_detail_produk.php?id=$id';</script>";
}

$query_produk = db_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id'");
$produk = db_fetch_assoc($query_produk);
$query_opsi = db_query($koneksi, "SELECT * FROM opsi_produk WHERE id_produk = '$id'");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - <?= htmlspecialchars($produk['nama_produk']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background-color: #f4f6f9; color: #333;}
        .topbar { background-color: #e5e5e5; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #d1d1d1; position: sticky; top: 0; z-index: 100;}
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-area img { height: 50px; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.2; }
        .logo-text .title { font-weight: 900; font-size: 1.2rem; color: #4b5e2d; text-transform: uppercase;}
        .logo-text .owner { font-size: 0.9rem; font-weight: 600; color: #111; }
        .logo-text .address { font-size: 0.8rem; color: #555; }
        .container { max-width: 800px; margin: 40px auto; padding: 0 20px; }
        .form-card { background: #ffffff; border-radius: 12px; padding: 40px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .form-title { font-size: 1.8rem; font-weight: 900; margin-bottom: 30px; color: #111; border-bottom: 2px solid #eee; padding-bottom: 10px;}
        .input-group { margin-bottom: 25px; }
        .input-group label { display: block; font-weight: 800; font-size: 1.05rem; margin-bottom: 8px; color: #111; }
        .input-group input[type="text"], .input-group input[type="number"], .input-group textarea { width: 100%; padding: 12px 15px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; background-color: #f9f9f9; outline: none; transition: 0.3s; }
        .input-group input:focus, .input-group textarea:focus { border-color: #4b5e2d; background-color: #fff; }
        .input-group textarea { height: 120px; resize: vertical; }
        .img-preview { width: 120px; height: 120px; border-radius: 8px; object-fit: cover; border: 1px solid #ddd; margin-top: 10px; display: block; }
        .opsi-section { background-color: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #ddd; margin-bottom: 25px; }
        .opsi-item { background-color: #fff; padding: 15px; border-radius: 8px; border: 1px dashed #ccc; margin-bottom: 15px; position: relative; }
        .opsi-title { font-weight: 800; font-size: 1rem; margin-bottom: 15px; color: #333; }
        .opsi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .btn-tambah-opsi { background-color: #d1d1d1; color: #111; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 800; cursor: pointer; transition: 0.2s; display: inline-block; }
        .btn-tambah-opsi:hover { background-color: #bfbfbf; }
        .form-actions { display: flex; justify-content: flex-end; gap: 15px; margin-top: 30px; }
        .btn-batal { background-color: #e74c3c; color: #fff; text-decoration: none; padding: 12px 30px; border-radius: 8px; font-weight: 800; transition: 0.3s; }
        .btn-batal:hover { background-color: #c0392b; }
        .btn-simpan { background-color: #4b5e2d; color: #fff; border: none; padding: 12px 40px; border-radius: 8px; font-size: 1rem; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-simpan:hover { background-color: #384e1b; }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>
    <div class="topbar">
        <div class="logo-area">
            <img src="images/logo.png" alt="Logo">
            <div class="logo-text">
                <span class="title">Teguh Furniture</span>
                <span class="owner">Teguh (Admin Utama)</span>
                <span class="address">Jl. Ronggo, Kebumen</span>
            </div>
        </div>
        <div style="display:flex; gap:20px; align-items:center;">
            <a href="admin_detail_produk.php?id=<?= $id; ?>" style="color: #4b5e2d; text-decoration: none; font-weight: bold;"><i class="fa-solid fa-arrow-left"></i> Batal</a>
        </div>
    </div>
    <div class="container">
        <div class="form-card">
            <h2 class="form-title">Edit Data Produk</h2>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="input-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama_produk" value="<?= htmlspecialchars($produk['nama_produk']); ?>" required>
                </div>
                <div class="input-group">
                    <label>Harga Produk (Rp)</label>
                    <input type="number" name="harga_dasar" value="<?= htmlspecialchars($produk['harga_dasar']); ?>" required>
                </div>
                <div class="input-group">
                    <label>Gambar Utama Saat Ini</label>
                    <img src="<?= htmlspecialchars(get_image_url($produk['gambar_utama'])); ?>" class="img-preview">
                    <div style="margin-top: 10px;">
                        <span style="font-size: 0.85rem; color: #888;">*Abaikan jika tidak ingin mengubah gambar utama</span><br>
                        <input type="file" name="gambar_utama" accept="image/*">
                    </div>
                </div>
                <div class="input-group">
                    <label>Deskripsi Singkat</label>
                    <textarea name="deskripsi_singkat" required><?= htmlspecialchars($produk['deskripsi_singkat']); ?></textarea>
                </div>
                <div class="input-group">
                    <label>Deskripsi Detail (Lengkap)</label>
                    <textarea name="deskripsi_lengkap" style="height: 200px;" required><?= htmlspecialchars($produk['deskripsi_lengkap']); ?></textarea>
                </div>
                <div class="input-group">
                    <label>Opsi Tambahan</label>
                    <div class="opsi-section" id="wadah-opsi">
                        <?php 
                        $no = 1;
                        if(db_num_rows($query_opsi) > 0) {
                            while($opsi = db_fetch_assoc($query_opsi)) { 
                        ?>
                            <div class="opsi-item">
                                <div class="opsi-title">Opsi <?= $no++; ?> (Sudah Ada)</div>
                                
                                <a href="?id=<?= $id; ?>&hapus_opsi=<?= $opsi['id_opsi']; ?>" onclick="return confirm('Yakin ingin menghapus opsi ini? Data dan foto akan terhapus permanen.');" style="position:absolute; top:15px; right:15px; background-color:#ffeaea; color:#e74c3c; padding:6px 12px; border-radius:6px; text-decoration:none; font-size:0.85rem; font-weight:bold;"><i class="fa-solid fa-trash"></i> Hapus</a>
                                <input type="hidden" name="id_opsi[]" value="<?= $opsi['id_opsi']; ?>">
                                <div class="opsi-grid">
                                    <div>
                                        <label style="font-size: 0.85rem;">Nama Opsi</label>
                                        <input type="text" name="nama_opsi[]" value="<?= htmlspecialchars($opsi['nama_opsi']); ?>" required>
                                    </div>
                                    <div>
                                        <label style="font-size: 0.85rem;">Harga Opsi (Rp)</label>
                                        <input type="number" name="harga_opsi[]" value="<?= htmlspecialchars($opsi['harga_tambahan']); ?>" required>
                                    </div>
                                </div>
                                <div style="margin-top: 10px;">
                                    <label style="font-size: 0.85rem;">Ganti Gambar Opsi (Abaikan jika tidak ingin diganti)</label><br>
                                    <img src="<?= htmlspecialchars(get_image_url($opsi['gambar_opsi'])); ?>" style="width:50px; height:50px; border-radius:4px; object-fit:cover; margin-bottom:5px; border:1px solid #ddd; display:block;">
                                    <input type="file" name="gambar_opsi_<?= $opsi['id_opsi']; ?>" accept="image/*">
                                </div>
                            </div>
                        <?php 
                            } 
                        } else {
                            echo "<p style='margin-bottom:15px; font-size:0.9rem; color:#888;'>Belum ada opsi untuk produk ini.</p>";
                        }
                        ?>
                        <div id="opsi-baru-container"></div>
                        <button type="button" class="btn-tambah-opsi" onclick="tambahOpsi()"><i class="fa-solid fa-plus"></i> Tambah Opsi</button>
                    </div>
                </div>
                <div class="form-actions">
                    <a href="admin_detail_produk.php?id=<?= $id; ?>" class="btn-batal">Batal</a>
                    <button type="submit" name="simpan" class="btn-simpan">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        let opsiCount = 1;
        function tambahOpsi() {
            const container = document.getElementById('opsi-baru-container');
            const htmlBaru = `
                <div class="opsi-item" style="border-color: #4b5e2d;">
                    <div class="opsi-title" style="color: #4b5e2d;">Opsi Baru ${opsiCount} <span style="font-size:0.8rem; font-weight:normal;">(Belum Tersimpan)</span></div>
                    
                    <button type="button" onclick="this.parentElement.remove()" style="position:absolute; top:15px; right:15px; background-color:#ffeaea; color:#e74c3c; padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-size:0.85rem; font-weight:bold;"><i class="fa-solid fa-xmark"></i> Batal Tambah</button>

                    <div class="opsi-grid">
                        <div>
                            <label style="font-size: 0.85rem;">Nama Opsi</label>
                            <input type="text" name="nama_opsi_baru[]" placeholder="Contoh: Kayu Jati" required>
                        </div>
                        <div>
                            <label style="font-size: 0.85rem;">Harga Opsi (Rp)</label>
                            <input type="number" name="harga_opsi_baru[]" placeholder="0" required>
                        </div>
                    </div>
                    <div style="margin-top: 10px;">
                        <label style="font-size: 0.85rem;">Upload Gambar Opsi</label><br>
                        <input type="file" name="gambar_opsi_baru[]" accept="image/*" required style="margin-top:5px;">
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', htmlBaru);
            opsiCount++;
        }
    </script>
</body>
</html>
