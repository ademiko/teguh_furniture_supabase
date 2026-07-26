<?php
session_start();
require 'koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

// TRIK JITU: Karena ID User nggak ada di session, 
// kita ambil 'id' dari database berdasarkan 'username' yang lagi login
$username = $_SESSION['username'];
$query_get_user = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$username'");
$data_user = mysqli_fetch_assoc($query_get_user);
$id_user = $data_user ? $data_user['id'] : 0;

// Ambil data dari form otwpesan.php
$id_produk = isset($_POST['id_produk']) ? intval($_POST['id_produk']) : 0;
$luas = isset($_POST['luas_m2']) ? floatval($_POST['luas_m2']) : 1;
$opsi = isset($_POST['opsi']) ? $_POST['opsi'] : [];

// Ubah array opsi jadi format JSON biar gampang disimpen di database
$opsi_json = json_encode($opsi);

// Eksekusi jika ID Produk dan ID User ada
if ($id_produk > 0 && $id_user > 0) {
    
    $query = "INSERT INTO keranjang (id_user, id_produk, luas, opsi_tambahan) 
              VALUES ('$id_user', '$id_produk', '$luas', '$opsi_json')";
    
    if (mysqli_query($koneksi, $query)) {
        echo "<script>alert('Produk berhasil ditambahkan ke keranjang!'); window.location='keranjang.php';</script>";
    } else {
        // Tampilkan error database jika tabel keranjang belum dibuat
        $error_db = mysqli_error($koneksi);
        echo "<script>alert('Gagal menambahkan ke database: $error_db'); window.location='otwpesan.php?id=$id_produk';</script>";
    }
    
} else {
    // Pesan error jika masih gagal
    if ($id_user == 0) {
        echo "<script>alert('Gagal: User tidak valid di database!'); window.location='otwpesan.php?id=$id_produk';</script>";
    } else {
        echo "<script>alert('Gagal: ID Produk tidak terbaca!'); window.location='otwpesan.php?id=$id_produk';</script>";
    }
}
?>