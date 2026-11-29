<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN KETAT ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Pastikan folder khusus produk dan opsi tersedia di dalam public/images (hanya berlaku dev lokal; di Vercel read-only diam saja)
$img_root = __DIR__ . '/../public/images';
if (!is_dir($img_root . '/produk')) { @mkdir($img_root . '/produk', 0777, true); }
if (!is_dir($img_root . '/opsi'))   { @mkdir($img_root . '/opsi', 0777, true); }

// === LOGIKA SIMPAN PRODUK BARU ===
if (isset($_POST['simpan_produk'])) {
    $nama_produk = db_escape($koneksi, $_POST['nama_produk']);
    $harga_dasar = intval($_POST['harga_dasar']);
    $deskripsi_singkat = db_escape($koneksi, $_POST['deskripsi_singkat']);
    $deskripsi_lengkap = db_escape($koneksi, $_POST['deskripsi_lengkap']);

    // 1. Simpan Data Teks ke Tabel Produk Dulu (agar kita dapat ID Produk yang baru)
    $query_insert = "INSERT INTO produk (nama_produk, harga_dasar, deskripsi_singkat, deskripsi_lengkap) 
                     VALUES ('$nama_produk', '$harga_dasar', '$deskripsi_singkat', '$deskripsi_lengkap')";
    db_query($koneksi, $query_insert);
    
    // Ambil ID Produk yang barusan banget dibuat
    $id_produk_baru = db_insert_id($koneksi);

    // 2. Proses Upload Gambar Utama (Rename & Upload ke Supabase Storage / lokal)
    if (isset($_FILES['gambar_utama']['name']) && $_FILES['gambar_utama']['name'] != '') {
        $ext = pathinfo($_FILES['gambar_utama']['name'], PATHINFO_EXTENSION);
        $nama_bersih = preg_replace('/[^A-Za-z0-9]/', '_', $nama_produk); 
        $nama_file_baru = "paket_" . $id_produk_baru . "_" . $nama_bersih . "_" . time() . "." . $ext;
        $path_db = "produk/" . $nama_file_baru; 

        // Simpan permanen: Supabase Storage dulu, fallback lokal (dev), JANGAN simpan path kalau tidak tersimpan
        $final_path = simpan_gambar_upload($_FILES['gambar_utama']['tmp_name'], $path_db, $_FILES['gambar_utama']['type'] ?? '');

        // Hanya isi kolom gambar kalau file benar-benar tersimpan; kalau gagal, biarkan kosong (tampil gambar default) + beri tahu admin
        if ($final_path) {
            db_query($koneksi, "UPDATE produk SET gambar_utama = '" . db_escape($koneksi, $final_path) . "' WHERE id_produk = '$id_produk_baru'");
        } else {
            $_SESSION['gambar_error'] = 'Gambar utama GAGAL disimpan permanen (cek SUPABASE_KEY di Vercel / koneksi Supabase Storage). Produk tetap dibuat tanpa gambar; upload ulang gambar.';
        }
    }

    // 3. Proses Opsi Tambahan (Looping array)
    if (isset($_POST['nama_opsi'])) {
        foreach ($_POST['nama_opsi'] as $index => $nama_opsi) {
            if (!empty($nama_opsi)) { // Hanya simpan jika nama opsi diisi
                $harga_opsi = intval($_POST['harga_opsi'][$index]);
                
                // Simpan data teks opsi dulu
                db_query($koneksi, "INSERT INTO opsi_produk (id_produk, nama_opsi, harga_tambahan) VALUES ('$id_produk_baru', '$nama_opsi', '$harga_opsi')");
                $id_opsi_baru = db_insert_id($koneksi); // Ambil ID opsi barusan

                // Jika ada gambar opsi yang diupload
                if (isset($_FILES['gambar_opsi']['name'][$index]) && $_FILES['gambar_opsi']['name'][$index] != '') {
                    $ext_opsi = pathinfo($_FILES['gambar_opsi']['name'][$index], PATHINFO_EXTENSION);
                    $nama_opsi_bersih = preg_replace('/[^A-Za-z0-9]/', '_', $nama_opsi);
                    $nama_file_opsi = "opsi_paket" . $id_produk_baru . "_" . $nama_opsi_bersih . "_" . $id_opsi_baru . "_" . time() . "." . $ext_opsi;
                    $path_db_opsi = "opsi/" . $nama_file_opsi;
                    
                    // Simpan permanen: Supabase Storage dulu, fallback lokal (dev), JANGAN simpan path kalau tidak tersimpan
                    $final_opsi_path = simpan_gambar_upload($_FILES['gambar_opsi']['tmp_name'][$index], $path_db_opsi, $_FILES['gambar_opsi']['type'][$index] ?? '');

                    // Update field gambar di opsi hanya kalau file benar-benar tersimpan
                    if ($final_opsi_path) {
                        db_query($koneksi, "UPDATE opsi_produk SET gambar_opsi = '" . db_escape($koneksi, $final_opsi_path) . "' WHERE id_opsi = '$id_opsi_baru'");
                    }
                }
            }
        }
    }

    $msg = 'Yeay! Produk baru berhasil ditambahkan.';
    if (!empty($_SESSION['gambar_error'])) {
        $msg .= '\\n\\nPERINGATAN: ' . $_SESSION['gambar_error'];
        $_SESSION['gambar_error'] = null;
    }
    echo "<script>alert(" . json_encode($msg, JSON_UNESCAPED_UNICODE) . "); window.location.href='admin_produk.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Tambah Produk Baru</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; }
        
        /* === TOP BAR === */
        .topbar { background-color: #e5e5e5; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #d1d1d1; position: sticky; top: 0; z-index: 100;}
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-area img { height: 50px; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.2; }
        .logo-text .title { font-weight: 900; font-size: 1.2rem; color: #4b5e2d; text-transform: uppercase;}
        .logo-text .owner { font-size: 0.9rem; font-weight: 600; color: #111; }
        .logo-text .address { font-size: 0.8rem; color: #555; }
        
        .container { max-width: 850px; margin: 40px auto; padding: 0 20px; }
        
        /* === CARD UPLOAD GAMBAR UTAMA (Sesuai Konsep Figma) === */
        .upload-card { background-color: #ebebeb; border-radius: 12px; padding: 30px; margin-bottom: 25px; border: 2px dashed #bbb; text-align: center; }
        .upload-area { display: flex; flex-direction: column; align-items: center; gap: 15px; }
        .upload-box { 
            width: 150px; height: 150px; background-color: #fff; border-radius: 12px; border: 2px dashed #4b5e2d; 
            display: flex; justify-content: center; align-items: center; font-size: 3rem; color: #4b5e2d; cursor: pointer;
            overflow: hidden; position: relative; transition: 0.3s;
        }
        .upload-box:hover { background-color: #f1f8e9; }
        .upload-box img { width: 100%; height: 100%; object-fit: cover; position: absolute; top: 0; left: 0; display: none; z-index: 10;}
        
        /* === FORM KARTU === */
        .form-card { background: #ffffff; border-radius: 12px; padding: 40px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .form-title { font-size: 1.8rem; font-weight: 900; margin-bottom: 30px; color: #111; border-bottom: 2px solid #eee; padding-bottom: 10px;}
        
        .input-group { margin-bottom: 25px; }
        .input-group label { display: block; font-weight: 800; font-size: 1.05rem; margin-bottom: 8px; color: #111; }
        .input-group input[type="text"], .input-group input[type="number"], .input-group textarea {
            width: 100%; padding: 12px 15px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; background-color: #f9f9f9; outline: none; transition: 0.3s;
        }
        .input-group input:focus, .input-group textarea:focus { border-color: #4b5e2d; background-color: #fff; }
        .input-group textarea { height: 120px; resize: vertical; }
        
        /* === BAGIAN OPSI === */
        .opsi-section { background-color: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #ddd; margin-bottom: 25px; }
        .opsi-item { background-color: #fff; padding: 15px; border-radius: 8px; border: 1px solid #4b5e2d; margin-bottom: 15px; position: relative; }
        .opsi-title { font-weight: 800; font-size: 1rem; margin-bottom: 15px; color: #4b5e2d; }
        .opsi-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        
        .btn-tambah-opsi { background-color: #d1d1d1; color: #111; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 800; cursor: pointer; transition: 0.2s; display: inline-block; }
        .btn-tambah-opsi:hover { background-color: #bfbfbf; }

        .form-actions { display: flex; justify-content: flex-end; gap: 15px; margin-top: 30px; }
        .btn-batal { background-color: #e74c3c; color: #fff; text-decoration: none; padding: 12px 30px; border-radius: 8px; font-weight: 800; transition: 0.3s; }
        .btn-batal:hover { background-color: #c0392b; }
        .btn-simpan { background-color: #4b5e2d; color: #fff; border: none; padding: 12px 40px; border-radius: 8px; font-size: 1.1rem; font-weight: 900; cursor: pointer; transition: 0.3s; box-shadow: 0 4px 10px rgba(75, 94, 45, 0.2); }
        .btn-simpan:hover { background-color: #384e1b; transform: translateY(-2px); }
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
            <a href="admin_produk.php" style="color: #4b5e2d; text-decoration: none; font-weight: bold; background: #d1d1d1; padding: 8px 15px; border-radius: 6px;"><i class="fa-solid fa-arrow-rotate-left"></i> Kembali</a>
        </div>
    </div>

    <div class="container">
        
        <form action="" method="POST" enctype="multipart/form-data">
            
            <div class="upload-card">
                <h3 style="margin-bottom: 15px; color: #111;">Gambar Utama Produk</h3>
                <div class="upload-area">
                    <label for="upload-utama" class="upload-box" title="Klik untuk mengunggah gambar">
                        <i class="fa-solid fa-plus"></i>
                        <img id="preview-utama" src="" alt="Preview">
                    </label>
                    <input type="file" id="upload-utama" name="gambar_utama" accept="image/*" style="display: none;" required onchange="previewImage(this)">
                    <p style="font-size: 0.85rem; color: #666;">Format JPG, PNG, atau JPEG. Max 2MB.</p>
                </div>
            </div>

            <div class="form-card">
                <h2 class="form-title">Detail Produk</h2>
                
                <div class="input-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama_produk" placeholder="Contoh: Kitchen Set Minimalis L-Shape" required>
                </div>
                
                <div class="input-group">
                    <label>Harga Produk (Rp)</label>
                    <input type="number" name="harga_dasar" placeholder="Contoh: 1500000" required>
                </div>

                <div class="input-group">
                    <label>Deskripsi Singkat</label>
                    <textarea name="deskripsi_singkat" placeholder="Tuliskan deskripsi singkat untuk ditampilkan di bawah harga..." required></textarea>
                </div>

                <div class="input-group">
                    <label>Deskripsi Detail (Lengkap)</label>
                    <textarea name="deskripsi_lengkap" style="height: 200px;" placeholder="Tuliskan spesifikasi lengkap, material, dan keunggulan produk di sini..." required></textarea>
                </div>

                <div class="input-group">
                    <label>Opsi Tambahan (Opsional)</label>
                    <div class="opsi-section" id="wadah-opsi">
                        <p style="font-size: 0.9rem; color: #888; margin-bottom: 15px;">Anda bisa menambahkan variasi seperti jenis bahan atau layanan tambahan.</p>
                        
                        <div id="opsi-baru-container">
                            <div class="opsi-item" style="border-color: #4b5e2d;">
                                <div class="opsi-title" style="color: #4b5e2d;">Opsi 1</div>
                                <button type="button" onclick="this.parentElement.remove()" style="position:absolute; top:15px; right:15px; background-color:#ffeaea; color:#e74c3c; padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-size:0.85rem; font-weight:bold;"><i class="fa-solid fa-xmark"></i> Batal Tambah</button>
                                
                                <div class="opsi-grid">
                                    <div>
                                        <label style="font-size: 0.85rem;">Nama Opsi</label>
                                        <input type="text" name="nama_opsi[]" placeholder="Contoh: Kayu Jati Premium">
                                    </div>
                                    <div>
                                        <label style="font-size: 0.85rem;">Harga Tambahan (Rp)</label>
                                        <input type="number" name="harga_opsi[]" placeholder="0">
                                    </div>
                                </div>
                                <div style="margin-top: 10px;">
                                    <label style="font-size: 0.85rem;">Upload Gambar Opsi</label><br>
                                    <input type="file" name="gambar_opsi[]" accept="image/*" style="margin-top:5px;">
                                </div>
                            </div>
                        </div>
                        
                        <button type="button" class="btn-tambah-opsi" onclick="tambahOpsi()"><i class="fa-solid fa-plus"></i> Tambah Opsi Lainnya</button>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="admin_produk.php" class="btn-batal">Batal</a>
                    <button type="submit" name="simpan_produk" class="btn-simpan"><i class="fa-solid fa-floppy-disk"></i> Simpan Produk Baru</button>
                </div>
            </div>
            
        </form>
    </div>

    <script>
        // Script untuk Live Preview Gambar Utama
        function previewImage(input) {
            const preview = document.getElementById('preview-utama');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Script nambah kolom opsi
        let opsiCount = 2; // Mulai dari 2 karena Opsi 1 sudah ada di HTML
        function tambahOpsi() {
            const container = document.getElementById('opsi-baru-container');
            const htmlBaru = `
                <div class="opsi-item" style="border-color: #4b5e2d;">
                    <div class="opsi-title" style="color: #4b5e2d;">Opsi ${opsiCount}</div>
                    
                    <button type="button" onclick="this.parentElement.remove()" style="position:absolute; top:15px; right:15px; background-color:#ffeaea; color:#e74c3c; padding:6px 12px; border:none; border-radius:6px; cursor:pointer; font-size:0.85rem; font-weight:bold;"><i class="fa-solid fa-xmark"></i> Batal Tambah</button>

                    <div class="opsi-grid">
                        <div>
                            <label style="font-size: 0.85rem;">Nama Opsi</label>
                            <input type="text" name="nama_opsi[]" placeholder="Contoh: Finishing Anti Air">
                        </div>
                        <div>
                            <label style="font-size: 0.85rem;">Harga Tambahan (Rp)</label>
                            <input type="number" name="harga_opsi[]" placeholder="0">
                        </div>
                    </div>
                    <div style="margin-top: 10px;">
                        <label style="font-size: 0.85rem;">Upload Gambar Opsi</label><br>
                        <input type="file" name="gambar_opsi[]" accept="image/*" style="margin-top:5px;">
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', htmlBaru);
            opsiCount++;
        }
    </script>
</body>
</html>
