<?php
/* ========================================================
 * NAMA PROYEK: TEGUH FURNITURE (NATIVE PHP)
 * DEVELOPER  : Akhmad Akbar Syarifudin (NIM: 240202828)
 * KELAS      : 4IKRA - Universitas Putra Bangsa
 * ======================================================== */

$host = "localhost"; // Ubah dari localhost ke 127.0.0.1
$user = "root";
$pass = ""; 
$db   = "db_tugas_kelompok"; 

// Tambahkan parameter $port di urutan terakhir
$koneksi = mysqli_connect("localhost", "root", "", "db_tugas_kelompok");

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>