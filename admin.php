<?php
session_start();
// === PROTEKSI HALAMAN ADMIN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Dashboard Admin</title>
    <style>
        body { font-family: sans-serif; text-align: center; margin-top: 50px; }
        .btn-logout { background-color: red; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Selamat Datang di Ruang Kontrol Admin, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
    <p>Desain halaman kelola produk dan pesanan akan dibuat di sini nanti.</p>
    <br><br>
    <a href="logout.php" class="btn-logout">Logout</a>
</body>
</html>