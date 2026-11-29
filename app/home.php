<?php
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
session_start();
require 'koneksi.php'; // === Panggil file koneksi database ===

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}
$is_admin_preview = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

// 🔽🔽🔽 TANGKAP KEYWORD PENCARIAN & FILTER TAB 🔽🔽🔽
$search_keyword = "";
if (isset($_GET['cari'])) {
    $search_keyword = db_escape($koneksi, $_GET['cari']);
}

$tab = isset($_GET['tab']) ? trim($_GET['tab']) : 'all';
$valid_tabs = ['all', 'latest', 'bestseller', 'featured'];
if (!in_array($tab, $valid_tabs)) {
    $tab = 'all';
}

// 🔽 AMBIL PENGATURAN HERO & BANNER DARI DATABASE 🔽
$hero_data = [
    'badge_text' => 'Sentuhan Kayu Alami Berkualitas',
    'judul_baris1' => 'Hadirkan Kenyamanan &',
    'judul_baris2' => 'Elegan di Rumah Anda',
    'deskripsi' => 'Koleksi furnitur kayu pilihan dengan desain modern, presisi artisan, dan pilihan opsi finishing khusus yang mempercantik interior ruangan Anda.',
    'gambar_utama' => 'images/kursi.png'
];
$res_hero = db_query($koneksi, "SELECT * FROM pengaturan_hero WHERE id = 1 LIMIT 1");
if ($res_hero && db_num_rows($res_hero) > 0) {
    $row_hero = db_fetch_assoc($res_hero);
    if (!empty($row_hero)) {
        $hero_data = array_merge($hero_data, $row_hero);
    }
}

