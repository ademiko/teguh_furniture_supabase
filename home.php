<?php
session_start();
// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Home</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ========================================= */
        /* KODE DASAR & RESET */
        /* ========================================= */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #e5e5e5; color: #333; overflow-x: hidden; }
        
        .container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }

        /* ========================================= */
        /* NAVBAR UTAMA */
        /* ========================================= */
        .navbar-wrapper {
            background-color: #ffffff;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            max-width: 1150px;
            margin: 0 auto;
        }

        .logo img {
            height: 55px; /* Ukuran logo disesuaikan */
            object-fit: contain;
        }

        .search-bar {
            flex: 1;
            max-width: 500px;
            margin: 0 30px;
            position: relative;
        }

        .search-bar input {
            width: 100%;
            padding: 10px 40px 10px 20px;
            border-radius: 25px;
            border: 1px solid #ccc;
            outline: none;
            font-size: 1rem;
        }

        .search-bar i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #888;
        }

        .nav-icons { display: flex; gap: 20px; align-items: center; }
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } /* Hijau olive */

        .user-info { display: flex; align-items: center; gap: 15px; margin-left: 10px; border-left: 1px solid #ddd; padding-left: 20px; }
        .user-name { font-size: 0.9rem; font-weight: 600; color: #555; }
        .btn-logout { color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; }

        /* ========================================= */
        /* HERO SECTION (BANNER ATAS) */
        /* ========================================= */
        .hero {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 60px 0;
            position: relative;
        }

        .hero-text { flex: 1; }
        .hero-text h1 {
            font-size: 2.8rem; /* Teks diperkecil biar proporsional */
            line-height: 1.2;
            color: #111;
            font-weight: 600;
        }
        .hero-text h1 span { color: #4b5e2d; } /* Hijau olive */

        .hero-visuals {
            position: relative;
            width: 500px;
            height: 300px; /* Dikasih batas tinggi biar gak jadi raksasa */
        }

        .img-hero-kursi {
            position: absolute;
            bottom: -20px;
            right: 80px;
            width: 400px; /* Ukuran kursi disesuaikan */
            z-index: 3;
        }

        .img-hero-pohon {
            position: absolute;
            bottom: -20px;
            right: -20px;
            width: 180px; /* Ukuran pohon disesuaikan */
            z-index: 2;
        }

        /* ========================================= */
        /* GRID FOTO (3 KOTAK) */
        /* ========================================= */
        .featured-grid {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            grid-template-rows: 250px 250px;
            gap: 20px;
            margin-bottom: 50px;
        }

        .box {
            background-color: #d1d1d1;
            border-radius: 15px;
            overflow: hidden; /* Biar gambar gak keluar kotak */
            position: relative;
        }

        .box img { width: 100%; height: 100%; object-fit: cover; }
        .box-left { grid-row: span 2; }

        /* ========================================= */
        /* KOLEKSI (BARIS 3 KOTAK) */
        /* ========================================= */
        .collection-section { margin-bottom: 60px; }
        .collection-title { text-align: center; font-size: 1.2rem; margin-bottom: 30px; font-weight: 700; color: #111; }
        
        .collection-item {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .col-box {
            background-color: #cfcfcf; /* Warna abu-abu kotak */
            border-radius: 10px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 180px;
            overflow: hidden;
        }

        .col-box h3 { font-size: 1.1rem; margin-bottom: 5px; color: #111; }
        .col-box p.price { color: #4b5e2d; font-weight: bold; font-size: 0.95rem; }
        .col-box p.desc { font-size: 0.85rem; color: #444; line-height: 1.5; }

        .col-image { padding: 0; }
        .col-image img { width: 100%; height: 100%; object-fit: cover; }

        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 15px; }
            .hero { flex-direction: column; text-align: center; padding: 40px 0; }
            .hero-visuals { width: 100%; height: 250px; margin-top: 30px; }
            .img-hero-kursi { right: 50%; transform: translateX(45%); width: 300px; }
            .img-hero-pohon { right: 50%; transform: translateX(150px); width: 140px; }
            .featured-grid { grid-template-columns: 1fr; grid-template-rows: 250px 200px 200px; }
            .box-left { grid-row: span 1; }
            .collection-item { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- NAVBAR -->
    <div class="navbar-wrapper">
        <nav class="navbar">
            <div class="logo">
                <!-- SILAKAN GANTI src DENGAN NAMA FILE LOGO LO -->
                <img src="images/logo.png" alt="Teguh Furniture">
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
            </div>
        </nav>
    </div>

    <div class="container">
        
        <!-- HERO SECTION -->
        <section class="hero">
            <div class="hero-text">
                <h1>Explore Our <span>Modern</span><br><span>Furniture Collection</span></h1>
            </div>
            <div class="hero-visuals">
                <!-- SILAKAN GANTI src DENGAN NAMA FILE KURSI DAN POHON LO -->
                <img src="images/kursi.png" alt="Kursi Modern" class="img-hero-kursi">
                <img src="images/pohon.png" alt="Tanaman Hias" class="img-hero-pohon">
            </div>
        </section>

        <!-- GRID SECTION (3 GAMBAR BAWAH HERO) -->
        <section class="featured-grid">
            <div class="box box-left">
                <!-- SILAKAN GANTI src DENGAN NAMA GAMBAR KIRI YANG BESAR -->
                <img src="images/furniturkiri.png" alt="Furniture Kiri">
            </div>
            <div class="box">
                <!-- SILAKAN GANTI src DENGAN NAMA GAMBAR KANAN ATAS -->
                <img src="images/kananatas.png" alt="Furniture Kanan Atas">
            </div>
            <div class="box">
                <!-- SILAKAN GANTI src DENGAN NAMA GAMBAR KANAN BAWAH -->
                <img src="images/kananbawah.png" alt="Furniture Kanan Bawah">
            </div>
        </section>

        <!-- COLLECTION SECTION -->
        <section class="collection-section">
            <h2 class="collection-title">Our Collection</h2>
            
            <!-- BARIS 1 -->
            <div class="collection-item">
                <div class="col-box">
                    <h3>Kitchen Set</h3>
                    <p class="price">1,1 - 1,7 jt</p>
                </div>
                <div class="col-box col-image">
                    <!-- SILAKAN GANTI src DENGAN NAMA GAMBAR DAPUR -->
                    <img src="images/dapur.png" alt="Kitchen Set 1">
                </div>
                <div class="col-box">
                    <p class="desc"><strong>Deskripsi</strong><br><br>L-Shape / T-Shape<br>Bahan kayu jati asli</p>
                </div>
            </div>

            

        </section>

    </div>

</body>
</html>