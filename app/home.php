<?php
session_start();
require 'koneksi.php'; // === Panggil file koneksi database ===

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

// 🔽🔽🔽 TANGKAP KEYWORD PENCARIAN 🔽🔽🔽
$search_keyword = "";
if (isset($_GET['cari'])) {
    $search_keyword = db_escape($koneksi, $_GET['cari']);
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

        /* KOLEKSI */
        .bg-white-bottom { 
            background-color: #ffffff; 
            padding: 65px 0 80px 0; 
            border-top: 1px solid #edf2ed;
        }
        .collection-section { 
            margin-bottom: 30px; 
        }
        .collection-header {
            text-align: center;
            max-width: 600px;
            margin: 0 auto 40px auto;
        }
        .collection-title { 
            font-size: 2.1rem; 
            font-weight: 800; 
            color: #1a2318; 
            margin-bottom: 10px;
        }
        .collection-subtitle {
            color: #667769;
            font-size: 1rem;
        }
        
        .collection-item { 
            display: grid; 
            grid-template-columns: 1fr 1fr 1.2fr; 
            gap: 22px; 
            margin-bottom: 24px; 
            text-decoration: none; 
            color: inherit; 
            border-radius: 18px; 
            padding: 14px;
            background: #ffffff;
            border: 1px solid #edf1ed;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04);
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .collection-item:hover { 
            transform: translateY(-6px); 
            box-shadow: 0 20px 35px -5px rgba(45, 64, 30, 0.12); 
            border-color: #c9dbcd;
        }

        .col-box { 
            background-color: #f7faf7; 
            border-radius: 14px; 
            padding: 24px 28px; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            height: 220px; 
            overflow: hidden; 
            border: 1px solid #eef3ee;
        }
        .col-box h3 { 
            font-size: 1.35rem; 
            font-weight: 800; 
            margin-bottom: 10px; 
            color: #1a2217; 
            letter-spacing: -0.3px; 
            white-space: nowrap; 
            overflow: hidden; 
            text-overflow: ellipsis; 
        }
        .col-box p.price { 
            color: var(--primary); 
            font-weight: 800; 
            font-size: 1.25rem; 
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .col-box p.desc { 
            font-size: 0.92rem; 
            color: #526155; 
            line-height: 1.65; 
            display: -webkit-box; 
            -webkit-line-clamp: 4; 
            -webkit-box-orient: vertical; 
            overflow: hidden; 
        }
        .col-box p.desc strong { 
            font-size: 0.85rem; 
            color: var(--primary); 
            text-transform: uppercase; 
            letter-spacing: 1.2px; 
            display: inline-block; 
            margin-bottom: 8px; 
        }

        .col-image { 
            padding: 0; 
            overflow: hidden;
            background: #ffffff;
        }
        .col-image img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            border-radius: 14px;
            transition: transform 0.5s ease;
        }
        .collection-item:hover .col-image img {
            transform: scale(1.05);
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
            box-shadow: 0 10px 25px rgba(45, 64, 30, 0.35); 
            z-index: 999; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
            transition: all 0.3s ease; 
        }
        .btn-paketku-fixed:hover { 
            background: #1c2a12; 
            transform: translateY(-4px) scale(1.02); 
            box-shadow: 0 15px 30px rgba(45, 64, 30, 0.45);
        }

        @media (max-width: 992px) {
            .navbar { flex-direction: column; gap: 16px; padding: 15px 0; }
            .search-bar { width: 100%; max-width: 100%; margin: 0; }
            .hero { flex-direction: column; text-align: center; padding: 30px 0; }
            .hero-badge { margin: 0 auto 16px auto; }
            .hero-text { margin-bottom: 30px; }
            .hero-text h1 { font-size: 2.3rem; }
            .hero-visuals { width: 100%; height: 260px; }
            .img-hero-kursi { right: 50%; transform: translateX(50%) scaleX(-1); width: 300px; bottom: 0; }
            .img-hero-pohon { right: 50%; transform: translateX(150px); width: 140px; bottom: 0; }
            .hero-visuals:hover .img-hero-kursi { transform: translateX(50%) scaleX(-1) translateY(-4px); }
            .featured-grid { grid-template-columns: 1fr; grid-template-rows: 240px 180px 180px; }
            .box-left { grid-row: span 1; }
            .collection-item { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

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
                    <i class="fa-solid fa-gem"></i> Sentuhan Kayu Alami Berkualitas
                </div>
                <h1>Hadirkan Kenyamanan &<br><span>Elegan di Rumah Anda</span></h1>
                <p>Koleksi furnitur kayu pilihan dengan desain modern, presisi artisan, dan pilihan opsi finishing khusus yang mempercantik interior ruangan Anda.</p>
                <a href="#koleksi" class="tf-btn-modern">
                    <span>Lihat Semua Koleksi</span>
                    <i class="fa-solid fa-arrow-down"></i>
                </a>
            </div>
            <div class="hero-visuals animate-scale-in">
                <img src="images/kursi.png" alt="Kursi Modern" class="img-hero-kursi">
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
                <div class="box box-left">
                    <img src="images/furniturkiri.png" alt="Koleksi Pilihan">
                </div>
                <div class="box">
                    <img src="images/kananatas.png" alt="Furniture Minimalis">
                </div>
                <div class="box">
                    <img src="images/kananbawah.png" alt="Dekorasi Estetik">
                </div>
            </section>
            <?php } ?>

            <section class="collection-section">
                <?php if($search_keyword == "") { ?>
                    <div class="collection-header">
                        <h2 class="collection-title">Koleksi Eksklusif</h2>
                        <p class="collection-subtitle">Pilih produk furnitur yang siap kami sesuaikan dengan ukuran dan kebutuhan ruang Anda</p>
                    </div>
                <?php } ?>
                
                <?php
                if ($search_keyword != "") {
                    $query_produk = db_query($koneksi, "SELECT * FROM produk WHERE (COALESCE(status_produk, 'aktif') = 'aktif') AND (nama_produk ILIKE '%$search_keyword%' OR deskripsi_singkat ILIKE '%$search_keyword%') ORDER BY id_produk DESC");
                } else {
                    $query_produk = db_query($koneksi, "SELECT * FROM produk WHERE COALESCE(status_produk, 'aktif') = 'aktif' ORDER BY id_produk DESC");
                }
                
                if (db_num_rows($query_produk) > 0) {
                    while($row = db_fetch_assoc($query_produk)) {
                ?>
                
                <a href="detail.php?id=<?= $row['id_produk']; ?>" class="collection-item">
                    <div class="col-box">
                        <h3><?= htmlspecialchars($row['nama_produk']); ?></h3>
                        <p class="price">
                            <span><?= htmlspecialchars($row['harga_display']); ?></span>
                        </p>
                    </div>
                    <div class="col-box col-image">
                        <img src="images/<?= htmlspecialchars($row['gambar_utama']); ?>" alt="<?= htmlspecialchars($row['nama_produk']); ?>">
                    </div>
                    <div class="col-box">
                        <p class="desc">
                            <strong>Deskripsi Produk</strong><br><br>
                            <?= nl2br(htmlspecialchars($row['deskripsi_singkat'])); ?>
                        </p>
                    </div>
                </a>
                
                <?php 
                    } 
                } else {
                    echo "<div style='text-align: center; padding: 60px 20px; color: #666;'>
                            <i class='fa-solid fa-couch' style='font-size: 3.5rem; color: #ccd5ce; margin-bottom: 18px;'></i>
                            <h3 style='font-size: 1.3rem; color: #374151;'>Maaf, furnitur yang Anda cari belum ditemukan.</h3>
                            <p style='margin-top:10px;'><a href='home.php' class='tf-btn-modern' style='margin-top: 15px;'>Kembali ke Semua Koleksi</a></p>
                          </div>";
                }
                ?>

            </section>

        </div> 
    </div> 
    
    <a href="paketku.php" class="btn-paketku-fixed">
        <i class="fa-solid fa-clipboard-list"></i> Pesanan Saya
    </a>
</body>
</html>
