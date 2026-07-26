<?php
session_start();
require 'koneksi.php';

if (isset($_POST['kirim_ulasan'])) {
    // Ambil data dari form
    $id_pesanan = $_POST['id_pesanan'];
    $id_produk = $_POST['id_produk'];
    $rating = $_POST['rating'];
    $komentar = mysqli_real_escape_string($koneksi, $_POST['komentar']);
    
    // TRIK JITU: Ambil id_user asli dari database berdasarkan session username
    $username_aktif = $_SESSION['username'];
    $query_get_user = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$username_aktif'");
    $data_user = mysqli_fetch_assoc($query_get_user);
    $id_user = $data_user ? $data_user['id'] : 0;

    // Pastikan id_user tidak 0 sebelum insert
    if ($id_user > 0) {
        $query_insert = "INSERT INTO ulasan_produk (id_pesanan, id_produk, id_user, rating, komentar) 
                         VALUES ('$id_pesanan', '$id_produk', '$id_user', '$rating', '$komentar')";
                         
        if (mysqli_query($koneksi, $query_insert)) {
            echo "<script>alert('Terima kasih! Ulasan berhasil dikirim.'); window.location='infopembayaran.php?id=$id_pesanan';</script>";
        } else {
            echo "<script>alert('Gagal mengirim ulasan.'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Error: Data user tidak ditemukan!'); window.history.back();</script>";
    }
}
?>