<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

// Variabel penampung buat ditampilin di layar bawah nanti
$id_pesanan_baru = 0; // KODE BARU: Tambahan variabel penampung ID
$nama_pemesan = "";
$alamat_pemesan = "";
$patokan_pemesan = "";
$opsi_tambahan = "";

// === LOGIKA SIMPAN KE DATABASE (1 TABEL SAJA) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Tarik data user yang lagi aktif/login
    $username_aktif = $_SESSION['username'];
    $query_user = mysqli_query($koneksi, "SELECT id, username, email FROM users WHERE username = '$username_aktif'");
    $data_user = mysqli_fetch_assoc($query_user);
    
    $id_user = $data_user['id']; 
    $username = mysqli_real_escape_string($koneksi, $data_user['username']);
    $email = mysqli_real_escape_string($koneksi, $data_user['email']);
    
    // Tangkap Data Post
    $id_produk = intval($_POST['id_produk']);
    $luas_m2 = floatval($_POST['luas_m2']);
    $alamat_lengkap = mysqli_real_escape_string($koneksi, $_POST['alamat_lengkap']);
    $patokan_rumah = mysqli_real_escape_string($koneksi, $_POST['patokan_rumah']);
    $total_harga = intval($_POST['total_harga']);

    // Simpan ke variabel untuk ditampilin di layar invoice
    $nama_pemesan = $data_user['username'];
    $alamat_pemesan = $_POST['alamat_lengkap'];
    $patokan_pemesan = $_POST['patokan_rumah'];

    // 2. Olah Opsi Tambahan jadi satu baris teks (Contoh: "1,2")
    if (isset($_POST['opsi']) && is_array($_POST['opsi'])) {
        $opsi_clean = array_map('intval', $_POST['opsi']);
        $opsi_tambahan = implode(',', $opsi_clean);
    }

    // 3. Simpan ke tabel pesanan (Termasuk kolom opsi_tambahan)
    $query_pesanan = "INSERT INTO pesanan (id_user, username, email, id_produk, opsi_tambahan, luas_m2, alamat_lengkap, patokan_rumah, total_harga, status_pesanan) 
                      VALUES ('$id_user', '$username', '$email', '$id_produk', '$opsi_tambahan', '$luas_m2', '$alamat_lengkap', '$patokan_rumah', '$total_harga', 'Sedang Diproses')";
    
    $simpan = mysqli_query($koneksi, $query_pesanan);

    if(!$simpan) {
        die("Gagal simpan ke database: " . mysqli_error($koneksi));
    }
    
    // Tangkap ID Pesanan yang baru masuk untuk QR Code
    $id_pesanan_baru = mysqli_insert_id($koneksi);
}

// 🔽🔽🔽 KODE TAMBAHAN: CEK STATUS PERSETUJUAN ADMIN DARI DATABASE 🔽🔽🔽
$status_pesanan_db = 'Sedang Diproses';
if ($id_pesanan_baru > 0) {
    $q_status = mysqli_query($koneksi, "SELECT status_pesanan FROM pesanan WHERE id_pesanan = '$id_pesanan_baru'");
    if ($res_status = mysqli_fetch_assoc($q_status)) {
        $status_pesanan_db = $res_status['status_pesanan'];
    }
}
// 🔼🔼🔼 BATAS KODE TAMBAHAN 🔼🔼🔼

// === AMBIL DATA PRODUK UNTUK DITAMPILKAN DI INVOICE ===
$id_produk_tampil = isset($_POST['id_produk']) ? intval($_POST['id_produk']) : 1;
$query_tampil = mysqli_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id_produk_tampil'");
$produk_tampil = mysqli_fetch_assoc($query_tampil);

if(!$produk_tampil) {
    header("Location: home.php");
    exit;
}

// ==============================================================
// LOGIKA PEMBUATAN QR CODE WHATSAPP DINAMIS 100% GRATIS
// ==============================================================

