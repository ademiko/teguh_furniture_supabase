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
    $search_keyword = mysqli_real_escape_string($koneksi, $_GET['cari']);
}
// 🔼🔼🔼 BATAS KODE 🔼🔼🔼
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
            background-color: #e5e5e5; 
            border-bottom: 12px solid #ffffff; 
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

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .logo img {
            height: 65px; 
            object-fit: contain;
        }
        .logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1.1;
        }
        .logo-text .teguh { font-weight: 900; font-size: 1.3rem; color: #000; }
        .logo-text .furniture { font-weight: 700; font-size: 0.95rem; color: #4b5e2d; }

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

        /* 🔽 CSS TOMBOL SEARCH 🔽 */
        .search-bar button {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #888;
            cursor: pointer;
            font-size: 1.1rem;
        }
        .search-bar button:hover { color: #4b5e2d; }

        .nav-icons { display: flex; gap: 20px; align-items: center; }
        .nav-icons a { color: inherit; text-decoration: none; } 
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } 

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

        .hero-text { flex: 1; margin-top: -100px; }
        .hero-text h1 { font-size: 2.8rem; line-height: 1.2; color: #111; font-weight: 600; }
        .hero-text h1 span { color: #4b5e2d; } 

        .hero-visuals { position: relative; width: 500px; height: 300px; }
        .img-hero-kursi { position: absolute; bottom: -35px; right: 130px; width: 420px; z-index: 3; transform: scaleX(-1); }
        .img-hero-pohon { position: absolute; bottom: -35px; right: -10px; width: 210px; z-index: 2; } 

        /* ========================================= */
        /* GRID FOTO (3 KOTAK) */
        /* ========================================= */
        .featured-grid { display: grid; grid-template-columns: 1.2fr 1fr; grid-template-rows: 250px 250px; gap: 20px; margin-bottom: 50px; }
        .box { background-color: #d1d1d1; border-radius: 15px; overflow: hidden; position: relative; }
        .box img { width: 100%; height: 100%; object-fit: cover; }
        .box-left { grid-row: span 2; }

        /* ========================================= */
        /* KOLEKSI (BARIS 3 KOTAK) */
        /* ========================================= */
        .collection-section { margin-bottom: 60px; }
        .collection-title { text-align: center; font-size: 1.2rem; margin-bottom: 30px; font-weight: 700; color: #111; }
        
        .collection-item { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 20px; text-decoration: none; color: inherit; border-radius: 10px; transition: all 0.3s ease; }
        .collection-item:hover { transform: translateY(-8px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); cursor: pointer; }

        .col-box { background-color: #cfcfcf; border-radius: 10px; padding: 20px 25px; display: flex; flex-direction: column; justify-content: center; height: 220px; overflow: hidden; }
        .col-box h3 { font-size: 1.3rem; font-weight: 800; margin-bottom: 5px; color: #111; letter-spacing: 0.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .col-box p.price { color: #4b5e2d; font-weight: 800; font-size: 1.1rem; }
        .col-box p.desc { font-size: 0.9rem; color: #444; line-height: 1.6; display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden; }
        .col-box p.desc strong { font-size: 0.95rem; color: #111; text-transform: uppercase; letter-spacing: 1px; display: inline-block; margin-bottom: 8px; }

        .col-image { padding: 0; }
        .col-image img { width: 100%; height: 100%; object-fit: cover; }

        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 15px; }
            .hero { flex-direction: column; text-align: center; padding: 40px 0; }
            .hero-text { margin-top: 0; margin-bottom: 30px; } 
            .hero-visuals { width: 100%; height: 250px; margin-top: 30px; }
            .img-hero-kursi { right: 50%; transform: translateX(45%) scaleX(-1); width: 300px; }
            .img-hero-pohon { right: 50%; transform: translateX(150px); width: 140px; }
            .featured-grid { grid-template-columns: 1fr; grid-template-rows: 250px 200px 200px; }
            .box-left { grid-row: span 1; }
            .collection-item { grid-template-columns: 1fr; }
        }

        /* CSS TOMBOL PESANANKU MELAYANG */
        .btn-paketku-fixed { position: fixed; bottom: 30px; right: 30px; background-color: #4b5e2d; color: #ffffff; padding: 15px 25px; border-radius: 50px; font-size: 1.05rem; font-weight: 700; text-decoration: none; box-shadow: 0 5px 15px rgba(0,0,0,0.25); z-index: 999; display: flex; align-items: center; gap: 10px; transition: 0.3s; }
        .btn-paketku-fixed:hover { background-color: #8c653a; transform: translateY(-3px); }

        .bg-white-bottom { background-color: #ffffff; padding-top: 50px; padding-bottom: 50px; }
    </style>
</head>
<body>

    <div class="navbar-wrapper">
        <nav class="navbar">
            <div class="logo">
                <a href="home.php" style="text-decoration: none; display: flex; align-items: center; gap: 12px; color: inherit;">
                    <img src="images/logo.png" alt="Teguh Furniture">
                    <div class="logo-text">
                        <span class="teguh">TEGUH</span>
                        <span class="furniture">FURNITURE</span>
                    </div>
                </a>
            </div>
            
            <div class="search-bar">
                <form action="home.php" method="GET" style="display: flex; width: 100%; margin: 0; position: relative;">
                    <input type="text" name="cari" placeholder="cari furniture impianmu" value="<?= htmlspecialchars($search_keyword); ?>">
                    <button type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
                
            </div>
            <div class="nav-icons">
            <a href="keranjang.php"><i class="fa-solid fa-cart-shopping"></i></a>
            

            <a href="chat.php" style="color: inherit; text-decoration: none;">
            <i class="fa-solid fa-comment-dots"></i>
            </a>
                
                <div class="user-info">
                    <span class="user-name">Halo, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Logout</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="container">
        
        <?php if($search_keyword == "") { ?>
        <section class="hero">
            <div class="hero-text">
                <h1>Explore Our <span>Modern</span><br><span>Furniture Collection</span></h1>
            </div>
            <div class="hero-visuals">
                <img src="images/kursi.png" alt="Kursi Modern" class="img-hero-kursi">
                <img src="images/pohon.png" alt="Tanaman Hias" class="img-hero-pohon">
            </div>
        </section>
        <?php } else { ?>
            <div style="padding: 40px 0 10px 0;">
                <h3 style="color: #4b5e2d;">Hasil Pencarian untuk: "<?= htmlspecialchars($search_keyword); ?>"</h3>
            </div>
        <?php } ?>

    </div> 
    
    <div class="bg-white-bottom">
        <div class="container">

            <?php if($search_keyword == "") { ?>
            <section class="featured-grid">
                <div class="box box-left">
                    <img src="images/furniturkiri.png" alt="Furniture Kiri">
                </div>
                <div class="box">
                    <img src="images/kananatas.png" alt="Furniture Kanan Atas">
                </div>
                <div class="box">
                    <img src="images/kananbawah.png" alt="Furniture Kanan Bawah">
                </div>
            </section>
            <?php } ?>

            <section class="collection-section">
                <?php if($search_keyword == "") { ?>
                    <h2 class="collection-title">Our Collection</h2>
                <?php } ?>
                
                <?php
                // 🔽🔽🔽 FILTER QUERY BERDASARKAN KEYWORD 🔽🔽🔽
                if ($search_keyword != "") {
                    $query_produk = mysqli_query($koneksi, "SELECT * FROM produk WHERE nama_produk LIKE '%$search_keyword%' OR deskripsi_singkat LIKE '%$search_keyword%' ORDER BY id_produk DESC");
                } else {
                    $query_produk = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY id_produk DESC");
                }
                
                if (mysqli_num_rows($query_produk) > 0) {
                    while($row = mysqli_fetch_assoc($query_produk)) {
                ?>
                
                <a href="detail.php?id=<?= $row['id_produk']; ?>" class="collection-item">
                    <div class="col-box">
                        <h3><?= htmlspecialchars($row['nama_produk']); ?></h3>
                        <p class="price"><?= htmlspecialchars($row['harga_display']); ?></p>
                    </div>
                    <div class="col-box col-image">
                        <img src="images/<?= htmlspecialchars($row['gambar_utama']); ?>" alt="<?= htmlspecialchars($row['nama_produk']); ?>">
                    </div>
                    <div class="col-box">
                        <p class="desc">
                            <strong>Deskripsi</strong><br><br>
                            <?= nl2br(htmlspecialchars($row['deskripsi_singkat'])); ?>
                        </p>
                    </div>
                </a>
                
                <?php 
                    } 
                } else {
                    // Pesan jika produk yang dicari tidak ada (kutip tunggal dipakai biar nggak error lagi)
                    echo "<div style='text-align: center; padding: 50px 20px; color: #666;'>
                            <i class='fa-solid fa-face-frown' style='font-size: 4rem; color: #ccc; margin-bottom: 15px;'></i>
                            <h3>Maaf, produk tidak ditemukan.</h3>
                            <p style='margin-top:10px;'><a href='home.php' style='color:#4b5e2d; text-decoration:none; font-weight:bold;'>Kembali ke Koleksi</a></p>
                          </div>";
                }
                // 🔼🔼🔼 BATAS FILTER QUERY 🔼🔼🔼
                ?>

            </section>

        </div> 
    </div> 
    
    <a href="paketku.php" class="btn-paketku-fixed">
        <i class="fa-solid fa-clipboard-list"></i> Pesanan Saya
    </a>
</body>
</html>