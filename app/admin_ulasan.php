<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// === PROSES SIMPAN BALASAN ===
if (isset($_POST['kirim_balasan'])) {
    $id_ulasan = $_POST['id_ulasan'];
    $balasan = db_escape($koneksi, $_POST['balasan_admin']);
    
    db_query($koneksi, "UPDATE ulasan_produk SET balasan_admin = '$balasan' WHERE id_ulasan = '$id_ulasan'");
    echo "<script>alert('Balasan berhasil disimpan!'); window.location='admin_ulasan.php';</script>";
}

// === AMBIL SEMUA DATA ULASAN ===
$query_ulasan = db_query($koneksi, "SELECT u.*, p.nama_produk, us.username 
                                        FROM ulasan_produk u 
                                        JOIN produk p ON u.id_produk = p.id_produk 
                                        JOIN users us ON u.id_user = us.id 
                                        ORDER BY u.id_ulasan DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Ulasan - Admin Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; }
        
        /* HEADER & NAVBAR (Identik dengan Admin) */
        .admin-header { background: #fff; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .logo-section { display: flex; align-items: center; gap: 15px; }
        .logo-section img { height: 50px; }
        .logo-text h2 { font-size: 1.2rem; color: #4b5e2d; margin-bottom: 2px; }
        .logo-text p { font-size: 0.8rem; color: #777; }
        .btn-logout { color: #e74c3c; font-size: 1.5rem; text-decoration: none; transition: 0.3s; }
        .btn-logout:hover { color: #c0392b; }
        
        .nav-tabs { display: flex; justify-content: center; gap: 10px; margin: 20px 0; }
        .nav-tab { background: #e5e5e5; color: #333; padding: 12px 25px; border-radius: 8px; text-decoration: none; font-weight: bold; display: flex; align-items: center; gap: 8px; transition: 0.3s; }
        .nav-tab:hover { background: #d1d1d1; }
        .nav-tab.active { background: #4b5e2d; color: #fff; }

        /* KONTEN ULASAN */
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .page-title { font-size: 1.5rem; color: #111; margin-bottom: 20px; font-weight: 800; }
        
        .review-card { background: #fff; border-radius: 10px; padding: 20px; margin-bottom: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-left: 5px solid #f1c40f; }
        .review-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px dashed #eee; }
        .user-info { display: flex; align-items: center; gap: 10px; }
        .user-info i { font-size: 35px; color: #ccc; }
        .user-name { font-weight: 700; color: #333; }
        .product-badge { background: #e8f5e9; color: #27ae60; padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .rating { color: #f1c40f; margin: 5px 0; font-size: 0.9rem; }
        .review-text { font-size: 1rem; color: #444; line-height: 1.6; margin-bottom: 15px; }

        /* FORM BALASAN */
        .reply-section { background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #ddd; }
        .reply-section label { display: block; font-weight: 600; color: #4b5e2d; margin-bottom: 8px; font-size: 0.9rem; }
        .reply-input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-family: inherit; font-size: 0.95rem; resize: vertical; min-height: 80px; margin-bottom: 10px; }
        .reply-input:focus { outline: none; border-color: #4b5e2d; }
        .btn-submit { background: #4b5e2d; color: white; border: none; padding: 8px 20px; border-radius: 5px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { background: #384e1b; }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>

    <div class="admin-header">
        <div class="logo-section">
            <img src="images/logo.png" alt="Logo">
            <div class="logo-text">
                <h2>TEGUH FURNITURE</h2>
                <p>Teguh (Admin Utama) <br> Jl. Ronggo, Kebumen</p>
            </div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
    </div>

    <div class="nav-tabs">
        <a href="admin_home.php" class="nav-tab"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <a href="admin_produk.php" class="nav-tab"><i class="fa-solid fa-box"></i> Produk</a>
        <a href="admin_datapesanan.php" class="nav-tab"><i class="fa-solid fa-clipboard-list"></i> Data Pesanan</a>
        <a href="admin_ulasan.php" class="nav-tab active"><i class="fa-solid fa-star"></i> ulasan</a>
        <a href="admin_banner.php" class="nav-tab"><i class="fa-solid fa-images"></i> Kelola Banner</a>
    </div>

    <div class="container">
        <h2 class="page-title">Daftar Ulasan & Penilaian Pelanggan</h2>

        <?php
        if (db_num_rows($query_ulasan) > 0) {
            while ($row = db_fetch_assoc($query_ulasan)) {
        ?>
            <div class="review-card">
                <div class="review-header">
                    <div class="user-info">
                        <i class="fa-solid fa-user-circle"></i>
                        <div>
                            <div class="user-name"><?= htmlspecialchars($row['username']); ?></div>
                            <div class="rating">
                                <?php for($i=1; $i<=$row['rating']; $i++) echo '★'; ?>
                            </div>
                        </div>
                    </div>
                    <div class="product-badge">
                        <i class="fa-solid fa-tag"></i> <?= htmlspecialchars($row['nama_produk']); ?>
                    </div>
                </div>
                
                <div class="review-text">
                    "<?= htmlspecialchars($row['komentar']); ?>"
                </div>

                <div class="reply-section">
                    <form action="" method="POST">
                        <input type="hidden" name="id_ulasan" value="<?= $row['id_ulasan']; ?>">
                        <label><i class="fa-solid fa-reply"></i> Respon Penjual:</label>
                        <textarea name="balasan_admin" class="reply-input" placeholder="Tulis balasan atau ucapan terima kasih di sini..."><?= htmlspecialchars($row['balasan_admin'] ?? ''); ?></textarea>
                        <button type="submit" name="kirim_balasan" class="btn-submit">
                            <?= empty($row['balasan_admin']) ? 'Kirim Balasan' : 'Update Balasan'; ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php 
            }
        } else {
            echo "<p style='text-align:center; color:#777; margin-top:50px;'>Belum ada ulasan dari pelanggan.</p>";
        }
        ?>
    </div>

</body>
</html>