// 1. Tentukan nomor WA Admin (Ganti dengan nomor lu/admin beneran, pakai 62)
$nomor_admin = "6288220224020"; 

// 2. Bikin teks pesannya, masukin ID Pesanan biar beda-beda tiap QR
$teks_wa = "Halo Admin Teguh Furniture! Saya atas nama *" . $nama_pemesan . "* ingin konsultasi intensif untuk Pesanan ID: *#" . $id_pesanan_baru . "*. Tolong buatkan grup WA dengan tim desainer dan vendor ya. Terima kasih!";

// 3. Ubah teks jadi format URL (spasi jadi %20, dll)
$link_wa_asli = "https://wa.me/" . $nomor_admin . "?text=" . urlencode($teks_wa);

// 4. Bikin link QR Code pakai API gratisan dari QRServer
$link_qr_code = "https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=" . urlencode($link_wa_asli);
// ==============================================================
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Paket Aktif</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #ffffff; color: #333; overflow-x: hidden; } 
        
        .container { max-width: 900px; margin: 0 auto; padding: 0 20px 100px 20px; }

        /* NAVBAR */
        .navbar-wrapper { background-color: #e5e5e5; border-bottom: 12px solid #ffffff; position: sticky; top: 0; z-index: 100; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; max-width: 1150px; margin: 0 auto; }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo img { height: 65px; object-fit: contain; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.1; }
        .logo-text .teguh { font-weight: 900; font-size: 1.3rem; color: #000; }
        .logo-text .furniture { font-weight: 700; font-size: 0.95rem; color: #4b5e2d; }
        .search-bar { flex: 1; max-width: 500px; margin: 0 30px; position: relative; }
        .search-bar input { width: 100%; padding: 10px 40px 10px 20px; border-radius: 25px; border: 1px solid #ccc; outline: none; font-size: 1rem; }
        .search-bar i { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: #888; }
        .nav-icons { display: flex; gap: 20px; align-items: center; }
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } 
        .user-info { display: flex; align-items: center; gap: 15px; margin-left: 10px; border-left: 1px solid #ddd; padding-left: 20px; }
        .user-name { font-size: 0.9rem; font-weight: 600; color: #555; }
        .btn-logout { color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; }

        /* STATUS BAR */
        .status-bar { display: flex; justify-content: center; gap: 50px; margin: 30px 0; font-weight: 600; color: #333; }
        .status-item { padding: 8px 20px; border-radius: 20px; font-size: 1.05rem; }
        .status-active { background-color: #9cb176; color: #111; }

        /* AREA KONTEN ABU-ABU */
        .content-area { background-color: #e5e5e5; padding: 35px 25px; border-radius: 8px; margin-top: 20px; }

        /* KARTU PRODUK */
        .product-card {
            background-color: #f8f9fa; 
            border-radius: 12px; padding: 20px; display: flex; gap: 25px; position: relative;
            margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .img-placeholder { width: 160px; height: 160px; background-color: #ffffff; border-radius: 12px; overflow: hidden; }
        .img-placeholder img { width: 100%; height: 100%; object-fit: cover; }
        .product-details { flex: 1; }
        .product-details h2 { font-size: 1.6rem; font-weight: 800; color: #000; margin-bottom: 10px; }
        .rating { font-size: 0.9rem; color: #888; margin-bottom: 10px; display: flex; align-items: center; gap: 5px; }
        .rating i { color: #f1c40f; }
        .price { font-size: 1.8rem; color: #b58550; font-weight: 800; margin-bottom: 15px; }
        .desc { font-size: 0.95rem; color: #111; font-weight: 600; line-height: 1.4; }

        .qty-box {
            position: absolute; bottom: 20px; right: 20px; background-color: #d1d1d1;
            border-radius: 20px; display: flex; align-items: center; padding: 5px 15px; gap: 15px;
            font-weight: 800; font-size: 1.1rem; color: #555;
        }
        .qty-box i { font-size: 0.9rem; color: #333; }

        /* KOTAK INFO DETAIL (Alamat & Opsi) */
        .info-row { border-top: 2px solid #ffffff; padding: 15px 0; }
        .info-row-title { font-size: 0.85rem; color: #555; margin-bottom: 8px; font-weight: 700; text-transform: uppercase;}
        .info-row-text { font-size: 1rem; color: #111; font-weight: 600; margin-bottom: 4px; }
        .info-row-number { font-size: 1.1rem; color: #111; font-weight: 500; margin-top: 5px;}
        
        .opsi-list { display: flex; justify-content: space-between; align-items: center; background-color: #f8f9fa; padding: 10px 15px; border-radius: 6px; margin-bottom: 8px; }
        .opsi-list-name { font-weight: 600; color: #333; }
        .opsi-list-name i { color: #4b5e2d; margin-right: 8px; }
        .opsi-list-price { font-weight: 700; color: #b58550; }

        /* KOTAK QR CODE */
        .qr-section {
            background-color: #ffffff;
            border-radius: 12px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 25px;
            margin-top: 15px;
            border: 2px dashed #9cb176;
        }
        .qr-box {
            width: 190px; 
            height: 190px; 
            flex-shrink: 0; 
            background-color: #ffffff; 
            border: 2px solid #e5e5e5; 
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px; 
            overflow: hidden;
        }
        .qr-box img { width: 100%; height: 100%; object-fit: contain; }
        .qr-info h4 { font-size: 1.2rem; color: #111; font-weight: 800; margin-bottom: 8px; }
        .qr-info p { font-size: 0.95rem; color: #555; line-height: 1.5; margin-bottom: 15px; }

        /* 🔽🔽🔽 KODE TAMBAHAN: CSS UNTUK TOMBOL INFO PEMBAYARAN MELAYANG (FIXED) 🔽🔽🔽 */
        .btn-wrapper-fixed { 
            position: fixed; 
            bottom: 40px; 
            right: 40px; 
            z-index: 999; 
        }
        .btn-bayar-fixed {
            background-color: #384e1b; 
            color: #ffffff; 
            text-decoration: none; 
            display: inline-block; 
            text-align: center;
            padding: 15px 35px;
            border-radius: 50px; /* Bikin agak bulat biar kayak tombol melayang */
            font-size: 1.05rem; 
            font-weight: 800; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.3); /* Tambah bayangan */
            transition: 0.3s;
        }
        .btn-bayar-fixed:hover { 
            background-color: #273812; 
            transform: translateY(-3px); /* Efek terangkat saat disentuh mouse */
        }
        /* 🔼🔼🔼 BATAS KODE TAMBAHAN 🔼🔼🔼 */
    </style>
</head>
<body>

    <div class="navbar-wrapper">
        <nav class="navbar">
            <div class="logo">
                <img src="images/logo.png" alt="Teguh Furniture">
                <div class="logo-text">
                    <span class="teguh">TEGUH</span>
                    <span class="furniture">FURNITURE</span>
                </div>
            </div>
            
            <div class="search-bar">
                <input type="text" placeholder="cari furniture impianmu">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            
            <div class="nav-icons">
                <i class="fa-solid fa-cart-shopping"></i>
                <i class="fa-solid fa-comment-dots"></i>
                
                <div class="user-info">
                    <span class="user-name">Halo, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Logout</a>
                </div>
                
                <a href="home.php" style="color: #4b5e2d; font-size: 1.4rem; text-decoration: none; padding-left: 15px; border-left: 1px solid #ddd;" title="Kembali">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                </div>
        </nav>
    </div>

    <div class="container">
        <div class="status-bar">
            <div class="status-item status-active">Sedang Diproses</div>
            <div class="status-item">Desain</div>
            <div class="status-item">Pemasangan</div>
            <div class="status-item">Selesai</div>
        </div>

        <div class="content-area">
            <div class="product-card">
                <div class="img-placeholder">
                    <img src="images/<?= htmlspecialchars($produk_tampil['gambar_utama']); ?>" alt="<?= htmlspecialchars($produk_tampil['nama_produk']); ?>">
                </div>
                
                <div class="product-details">
                    <h2><?= htmlspecialchars($produk_tampil['nama_produk']); ?></h2>
                    <div class="rating">
                        <i class="fa-solid fa-star"></i> <?= htmlspecialchars($produk_tampil['rating']); ?>/5 <span><?= htmlspecialchars($produk_tampil['jumlah_review']); ?></span>
                    </div>
                    <div class="price">Rp<?= number_format(isset($_POST['total_harga']) ? intval($_POST['total_harga']) : $produk_tampil['harga_dasar'], 0, ',', '.'); ?></div>
                    <div class="desc"><?= nl2br(htmlspecialchars($produk_tampil['deskripsi_singkat'])); ?></div>
                </div>

                <div class="qty-box">
                    <span><?= isset($_POST['luas_m2']) ? htmlspecialchars($_POST['luas_m2']) : '1'; ?> m²</span>
                </div>
            </div>

            <div class="info-row">
                <div class="info-row-title">Detail Pengiriman:</div>
                <div class="info-row-text">Nama Pemesan: <span style="font-weight: normal;"><?= htmlspecialchars($nama_pemesan); ?></span></div>
                <div class="info-row-text">Alamat: <span style="font-weight: normal;"><?= htmlspecialchars($alamat_pemesan); ?></span></div>
                <?php if(!empty($patokan_pemesan)): ?>
                <div class="info-row-text">Patokan: <span style="font-weight: normal; color: #555;">(<?= htmlspecialchars($patokan_pemesan); ?>)</span></div>
                <?php endif; ?>
            </div>

            <?php 
            if(!empty($opsi_tambahan)) {
                // Tarik data opsi berdasarkan ID yang ada di string (misal: IN (1,2))
                $query_opsi_invoice = mysqli_query($koneksi, "
                    SELECT nama_opsi, harga_tambahan as harga_opsi 
                    FROM opsi_produk 
                    WHERE id_opsi IN ($opsi_tambahan)
                ");
                
                if($query_opsi_invoice && mysqli_num_rows($query_opsi_invoice) > 0) { 
            ?>
            <div class="info-row">
                <div class="info-row-title">Opsi Tambahan Terpilih:</div>
                <?php while($opsi_inv = mysqli_fetch_assoc($query_opsi_invoice)) { ?>
                    <div class="opsi-list">
                        <span class="opsi-list-name"><i class="fa-solid fa-check"></i> <?= htmlspecialchars($opsi_inv['nama_opsi']); ?></span>
                        <span class="opsi-list-price">+Rp<?= number_format($opsi_inv['harga_opsi'], 0, ',', '.'); ?></span>
                    </div>
                <?php } ?>
            </div>
            <?php 
                } 
            } 
            ?>

            <div class="info-row">
                <div class="info-row-title">Konfirmasi & Buat Grup Konsultasi:</div>
                
                <div class="qr-section">
                    <div class="qr-box">
                        <img src="<?= $link_qr_code; ?>" alt="QR Code WhatsApp">
                    </div>
                    <div class="qr-info">
                        <h4>Scan untuk Konsultasi Intensif!</h4>
                        <p>Scan QR Code di samping menggunakan kamera HP Anda. Sistem akan otomatis menyiapkan format pesan untuk Admin agar segera membuatkan Grup WhatsApp bersama tim Desainer dan Vendor khusus untuk ID Pesanan <b>#<?= $id_pesanan_baru; ?></b> Anda.</p>
                    </div>
                </div>
            </div>
            </div>

        <?php if ($status_pesanan_db === 'Disetujui') { ?>
            <div class="btn-wrapper-fixed">
                <a href="infopembayaran.php?id=<?= $id_pesanan_baru; ?>" class="btn-bayar-fixed">INFO PEMBAYARAN</a>
            </div>
        <?php } else { ?>
            <?php } ?>
        </div>

</body>
</html>