$banner_list = [
    'kiri' => ['gambar' => 'images/furniturkiri.png', 'judul' => 'Koleksi Pilihan', 'link_url' => '#koleksi'],
    'kanan_atas' => ['gambar' => 'images/kananatas.png', 'judul' => 'Furniture Minimalis', 'link_url' => '#koleksi'],
    'kanan_bawah' => ['gambar' => 'images/kananbawah.png', 'judul' => 'Dekorasi Estetik', 'link_url' => '#koleksi']
];
$res_b = db_query($koneksi, "SELECT posisi, judul, subjudul, gambar, link_url FROM pengaturan_banner");
if ($res_b) {
    while ($rb = db_fetch_assoc($res_b)) {
        $pos = trim($rb['posisi']);
        $banner_list[$pos] = $rb;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Koleksi Eksklusif & Modern</title>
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

        /* NAVBAR UTAMA DENGAN GLASSMORPHISM */
        .navbar-wrapper {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 24px;
            max-width: 1180px;
            margin: 0 auto;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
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
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.06));
        }
        .logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }
        .logo-text .teguh { 
            font-weight: 800; 
            font-size: 1.25rem; 
            letter-spacing: 0.5px;
            color: #1a2217; 
        }
        .logo-text .furniture { 
            font-weight: 700; 
            font-size: 0.82rem; 
            color: var(--primary); 
            letter-spacing: 1.5px;
        }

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
            transition: all 0.3s ease;
        }

        .search-bar input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(45, 64, 30, 0.1);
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
            transition: all 0.25s ease;
        }
        .search-bar button:hover { 
            background: var(--primary); 
            color: #ffffff;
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
        .nav-icons a.icon-btn i { 
            color: var(--primary); 
            font-size: 1.15rem; 
        }
        .nav-icons a.icon-btn:hover {
            background: var(--primary);
            transform: translateY(-2px);
        }
        .nav-icons a.icon-btn:hover i {
            color: #ffffff;
        }

        .user-info { 
            display: flex; 
            align-items: center; 
            gap: 14px; 
            margin-left: 8px; 
            border-left: 1.5px solid #e2eae3; 
            padding-left: 18px; 
        }
        .user-name { 
            font-size: 0.92rem; 
            font-weight: 600; 
            color: #3f4d43; 
        }
        .btn-logout { 
            color: #dc2626; 
            text-decoration: none; 
            font-size: 0.88rem; 
            font-weight: 700; 
            background: #fee2e2;
            padding: 6px 14px;
            border-radius: 99px;
            transition: all 0.2s ease;
        }
        .btn-logout:hover {
            background: #dc2626;
            color: #ffffff;
        }

        /* HERO SECTION */
        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 60px 0 40px 0;
            position: relative;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e6efe3;
            color: var(--primary);
            padding: 6px 14px;
            border-radius: 99px;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .hero-text { 
            flex: 1.1; 
            max-width: 580px; 
        }
        .hero-text h1 { 
            font-size: 3.1rem; 
            line-height: 1.2; 
            color: #162014; 
            font-weight: 800; 
            letter-spacing: -0.5px;
            margin-bottom: 18px;
        }
        .hero-text h1 span { 
            color: var(--primary); 
            background: linear-gradient(120deg, #2d401e, #4f6e33);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        } 
        .hero-text p {
            font-size: 1.1rem;
            color: #556658;
            line-height: 1.6;
            margin-bottom: 26px;
        }

        .hero-visuals { 
            position: relative; 
            width: 480px; 
            height: 320px; 
        }
        .img-hero-kursi { 
            position: absolute; 
            bottom: -20px; 
            right: 90px; 
            width: 390px; 
            z-index: 3; 
            transform: scaleX(-1); 
            filter: drop-shadow(0 20px 25px rgba(0,0,0,0.12));
            transition: transform 0.4s ease;
        }
        .img-hero-pohon { 
            position: absolute; 
            bottom: -20px; 
            right: -20px; 
            width: 200px; 
            z-index: 2; 
            filter: drop-shadow(0 15px 15px rgba(0,0,0,0.08));
        }
        .hero-visuals:hover .img-hero-kursi {
            transform: scaleX(-1) translateY(-6px);
        }

        /* GRID FOTO SHOWCASE */
        .featured-grid { 
            display: grid; 
            grid-template-columns: 1.25fr 1fr; 
            grid-template-rows: 230px 230px; 
            gap: 20px; 
            margin-bottom: 60px; 
        }
        .box { 
            background-color: #ffffff; 
            border-radius: 18px; 
            overflow: hidden; 
            position: relative; 
            box-shadow: var(--shadow-sm);
            border: 1px solid rgba(0,0,0,0.04);
            transition: transform 0.35s ease, box-shadow 0.35s ease;
        }
        .box:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        .box img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            transition: transform 0.5s ease;
        }
        .box:hover img {
            transform: scale(1.04);
        }
        .box-left { 
            grid-row: span 2; 
        }

        /* COLLECTION SECTION & PRODUCT CARDS (VIDEO INSPIRATION) */
        .bg-white-bottom { 
            background-color: #ffffff; 
            padding: 50px 0 80px 0; 
            border-top: 1px solid #edf2ed;
        }
        .collection-section { 
            margin-bottom: 40px; 
        }
        .collection-header {
            text-align: center;
            max-width: 650px;
            margin: 0 auto 35px auto;
        }
        .section-tag {
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 8px;
            display: inline-block;
        }
        .collection-title { 
            font-size: 2.2rem; 
            font-weight: 800; 
            color: #141a15; 
            margin: 0 0 10px 0;
            letter-spacing: -0.5px;
        }
        .collection-subtitle {
            color: #667769;
            font-size: 0.98rem;
            margin: 0;
        }

        /* Filter Pills / Tabs */
        .catalog-tabs {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin: 25px auto 35px auto;
            flex-wrap: wrap;
        }
        .catalog-tab {
            padding: 10px 22px;
            border-radius: 99px;
            background: #f1f4f1;
            color: #4b5a4e;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.25s ease;
        }
        .catalog-tab:hover, .catalog-tab.active {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 6px 16px rgba(30, 58, 36, 0.2);
        }

        /* Video Showcase Layout: Modern E-Commerce Grid of Cards */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 24px;
        }

        .prod-card {
            background: #ffffff;
            border: 1px solid #edf1ed;
            border-radius: 20px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            position: relative;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .prod-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 18px 32px -6px rgba(30, 58, 36, 0.12);
            border-color: #c9dbcd;
        }

        .prod-badge-discount {
            position: absolute;
            top: 14px;
            left: 14px;
            background: #15803d;
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 99px;
            z-index: 5;
            letter-spacing: 0.5px;
        }

        .prod-img-wrap {
            width: 100%;
            height: 240px;
            background: #f8faf8;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .prod-img-wrap img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            transition: transform 0.45s ease;
        }
        .prod-card:hover .prod-img-wrap img {
            transform: scale(1.08);
        }

        .prod-info {
            padding: 18px 18px 20px 18px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .prod-name {
            font-size: 1.05rem;
            font-weight: 700;
            color: #141a15;
            margin: 0 0 8px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .prod-rating {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.82rem;
            color: #667769;
            margin-bottom: 12px;
        }
        .prod-rating i {
            color: #f59e0b;
            font-size: 0.88rem;
        }
        .prod-rating span.rating-val {
            font-weight: 700;
            color: #141a15;
        }
        .prod-price-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: auto;
            padding-top: 10px;
            border-top: 1px solid #f1f4f1;
        }
        .prod-price {
            display: flex;
            flex-direction: column;
        }
        .prod-price .price-now {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--primary);
        }
        .prod-btn-view {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #f0f5f1;
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            transition: all 0.25s ease;
        }
        .prod-card:hover .prod-btn-view {
            background: var(--primary);
            color: #ffffff;
            transform: scale(1.08);
        }

        /* TOMBOL FLOATING */
        .btn-paketku-fixed { 
            position: fixed; 
            bottom: 30px; 
            right: 30px; 
            background: var(--primary); 
            color: #ffffff !important; 
            padding: 14px 26px; 
            border-radius: 50px; 
            font-size: 1rem; 
            font-weight: 700; 
            text-decoration: none; 
            box-shadow: 0 10px 25px rgba(30, 58, 36, 0.35); 
            z-index: 999; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
            transition: all 0.3s ease; 
        }
        .btn-paketku-fixed:hover { 
            background: #122416; 
            transform: translateY(-4px) scale(1.02); 
            box-shadow: 0 15px 30px rgba(30, 58, 36, 0.45);
        }

        /* RESPONSIVE DESIGN - MOBILE FIRST UX */
        @media (max-width: 1200px) {
            .products-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 20px;
            }
        }

        @media (max-width: 992px) {
            .navbar { 
                flex-direction: column; 
                gap: 14px; 
                padding: 14px 16px; 
            }
            .search-bar { 
                width: 100%; 
                max-width: 100%; 
                margin: 0; 
            }
            .hero { 
                flex-direction: column; 
                text-align: center; 
                padding: 30px 0; 
            }
            .hero-badge { margin: 0 auto 16px auto; }
            .hero-text { margin-bottom: 25px; }
            .hero-text h1 { font-size: 2.2rem; }
            .hero-visuals { width: 100%; height: 260px; }
            .img-hero-kursi { right: 50%; transform: translateX(50%) scaleX(-1); width: 280px; bottom: 0; }
            .img-hero-pohon { right: 50%; transform: translateX(130px); width: 130px; bottom: 0; }
            .featured-grid { grid-template-columns: 1fr; grid-template-rows: 220px 160px 160px; gap: 14px; }
            .box-left { grid-row: span 1; }
            
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 16px;
            }
        }

        @media (max-width: 640px) {
            .container {
                padding: 0 16px;
            }
            .navbar-wrapper {
                padding: 0;
            }
            .navbar {
                padding: 12px 14px;
            }
            .logo img {
                height: 42px;
            }
            .logo-text .teguh {
                font-size: 1.1rem;
            }
            .logo-text .furniture {
                font-size: 0.75rem;
            }
            .user-info {
                display: none; /* Disembunyikan di navbar atas pada mobile, user bisa akses via navigasi bawah */
            }
            .nav-icons {
                gap: 10px;
            }
            .nav-icons a.icon-btn {
                width: 38px;
                height: 38px;
            }
            .search-bar input {
                padding: 10px 42px 10px 16px;
                font-size: 0.88rem;
            }
            
            .hero {
                padding: 24px 0 20px 0;
            }
            .hero-text h1 {
                font-size: 1.75rem;
                line-height: 1.25;
            }
            .hero-text p {
                font-size: 0.92rem;
                margin-bottom: 20px;
            }
            .hero-visuals {
                height: 210px;
            }
            .img-hero-kursi {
                width: 220px;
            }
            .img-hero-pohon {
                width: 105px;
                transform: translateX(100px);
            }
            
            .featured-grid {
                grid-template-rows: 180px 130px 130px;
                margin-bottom: 35px;
                gap: 10px;
            }
            
            .bg-white-bottom {
                padding: 35px 0 60px 0;
            }
            .collection-header {
                margin-bottom: 20px;
            }
            .collection-title {
                font-size: 1.55rem;
            }
            .collection-subtitle {
                font-size: 0.85rem;
            }
            
            .catalog-tabs {
                gap: 8px;
                margin: 18px 0 24px 0;
                overflow-x: auto;
                justify-content: flex-start;
                padding-bottom: 6px;
                -webkit-overflow-scrolling: touch;
            }
            .catalog-tab {
                padding: 7px 16px;
                font-size: 0.82rem;
                white-space: nowrap;
            }

            /* 2 Kolom kompak di Mobile mirip aplikasi belanja modern */
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .prod-card {
                border-radius: 16px;
            }
            .prod-badge-discount {
                top: 8px;
                left: 8px;
                font-size: 0.65rem;
                padding: 3px 7px;
            }
            .prod-img-wrap {
                height: 150px;
                padding: 10px;
            }
            .prod-info {
                padding: 12px 10px 14px 10px;
            }
            .prod-name {
                font-size: 0.9rem;
                margin-bottom: 4px;
            }
            .prod-rating {
                font-size: 0.75rem;
                margin-bottom: 8px;
                gap: 3px;
            }
            .prod-price-row {
                padding-top: 6px;
            }
            .prod-price .price-now {
                font-size: 0.92rem;
            }
            .prod-btn-view {
                width: 30px;
                height: 30px;
                font-size: 0.8rem;
            }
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
            <span style="color: #e5e7eb;">Anda sedang melihat tampilan toko sebagai <strong>Pembeli/User</strong>.</span>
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
                    <input type="text" name="cari" placeholder="Cari furniture impian Anda di sini..." value="<?= htmlspecialchars($search_keyword); ?>">
                    <button type="submit" title="Cari">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>

            <div class="nav-icons">
                <a href="keranjang.php" class="icon-btn" title="Keranjang Belanja">
                    <i class="fa-solid fa-cart-shopping"></i>
                </a>
                
                <a href="chat.php" class="icon-btn" title="Konsultasi & Chat">
                    <i class="fa-solid fa-comment-dots"></i>
                </a>
                
                <div class="user-info">
                    <span class="user-name">Hai, <?= htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Keluar</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="container">
        <?php if($search_keyword == "") { ?>
        <section class="hero animate-enter">
            <div class="hero-text">
                <div class="hero-badge">
                    <i class="fa-solid fa-gem"></i> <?= htmlspecialchars($hero_data['badge_text']); ?>
                </div>
                <h1><?= htmlspecialchars($hero_data['judul_baris1']); ?><br><span><?= htmlspecialchars($hero_data['judul_baris2']); ?></span></h1>
                <p><?= htmlspecialchars($hero_data['deskripsi']); ?></p>
                <a href="#koleksi" class="tf-btn-modern">
                    <span>Lihat Semua Koleksi</span>
                    <i class="fa-solid fa-arrow-down"></i>
                </a>
            </div>
            <div class="hero-visuals animate-scale-in">
                <img src="<?= htmlspecialchars(get_image_url($hero_data['gambar_utama'])); ?>" alt="Hero Furnitur" class="img-hero-kursi">
                <img src="images/pohon.png" alt="Tanaman Hias" class="img-hero-pohon">
            </div>
        </section>
        <?php } else { ?>
            <div style="padding: 35px 0 15px 0;">
                <h3 style="color: var(--primary); font-size: 1.4rem;">
                    <i class="fa-solid fa-magnifying-glass"></i> Hasil Pencarian untuk: "<?= htmlspecialchars($search_keyword); ?>"
                </h3>
            </div>
        <?php } ?>
    </div> 
    
    <div class="bg-white-bottom" id="koleksi">
        <div class="container">

            <?php if($search_keyword == "") { ?>
            <section class="featured-grid">
                <?php 
                    $link_kiri = !empty($banner_list['kiri']['link_url']) ? $banner_list['kiri']['link_url'] : '#koleksi';
                    $link_kanan_atas = !empty($banner_list['kanan_atas']['link_url']) ? $banner_list['kanan_atas']['link_url'] : '#koleksi';
                    $link_kanan_bawah = !empty($banner_list['kanan_bawah']['link_url']) ? $banner_list['kanan_bawah']['link_url'] : '#koleksi';
                ?>
                <div class="box box-left">
                    <a href="<?= htmlspecialchars($link_kiri); ?>" style="display:block; width:100%; height:100%;">
                        <img src="<?= htmlspecialchars(get_image_url($banner_list['kiri']['gambar'])); ?>" alt="<?= htmlspecialchars($banner_list['kiri']['judul']); ?>">
                    </a>
                </div>
                <div class="box">
                    <a href="<?= htmlspecialchars($link_kanan_atas); ?>" style="display:block; width:100%; height:100%;">
                        <img src="<?= htmlspecialchars(get_image_url($banner_list['kanan_atas']['gambar'])); ?>" alt="<?= htmlspecialchars($banner_list['kanan_atas']['judul']); ?>">
                    </a>
                </div>
                <div class="box">
                    <a href="<?= htmlspecialchars($link_kanan_bawah); ?>" style="display:block; width:100%; height:100%;">
                        <img src="<?= htmlspecialchars(get_image_url($banner_list['kanan_bawah']['gambar'])); ?>" alt="<?= htmlspecialchars($banner_list['kanan_bawah']['judul']); ?>">
                    </a>
                </div>
            </section>
            <?php } ?>

            <section class="collection-section">
                <?php if($search_keyword == "") { ?>
                    <div class="collection-header">
                        <span class="section-tag">Our Products</span>
                        <h2 class="collection-title">Our Products Collections</h2>
                        <p class="collection-subtitle">Pilihan furnitur terbaik dengan kualitas artisan dan garansi kepuasan</p>
                        
                        <div class="catalog-tabs">
                            <a href="home.php?tab=all#koleksi" class="catalog-tab <?= $tab === 'all' ? 'active' : ''; ?>">All Products</a>
                            <a href="home.php?tab=latest#koleksi" class="catalog-tab <?= $tab === 'latest' ? 'active' : ''; ?>">Latest Products</a>
                            <a href="home.php?tab=bestseller#koleksi" class="catalog-tab <?= $tab === 'bestseller' ? 'active' : ''; ?>">Best Sellers</a>
                            <a href="home.php?tab=featured#koleksi" class="catalog-tab <?= $tab === 'featured' ? 'active' : ''; ?>">Featured Products</a>
                        </div>
                    </div>
                <?php } ?>
                
                <div class="products-grid">
                    <?php
                    if ($search_keyword != "") {
                        $query_produk = db_query($koneksi, "SELECT * FROM produk WHERE (COALESCE(status_produk, 'aktif') = 'aktif') AND (nama_produk ILIKE '%$search_keyword%' OR deskripsi_singkat ILIKE '%$search_keyword%') ORDER BY id_produk DESC");
                    } else {
                        if ($tab === 'latest') {
                            $query_produk = db_query($koneksi, "SELECT * FROM produk WHERE COALESCE(status_produk, 'aktif') = 'aktif' ORDER BY id_produk DESC");
                        } elseif ($tab === 'bestseller') {
                            $query_produk = db_query($koneksi, "SELECT p.*, COUNT(ps.id_pesanan) as total_terjual FROM produk p LEFT JOIN pesanan ps ON p.id_produk = ps.id_produk WHERE COALESCE(p.status_produk, 'aktif') = 'aktif' GROUP BY p.id_produk ORDER BY total_terjual DESC, p.id_produk DESC");
                        } elseif ($tab === 'featured') {
                            $query_produk = db_query($koneksi, "SELECT * FROM produk WHERE COALESCE(status_produk, 'aktif') = 'aktif' ORDER BY rating DESC, id_produk DESC");
                        } else {
                            $query_produk = db_query($koneksi, "SELECT * FROM produk WHERE COALESCE(status_produk, 'aktif') = 'aktif' ORDER BY id_produk DESC");
                        }
                    }
                    
                    if (db_num_rows($query_produk) > 0) {
                        while($row = db_fetch_assoc($query_produk)) {
                            $price_text = !empty($row['harga_display']) ? $row['harga_display'] : 'Rp ' . number_format($row['harga_dasar'], 0, ',', '.');
                            $rating = floatval($row['rating'] ?? 0);
                            if ($rating == 0) $rating = 4.8; // Default rating estetik seperti di video
                    ?>
                    
                    <a href="detail.php?id=<?= $row['id_produk']; ?>" class="prod-card">
                        
                        <div class="prod-img-wrap">
                            <img src="<?= htmlspecialchars(get_image_url($row['gambar_utama'])); ?>" alt="<?= htmlspecialchars($row['nama_produk']); ?>" loading="lazy">
                        </div>
                        
                        <div class="prod-info">
                            <h3 class="prod-name"><?= htmlspecialchars($row['nama_produk']); ?></h3>
                            
                            <div class="prod-rating">
                                <i class="fa-solid fa-star"></i>
                                <span class="rating-val"><?= number_format($rating, 1); ?></span>
                                <span>(<?= htmlspecialchars($row['jumlah_review'] ?: '12'); ?>)</span>
                            </div>
                            
                            <div class="prod-price-row">
                                <div class="prod-price">
                                    <span class="price-now"><?= htmlspecialchars($price_text); ?></span>
                                </div>
                                <div class="prod-btn-view" title="Lihat Detail">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                    
                    <?php 
                        } 
                    } else {
                        echo "<div style='grid-column: 1 / -1; text-align: center; padding: 60px 20px; color: #666;'>
                                <i class='fa-solid fa-couch' style='font-size: 3.5rem; color: #ccd5ce; margin-bottom: 18px;'></i>
                                <h3 style='font-size: 1.3rem; color: #374151;'>Maaf, furnitur yang Anda cari belum ditemukan.</h3>
                                <p style='margin-top:10px;'><a href='home.php' class='tf-btn-modern' style='margin-top: 15px;'>Kembali ke Semua Koleksi</a></p>
                              </div>";
                    }
                    ?>
                </div>

            </section>

        </div> 
    </div> 
    
    <?php include __DIR__ . '/footer.inc.php'; ?>

    <a href="paketku.php" class="btn-paketku-fixed">
        <i class="fa-solid fa-clipboard-list"></i> Pesanan Saya
    </a>

    <!-- Mobile Bottom Navigation Bar (Modern Mobile App Experience) -->
    <nav class="mobile-bottom-nav">
        <a href="home.php" class="active">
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
