<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}
$is_admin_preview = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// === AMBIL DATA PRODUK BERDASARKAN ID DI URL ===
$id_produk = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query_produk = db_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id_produk'");
$produk = db_fetch_assoc($query_produk);

if(!$produk) {
    header("Location: home.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($produk['nama_produk']); ?> - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/modern-theme.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="js/page-transitions.js" defer></script>
    <style>
        body { 
            background-color: #f7f9f7; 
            color: #2b332c; 
            overflow-x: hidden; 
            margin: 0;
        }
        
        .container { 
            max-width: 1180px; 
            margin: 0 auto; 
            padding: 0 24px; 
        }

        /* NAVBAR GLASSMORPHISM */
        .navbar-wrapper {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 24px;
            max-width: 1180px;
            margin: 0 auto;
        }

        .logo a {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: inherit;
        }
        .logo img {
            height: 52px;
            object-fit: contain;
        }
        .logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }
        .logo-text .teguh { font-weight: 800; font-size: 1.25rem; color: #1a2217; }
        .logo-text .furniture { font-weight: 700; font-size: 0.82rem; color: var(--primary); letter-spacing: 1.5px; }

        .search-bar {
            flex: 1;
            max-width: 480px;
            margin: 0 32px;
            position: relative;
        }
        .search-bar form {
            display: flex;
            width: 100%;
            margin: 0;
            position: relative;
        }
        .search-bar input {
            width: 100%;
            padding: 12px 48px 12px 22px;
            border-radius: 99px;
            border: 1.5px solid #d9e3db;
            background: #ffffff;
            outline: none;
            font-size: 0.95rem;
            color: #1f2937;
        }
        .search-bar button {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--primary-light);
            border: none;
            color: var(--primary);
            cursor: pointer;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .nav-icons { 
            display: flex; 
            gap: 16px; 
            align-items: center; 
        }
        .nav-icons a.icon-btn { 
            color: var(--text-main); 
            text-decoration: none; 
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #f0f4f0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.25s ease;
        } 
        .nav-icons a.icon-btn i { color: var(--primary); font-size: 1.15rem; }
        .nav-icons a.icon-btn:hover { background: var(--primary); color: #fff; transform: translateY(-2px); }
        .nav-icons a.icon-btn:hover i { color: #fff; }

        .user-info { 
            display: flex; 
            align-items: center; 
            gap: 14px; 
            margin-left: 8px; 
            border-left: 1.5px solid #e2eae3; 
            padding-left: 18px; 
        }
        .user-name { font-size: 0.92rem; font-weight: 600; color: #3f4d43; }
        .btn-logout { 
            color: #dc2626; 
            text-decoration: none; 
            font-size: 0.88rem; 
            font-weight: 700; 
            background: #fee2e2;
            padding: 6px 14px;
            border-radius: 99px;
        }

        /* BREADCRUMB */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 24px 0 10px 0;
            font-size: 0.9rem;
            color: #64748b;
        }
        .breadcrumb a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        .breadcrumb a:hover {
            text-decoration: underline;
        }

        /* PRODUCT DETAIL CARD */
        .product-top-section { 
            display: flex; 
            gap: 48px; 
            padding: 20px 0 50px 0; 
            align-items: flex-start;
        }
        .product-gallery { 
            width: 420px; 
            flex-shrink: 0;
        }
        .main-img-box { 
            width: 100%; 
            height: 420px; 
            background-color: #ffffff; 
            border-radius: 20px; 
            margin-bottom: 20px; 
            overflow: hidden; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.06);
            border: 1px solid rgba(0,0,0,0.05);
        }
        .main-img-box img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            transition: transform 0.5s ease;
        }
        .main-img-box:hover img {
            transform: scale(1.04);
        }

        .options-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #2b332c;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .options-container { 
            display: flex; 
            flex-wrap: wrap; 
            gap: 14px; 
        }
        .option-card { 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            width: 95px; 
            text-align: center; 
            background: #ffffff;
            padding: 10px 8px;
            border-radius: 14px;
            border: 1.5px solid #e5ece6;
            transition: all 0.25s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }
        .option-card:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 6px 14px rgba(45, 64, 30, 0.1);
        }
        .thumb-box { 
            width: 70px; 
            height: 70px; 
            background-color: #f8faf8; 
            border-radius: 10px; 
            overflow: hidden; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            margin-bottom: 8px; 
        }
        .thumb-box img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
        }
        .option-label { 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            cursor: pointer; 
            font-size: 0.8rem; 
        }
        .option-label input[type="checkbox"] { 
            margin-bottom: 6px; 
            cursor: pointer; 
            width: 18px; 
            height: 18px; 
            accent-color: var(--primary); 
        }
        .opsi-name { 
            font-weight: 700; 
            color: #2b332c; 
            margin-bottom: 2px; 
            line-height: 1.2; 
        }
        .opsi-price { 
            color: var(--accent); 
            font-weight: 800; 
            font-size: 0.78rem; 
        }

        .product-info { 
            flex: 1; 
            display: flex; 
            flex-direction: column; 
            background: #ffffff;
            padding: 36px 40px;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.05);
        }
        .product-info h1 { 
            font-size: 2.4rem; 
            line-height: 1.2; 
            color: #162014; 
            font-weight: 800; 
            margin-bottom: 14px; 
            letter-spacing: -0.5px;
        }
        .rating { 
            font-size: 0.95rem; 
            color: #4b5563; 
            margin-bottom: 20px; 
            display: flex; 
            align-items: center; 
            gap: 6px; 
            background: #fbf8eb;
            padding: 6px 14px;
            border-radius: 99px;
            width: fit-content;
        }
        .rating i { color: #f59e0b; }
        .rating span { color: #6b7280; font-size: 0.85rem; margin-left: 4px; }
        
        .price-tag {
            margin-bottom: 24px;
            display: flex;
            align-items: baseline;
            gap: 8px;
        }
        .price { 
            font-size: 2.5rem; 
            color: var(--primary); 
            font-weight: 800; 
            letter-spacing: -1px;
        }
        .price-unit {
            font-size: 1.1rem; 
            color: #6b7280;
            font-weight: 600;
        }
        
        .desc-short { 
            font-size: 1.05rem; 
            color: #4b5563; 
            line-height: 1.7; 
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 1px solid #eef2ef;
        }
        
        .action-buttons { 
            display: flex; 
            gap: 16px; 
            margin-top: auto; 
            flex-wrap: wrap;
        }
        
        .btn-calc { 
            background-color: var(--primary-light); 
            color: var(--primary); 
            border: 2px solid var(--primary); 
            padding: 14px 24px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-calc:hover { 
            background-color: var(--primary); 
            color: #ffffff;
            transform: translateY(-2px);
        }
        
        .btn-book { 
            background-color: var(--primary); 
            color: #ffffff; 
            padding: 14px 32px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            border: none;
            transition: all 0.25s ease;
            box-shadow: 0 6px 18px var(--primary-glow);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-book:hover { 
            background-color: var(--primary-hover); 
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(45, 64, 30, 0.3);
        }

        /* SECTION TABS / DETAILS */
        .full-width-section { 
            width: 100%; 
            background-color: #ffffff; 
            border-top: 1px solid #e5eee7; 
            padding: 50px 0 60px 0; 
        }
        .section-heading { 
            font-size: 1.3rem; 
            color: #1a2318; 
            font-weight: 800; 
            margin-bottom: 20px; 
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .desc-long { 
            font-size: 1.05rem; 
            color: #4b5563; 
            line-height: 1.85; 
            max-width: 960px; 
        }

        /* REVIEWS */
        .review-card {
            background: #f9faf9; 
            padding: 24px; 
            border-radius: 16px; 
            margin-bottom: 20px; 
            display: flex; 
            gap: 20px; 
            align-items: flex-start; 
            border: 1px solid #e8ede8;
            transition: all 0.25s ease;
        }
        .review-card:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
            border-color: #d1ded2;
        }
        .review-avatar {
            font-size: 44px; 
            color: #9cb0a1;
        }

        /* MODAL POPUP */
        .modal-overlay { 
            display: none; 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background-color: rgba(15, 23, 17, 0.6); 
            z-index: 1000; 
            align-items: center; 
            justify-content: center; 
            backdrop-filter: blur(6px); 
        }
        .modal-content { 
            background-color: #ffffff; 
            width: 90%; 
            max-width: 480px; 
            border-radius: 22px; 
            padding: 35px; 
            box-shadow: 0 25px 60px rgba(0,0,0,0.25); 
            position: relative; 
            animation: tfFadeScaleIn 0.35s ease-out forwards; 
        }
        .close-modal { 
            position: absolute; 
            top: 22px; 
            right: 24px; 
            font-size: 1.4rem; 
            color: #9ca3af; 
            cursor: pointer; 
            transition: 0.2s; 
        }
        .close-modal:hover { color: #ef4444; }
        .modal-header h3 { font-size: 1.4rem; color: #1a2217; margin-bottom: 6px; font-weight: 800;}
        .modal-header p { font-size: 0.9rem; color: #6b7280; margin-bottom: 24px; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 0.9rem; font-weight: 600; color: #374151; margin-bottom: 8px; }
        .input-group { position: relative; }
        .input-group input { width: 100%; padding: 13px 60px 13px 16px; border-radius: 12px; border: 1.5px solid #d1d9d4; font-size: 1rem; outline: none; transition: 0.3s; }
        .input-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(45, 64, 30, 0.12); }
        .input-group .unit { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: #8e9c94; font-weight: 600; font-size: 0.9rem; }
        .calc-result { background-color: #f7faf7; border-radius: 14px; padding: 22px; margin-top: 25px; border-left: 4px solid var(--primary); border: 1px solid #e3ede4; }
        .res-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 0.92rem; color: #4b5563; }
        .res-row:last-child { margin-bottom: 0; padding-top: 14px; border-top: 1.5px dashed #cbdad0; font-weight: 800; font-size: 1.2rem; color: #1a2217; }
        .res-val { font-weight: 700; color: var(--primary); }

        @media (max-width: 900px) {
            .navbar { flex-direction: column; gap: 14px; padding: 14px 16px; }
            .search-bar { width: 100%; max-width: 100%; margin: 0; }
            .product-top-section { flex-direction: column; gap: 24px; padding: 16px; }
            .product-gallery { width: 100%; }
            .main-img-box { height: 280px; }
            .product-info { padding: 16px 8px; width: 100%; }
            .product-info h1 { font-size: 1.6rem; }
            .price { font-size: 1.8rem; }
            .action-buttons { flex-direction: column; gap: 12px; }
            .btn-calc, .btn-book, .btn-cart { width: 100%; justify-content: center; }
            .options-container { grid-template-columns: repeat(2, 1fr); }
            .user-info { display: none; }
        }

        @media (max-width: 500px) {
            .container { padding: 0 14px; }
            .main-img-box { height: 230px; }
            .options-container { grid-template-columns: 1fr; }
            .modal-content { padding: 24px 18px; width: 95%; }
        }
    </style>
    <link rel="stylesheet" href="css/footer.css">
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>

    <?php if ($is_admin_preview) { ?>
    <!-- Topbar Banner Pratinjau Toko untuk Admin -->
    <div style="background: linear-gradient(135deg, #1f2937, #111827); color: #fff; padding: 10px 20px; font-size: 0.88rem; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.25);">
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="background: #f59e0b; color: #111; font-weight: 800; font-size: 0.72rem; padding: 2px 8px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.5px;">
                Mode Pratinjau
            </span>
            <span style="color: #e5e7eb;">Anda sedang melihat tampilan detail produk sebagai <strong>Pembeli/User</strong>.</span>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <a href="admin_produk.php" style="background: #384e1b; color: #fff; text-decoration: none; font-weight: 700; padding: 6px 14px; border-radius: 6px; display: inline-flex; align-items: center; gap: 6px; transition: 0.2s; font-size: 0.82rem;">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Produk Admin
            </a>
            <a href="admin_home.php" style="background: rgba(255,255,255,0.15); color: #fff; text-decoration: none; font-weight: 600; padding: 6px 12px; border-radius: 6px; font-size: 0.82rem;">
                Dashboard
            </a>
        </div>
    </div>
    <?php } ?>

    <div class="navbar-wrapper">
        <nav class="navbar">
            <div class="logo">
                <a href="home.php">
                    <img src="images/logo.png" alt="Teguh Furniture">
                    <div class="logo-text">
                        <span class="teguh">TEGUH</span>
                        <span class="furniture">FURNITURE</span>
                    </div>
                </a>
            </div>
            
            <div class="search-bar">
                <form action="home.php" method="GET">
                    <input type="text" name="cari" placeholder="Cari furniture impianmu...">
                    <button type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>
            
            <div class="nav-icons">
                <a href="keranjang.php" class="icon-btn" title="Keranjang"><i class="fa-solid fa-cart-shopping"></i></a>
                <a href="chat.php" class="icon-btn" title="Chat Admin"><i class="fa-solid fa-comment-dots"></i></a>
                
                <div class="user-info">
                    <span class="user-name">Hai, <?= htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Keluar</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="container">
        <div class="breadcrumb">
            <a href="home.php"><i class="fa-solid fa-house"></i> Beranda</a>
            <i class="fa-solid fa-chevron-right" style="font-size: 0.75rem;"></i>
            <span>Detail Furnitur</span>
            <i class="fa-solid fa-chevron-right" style="font-size: 0.75rem;"></i>
            <span style="color: #1a2217; font-weight: 700;"><?= htmlspecialchars($produk['nama_produk']); ?></span>
        </div>
        
        <form action="otwpesan.php" method="GET">
            <input type="hidden" name="id" value="<?= $id_produk; ?>">
            <input type="hidden" name="luas" id="hiddenLuas" value="1">
            
            <div class="product-top-section animate-enter">
                <div class="product-gallery">
                    <div class="main-img-box">
                        <img src="<?= htmlspecialchars(get_image_url($produk['gambar_utama'])); ?>" alt="<?= htmlspecialchars($produk['nama_produk']); ?>">
                    </div>
                    
                    <div class="options-title">
                        <i class="fa-solid fa-sliders"></i> Opsi Finishing & Tambahan:
                    </div>
                    <div class="options-container">
                        <?php
                        $query_opsi = db_query($koneksi, "SELECT * FROM opsi_produk WHERE id_produk = '$id_produk'");
                        if(db_num_rows($query_opsi) > 0) {
                            while($opsi = db_fetch_assoc($query_opsi)) {
                        ?>
                        <div class="option-card">
                            <div class="thumb-box">
                                <img src="<?= htmlspecialchars(get_image_url($opsi['gambar_opsi'])); ?>" alt="<?= htmlspecialchars($opsi['nama_opsi']); ?>">
                            </div>
                            <label class="option-label">
                                <input type="checkbox" name="opsi[]" class="opsi-checkbox" value="<?= $opsi['id_opsi']; ?>" data-harga="<?= $opsi['harga_tambahan']; ?>">
                                <span class="opsi-name"><?= htmlspecialchars($opsi['nama_opsi']); ?></span>
                                <span class="opsi-price">+Rp<?= number_format($opsi['harga_tambahan'], 0, ',', '.'); ?></span>
                            </label>
                        </div>
                        <?php 
                            }
                        } else {
                            echo "<p style='font-size:0.88rem; color:#8e9c94; margin-top:5px;'><i>Model standar (tidak ada opsi kustom lanjutan).</i></p>";
                        }
                        ?>
                    </div>
                </div>

                <div class="product-info animate-scale-in">
                    <h1><?= htmlspecialchars($produk['nama_produk']); ?></h1>
                    
                    <?php
                    $q_rating = db_query($koneksi, "SELECT AVG(rating) as avg_rating, COUNT(id_ulasan) as total_review 
                                                        FROM ulasan_produk 
                                                        WHERE id_produk = '$id_produk'");
                    $data_rating = db_fetch_assoc($q_rating);

                    $avg_rating = $data_rating['avg_rating'] ? number_format($data_rating['avg_rating'], 1) : "0.0";
                    $total_review = $data_rating['total_review'] ? $data_rating['total_review'] : 0;
                    ?>

                    <div class="rating">
                        <i class="fa-solid fa-star"></i> <?= $avg_rating; ?>/5.0 <span>(<?= $total_review; ?> Ulasan Pelanggan)</span>
                    </div>

                    <div class="price-tag">
                        <span class="price">Rp<?= number_format($produk['harga_dasar'], 0, ',', '.'); ?></span>
                        <span class="price-unit">/ meter persegi (m²)</span>
                    </div>
                    
                    <div class="desc-short"><?= nl2br(htmlspecialchars($produk['deskripsi_singkat'])); ?></div>

                    <div class="action-buttons">
                        <button type="button" class="btn-calc" id="btnBukaKalkulator">
                            <i class="fa-solid fa-calculator"></i> Kalkulator Estimasi Luas
                        </button>
                        <button type="submit" class="btn-book">
                            <span>Lanjut Pemesanan</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>
                </div>
            </div>
            
        </form>
    </div>

    <div class="full-width-section">
        <div class="container">
            <h4 class="section-heading"><i class="fa-solid fa-file-lines" style="color: var(--primary);"></i> Deskripsi Lengkap Produk</h4>
            <div class="desc-long">
                <?= nl2br(htmlspecialchars($produk['deskripsi_lengkap'])); ?>
            </div>
        </div>
    </div>

    <div class="full-width-section" style="background-color: #f7f9f7; border-top: 1px solid #edf2ed;">
        <div class="container">
            <h4 class="section-heading"><i class="fa-solid fa-comments" style="color: var(--primary);"></i> Ulasan & Testimoni Pelanggan</h4>
            <div class="desc-long">
                <?php
                $query_ulasan = db_query($koneksi, "SELECT u.*, COALESCE(us.username, 'Pengguna Anonim') as username 
                                                        FROM ulasan_produk u 
                                                        LEFT JOIN users us ON u.id_user = us.id 
                                                        WHERE u.id_produk = '$id_produk'
                                                        ORDER BY u.id_ulasan DESC");

                if (db_num_rows($query_ulasan) > 0) {
                    while ($r = db_fetch_assoc($query_ulasan)) {
                ?>
                
                    <div class="review-card">
                        <i class="fa-solid fa-circle-user review-avatar"></i>
                        <div style="width: 100%;">
                            <div style="font-weight: 800; color: #1a2217; font-size: 1.1rem;"><?= htmlspecialchars($r['username']); ?></div>
                            <div style="color: #f59e0b; margin: 4px 0 8px 0; font-size: 1.05rem;">
                                <?php for($i=1; $i<=$r['rating']; $i++) echo '★'; ?>
                            </div>
                            <div style="color: #4b5563; font-size: 0.98rem; margin-bottom: 10px; line-height: 1.6;">
                                <?= htmlspecialchars($r['komentar']); ?>
                            </div>

                            <?php if (!empty($r['balasan_admin'])): ?>
                                <div style="background-color: #ffffff; padding: 16px; border-radius: 12px; border-left: 4px solid var(--primary); margin-top: 12px; border: 1px solid #e3ece5;">
                                    <div style="font-weight: 700; font-size: 0.9rem; color: var(--primary); margin-bottom: 5px;">
                                        <i class="fa-solid fa-store"></i> Tanggapan Toko:
                                    </div>
                                    <div style="font-size: 0.92rem; color: #4b5563; line-height: 1.6;">
                                        <?= nl2br(htmlspecialchars($r['balasan_admin'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php 
                    }
                } else {
                    echo "<p style='color: #6b7280; font-style: italic;'>Belum ada ulasan untuk produk ini. Jadilah yang pertama memesan dan memberikan ulasan!</p>";
                }
                ?>
            </div>
        </div>
    </div>

    <!-- MODAL KALKULATOR -->
    <div class="modal-overlay" id="modalKalkulator">
        <div class="modal-content">
            <i class="fa-solid fa-xmark close-modal" id="btnTutupKalkulator"></i>
            <div class="modal-header">
                <h3>Kalkulator Estimasi Luas</h3>
                <p>Masukkan ukuran ruangan untuk menghitung estimasi biaya presisi.</p>
            </div>
            
            <div class="form-group">
                <label for="inputPanjang">Panjang Ruangan / Furnitur</label>
                <div class="input-group">
                    <input type="number" id="inputPanjang" step="0.01" placeholder="Contoh: 2.5">
                    <span class="unit">meter</span>
                </div>
            </div>
            
            <div class="form-group">
                <label for="inputLebar">Lebar / Tinggi Ruangan</label>
                <div class="input-group">
                    <input type="number" id="inputLebar" step="0.01" placeholder="Contoh: 3.2">
                    <span class="unit">meter</span>
                </div>
            </div>
            
            <div class="calc-result">
                <div class="res-row">
                    <span>Luas Total Estimasi</span>
                    <span class="res-val" id="resLuas">0.00 m²</span>
                </div>
                <div class="res-row">
                    <span>Harga Dasar (x Luas)</span>
                    <span class="res-val" id="resHargaDasar">Rp0</span>
                </div>
                <div class="res-row">
                    <span>Total Opsi Tambahan</span>
                    <span class="res-val" id="resOpsi">Rp0</span>
                </div>
                <div class="res-row">
                    <span>Estimasi Total Akhir</span>
                    <span class="res-val" id="resGrandTotal">Rp0</span>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const modal = document.getElementById('modalKalkulator');
        const btnBuka = document.getElementById('btnBukaKalkulator');
        const btnTutup = document.getElementById('btnTutupKalkulator');
        
        const inputPanjang = document.getElementById('inputPanjang');
        const inputLebar = document.getElementById('inputLebar');
        const checkboxes = document.querySelectorAll('.opsi-checkbox');
        
        const resLuas = document.getElementById('resLuas');
        const resHargaDasar = document.getElementById('resHargaDasar');
        const resOpsi = document.getElementById('resOpsi');
        const resGrandTotal = document.getElementById('resGrandTotal');
        
        const hiddenLuas = document.getElementById('hiddenLuas');
        const basePrice = <?= $produk['harga_dasar']; ?>;

        btnBuka.addEventListener('click', () => {
            modal.style.display = 'flex';
            hitungTotal();
        });

        btnTutup.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        window.addEventListener('click', (e) => {
            if (e.target == modal) {
                modal.style.display = 'none';
            }
        });

        function formatRupiah(angka) {
            return 'Rp' + new Intl.NumberFormat('id-ID').format(angka);
        }

        function hitungTotal() {
            let p = parseFloat(inputPanjang.value) || 0;
            let l = parseFloat(inputLebar.value) || 0;
            
            let luas = p * l;
            
            if(luas > 0) { hiddenLuas.value = luas; } 
            else { hiddenLuas.value = 1; }
            
            let totalOpsi = 0;
            checkboxes.forEach(cb => {
                if(cb.checked) {
                    totalOpsi += parseFloat(cb.getAttribute('data-harga')) || 0;
                }
            });
            
            let hargaDasarTotal = (luas > 0 ? luas : 1) * basePrice;
            let grandTotal = hargaDasarTotal + totalOpsi;
            
            resLuas.textContent = (luas > 0 ? luas.toFixed(2) : '1.00') + ' m²';
            resHargaDasar.textContent = formatRupiah(hargaDasarTotal);
            resOpsi.textContent = formatRupiah(totalOpsi);
            resGrandTotal.textContent = formatRupiah(grandTotal);
        }

        inputPanjang.addEventListener('input', hitungTotal);
        inputLebar.addEventListener('input', hitungTotal);
        checkboxes.forEach(cb => {
            cb.addEventListener('change', hitungTotal);
        });
    </script>

    <?php include __DIR__ . '/footer.inc.php'; ?>

    <!-- Mobile Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav">
        <a href="home.php">
            <i class="fa-solid fa-house"></i>
            <span>Beranda</span>
        </a>
        <a href="keranjang.php">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>Keranjang</span>
        </a>
        <a href="paketku.php">
            <i class="fa-solid fa-receipt"></i>
            <span>Pesanan</span>
        </a>
        <a href="chat.php">
            <i class="fa-solid fa-comments"></i>
            <span>Chat</span>
        </a>
        <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Keluar</span>
        </a>
    </nav>
</body>
</html>
