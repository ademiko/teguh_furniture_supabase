<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

$id_pesanan_baru = 0;
$nama_pemesan = "";
$alamat_pemesan = "";
$patokan_pemesan = "";
$opsi_tambahan = "";
$luas_m2 = 1.0;
$total_harga = 0;
$id_produk = 1;
$status_pesanan = 'Sedang Diproses';
$status_pembayaran = 'Belum Bayar';
$tgl_pesan = date('Y-m-d H:i:s');

// KASUS 1: Datang dari Submit Form Checkout Langsung (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_aktif = $_SESSION['username'];
    $query_user = db_query($koneksi, "SELECT id, username, email FROM users WHERE username = '$username_aktif'");
    $data_user = db_fetch_assoc($query_user);
    
    $id_user = $data_user['id']; 
    $username = db_escape($koneksi, $data_user['username']);
    $email = db_escape($koneksi, $data_user['email']);
    
    $id_produk = intval($_POST['id_produk']);
    $luas_m2 = floatval($_POST['luas_m2']);
    $alamat_lengkap = db_escape($koneksi, $_POST['alamat_lengkap']);
    $patokan_rumah = db_escape($koneksi, $_POST['patokan_rumah']);
    $total_harga = intval($_POST['total_harga']);

    $nama_pemesan = $data_user['username'];
    $alamat_pemesan = $_POST['alamat_lengkap'];
    $patokan_pemesan = $_POST['patokan_rumah'];

    if (isset($_POST['opsi']) && is_array($_POST['opsi'])) {
        $opsi_clean = array_map('intval', $_POST['opsi']);
        $opsi_tambahan = implode(',', $opsi_clean);
    }

    $query_pesanan = "INSERT INTO pesanan (id_user, username, email, id_produk, opsi_tambahan, luas_m2, alamat_lengkap, patokan_rumah, total_harga, status_pesanan, status_pembayaran, tanggal_pesan) 
                      VALUES ('$id_user', '$username', '$email', '$id_produk', '$opsi_tambahan', '$luas_m2', '$alamat_lengkap', '$patokan_rumah', '$total_harga', 'Sedang Diproses', 'Belum Bayar', '$tgl_pesan')";
    
    $simpan = db_query($koneksi, $query_pesanan);

    if(!$simpan) {
        die("Gagal simpan ke database: " . db_error($koneksi));
    }
    
    $id_pesanan_baru = db_insert_id($koneksi);
} 
// KASUS 2: Datang dari Klik Menu "Pesanan Saya" (GET id=...)
elseif (isset($_GET['id'])) {
    $id_pesanan_baru = intval($_GET['id']);
    $username_aktif = $_SESSION['username'];

    $q_pesan = db_query($koneksi, "SELECT p.*, pr.nama_produk, pr.gambar_utama, pr.harga_dasar 
                                   FROM pesanan p 
                                   JOIN produk pr ON p.id_produk = pr.id_produk 
                                   WHERE p.id_pesanan = '$id_pesanan_baru'");
    $data_pesan = db_fetch_assoc($q_pesan);

    if (!$data_pesan) {
        header("Location: paketku.php");
        exit;
    }

    $id_produk = $data_pesan['id_produk'];
    $luas_m2 = $data_pesan['luas_m2'] ?? ($data_pesan['luas'] ?? 1);
    $total_harga = $data_pesan['total_harga'];
    $nama_pemesan = $data_pesan['username'] ?? ($data_pesan['nama_pemesan'] ?? $username_aktif);
    $alamat_pemesan = $data_pesan['alamat_lengkap'] ?? 'Alamat terdaftar';
    $patokan_pemesan = $data_pesan['patokan_rumah'] ?? '';
    $opsi_tambahan = $data_pesan['opsi_tambahan'] ?? '';
    $status_pesanan = $data_pesan['status_pesanan'];
    $status_pembayaran = $data_pesan['status_pembayaran'];
    $tgl_pesan = $data_pesan['tanggal_pesan'];
    $nominal_dp = $data_pesan['nominal_dp'] ?? 0;
    $sudah_dibayar = $data_pesan['sudah_dibayar'] ?? 0;
} else {
    header("Location: paketku.php");
    exit;
}

// Ambil riwayat pembayaran / cicilan yang telah diverifikasi
$q_cicilan_hist = db_query($koneksi, "SELECT * FROM riwayat_cicilan WHERE id_pesanan = '$id_pesanan_baru' ORDER BY id_cicilan ASC");
$list_cicilan = [];
if ($q_cicilan_hist && db_num_rows($q_cicilan_hist) > 0) {
    while ($rc = db_fetch_assoc($q_cicilan_hist)) {
        $list_cicilan[] = $rc;
    }
}

// Ambil info produk
$query_tampil = db_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id_produk'");
$produk_tampil = db_fetch_assoc($query_tampil);

if(!$produk_tampil) {
    header("Location: home.php");
    exit;
}

$pesan_wa = urlencode("Halo Admin Teguh Furniture, saya ingin konfirmasi pesanan #$id_pesanan_baru ({$produk_tampil['nama_produk']}) dengan total Rp" . number_format($total_harga, 0, ',', '.') . ". Mohon informasinya untuk proses selanjutnya.");
$link_wa_langsung = "https://wa.me/6281234567890?text=" . $pesan_wa;
$link_qr_code = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($link_wa_langsung);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Proses Pesanan #<?= $id_pesanan_baru; ?> - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/modern-theme.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="js/page-transitions.js" defer></script>
    <style>
        body { 
            background-color: #f7f9f7; 
            color: #2b332c; 
            overflow-x: hidden; 
            margin: 0;
            padding-bottom: 90px;
        } 
        .container { 
            max-width: 920px; 
            margin: 0 auto; 
            padding: 30px 20px 80px 20px; 
        }

        /* NAVBAR */
        .navbar-wrapper {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        }
        .navbar { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 14px 24px; 
            max-width: 1180px; 
            margin: 0 auto; 
        }
        .logo a { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            text-decoration: none; 
            color: inherit; 
        }
        .logo img { height: 52px; object-fit: contain; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.1; }
        .logo-text .teguh { font-weight: 800; font-size: 1.25rem; color: #1a2217; }
        .logo-text .furniture { font-weight: 700; font-size: 0.82rem; color: var(--primary); letter-spacing: 1.5px; }

        .nav-icons { display: flex; gap: 16px; align-items: center; }
        .nav-icons a.icon-btn { color: var(--text-main); text-decoration: none; width: 42px; height: 42px; border-radius: 50%; background: #f0f4f0; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; } 
        .nav-icons a.icon-btn i { color: var(--primary); font-size: 1.15rem; }
        .nav-icons a.icon-btn:hover { background: var(--primary); color: #fff; transform: translateY(-2px); }

        .user-info { display: flex; align-items: center; gap: 14px; margin-left: 8px; border-left: 1.5px solid #e2eae3; padding-left: 18px; }
        .user-name { font-size: 0.92rem; font-weight: 600; color: #3f4d43; }
        .btn-logout { color: #dc2626; text-decoration: none; font-size: 0.88rem; font-weight: 700; background: #fee2e2; padding: 6px 14px; border-radius: 99px; }

        /* NAVIGASI KEMBALI */
        .nav-back-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .btn-nav-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #374151;
            text-decoration: none;
            font-size: 0.92rem;
            font-weight: 700;
            background: #ffffff;
            padding: 9px 18px;
            border-radius: 99px;
            border: 1px solid #d9e2da;
            transition: all 0.2s ease;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
        }
        .btn-nav-back:hover {
            color: var(--primary);
            border-color: var(--primary);
            transform: translateX(-3px);
        }

        /* SUCCESS BANNER */
        .success-hero {
            background: #ffffff;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            border: 1px solid #e3ede4;
            box-shadow: 0 10px 30px rgba(0,0,0,0.04);
            margin-bottom: 25px;
        }
        .success-icon {
            width: 70px;
            height: 70px;
            background: #dcfce7;
            color: #16a34a;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            margin-bottom: 16px;
        }
        .success-hero h1 {
            font-size: 1.8rem;
            color: #1a2217;
            font-weight: 800;
            margin: 0 0 8px 0;
        }
        .success-hero p {
            color: #556658;
            font-size: 1rem;
            max-width: 580px;
            margin: 0 auto 20px auto;
            line-height: 1.6;
        }

        /* ACTION CTA */
        .cta-action-box {
            display: flex;
            gap: 14px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-pantau {
            background: var(--primary);
            color: #ffffff !important;
            padding: 13px 26px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 0.98rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px var(--primary-glow);
            transition: all 0.25s ease;
        }
        .btn-pantau:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }
        .btn-wa {
            background: #25d366;
            color: #ffffff !important;
            padding: 13px 26px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 0.98rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(37, 211, 102, 0.25);
            transition: all 0.25s ease;
        }
        .btn-wa:hover {
            background: #1eb956;
            transform: translateY(-2px);
        }

        /* STATUS STEPPER */
        .status-stepper {
            display: flex;
            justify-content: space-between;
            background: #ffffff;
            padding: 24px 30px;
            border-radius: 18px;
            margin-bottom: 25px;
            border: 1px solid #edf2ed;
            box-shadow: 0 4px 14px rgba(0,0,0,0.02);
        }
        .step-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            flex: 1;
            position: relative;
        }
        .step-item:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 20px;
            left: 50%;
            width: 100%;
            height: 3px;
            background: #e2e8e0;
            z-index: 1;
        }
        .step-item.active:not(:last-child)::after {
            background: var(--primary);
        }
        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #f1f5f2;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.95rem;
            position: relative;
            z-index: 2;
            transition: all 0.3s ease;
        }
        .step-item.active .step-circle {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 0 0 5px var(--primary-light);
        }
        .step-label {
            font-size: 0.88rem;
            font-weight: 700;
            color: #64748b;
            text-align: center;
        }
        .step-item.active .step-label {
            color: var(--primary);
        }

        /* TIMELINE AUDIT PROGRES */
        .timeline-audit-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 28px 30px;
            border: 1px solid #edf2ed;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
            margin-bottom: 25px;
        }
        .audit-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .audit-card-header h3 {
            font-size: 1.25rem;
            font-weight: 800;
            color: #1a2217;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .audit-badge-status {
            font-size: 0.82rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 99px;
            background: #f1f5f2;
            color: #374151;
            border: 1px solid #e2e8e0;
        }
        .timeline-audit-card p.subtitle {
            font-size: 0.88rem;
            color: #64748b;
            margin: 0 0 20px 0;
        }
        .audit-list {
            position: relative;
            padding-left: 32px;
        }
        .audit-list::before {
            content: '';
            position: absolute;
            top: 10px;
            bottom: 10px;
            left: 11px;
            width: 2px;
            background: #e2e8e0;
        }
        .audit-item {
            position: relative;
            margin-bottom: 20px;
        }
        .audit-item:last-child {
            margin-bottom: 0;
        }
        .audit-node {
            position: absolute;
            left: -32px;
            top: 2px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #ffffff;
            border: 2px solid #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            color: #94a3b8;
            z-index: 2;
        }
        .audit-item.done .audit-node {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
        }
        .audit-item.current .audit-node {
            background: #f59e0b;
            border-color: #f59e0b;
            color: #ffffff;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.2);
        }
        .audit-content {
            background: #f8faf8;
            border: 1px solid #ebf2eb;
            border-radius: 12px;
            padding: 14px 18px;
            transition: all 0.2s ease;
        }
        .audit-item.current .audit-content {
            background: #fffbeb;
            border-color: #fef08a;
        }
        .audit-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
            flex-wrap: wrap;
            gap: 6px;
        }
        .audit-title {
            font-weight: 800;
            font-size: 0.95rem;
            color: #1a2217;
        }
        .audit-time {
            font-size: 0.8rem;
            font-weight: 700;
            color: #64748b;
            background: #ffffff;
            padding: 3px 8px;
            border-radius: 6px;
            border: 1px solid #e2e8e0;
        }
        .audit-desc {
            font-size: 0.88rem;
            color: #526155;
            line-height: 1.5;
            margin: 0;
        }
        #extra-audit-items {
            display: none;
        }
        .btn-toggle-audit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            margin-top: 14px;
            padding: 11px 18px;
            background: #f1f5f2;
            color: var(--primary);
            border: 1.5px dashed #b5cfa5;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .btn-toggle-audit:hover {
            background: var(--primary);
            color: #ffffff;
            border-color: var(--primary);
        }
        /* DETAIL INVOICE */
        .invoice-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 30px;
            border: 1px solid #edf2ed;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
            margin-bottom: 25px;
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 18px;
            border-bottom: 1.5px solid #eef3ee;
            margin-bottom: 20px;
        }
        .invoice-header h3 {
            font-size: 1.25rem;
            font-weight: 800;
            color: #1a2217;
            margin: 0;
        }
        .invoice-id {
            background: var(--primary-light);
            color: var(--primary);
            font-weight: 800;
            padding: 6px 14px;
            border-radius: 99px;
            font-size: 0.9rem;
        }

        .product-summary {
            display: flex;
            gap: 20px;
            align-items: center;
            padding: 16px;
            background: #f8faf8;
            border-radius: 14px;
            margin-bottom: 20px;
        }
        .product-summary img {
            width: 85px;
            height: 85px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #e2ece3;
        }
        .product-summary-info h4 {
            font-size: 1.15rem;
            font-weight: 800;
            color: #1a2217;
            margin: 0 0 4px 0;
        }
        .product-summary-info p {
            font-size: 0.9rem;
            color: #526155;
            margin: 0;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .info-col {
            background: #ffffff;
            border: 1px solid #edf2ed;
            padding: 16px;
            border-radius: 12px;
        }
        .info-col-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            font-weight: 700;
            color: #8e9c94;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .info-col-val {
            font-size: 0.95rem;
            color: #1f2937;
            font-weight: 600;
            line-height: 1.5;
        }

        /* QR SECTION */
        .qr-section {
            background: #f8faf8;
            border: 1.5px dashed #b5cfa5;
            border-radius: 16px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 24px;
        }
        .qr-box {
            width: 140px;
            height: 140px;
            background: #ffffff;
            border-radius: 12px;
            padding: 8px;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .qr-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .qr-text h4 {
            font-size: 1.15rem;
            color: #1a2217;
            font-weight: 800;
            margin: 0 0 6px 0;
        }
        .qr-text p {
            font-size: 0.9rem;
            color: #556658;
            line-height: 1.6;
            margin: 0 0 14px 0;
        }

        /* RESPONSIVE DESIGN UNTUK LAPTOP, TABLET, DAN SMARTPHONE */
        @media (max-width: 992px) {
            .container { padding: 24px 18px 80px 18px; }
            .success-hero { padding: 32px 20px; }
            .success-hero h1 { font-size: 1.6rem; }
            .invoice-card, .timeline-audit-card { padding: 22px; }
        }

        @media (max-width: 768px) {
            .navbar { flex-wrap: wrap; gap: 12px; }
            .user-info { margin-left: auto; border-left: none; padding-left: 0; }
            .nav-back-bar { flex-direction: column; align-items: flex-start; gap: 8px; }
            
            .success-hero { padding: 26px 16px; border-radius: 18px; }
            .success-hero h1 { font-size: 1.35rem; }
            .success-hero p { font-size: 0.88rem; }
            .cta-action-box { flex-direction: column; width: 100%; gap: 10px; }
            .btn-pantau, .btn-wa { width: 100%; justify-content: center; }

            .status-stepper { 
                overflow-x: auto; 
                padding: 16px 14px; 
                gap: 10px;
                justify-content: flex-start;
            }
            .step-item { min-width: 85px; }

            .timeline-audit-card { padding: 18px 16px; border-radius: 16px; }
            .audit-list { padding-left: 26px; }
            .audit-node { left: -26px; width: 22px; height: 22px; font-size: 0.65rem; }
            .audit-head { flex-direction: column; align-items: flex-start; gap: 4px; }
            .audit-desc { font-size: 0.84rem; }

            .invoice-card { padding: 18px 16px; border-radius: 16px; }
            .product-summary { flex-direction: column; text-align: center; }
            .product-summary img { width: 75px; height: 75px; }
            .info-grid { grid-template-columns: 1fr; gap: 12px; }
            
            .qr-section { flex-direction: column; text-align: center; padding: 20px 16px; }
            .qr-box { width: 130px; height: 130px; }
            .qr-text .btn-nav-back { width: 100%; justify-content: center; }
        }

        @media (max-width: 480px) {
            .container { padding: 16px 12px 70px 12px; }
            .success-hero h1 { font-size: 1.2rem; }
            .invoice-header { flex-direction: column; align-items: flex-start; gap: 8px; }
            .timeline-audit-card h3 { font-size: 1.1rem; }
        }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>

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
            
            <div class="nav-icons">
                <a href="paketku.php" class="icon-btn" title="Pesanan Saya"><i class="fa-solid fa-clipboard-list"></i></a>
                <a href="keranjang.php" class="icon-btn" title="Keranjang"><i class="fa-solid fa-cart-shopping"></i></a>
                <a href="home.php" class="icon-btn" title="Beranda"><i class="fa-solid fa-house"></i></a>
                <div class="user-info">
                    <span class="user-name">Hai, <?= htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Keluar</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="container animate-enter">
        <div class="nav-back-bar">
            <a href="paketku.php" class="btn-nav-back">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Daftar Pesanan
            </a>
            <a href="home.php" class="btn-nav-back" style="background: transparent; border-color: transparent;">
                <i class="fa-solid fa-house"></i> Beranda Toko
            </a>
        </div>

        <?php
        $st_val = strtolower(trim($status_pesanan));
        $s1 = $s2 = $s3 = $s4 = $s5 = '';
        $s1 = 'active'; // Pesanan selalu terbuat
        if ($st_val == 'sedang diproses' || $st_val == 'menunggu') {
            $s2 = 'active';
        } elseif ($st_val == 'disetujui' || $st_val == 'desain') {
            $s2 = $s3 = 'active';
        } elseif ($st_val == 'pemasangan' || $st_val == 'produksi') {
            $s2 = $s3 = $s4 = 'active';
        } elseif ($st_val == 'selesai') {
            $s2 = $s3 = $s4 = $s5 = 'active';
        } else {
            $s2 = 'active';
        }
        ?>

        <div class="success-hero animate-scale-in">
            <div class="success-icon">
                <i class="fa-solid fa-couch"></i>
            </div>
            <h1>Pelacakan Proses Pesanan #<?= $id_pesanan_baru; ?></h1>
            <p>Detail pengerjaan furnitur untuk akun <strong><?= htmlspecialchars($nama_pemesan); ?></strong>. Anda dapat melihat progres langkah demi langkah mulai dari konfirmasi hingga pemasangan di sini.</p>
            
            <div class="cta-action-box">
                <?php if ($st_val !== 'selesai'): ?>
                    <a href="infopembayaran.php?id=<?= $id_pesanan_baru; ?>" class="btn-pantau">
                        <i class="fa-solid fa-credit-card"></i> Detail Pembayaran & DP
                    </a>
                <?php else: ?>
                    <a href="infopembayaran.php?id=<?= $id_pesanan_baru; ?>#menu-ulasan" class="btn-pantau" style="background: #f59e0b; border-color: #f59e0b;">
                        <i class="fa-solid fa-star"></i> Beri Penilaian & Ulasan
                    </a>
                <?php endif; ?>
                <a href="<?= $link_wa_langsung; ?>" target="_blank" class="btn-wa">
                    <i class="fa-brands fa-whatsapp"></i> Chat WhatsApp Desainer
                </a>
            </div>
        </div>

        <div class="status-stepper">
            <div class="step-item <?= $s1; ?>">
                <div class="step-circle"><i class="fa-solid fa-check"></i></div>
                <div class="step-label">Pesanan Masuk</div>
            </div>
            <div class="step-item <?= $s2; ?>">
                <div class="step-circle"><i class="fa-solid fa-clock"></i></div>
                <div class="step-label">Verifikasi Data</div>
            </div>
            <div class="step-item <?= $s3; ?>">
                <div class="step-circle"><i class="fa-solid fa-compass-drafting"></i></div>
                <div class="step-label">Desain & DP</div>
            </div>
            <div class="step-item <?= $s4; ?>">
                <div class="step-circle"><i class="fa-solid fa-hammer"></i></div>
                <div class="step-label">Pemasangan</div>
            </div>
            <div class="step-item <?= $s5; ?>">
                <div class="step-circle"><i class="fa-solid fa-star"></i></div>
                <div class="step-label">Selesai</div>
            </div>
        </div>

        <!-- RIWAYAT & LOG PROGRESS PESANAN -->
        <?php
        $t_buat = strtotime($tgl_pesan);
        $waktu_masuk_str = date('d M Y, H:i', $t_buat) . ' WIB';
        
        $level_audit = 1;
        if ($st_val === 'disetujui') {
            $level_audit = 2;
        } elseif ($st_val === 'desain' || $status_pembayaran === 'Terkonfirmasi DP') {
            $level_audit = 3;
        } elseif ($st_val === 'pemasangan' || $st_val === 'produksi') {
            $level_audit = 4;
        } elseif ($st_val === 'selesai') {
            $level_audit = 5;
        }

        $waktu_dp_str = !empty($list_cicilan) ? date('d M Y, H:i', strtotime($list_cicilan[0]['tanggal_upload'])) . ' WIB' : ($status_pembayaran === 'Terkonfirmasi DP' || strtolower($status_pembayaran) === 'lunas' ? 'DP Terkonfirmasi' : ($status_pembayaran === 'Menunggu Konfirmasi' ? 'Verifikasi Struk' : 'Tahap Berikutnya'));
        ?>
        <div class="timeline-audit-card">
            <div class="audit-card-header">
                <h3><i class="fa-solid fa-timeline" style="color: var(--primary);"></i> Riwayat Log & Progres Pesanan</h3>
                <span class="audit-badge-status">
                    Tahap: <strong><?= htmlspecialchars($status_pesanan); ?></strong>
                </span>
            </div>
            <p class="subtitle">Pantau seluruh catatan pengerjaan, verifikasi admin, dan status terkini pesanan Anda.</p>

            <div class="audit-list">
                <!-- 1. Pesanan Masuk (Tampil) -->
                <div class="audit-item done">
                    <div class="audit-node"><i class="fa-solid fa-check"></i></div>
                    <div class="audit-content">
                        <div class="audit-head">
                            <span class="audit-title">Pesanan Berhasil Dibuat Pelanggan</span>
                            <span class="audit-time"><?= $waktu_masuk_str; ?></span>
                        </div>
                        <p class="audit-desc">
                            Pesanan <strong>#<?= $id_pesanan_baru; ?></strong> untuk produk <strong><?= htmlspecialchars($produk_tampil['nama_produk']); ?></strong> (<?= $luas_m2; ?> m²) berhasil masuk ke dalam sistem toko.
                        </p>
                    </div>
                </div>

                <!-- 2. Verifikasi Data Admin (Tampil) -->
                <div class="audit-item <?= ($level_audit >= 2 ? 'done' : 'current'); ?>">
                    <div class="audit-node"><i class="fa-solid <?= ($level_audit >= 2 ? 'fa-check' : 'fa-hourglass-half'); ?>"></i></div>
                    <div class="audit-content">
                        <div class="audit-head">
                            <span class="audit-title">Verifikasi Pesanan oleh Tim Admin</span>
                            <span class="audit-time"><?= ($level_audit >= 2 ? 'Telah Diverifikasi' : 'Sedang Diproses'); ?></span>
                        </div>
                        <p class="audit-desc">
                            <?php if ($level_audit >= 2): ?>
                                Admin Teguh Furniture telah memeriksa spesifikasi ukuran dan menyetujui pesanan Anda untuk dilanjutkan ke tahap konsultasi desain dan pembayaran DP.
                            <?php else: ?>
                                Tim admin sedang meninjau detail pesanan dan lokasi pemasangan Anda. Mohon ditunggu dalam 1x24 jam.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <!-- 3. Desain & DP (Tampil) -->
                <div class="audit-item <?= ($level_audit > 3 ? 'done' : ($level_audit === 3 ? 'current' : '')); ?>">
                    <div class="audit-node"><i class="fa-solid <?= ($level_audit > 3 ? 'fa-check' : ($level_audit === 3 ? 'fa-pen-ruler' : 'fa-circle')); ?>"></i></div>
                    <div class="audit-content">
                        <div class="audit-head">
                            <span class="audit-title">Konsultasi Desain & Pembayaran DP</span>
                            <span class="audit-time"><?= $waktu_dp_str; ?></span>
                        </div>
                        <p class="audit-desc">
                            <?php if ($status_pembayaran === 'Terkonfirmasi DP' || strtolower($status_pembayaran) === 'lunas'): ?>
                                Uang muka (DP) sebesar <strong>Rp<?= number_format($nominal_dp > 0 ? $nominal_dp : $sudah_dibayar, 0, ',', '.'); ?></strong> telah diverifikasi dan desain kerja disetujui. Tim produksi menyiapkan bahan pembuatan furnitur.
                            <?php elseif ($status_pembayaran === 'Menunggu Konfirmasi'): ?>
                                Bukti transfer DP telah Anda unggah dan saat ini sedang diverifikasi oleh admin keuangan.
                            <?php else: ?>
                                Diskusi pemilihan material kayu, warna finishing, serta kesepakatan uang muka (DP) sebelum proyek mulai diproduksi di workshop.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <!-- RIWAYAT TAMBAHAN (DILIPAT / TOGGLE) -->
                <div id="extra-audit-items">
                    <!-- 4. Pemasangan / Produksi -->
                    <div class="audit-item <?= ($level_audit > 4 ? 'done' : ($level_audit === 4 ? 'current' : '')); ?>">
                        <div class="audit-node"><i class="fa-solid <?= ($level_audit > 4 ? 'fa-check' : ($level_audit === 4 ? 'fa-hammer' : 'fa-circle')); ?>"></i></div>
                        <div class="audit-content">
                            <div class="audit-head">
                                <span class="audit-title">Produksi & Pemasangan Lapangan</span>
                                <span class="audit-time"><?= ($level_audit > 4 ? 'Selesai Terpasang' : ($level_audit === 4 ? 'Dalam Pengerjaan' : 'Tahap Berikutnya')); ?></span>
                            </div>
                            <p class="audit-desc">
                                <?php if ($level_audit > 4): ?>
                                    Furnitur telah rampung diproduksi dan dipasang rapi di lokasi Anda sesuai alamat pemesanan.
                                <?php elseif ($level_audit === 4): ?>
                                    Tukang dan tim lapangan Teguh Furniture sedang mengerjakan perakitan/pemasangan di workshop dan lokasi tujuan.
                                <?php else: ?>
                                    Pembuatan fisik furnitur di workshop dan pengantaran langsung oleh armada toko ke lokasi pemasangan.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <!-- 5. Pesanan Selesai -->
                    <div class="audit-item <?= ($level_audit >= 5 ? 'done' : ''); ?>">
                        <div class="audit-node"><i class="fa-solid <?= ($level_audit >= 5 ? 'fa-star' : 'fa-circle'); ?>"></i></div>
                        <div class="audit-content">
                            <div class="audit-head">
                                <span class="audit-title">Pesanan Rampung & Serah Terima</span>
                                <span class="audit-time"><?= ($level_audit >= 5 ? 'Selesai Sepenuhnya' : 'Tahap Akhir'); ?></span>
                            </div>
                            <p class="audit-desc">
                                <?php if ($level_audit >= 5): ?>
                                    Seluruh rangkaian pemesanan, pembayaran, serta pengerjaan furnitur telah selesai dengan sukses. Terima kasih telah mempercayakan kebutuhan interior Anda kepada Teguh Furniture!
                                <?php else: ?>
                                    Serah terima hasil akhir furnitur, penyelesaian tagihan administrasi, dan pemberian ulasan/penilaian produk oleh pelanggan.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TOMBOL LIHAT SEMUA RIWAYAT -->
            <button type="button" id="btnToggleAudit" class="btn-toggle-audit" onclick="toggleAuditHistory()">
                <i class="fa-solid fa-chevron-down" id="iconToggleAudit"></i>
                <span id="textToggleAudit">Lihat Semua Riwayat Progres (2 Lainnya)</span>
            </button>
        </div>

        <script>
        function toggleAuditHistory() {
            var extraBox = document.getElementById('extra-audit-items');
            var btnText = document.getElementById('textToggleAudit');
            var btnIcon = document.getElementById('iconToggleAudit');
            if (extraBox.style.display === 'none' || extraBox.style.display === '') {
                extraBox.style.display = 'block';
                btnText.textContent = 'Sembunyikan Sebagian Riwayat';
                btnIcon.className = 'fa-solid fa-chevron-up';
            } else {
                extraBox.style.display = 'none';
                btnText.textContent = 'Lihat Semua Riwayat Progres (2 Lainnya)';
                btnIcon.className = 'fa-solid fa-chevron-down';
            }
        }
        </script>
        <div class="invoice-card">
            <div class="invoice-header">
                <h3><i class="fa-solid fa-file-invoice" style="color: var(--primary);"></i> Rincian Spesifikasi Pesanan</h3>
                <span class="invoice-id">Nomor ID: #<?= $id_pesanan_baru; ?></span>
            </div>

            <div class="product-summary">
                <img src="<?= htmlspecialchars(get_image_url($produk_tampil['gambar_utama'])); ?>" alt="Produk">
                <div class="product-summary-info">
                    <h4><?= htmlspecialchars($produk_tampil['nama_produk']); ?></h4>
                    <p>Ukuran Lahan: <strong><?= $luas_m2; ?> m²</strong> &bull; Estimasi Biaya: <strong style="color: var(--primary); font-size: 1.05rem;">Rp<?= number_format($total_harga, 0, ',', '.'); ?></strong></p>
                </div>
            </div>

            <div class="info-grid">
                <div class="info-col">
                    <div class="info-col-label">Lokasi Pemasangan / Pengiriman</div>
                    <div class="info-col-val"><?= htmlspecialchars($alamat_pemesan); ?></div>
                    <?php if(!empty($patokan_pemesan)): ?>
                        <div style="font-size: 0.85rem; color: #64748b; margin-top: 4px;">Patokan: <?= htmlspecialchars($patokan_pemesan); ?></div>
                    <?php endif; ?>
                </div>

                <div class="info-col">
                    <div class="info-col-label">Status Pengerjaan & Pembayaran</div>
                    <div class="info-col-val" style="color: var(--primary);">
                        <div><i class="fa-solid fa-bars-progress"></i> Pengerjaan: <strong><?= htmlspecialchars($status_pesanan); ?></strong></div>
                        <?php if ($st_val !== 'selesai'): ?>
                            <div style="font-size: 0.88rem; color: #64748b; margin-top: 4px;">Pembayaran: <strong><?= htmlspecialchars($status_pembayaran); ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="qr-section">
                <div class="qr-box">
                    <img src="<?= $link_qr_code; ?>" alt="QR Code WhatsApp">
                </div>
                <div class="qr-text">
                    <h4>Konsultasi Proyek & Diskusi Ukuran</h4>
                    <p>Punya permintaan bahan khusus, jenis warna cat, atau ingin mengonfirmasi jadwal survei lokasi? Scan QR code WhatsApp di samping untuk pendampingan langsung bersama tim kami.</p>
                    <a href="<?= $link_wa_langsung; ?>" target="_blank" class="btn-wa" style="padding: 10px 20px; font-size: 0.92rem; display: inline-flex;">
                        <i class="fa-brands fa-whatsapp"></i> Chat WhatsApp Desainer
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
