<?php
/* ========================================================
 * NAMA PROYEK: TEGUH FURNITURE (NATIVE PHP)
 * DEVELOPER  : Akhmad Akbar Syarifudin (NIM: 240202828)
 * KELAS      : 4IKRA - Universitas Putra Bangsa
 * (Silakan tambahkan nama anggota kelompok lainnya di sini)
 * ======================================================== */

$host = "localhost";
$user = "root";
$pass = ""; 
$db   = "db_tugas_kelompok"; 

$koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>