<?php
/* ========================================================
 * FILE: index.php (PINTU GERBANG UTAMA)
 * Tugasnya cuma buat ngecek dan mengarahkan pengunjung
 * ======================================================== */
session_start();

// 1. Cek apakah pengunjung belum login
if (!isset($_SESSION['login'])) {
    // Kalau belum punya sesi (belum login), arahkan ke halaman Login
    // (Bisa juga bro ganti jadi register.php kalau mau halaman depannya sign up)
    header("Location: login.php");
    exit;
}

// 2. Kalau ternyata dia sudah login, cek jabatannya (Role)
if ($_SESSION['role'] === 'admin') {
    // Kalau Admin, otomatis masuk ke dashboard admin
    header("Location: admin.php");
    exit;
} else {
    // Kalau User biasa, otomatis masuk ke halaman toko
    header("Location: home.php");
    exit;
}
?>