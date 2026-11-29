<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

$id_pesanan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pesanan === 0) {
    header("Location: paketku.php");
    exit;
}

if (!is_dir('images/bukti')) {
    mkdir('images/bukti', 0777, true);
}

// Upload Bukti DP
if (isset($_POST['btn_upload_bukti'])) {
    $no_wa = db_escape($koneksi, $_POST['no_wa']);
    $nama_file = $_FILES['bukti_transfer']['name'];
    $tmp_file = $_FILES['bukti_transfer']['tmp_name'];
    $ext = pathinfo($nama_file, PATHINFO_EXTENSION);
    $nama_file_baru = 'bukti_' . $id_pesanan . '_' . time() . '.' . $ext;
    $path_db = 'bukti/' . $nama_file_baru;
    
    // Simpan ke Supabase Storage (atau lokal)
    $url_storage = simpan_gambar_upload($tmp_file, $path_db, $_FILES['bukti_transfer']['type'] ?? '');
    $final_path = $url_storage ? $url_storage : $nama_file_baru;
    
    db_query($koneksi, "UPDATE pesanan SET 
                            no_wa_user = '$no_wa', 
                            bukti_transfer = '$final_path', 
                            status_pembayaran = 'Menunggu Konfirmasi' 
                            WHERE id_pesanan = '$id_pesanan'");
    header("Location: infopembayaran.php?id=" . $id_pesanan);
    exit;
}

// Upload Bukti Cicilan
if (isset($_POST['btn_upload_cicilan'])) {
    $nominal_cicilan = intval($_POST['nominal_cicilan']); 
    $nama_file = $_FILES['bukti_transfer']['name'];
    $tmp_file = $_FILES['bukti_transfer']['tmp_name'];
    $ext = pathinfo($nama_file, PATHINFO_EXTENSION);
    
    $cek_cicilan = db_query($koneksi, "SELECT COUNT(id_cicilan) as total_cicilan FROM riwayat_cicilan WHERE id_pesanan = '$id_pesanan'");
    $data_cicilan = db_fetch_assoc($cek_cicilan);
    $cicilan_ke = $data_cicilan['total_cicilan'] + 1;
    
    $nama_file_baru = 'cicilan_' . $id_pesanan . '_ke' . $cicilan_ke . '_' . time() . '.' . $ext;
    $path_db = 'bukti/' . $nama_file_baru;
    
    // Simpan ke Supabase Storage (atau lokal)
    $url_storage = simpan_gambar_upload($tmp_file, $path_db, $_FILES['bukti_transfer']['type'] ?? '');
    $final_path = $url_storage ? $url_storage : $nama_file_baru;
    
    db_query($koneksi, "INSERT INTO riwayat_cicilan (id_pesanan, cicilan_ke, nominal_cicilan, bukti_transfer, status_cicilan) VALUES ('$id_pesanan', '$cicilan_ke', '$nominal_cicilan', '$final_path', 'Menunggu')");
    db_query($koneksi, "UPDATE pesanan SET status_pembayaran = 'Menunggu Konfirmasi Cicilan' WHERE id_pesanan = '$id_pesanan'");
    header("Location: infopembayaran.php?id=$id_pesanan");
    exit;
}

$query_pesanan = db_query($koneksi, "SELECT p.*, pr.nama_produk, pr.gambar_utama, pr.rating, pr.jumlah_review, pr.deskripsi_singkat, pr.harga_dasar 
                                         FROM pesanan p 
                                         JOIN produk pr ON p.id_produk = pr.id_produk 
                                         WHERE p.id_pesanan = '$id_pesanan'");
$data = db_fetch_assoc($query_pesanan);

if (!$data) {
    header("Location: paketku.php");
    exit;
}

// Cek ulasan yang sudah pernah dibuat
$cek_ulasan = db_query($koneksi, "SELECT * FROM ulasan_produk WHERE id_pesanan = '$id_pesanan'");
$ulasan_eksisting = ($cek_ulasan && db_num_rows($cek_ulasan) > 0) ? db_fetch_assoc($cek_ulasan) : null;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pembayaran & Ulasan #<?= $id_pesanan; ?> - Teguh Furniture</title>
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
        }
        .btn-nav-back:hover {
            color: var(--primary);
            border-color: var(--primary);
            transform: translateX(-3px);
        }

        /* STATUS STEPPER */
        .status-stepper {
            display: flex;
            justify-content: space-between;
            background: #ffffff;
            padding: 20px 30px;
            border-radius: 16px;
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
            top: 18px;
            right: -50%;
            width: 100%;
            height: 3px;
            background: #e2e8e0;
            z-index: 1;
        }
        .step-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #e9efe8;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.95rem;
            position: relative;
            z-index: 2;
        }
        .step-item.active .step-circle {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 0 0 4px var(--primary-light);
        }
        .step-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #64748b;
            text-align: center;
        }
        .step-item.active .step-label {
            color: var(--primary);
        }

        /* CONTENT */
        .content-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 30px;
            border: 1px solid #edf2ed;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
            margin-bottom: 25px;
        }
        .product-summary {
            display: flex;
            gap: 20px;
            align-items: center;
            padding: 16px;
            background: #f8faf8;
            border-radius: 14px;
            margin-bottom: 24px;
        }
        .product-summary img {
            width: 90px;
            height: 90px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #e2ece3;
        }
        .product-summary-info h3 {
            font-size: 1.25rem;
            font-weight: 800;
            color: #1a2217;
            margin: 0 0 4px 0;
        }
        .product-summary-info p {
            font-size: 0.92rem;
            color: #556658;
            margin: 0 0 6px 0;
        }

        .upload-section {
            background: #f8faf8;
            border: 1.5px dashed #b5cfa5;
            border-radius: 16px;
            padding: 24px;
            margin-top: 20px;
        }
        .upload-section h3 {
            font-size: 1.2rem;
            color: #1a2217;
            font-weight: 800;
            margin: 0 0 8px 0;
        }
        .bank-box {
            background: #ffffff;
            padding: 16px 20px;
            border-radius: 12px;
            border-left: 4px solid var(--primary);
            margin: 16px 0;
            border: 1px solid #e2ece3;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 0.88rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 6px;
        }
        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #d1d9d4;
            border-radius: 10px;
            outline: none;
            font-size: 0.95rem;
            box-sizing: border-box;
        }

        .keuangan-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin: 20px 0;
        }
        .keuangan-item {
            background: #f8faf8;
            padding: 18px;
            border-radius: 14px;
            border: 1px solid #edf2ed;
            text-align: center;
        }
        .keuangan-label {
            font-size: 0.82rem;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .keuangan-val {
            font-size: 1.25rem;
            font-weight: 800;
        }

        /* ULASAN STYLING */
        .ulasan-box {
            background: #ffffff;
            border: 1.5px solid #e5eee7;
            border-radius: 18px;
            padding: 26px;
            margin-top: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.02);
        }
        .ulasan-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #1a2217;
            margin: 0 0 6px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .rating-select {
            display: flex;
            gap: 12px;
            margin: 12px 0 18px 0;
        }
        .rating-option {
            cursor: pointer;
            border: 1.5px solid #d9e2da;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.95rem;
            transition: 0.2s;
            display: flex;
            align-items: center;
            gap: 6px;
            background: #f8faf8;
        }
        .rating-option:hover {
            border-color: #f59e0b;
            color: #b45309;
        }

        @media (max-width: 768px) {
            .keuangan-grid { grid-template-columns: 1fr; }
            .status-stepper { overflow-x: auto; padding: 15px; }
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
            <span style="font-size: 0.9rem; font-weight: 700; color: #64748b;">
                ID Pesanan: #<?= $id_pesanan; ?>
            </span>
        </div>

        <?php
        $stat_pesan = strtolower(trim($data['status_pesanan']));
        $st_1 = $st_2 = $st_3 = $st_4 = '';
        if ($stat_pesan == 'desain') { $st_1 = $st_2 = 'active'; }
        elseif ($stat_pesan == 'pemasangan') { $st_1 = $st_2 = $st_3 = 'active'; }
        elseif ($stat_pesan == 'selesai') { $st_1 = $st_2 = $st_3 = $st_4 = 'active'; }
        else { $st_1 = 'active'; }
        ?>
        <div class="status-stepper">
            <div class="step-item <?= $st_1 ?>">
                <div class="step-circle"><i class="fa-solid fa-clock"></i></div>
                <div class="step-label">Diproses</div>
            </div>
            <div class="step-item <?= $st_2 ?>">
                <div class="step-circle"><i class="fa-solid fa-compass-drafting"></i></div>
                <div class="step-label">Desain & Produksi</div>
            </div>
            <div class="step-item <?= $st_3 ?>">
                <div class="step-circle"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                <div class="step-label">Pemasangan</div>
            </div>
            <div class="step-item <?= $st_4 ?>">
                <div class="step-circle"><i class="fa-solid fa-circle-check"></i></div>
                <div class="step-label">Selesai</div>
            </div>
        </div>

        <div class="content-card">
            <div class="product-summary">
                <img src="<?= htmlspecialchars(get_image_url($data['gambar_utama'])); ?>" alt="Produk">
                <div class="product-summary-info">
                    <h3><?= htmlspecialchars($data['nama_produk']); ?></h3>
                    <p>Ukuran: <strong><?= htmlspecialchars($data['luas_m2'] ?? ($data['luas'] ?? '1')); ?> m²</strong> &bull; Nomor ID: <strong>#<?= $id_pesanan; ?></strong></p>
                    <div style="font-size: 0.9rem; color: #64748b;">
                        Status Pesanan: <strong style="color: var(--primary);"><?= htmlspecialchars($data['status_pesanan']); ?></strong>
                    </div>
                </div>
            </div>

            <?php if ($stat_pesan !== 'selesai') { ?>
                <?php if ($data['status_pembayaran'] === 'Belum Bayar') { ?>
                    <div class="upload-section animate-scale-in">
                        <h3><i class="fa-solid fa-credit-card" style="color: var(--primary);"></i> Pembayaran Uang Muka (DP)</h3>
                        <p style="font-size: 0.92rem; color: #556658; margin: 0 0 14px 0;">Total nilai pesanan Anda adalah <strong>Rp<?= number_format($data['total_harga'], 0, ',', '.'); ?></strong>. Silakan transfer DP kesepakatan ke rekening resmi toko:</p>
                        
                        <div class="bank-box">
                            <strong>Bank BCA</strong><br>
                            No. Rekening: <strong>1234 5678 90</strong><br>
                            Atas Nama: <strong>Teguh Furniture Official</strong>
                        </div>

                        <?php if(isset($error_upload)) echo "<div style='color:red; margin-bottom:10px;'>$error_upload</div>"; ?>

                        <form action="" method="POST" enctype="multipart/form-data">
                            <div class="form-group">
                                <label>Nomor WhatsApp Anda</label>
                                <input type="number" name="no_wa" class="form-control" placeholder="Contoh: 08123456789" required value="<?= htmlspecialchars($data['no_wa_user'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label>Upload Bukti Struk Transfer DP</label>
                                <input type="file" name="bukti_transfer" class="form-control" accept="image/*" required>
                            </div>
                            <button type="submit" name="btn_upload_bukti" class="tf-btn-modern" style="width: 100%;">
                                <i class="fa-solid fa-paper-plane"></i> Kirim Bukti Transfer DP
                            </button>
                        </form>
                    </div>

                <?php } elseif ($data['status_pembayaran'] === 'Menunggu Konfirmasi' || $data['status_pembayaran'] === 'Menunggu Konfirmasi Cicilan') { ?>
                    <div style="background: #fefce8; border: 1px solid #fef08a; padding: 22px; border-radius: 14px; text-align: center;">
                        <i class="fa-solid fa-hourglass-half" style="font-size: 2.2rem; color: #ca8a04; margin-bottom: 10px;"></i>
                        <h4 style="margin: 0 0 6px 0; color: #854d0e; font-size: 1.15rem;">Bukti Transfer Sedang Diverifikasi</h4>
                        <p style="margin: 0; color: #a16207; font-size: 0.92rem;">Tim admin kami sedang memverifikasi bukti struk yang Anda kirimkan. Status akan diperbarui secara otomatis setelah disetujui.</p>
                    </div>

                <?php } else { ?>
                    <?php
                    $total_harga = isset($data['total_harga']) ? floatval($data['total_harga']) : 0;
                    $sudah_dibayar = isset($data['sudah_dibayar']) ? floatval($data['sudah_dibayar']) : (isset($data['nominal_dp']) ? floatval($data['nominal_dp']) : 0);
                    $sisa_tagihan = $total_harga - $sudah_dibayar;
                    if ($sisa_tagihan < 0) $sisa_tagihan = 0;
                    ?>

                    <div class="keuangan-grid">
                        <div class="keuangan-item">
                            <div class="keuangan-label">Total Harga</div>
                            <div class="keuangan-val" style="color: #1a2217;">Rp<?= number_format($total_harga, 0, ',', '.'); ?></div>
                        </div>
                        <div class="keuangan-item">
                            <div class="keuangan-label">Sudah Terbayar</div>
                            <div class="keuangan-val" style="color: #16a34a;">Rp<?= number_format($sudah_dibayar, 0, ',', '.'); ?></div>
                        </div>
                        <div class="keuangan-item">
                            <div class="keuangan-label">Sisa Tagihan</div>
                            <div class="keuangan-val" style="color: <?= $sisa_tagihan > 0 ? '#dc2626' : '#16a34a'; ?>;">
                                Rp<?= number_format($sisa_tagihan, 0, ',', '.'); ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($sisa_tagihan > 0) { ?>
                        <div class="upload-section">
                            <h3><i class="fa-solid fa-money-bill-transfer" style="color: var(--primary);"></i> Lanjutkan Pembayaran / Cicilan</h3>
                            <p style="font-size: 0.92rem; color: #556658;">Sisa tagihan pesanan Anda: <strong>Rp<?= number_format($sisa_tagihan, 0, ',', '.'); ?></strong>. Silakan transfer ke rekening BCA kami lalu upload bukti cicilan:</p>
                            
                            <form action="" method="POST" enctype="multipart/form-data">
                                <div class="form-group">
                                    <label>Nominal Transfer (Rp)</label>
                                    <input type="number" name="nominal_cicilan" class="form-control" placeholder="Contoh: 500000" required>
                                </div>
                                <div class="form-group">
                                    <label>Upload Foto/Struk Bukti Transfer</label>
                                    <input type="file" name="bukti_transfer" class="form-control" accept="image/*" required>
                                </div>
                                <button type="submit" name="btn_upload_cicilan" class="tf-btn-modern" style="width: 100%;">
                                    <i class="fa-solid fa-paper-plane"></i> Kirim Bukti Pembayaran
                                </button>
                            </form>
                        </div>
                    <?php } else { ?>
                        <div style="background: #dcfce7; color: #15803d; padding: 18px; border-radius: 12px; font-weight: 700; text-align: center; border: 1px solid #bbf7d0;">
                            <i class="fa-solid fa-circle-check"></i> Pembayaran Pesanan Sudah Lunas!
                        </div>
                    <?php } ?>
                <?php } ?>
            <?php } ?>

            <!-- ======================================================== -->
            <!-- MENU FORM ULASAN KETIKA PESANAN SUDAH SELESAI -->
            <!-- ======================================================== -->
            <?php if (strtolower(trim($data['status_pesanan'])) === 'selesai' || $data['status_pembayaran'] === 'Lunas') { ?>
                <div class="ulasan-box animate-scale-in" id="menu-ulasan">
                    <h3 class="ulasan-title">
                        <i class="fa-solid fa-star" style="color: #f59e0b;"></i> Penilaian & Ulasan Produk
                    </h3>
                    <p style="font-size: 0.92rem; color: #556658; margin: 0 0 16px 0;">
                        Bagikan pengalaman Anda tentang kualitas furnitur dan pengerjaan kami untuk pesanan <strong>#<?= $id_pesanan; ?></strong> ini.
                    </p>

                    <?php if (!$ulasan_eksisting): ?>
                        <form action="proses_ulasan.php" method="POST">
                            <input type="hidden" name="id_pesanan" value="<?= $data['id_pesanan']; ?>">
                            <input type="hidden" name="id_produk" value="<?= $data['id_produk']; ?>">

                            <div class="form-group">
                                <label>Pilih Tingkat Kepuasan (Rating Bintang)</label>
                                <select name="rating" required class="form-control" style="font-size: 1.05rem; font-weight: 700; color: #b45309;">
                                    <option value="5">★★★★★ (5/5 - Sangat Puas & Memuaskan)</option>
                                    <option value="4">★★★★☆ (4/5 - Bagus & Sesuai Ekspektasi)</option>
                                    <option value="3">★★★☆☆ (3/5 - Cukup Baik)</option>
                                    <option value="2">★★☆☆☆ (2/5 - Kurang Memuaskan)</option>
                                    <option value="1">★☆☆☆☆ (1/5 - Sangat Kecewa)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Ulasan / Komentar Anda</label>
                                <textarea name="komentar" rows="4" class="form-control" placeholder="Ceritakan bagaimana hasil finishing kayu, kerapihan pengerjaan, dan pelayanan kami..." required style="resize: vertical;"></textarea>
                            </div>

                            <button type="submit" name="kirim_ulasan" class="tf-btn-modern" style="width: 100%;">
                                <i class="fa-solid fa-paper-plane"></i> Publikasikan Ulasan Saya
                            </button>
                        </form>
                    <?php else: ?>
                        <!-- JIKA SUDAH PERNAH MENGIRIM ULASAN -->
                        <div style="background: #f8faf8; padding: 20px; border-radius: 14px; border: 1px solid #d9e2da;">
                            <div style="color: #f59e0b; font-size: 1.3rem; margin-bottom: 6px;">
                                <?php for($i=1; $i<=$ulasan_eksisting['rating']; $i++) echo '★'; ?>
                                <span style="font-size: 0.9rem; color: #64748b; font-weight: 700; margin-left: 8px;">(<?= $ulasan_eksisting['rating']; ?>/5)</span>
                            </div>
                            <div style="font-size: 1rem; color: #1a2217; line-height: 1.6; margin-bottom: 12px;">
                                "<?= htmlspecialchars($ulasan_eksisting['komentar']); ?>"
                            </div>
                            <div style="font-size: 0.82rem; color: #8e9c94;">
                                Dikirim pada: <?= date('d M Y, H:i', strtotime($ulasan_eksisting['tanggal_ulasan'] ?? 'now')); ?>
                            </div>

                            <?php if (!empty($ulasan_eksisting['balasan_admin'])): ?>
                                <div style="background: #ffffff; border-left: 4px solid var(--primary); padding: 14px 18px; border-radius: 10px; margin-top: 14px; border: 1px solid #e2ece3;">
                                    <div style="font-weight: 700; color: var(--primary); font-size: 0.9rem; margin-bottom: 4px;">
                                        <i class="fa-solid fa-store"></i> Tanggapan dari Penjual:
                                    </div>
                                    <div style="font-size: 0.92rem; color: #4b5563; line-height: 1.6;">
                                        <?= nl2br(htmlspecialchars($ulasan_eksisting['balasan_admin'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php } ?>

        </div>
    </div>
</body>
</html>
