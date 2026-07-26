<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN KETAT ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// === AMBIL SEMUA DATA PRODUK DARI DATABASE ===
$query_produk = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY id_produk DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Kelola Produk</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; }
        
        /* === TOP BAR (SAMA DENGAN ADMIN HOME) === */
        .topbar {
            background-color: #e5e5e5;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #d1d1d1;
        }
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-area img { height: 50px; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.2; }
        .logo-text .title { font-weight: 900; font-size: 1.2rem; color: #4b5e2d; text-transform: uppercase;}
        .logo-text .owner { font-size: 0.9rem; font-weight: 600; color: #111; }
        .logo-text .address { font-size: 0.8rem; color: #555; }
        .topbar-icon { font-size: 1.5rem; color: #4b5e2d; cursor: pointer; transition: 0.3s;}
        .topbar-icon:hover { transform: rotate(90deg); }

        /* === MAIN CONTAINER === */
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }

        /* === HEADER ACTION (Menu & Tambah Produk) === */
        .header-action {
            display: flex;
            gap: 20px;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        /* === MENU NAVIGASI (TAB) === */
        .admin-menu {
            display: flex;
            gap: 15px;
            background-color: #e5e5e5;
            padding: 10px;
            border-radius: 10px;
            overflow-x: auto;
        }
        .menu-item {
            padding: 10px 25px;
            border-radius: 8px;
            text-decoration: none;
            color: #555;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }
        .menu-item:hover { background-color: #d1d1d1; }
        .menu-item.active { background-color: #4b5e2d; color: #fff; }

        /* === TOMBOL TAMBAH PRODUK === */
        .btn-tambah {
            background-color: #d1d1d1;
            color: #111;
            text-decoration: none;
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: 0.3s;
        }
        .btn-tambah:hover {
            background-color: #bfbfbf;
        }

        /* === KARTU PRODUK (SESUAI DESAIN) === */
        /* 🔽🔽🔽 KODE DIEDIT: Ubah border awal dan tambah efek hover 🔽🔽🔽 */
        .product-card {
            background-color: #ebebeb;
            border: 2px solid transparent; /* Awalnya transparan biar nggak ada garis biru */
            border-radius: 8px;
            padding: 20px;
            display: flex;
            gap: 25px;
            margin-bottom: 20px;
            transition: all 0.3s ease; /* Transisi halus saat di-hover */
        }
        .product-card:hover {
            border: 2px solid #00a8ff; /* Garis biru baru muncul saat kursor masuk area ini */
            transform: translateY(-4px); /* Efek sedikit terangkat biar makin interaktif */
            box-shadow: 0 8px 15px rgba(0, 168, 255, 0.1); /* Tambahan bayangan tipis */
        }
        /* 🔼🔼🔼 BATAS KODE DIEDIT 🔼🔼🔼 */

        .product-img {
            width: 160px;
            height: 160px;
            background-color: #ffffff;
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
            border: 1px solid #ddd;
        }
        .product-img img { width: 100%; height: 100%; object-fit: cover; }
        
        .product-info { flex: 1; display: flex; flex-direction: column; justify-content: center; }
        .product-info h3 { font-size: 1.6rem; color: #111; font-weight: 800; margin-bottom: 5px; }
        .product-info .price { font-size: 1.8rem; color: #b58550; font-weight: 800; margin-bottom: 15px; }
        .product-info .desc { font-size: 1rem; color: #333; line-height: 1.5; font-weight: 500; }

        .empty-state { text-align: center; padding: 50px; background: #fff; border-radius: 12px; color: #555; margin-top: 20px; }
        .empty-state i { font-size: 3rem; color: #ccc; margin-bottom: 15px; }
    </style>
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
        <a href="logout.php" style="color: inherit; text-decoration: none;" title="Logout">
            <i class="fa-solid fa-right-from-bracket topbar-icon" style="color: #e74c3c;"></i>
        </a>
    </div>

    <div class="container">
        
        <div class="header-action">
            <div class="admin-menu">
                <a href="admin_home.php" class="menu-item"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="admin_produk.php" class="menu-item active"><i class="fa-solid fa-box-open"></i> Produk</a>
                <a href="admin_datapesanan.php" class="menu-item"><i class="fa-solid fa-clipboard-list"></i> Data Pesanan</a>
                <a href="admin_ulasan.php" class="menu-item"><i class="fa-solid fa-star"></i> ulasan</a>
            </div>

            <a href="admin_tambahproduk.php" class="btn-tambah"><i class="fa-solid fa-plus"></i> Tambah Produk</a>

        </div>

        <div class="product-list">
            <?php 
            if(mysqli_num_rows($query_produk) > 0) {
                while($row = mysqli_fetch_assoc($query_produk)) { 
            ?>
                <a href="admin_detail_produk.php?id=<?= $row['id_produk']; ?>" style="text-decoration: none; color: inherit; display: block;">
                    <div class="product-card">
                        <div class="product-img">
                            <img src="images/<?= htmlspecialchars($row['gambar_utama']); ?>" alt="<?= htmlspecialchars($row['nama_produk']); ?>">
                        </div>
                        
                        <div class="product-info">
                            <h3><?= htmlspecialchars($row['nama_produk']); ?></h3>
                            
                            <div class="price">Rp<?= number_format($row['harga_dasar'], 0, ',', '.'); ?></div>
                            
                            <div class="desc">
                                <?= nl2br(htmlspecialchars($row['deskripsi_singkat'])); ?>
                            </div>
                        </div>
                    </div>
                </a>
                <?php 
                } 
            } else { 
            ?>
                <div class="empty-state">
                    <i class="fa-solid fa-box-open"></i>
                    <h3>Belum Ada Produk</h3>
                    <p>Silakan klik tombol "+ Tambah Produk" untuk mulai mengunggah katalog furniture Anda.</p>
                </div>
            <?php } ?>
        </div>

    </div>

</body>
</html>