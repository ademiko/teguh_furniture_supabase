<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN KETAT ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Tangkap ID dari URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id === 0) {
    header("Location: admin_produk.php");
    exit;
}

// Ambil detail produk
$query_produk = db_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id'");
$produk = db_fetch_assoc($query_produk);

if (!$produk) {
    header("Location: admin_produk.php");
    exit;
}

// Ambil opsi tambahan (jika ada di tabel opsi_produk)
$query_opsi = db_query($koneksi, "SELECT * FROM opsi_produk WHERE id_produk = '$id'");

// 🔽🔽🔽 KODE BARU: NARIK RATING & ULASAN DARI DATABASE 🔽🔽🔽
$q_rating = db_query($koneksi, "SELECT AVG(rating) as avg_rating, COUNT(id_ulasan) as total_ulasan FROM ulasan_produk WHERE id_produk = '$id'");
$data_rating = db_fetch_assoc($q_rating);
$avg_rating = $data_rating['avg_rating'] ? number_format($data_rating['avg_rating'], 1) : 0;
$total_ulasan = $data_rating['total_ulasan'];

// 🔽🔽🔽 REVISI KODE JOIN (SESUAI NAMA KOLOM DI DATABASE LO) 🔽🔽🔽
$q_ulasan = db_query($koneksi, "SELECT u.*, us.username FROM ulasan_produk u JOIN users us ON u.id_user = us.id WHERE u.id_produk = '$id' ORDER BY u.tanggal_ulasan DESC");
// 🔼🔼🔼 BATAS REVISI 🔼🔼🔼 
// 🔼🔼🔼 BATAS KODE BARU 🔼🔼🔼
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Produk Admin - <?= htmlspecialchars($produk['nama_produk']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; overflow-x: hidden; }
        
        /* === TOP BAR ADMIN === */
        .topbar {
            background-color: #e5e5e5;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #d1d1d1;
            position: sticky; top: 0; z-index: 100;
        }
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-area img { height: 50px; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.2; }
        .logo-text .title { font-weight: 900; font-size: 1.2rem; color: #4b5e2d; text-transform: uppercase;}
        .logo-text .owner { font-size: 0.9rem; font-weight: 600; color: #111; }
        .logo-text .address { font-size: 0.8rem; color: #555; }
        .topbar-icon { font-size: 1.5rem; color: #4b5e2d; cursor: pointer; transition: 0.3s;}
        .topbar-icon:hover { transform: rotate(90deg); }

        .container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }

        /* === BAGIAN ATAS (Gambar & Info Singkat) === */
        .detail-top {
            display: flex;
            gap: 40px;
            background-color: #e5e5e5;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            position: relative;
        }
        
        .img-section { width: 40%; }
        .main-img {
            width: 100%; height: 350px;
            background-color: #fff; border-radius: 12px;
            overflow: hidden; margin-bottom: 15px;
            border: 1px solid #ddd;
        }
        .main-img img { width: 100%; height: 100%; object-fit: cover; }
        
        .options-wrapper { display: flex; gap: 10px; overflow-x: auto; }
        .option-card {
            background: #fff; border-radius: 8px; padding: 10px;
            text-align: center; width: 100px; flex-shrink: 0;
            border: 1px solid #ddd;
        }
        .option-img { width: 100%; height: 60px; background: #eee; border-radius: 6px; margin-bottom: 8px; overflow: hidden;}
        .option-img img { width: 100%; height: 100%; object-fit: cover; }
        .option-name { font-size: 0.75rem; font-weight: 700; color: #333; line-height: 1.2; margin-bottom: 5px;}
        .option-price { font-size: 0.75rem; color: #b58550; font-weight: 800; }

        .info-section { width: 60%; display: flex; flex-direction: column; justify-content: flex-start; }
        .info-section h1 { font-size: 2.2rem; font-weight: 900; color: #111; margin-bottom: 10px; }
        .rating { font-size: 0.95rem; color: #888; margin-bottom: 15px; display: flex; align-items: center; gap: 5px; }
        .rating i { color: #f1c40f; }
        .price { font-size: 2.5rem; color: #b58550; font-weight: 900; margin-bottom: 20px; }
        .short-desc { font-size: 1.05rem; color: #333; line-height: 1.6; font-weight: 500; }

        /* === TOMBOL EDIT ADMIN === */
        .btn-edit-wrapper {
            position: absolute;
            bottom: 30px; right: 30px;
        }
        .btn-edit {
            background-color: #384e1b;
            color: #fff; text-decoration: none;
            padding: 12px 35px; border-radius: 8px;
            font-size: 1.1rem; font-weight: 800;
            display: inline-block; transition: 0.3s;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .btn-edit:hover { background-color: #273812; transform: translateY(-3px); }

        /* === BAGIAN BAWAH (Deskripsi Panjang & Penilaian) === */
        .section-full {
            background-color: #e5e5e5;
            padding: 30px; border-radius: 12px;
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 1.1rem; color: #111; font-weight: 800;
            margin-bottom: 20px; text-transform: uppercase;
            border-bottom: 2px solid #ccc; padding-bottom: 10px;
        }
        .desc-content { font-size: 1rem; color: #444; line-height: 1.8; text-align: justify; }

        @media (max-width: 768px) {
            .detail-top { flex-direction: column; padding: 20px; }
            .img-section, .info-section { width: 100%; }
            .btn-edit-wrapper { position: static; margin-top: 30px; text-align: right; }
        }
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
            <a href="admin_produk.php" style="color: #4b5e2d; text-decoration: none; font-weight: bold;"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
            <a href="logout.php" style="color: inherit; text-decoration: none;" title="Logout">
                <i class="fa-solid fa-right-from-bracket topbar-icon" style="color: #e74c3c;"></i>
            </a>
        </div>
    </div>

    <div class="container">
        <div class="detail-top">
            <div class="img-section">
                <div class="main-img">
                    <img src="<?= htmlspecialchars(get_image_url($produk['gambar_utama'])); ?>" alt="<?= htmlspecialchars($produk['nama_produk']); ?>">
                </div>
                
                <div class="options-wrapper">
                    <?php if(db_num_rows($query_opsi) > 0) { 
                        while($opsi = db_fetch_assoc($query_opsi)) { ?>
                        <div class="option-card">
                            <div class="option-img">
                                <img src="<?= htmlspecialchars(get_image_url($opsi['gambar_opsi'])); ?>" alt="<?= htmlspecialchars($opsi['nama_opsi']); ?>">
                            </div>
                            <div class="option-name"><?= htmlspecialchars($opsi['nama_opsi']); ?></div>
                            <div class="option-price">+Rp<?= number_format($opsi['harga_tambahan'], 0, ',', '.'); ?></div>
                        </div>
                    <?php } } else { ?>
                        <p style="font-size:0.85rem; color:#888; font-style:italic;">Tidak ada opsi tambahan</p>
                    <?php } ?>
                </div>
            </div>

            <div class="info-section">
                <h1><?= htmlspecialchars($produk['nama_produk']); ?></h1>
                
                <div class="rating">
                    <i class="fa-solid fa-star"></i> <?= $avg_rating; ?>/5 <span>(<?= $total_ulasan; ?> review)</span>
                </div>
                
                <div class="price">Rp<?= number_format($produk['harga_dasar'], 0, ',', '.'); ?></div>
                <div class="short-desc">
                    <?= nl2br(htmlspecialchars($produk['deskripsi_singkat'])); ?>
                </div>
            </div>

            <div class="btn-edit-wrapper">
                <a href="admin_editproduk.php?id=<?= $id; ?>" class="btn-edit">EDIT</a>
            </div>
        </div>

        <div class="section-full">
            <div class="section-title">DESKRIPSI PRODUK</div>
            <div class="desc-content">
                <?= nl2br(htmlspecialchars($produk['deskripsi_lengkap'])); ?>
            </div>
        </div>

        <div class="section-full">
            <div class="section-title">PENILAIAN PRODUK</div>
            <div class="desc-content">
                <?php if(db_num_rows($q_ulasan) > 0) {
                    while($row_u = db_fetch_assoc($q_ulasan)) { ?>
                        <div style="border-bottom: 1px solid #ccc; padding: 12px 0; margin-bottom: 5px;">
                            <strong><?= htmlspecialchars($row_u['username']); ?></strong> 
                            <span style="color: #f1c40f; margin-left: 10px;">
                                <?php for($i=1; $i<=$row_u['rating']; $i++) echo "★"; ?>
                            </span>
                            <p style="font-size: 0.95rem; color: #444; margin-top: 5px;"><?= htmlspecialchars($row_u['komentar']); ?></p>
                            
                            <?php if (!empty($row_u['balasan_admin'])): ?>
                                <div style="background-color: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 4px solid #4b5e2d; margin-top: 15px; margin-bottom: 10px;">
                                    <div style="font-weight: 700; font-size: 0.9rem; color: #4b5e2d; margin-bottom: 5px;">
                                        <i class="fa-solid fa-store"></i> Respon Penjual:
                                    </div>
                                    <div style="font-size: 0.95rem; color: #555; line-height: 1.5;">
                                        <?= nl2br(htmlspecialchars($row_u['balasan_admin'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <small style="color:#999; font-size:0.8rem; display:block; margin-top:5px;"><?= date('d M Y', strtotime($row_u['tanggal_ulasan'])); ?></small>
                        </div>
                    <?php } 
                } else { ?>
                    <p style="color:#888; font-style:italic;">Belum ada ulasan untuk produk ini.</p>
                <?php } ?>
            </div>
        </div>

    </div>

</body>
</html>
