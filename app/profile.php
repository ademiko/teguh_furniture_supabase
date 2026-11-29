<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['username'];
$query_user = db_query($koneksi, "SELECT * FROM users WHERE username = '$username'");
$data_user = db_fetch_assoc($query_user);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #e5e5e5; color: #333; overflow-x: hidden; padding-bottom: 50px; }
        .container { max-width: 800px; margin: 50px auto; padding: 0 20px; }

        /* NAVBAR IDENTIK DENGAN HOME */
        .navbar-wrapper { background-color: #e5e5e5; border-bottom: 12px solid #ffffff; position: sticky; top: 0; z-index: 100; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; max-width: 1150px; margin: 0 auto; }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo a { display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; }
        .logo img { height: 65px; object-fit: contain; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.1; }
        .logo-text .teguh { font-weight: 900; font-size: 1.3rem; color: #000; }
        .logo-text .furniture { font-weight: 700; font-size: 0.95rem; color: #4b5e2d; }

        .search-bar { flex: 1; max-width: 500px; margin: 0 30px; position: relative; }
        .search-bar input { width: 100%; padding: 10px 40px 10px 20px; border-radius: 25px; border: 1px solid #ccc; outline: none; font-size: 1rem; }
        .search-bar button { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #888; cursor: pointer; font-size: 1.1rem; }

        .nav-icons { display: flex; gap: 20px; align-items: center; }
        .nav-icons a { color: inherit; text-decoration: none; }
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } 

        .user-info { display: flex; align-items: center; gap: 15px; margin-left: 10px; border-left: 1px solid #ddd; padding-left: 20px; }
        .user-name { font-size: 0.9rem; font-weight: 600; color: #555; }
        .btn-profile { color: #4b5e2d; text-decoration: none; font-size: 0.9rem; font-weight: bold; }
        .btn-logout { color: red; text-decoration: none; font-size: 0.9rem; font-weight: bold; }

        /* KARTU PROFIL */
        .profile-card { 
            background-color: #ffffff; 
            border-radius: 12px; 
            padding: 40px; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.05); 
            display: flex; 
            gap: 40px; 
            align-items: flex-start; 
        }
        .profile-icon { font-size: 7rem; color: #d1d1d1; }
        .profile-details { flex: 1; }
        .profile-details h2 { font-size: 1.8rem; font-weight: 800; margin-bottom: 25px; color: #111; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        
        .info-group { margin-bottom: 15px; }
        .info-group label { display: block; font-size: 0.85rem; font-weight: 700; color: #888; margin-bottom: 5px; text-transform: uppercase; }
        .info-group .info-val { font-size: 1.1rem; font-weight: 600; color: #333; }
        
        .btn-edit-sandi { 
            background-color: #384e1b; color: #fff; 
            padding: 10px 20px; border-radius: 6px; 
            text-decoration: none; font-weight: bold; 
            display: inline-block; margin-top: 20px; 
            transition: 0.3s; border: none; cursor: pointer;
        }
        .btn-edit-sandi:hover { background-color: #273812; }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="pg-profile">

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
                <form action="home.php" method="GET" style="display: flex; width: 100%; margin: 0; position: relative;">
                    <input type="text" name="cari" placeholder="cari furniture impianmu">
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </div>
            <div class="nav-icons">
                <a href="keranjang.php"><i class="fa-solid fa-cart-shopping"></i></a>
                <a href="chat.php"><i class="fa-solid fa-comment-dots"></i></a>
                <div class="user-info">
                    <span class="user-name">Halo, <?= htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="profile.php" class="btn-profile">Profil</a>
                    <a href="logout.php" class="btn-logout">Logout</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="container">
        <div class="profile-card">
            <div class="profile-icon">
                <i class="fa-solid fa-circle-user"></i>
            </div>
            <div class="profile-details">
                <h2>Informasi Akun</h2>
                
                <div class="info-group">
                    <label>Username</label>
                    <div class="info-val"><?= htmlspecialchars($data_user['username']); ?></div>
                </div>
                
                <div class="info-group">
                    <label>Email Terdaftar</label>
                    <div class="info-val"><?= htmlspecialchars($data_user['email']); ?></div>
                </div>
                
                <div class="info-group">
                    <label>Status Member</label>
                    <div class="info-val" style="color: #4b5e2d;"><i class="fa-solid fa-circle-check"></i> Pelanggan Aktif</div>
                </div>
                
                <a href="lupa_password.php" class="btn-edit-sandi"><i class="fa-solid fa-lock"></i> Ganti Password</a>
            </div>
        </div>
    </div>

</body>
</html>
