<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

// === PROSES UPLOAD DP LANGSUNG DARI PAKETKU.PHP ===
if (isset($_POST['btn_upload_dp_cepat'])) {
    $id_pesanan_post = intval($_POST['id_pesanan']);
    $no_wa = db_escape($koneksi, $_POST['no_wa']);
    $nama_file = $_FILES['bukti_transfer']['name'];
    $tmp_file = $_FILES['bukti_transfer']['tmp_name'];
    $ext = pathinfo($nama_file, PATHINFO_EXTENSION);
    $nama_file_baru = 'bukti_' . $id_pesanan_post . '_' . time() . '.' . $ext;
    
    if (!is_dir('images/bukti')) {
        mkdir('images/bukti', 0777, true);
    }
    
    if (move_uploaded_file($tmp_file, 'images/bukti/' . $nama_file_baru)) {
        db_query($koneksi, "UPDATE pesanan SET 
                                no_wa_user = '$no_wa', 
                                bukti_transfer = '$nama_file_baru', 
                                status_pembayaran = 'Menunggu Konfirmasi' 
                                WHERE id_pesanan = '$id_pesanan_post'");
        echo "<script>alert('Bukti DP berhasil dikirim! Menunggu konfirmasi admin.'); window.location.href='paketku.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal mengunggah foto struk.');</script>";
    }
}

// === AMBIL ID USER DARI USERNAME ===
$username_aktif = $_SESSION['username'];
$query_get_user = db_query($koneksi, "SELECT id FROM users WHERE username = '$username_aktif'");
$data_user = db_fetch_assoc($query_get_user);
$id_user = $data_user ? $data_user['id'] : 0;

// === AMBIL SEMUA PESANAN MILIK USER INI ===
$query_pesanan = "SELECT p.*, pr.nama_produk, pr.gambar_utama 
                  FROM pesanan p 
                  JOIN produk pr ON p.id_produk = pr.id_produk 
                  WHERE p.id_user = '$id_user' 
                  ORDER BY p.tanggal_pesan DESC";
$result_pesanan = db_query($koneksi, $query_pesanan);

$list_pesanan = [];
$count_semua = 0;
$count_proses = 0;
$count_selesai = 0;

if ($result_pesanan && db_num_rows($result_pesanan) > 0) {
    while ($row = db_fetch_assoc($result_pesanan)) {
        $st = strtolower(trim($row['status_pesanan'] ?? ''));
        $kategori = ($st === 'selesai') ? 'selesai' : 'proses';
        $row['kategori_tab'] = $kategori;
        $list_pesanan[] = $row;
        
        $count_semua++;
        if ($kategori === 'selesai') {
            $count_selesai++;
        } else {
            $count_proses++;
        }
    }
}

// Ambil tab aktif dari parameter URL (default: semua)
$tab_aktif = isset($_GET['tab']) ? strtolower(trim($_GET['tab'])) : 'semua';
if (!in_array($tab_aktif, ['semua', 'proses', 'selesai'])) {
    $tab_aktif = 'semua';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Teguh Furniture</title>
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
            padding-bottom: 80px;
        }
        .container { 
            max-width: 980px; 
            margin: 0 auto; 
            padding: 30px 24px 80px 24px; 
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

        .search-bar { flex: 1; max-width: 450px; margin: 0 30px; position: relative; }
        .search-bar input { width: 100%; padding: 12px 48px 12px 22px; border-radius: 99px; border: 1.5px solid #d9e3db; background: #ffffff; outline: none; font-size: 0.95rem; }
        .search-bar button { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); background: var(--primary-light); border: none; color: var(--primary); cursor: pointer; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        .nav-icons { display: flex; gap: 16px; align-items: center; }
        .nav-icons a.icon-btn { color: var(--text-main); text-decoration: none; width: 42px; height: 42px; border-radius: 50%; background: #f0f4f0; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; } 
        .nav-icons a.icon-btn i { color: var(--primary); font-size: 1.15rem; }
        .nav-icons a.icon-btn:hover { background: var(--primary); color: #fff; transform: translateY(-2px); }

        .user-info { display: flex; align-items: center; gap: 14px; margin-left: 8px; border-left: 1.5px solid #e2eae3; padding-left: 18px; }
        .user-name { font-size: 0.92rem; font-weight: 600; color: #3f4d43; }
        .btn-logout { color: #dc2626; text-decoration: none; font-size: 0.88rem; font-weight: 700; background: #fee2e2; padding: 6px 14px; border-radius: 99px; }

        /* HEADER HALAMAN */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }
        .page-title { 
            font-size: 1.85rem; 
            font-weight: 800; 
            color: #1a2217; 
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .btn-back-home {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #526155;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
            padding: 8px 16px;
            background: #ffffff;
            border-radius: 99px;
            border: 1px solid #e2eae3;
            transition: all 0.2s ease;
        }
        .btn-back-home:hover {
            color: var(--primary);
            border-color: var(--primary);
            transform: translateX(-3px);
        }

        /* DAFTAR PESANAN CARD */
        .pesanan-card {
            background-color: #ffffff;
            border-radius: 18px;
            padding: 20px 22px;
            display: flex;
            gap: 20px;
            margin-bottom: 18px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.03);
            border: 1.5px solid #edf2ed;
            align-items: center;
            transition: all 0.25s ease;
            cursor: pointer;
            position: relative;
        }
        .pesanan-card:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 10px 24px rgba(45, 64, 30, 0.08); 
            border-color: #b5cfa5;
        }

        .pesanan-img { 
            width: 90px; 
            height: 90px; 
            border-radius: 12px; 
            overflow: hidden; 
            background-color: #f7faf7; 
            flex-shrink: 0; 
            border: 1px solid #eef3ee;
        }
        .pesanan-img img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
            transition: transform 0.3s ease;
        }
        .pesanan-card:hover .pesanan-img img {
            transform: scale(1.05);
        }
        
        .pesanan-info { flex: 1; min-width: 0; }
        .pesanan-header { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            margin-bottom: 6px; 
            flex-wrap: wrap;
        }
        .pesanan-header h3 { 
            font-size: 1.15rem; 
            color: #1a2217; 
            font-weight: 800; 
            margin: 0; 
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .meta-id-date {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
            color: #64748b;
            font-weight: 600;
        }
        .meta-id {
            background: #f1f5f2;
            padding: 2px 8px;
            border-radius: 6px;
            color: #374151;
            font-weight: 800;
            font-size: 0.8rem;
        }
        
        .detail-meta-inline {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 10px;
            font-size: 0.88rem;
            color: #526155;
            font-weight: 600;
            flex-wrap: wrap;
        }
        .detail-meta-inline .harga-item {
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--primary);
        }

        /* MINI TRACKER PROGRESS ESTETIK & COMPACT */
        .card-timeline {
            display: flex;
            align-items: center;
            gap: 6px;
            max-width: 480px;
        }
        .timeline-step {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.74rem;
            font-weight: 700;
            color: #94a3b8;
            white-space: nowrap;
        }
        .step-dot {
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: #e2e8f0;
            color: transparent;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.55rem;
            transition: all 0.2s ease;
        }
        .timeline-step.completed .step-dot {
            background: var(--primary);
            color: #ffffff;
        }
        .timeline-step.completed {
            color: var(--primary);
        }
        .timeline-step.current .step-dot {
            background: #f59e0b;
            color: #ffffff;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
        }
        .timeline-step.current {
            color: #b45309;
        }
        .timeline-line {
            flex: 1;
            min-width: 14px;
            height: 2px;
            background: #e2e8f0;
        }
        .timeline-line.active {
            background: var(--primary);
        }

        .pesanan-action { 
            display: flex; 
            flex-direction: column; 
            gap: 8px; 
            align-items: flex-end; 
            min-width: 170px; 
        }
        
        /* BADGE STATUS */
        .badge { 
            padding: 8px 14px; 
            border-radius: 99px; 
            font-size: 0.85rem; 
            font-weight: 700; 
            text-align: center; 
            width: 100%; 
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .badge-proses { background-color: #f1f5f2; color: #475569; border: 1px solid #e2e8f0; }
        .badge-acc { background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .badge-bayar { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-lunas { background-color: #e0f2fe; color: #075985; border: 1px solid #bae6fd; }

        .btn-action-group {
            display: flex;
            gap: 8px;
            width: 100%;
            margin-top: auto;
        }

        .btn-lihat { 
            background-color: var(--primary); 
            color: #fff !important; 
            text-decoration: none; 
            padding: 10px 14px; 
            border-radius: 10px; 
            font-weight: 700; 
            font-size: 0.88rem; 
            text-align: center; 
            width: 100%; 
            transition: all 0.2s ease; 
            border: none; 
            cursor: pointer; 
            display: inline-flex; 
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-lihat:hover { 
            background-color: var(--primary-hover); 
            transform: translateY(-2px);
        }
        
        .hint-click {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.82rem;
            color: var(--primary);
            font-weight: 700;
            margin-top: 8px;
        }

        /* KATEGORI TABS */
        .order-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
            background: #ffffff;
            padding: 8px;
            border-radius: 14px;
            border: 1px solid #e5ebe5;
            box-shadow: 0 2px 10px rgba(0,0,0,0.02);
            overflow-x: auto;
        }
        .order-tab-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 10px;
            text-decoration: none;
            color: #556658;
            font-weight: 700;
            font-size: 0.95rem;
            transition: all 0.25s ease;
            white-space: nowrap;
        }
        .order-tab-btn:hover {
            background: #f1f5f2;
            color: var(--primary);
        }
        .order-tab-btn.active {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(45, 64, 30, 0.2);
        }
        .order-tab-btn .tab-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 2px 8px;
            border-radius: 99px;
            font-size: 0.78rem;
            font-weight: 800;
            background: rgba(0,0,0,0.08);
            color: inherit;
        }
        .order-tab-btn.active .tab-badge {
            background: rgba(255,255,255,0.25);
            color: #ffffff;
        }

        .empty-state { 
            text-align: center; 
            padding: 70px 24px; 
            background: #ffffff; 
            border-radius: 20px; 
            box-shadow: 0 4px 15px rgba(0,0,0,0.03); 
            border: 1px solid #edf2ed;
        }
        .empty-state i { font-size: 4rem; color: #cbdad0; margin-bottom: 18px; }
        .empty-state h3 { font-weight: 800; color: #1a2217; margin-bottom: 8px; font-size: 1.4rem; }
        .empty-state p { color: #64748b; margin-bottom: 24px; }

        /* RESPONSIVE DESIGN UNTUK LAPTOP, TABLET, DAN SMARTPHONE */
        @media (max-width: 992px) {
            .container { padding: 24px 18px 80px 18px; }
            .navbar { padding: 12px 18px; }
            .search-bar { margin: 0 16px; max-width: 340px; }
            .pesanan-card { padding: 18px 20px; gap: 16px; }
            .pesanan-action { min-width: 150px; }
        }

        @media (max-width: 768px) {
            .navbar { flex-wrap: wrap; gap: 12px; }
            .search-bar { order: 3; max-width: 100%; margin: 6px 0 0 0; width: 100%; flex: 1 1 100%; }
            .user-info { display: none; }
            .page-header { flex-direction: column; align-items: flex-start; gap: 12px; }
            .page-title { font-size: 1.4rem; }
            
            .order-tabs { padding: 6px; gap: 6px; }
            .order-tab-btn { padding: 9px 12px; font-size: 0.82rem; }

            .pesanan-card { 
                flex-direction: column; 
                align-items: stretch; 
                padding: 16px;
                gap: 14px;
            }
            .pesanan-card-top {
                display: flex;
                gap: 14px;
                align-items: center;
                width: 100%;
            }
            .pesanan-img { 
                width: 78px; 
                height: 78px; 
                border-radius: 10px; 
            }
            .card-timeline { 
                max-width: 100%; 
                overflow-x: auto; 
                padding: 4px 0 6px 0;
            }
            .pesanan-action { 
                width: 100%; 
                align-items: stretch; 
                margin-top: 6px; 
            }
        }
    </style>
                padding-top: 12px;
                border-top: 1px dashed #edf2ed;
            }
            .btn-action-group { 
                display: flex; 
                flex-direction: row; 
                gap: 8px; 
            }
            .btn-action-group .btn-lihat {
                flex: 1;
            }
        }

        @media (max-width: 480px) {
            .container { padding: 16px 12px 70px 12px; }
            .page-title { font-size: 1.35rem; }
            .order-tab-btn { padding: 8px 10px; font-size: 0.82rem; }
            .pesanan-header h3 { font-size: 1.05rem; }
            .detail-meta-inline { font-size: 0.82rem; gap: 10px; }
            .timeline-step { font-size: 0.68rem; gap: 3px; }
            .timeline-line { min-width: 8px; }
            .btn-action-group { flex-direction: column; }
            .btn-action-group .btn-lihat { width: 100%; }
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
            
            <div class="search-bar">
                <form action="home.php" method="GET" style="margin: 0; position: relative; display: flex; width: 100%;">
                    <input type="text" name="cari" placeholder="Cari furniture impianmu...">
                    <button type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>

            <div class="nav-icons">
                <a href="keranjang.php" class="icon-btn" title="Keranjang Belanja"><i class="fa-solid fa-cart-shopping"></i></a>
                <a href="chat.php" class="icon-btn" title="Chat Admin"><i class="fa-solid fa-comment-dots"></i></a>
                <div class="user-info">
                    <span class="user-name">Hai, <?= htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Keluar</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="container animate-enter">
        <div class="page-header">
            <h2 class="page-title"><i class="fa-solid fa-clipboard-list" style="color: var(--primary);"></i> Pesanan Saya</h2>
            <a href="home.php" class="btn-back-home">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda
            </a>
        </div>

        <!-- TAB KATEGORI STATUS PESANAN -->
        <div class="order-tabs">
            <a href="?tab=semua" class="order-tab-btn <?= ($tab_aktif === 'semua') ? 'active' : ''; ?>">
                <i class="fa-solid fa-layer-group"></i> Semua Pesanan
                <span class="tab-badge"><?= $count_semua; ?></span>
            </a>
            <a href="?tab=proses" class="order-tab-btn <?= ($tab_aktif === 'proses') ? 'active' : ''; ?>">
                <i class="fa-solid fa-clock-rotate-left"></i> Sedang Diproses
                <span class="tab-badge"><?= $count_proses; ?></span>
            </a>
            <a href="?tab=selesai" class="order-tab-btn <?= ($tab_aktif === 'selesai') ? 'active' : ''; ?>">
                <i class="fa-solid fa-circle-check"></i> Pesanan Selesai
                <span class="tab-badge"><?= $count_selesai; ?></span>
            </a>
        </div>

        <?php 
        // Filter pesanan sesuai tab aktif
        $pesanan_tampil = array_filter($list_pesanan, function($item) use ($tab_aktif) {
            if ($tab_aktif === 'semua') return true;
            return $item['kategori_tab'] === $tab_aktif;
        });
        ?>

        <?php if(!empty($pesanan_tampil)) { ?>
            <?php foreach($pesanan_tampil as $row) { 
                $st_raw = strtolower(trim($row['status_pesanan'] ?? ''));
                $tgl_dibuat = strtotime($row['tanggal_pesan']);
                $is_selesai = ($st_raw === 'selesai');

                // Tentukan step level untuk tracker: 1: Masuk, 2: Verifikasi, 3: DP, 4: Pasang, 5: Selesai
                $step_level = 1;
                if ($st_raw === 'disetujui') {
                    $step_level = 2;
                } elseif ($st_raw === 'desain' || $row['status_pembayaran'] === 'Terkonfirmasi DP') {
                    $step_level = 3;
                } elseif ($st_raw === 'pemasangan' || $st_raw === 'produksi') {
                    $step_level = 4;
                } elseif ($is_selesai) {
                    $step_level = 5;
                }
            ?>
                <!-- KARTU PESANAN BISA DI-KLIK UNTUK MENUJU DETAIL PROSES -->
                <div class="pesanan-card" onclick="location.href='paketaktif.php?id=<?= $row['id_pesanan']; ?>'">
                    <div class="pesanan-img">
                        <img src="<?= htmlspecialchars(get_image_url($row['gambar_utama'])); ?>" alt="Produk">
                    </div>
                    
                    <div class="pesanan-info">
                        <div class="pesanan-header">
                            <h3><?= htmlspecialchars($row['nama_produk']); ?></h3>
                            <div class="meta-id-date">
                                <span class="meta-id">#<?= $row['id_pesanan']; ?></span>
                                <span><i class="fa-regular fa-calendar-check"></i> <?= date('d M Y, H:i', $tgl_dibuat); ?> WIB</span>
                            </div>
                        </div>

                        <div class="detail-meta-inline">
                            <span><i class="fa-solid fa-ruler-combined" style="color: var(--primary);"></i> <?= $row['luas_m2'] ?? ($row['luas'] ?? '-'); ?> m²</span>
                            <span>&bull;</span>
                            <span class="harga-item">Rp<?= number_format($row['total_harga'], 0, ',', '.'); ?></span>
                        </div>

                        <!-- MINI TIMELINE PROGRESS ESTETIK -->
                        <div class="card-timeline">
                            <div class="timeline-step <?= ($step_level > 1 ? 'completed' : ($step_level === 1 ? 'current' : '')); ?>">
                                <div class="step-dot"><i class="fa-solid fa-check"></i></div>
                                <span>Masuk</span>
                            </div>
                            <div class="timeline-line <?= ($step_level >= 2 ? 'active' : ''); ?>"></div>
                            <div class="timeline-step <?= ($step_level > 2 ? 'completed' : ($step_level === 2 ? 'current' : '')); ?>">
                                <div class="step-dot"><i class="fa-solid fa-check"></i></div>
                                <span>Verifikasi</span>
                            </div>
                            <div class="timeline-line <?= ($step_level >= 3 ? 'active' : ''); ?>"></div>
                            <div class="timeline-step <?= ($step_level > 3 ? 'completed' : ($step_level === 3 ? 'current' : '')); ?>">
                                <div class="step-dot"><i class="fa-solid fa-check"></i></div>
                                <span>DP</span>
                            </div>
                            <div class="timeline-line <?= ($step_level >= 4 ? 'active' : ''); ?>"></div>
                            <div class="timeline-step <?= ($step_level > 4 ? 'completed' : ($step_level === 4 ? 'current' : '')); ?>">
                                <div class="step-dot"><i class="fa-solid fa-check"></i></div>
                                <span>Pemasangan</span>
                            </div>
                            <div class="timeline-line <?= ($step_level >= 5 ? 'active' : ''); ?>"></div>
                            <div class="timeline-step <?= ($step_level >= 5 ? 'completed' : ''); ?>">
                                <div class="step-dot"><i class="fa-solid fa-check"></i></div>
                                <span>Selesai</span>
                            </div>
                        </div>


                    </div>

                    <div class="pesanan-action" onclick="event.stopPropagation();">
                        <?php 
                        if($row['status_pesanan'] == 'Disetujui') {
                            echo '<div class="badge badge-acc"><i class="fa-solid fa-check-circle"></i> Disetujui Admin</div>';
                        } elseif($is_selesai) {
                            echo '<div class="badge badge-lunas"><i class="fa-solid fa-circle-check"></i> Pesanan Selesai</div>';
                        } else {
                            echo '<div class="badge badge-proses"><i class="fa-solid fa-clock"></i> Sedang Diproses</div>';
                        }

                        // Jika pesanan sudah Selesai, status pembayaran tidak perlu ditampilkan lagi karena sudah rampung seluruhnya
                        if(!$is_selesai) {
                            if($row['status_pembayaran'] == 'Terkonfirmasi DP' || strtolower($row['status_pembayaran']) == 'lunas') {
                                echo '<div class="badge badge-lunas"><i class="fa-solid fa-money-bill-wave"></i> DP / Lunas</div>';
                            } elseif($row['status_pembayaran'] == 'Menunggu Konfirmasi') {
                                echo '<div class="badge badge-bayar"><i class="fa-solid fa-spinner fa-spin"></i> Cek Pembayaran</div>';
                            } else {
                                echo '<div class="badge badge-proses"><i class="fa-solid fa-wallet"></i> Belum Bayar</div>';
                            }
                        }
                        ?>

                        <div class="btn-action-group">
                            <a href="paketaktif.php?id=<?= $row['id_pesanan']; ?>" class="btn-lihat" style="background: var(--primary);" title="Lihat Rincian & Riwayat Alur">
                                <i class="fa-solid fa-bars-progress"></i> Detail & Riwayat
                            </a>
                            
                            <?php if ($is_selesai || $row['status_pembayaran'] === 'Lunas') { ?>
                                <a href="infopembayaran.php?id=<?= $row['id_pesanan']; ?>#menu-ulasan" class="btn-lihat" style="background: #f59e0b;" title="Beri Penilaian & Ulasan Produk">
                                    <i class="fa-solid fa-star"></i> Beri Ulasan
                                </a>
                            <?php } else { ?>
                                <a href="infopembayaran.php?id=<?= $row['id_pesanan']; ?>" class="btn-lihat" style="background: #475569;" title="Menu Pembayaran / Upload Bukti">
                                    <i class="fa-solid fa-wallet"></i> Pembayaran
                                </a>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="empty-state animate-scale-in">
                <i class="fa-solid fa-box-open"></i>
                <?php if ($count_semua === 0) { ?>
                    <h3>Belum Ada Pesanan yang Dibuat</h3>
                    <p>Mulai wujudkan furnitur idaman Anda bersama Teguh Furniture sekarang juga.</p>
                    <a href="home.php" class="tf-btn-modern">
                        <i class="fa-solid fa-store"></i> Belanja Koleksi Kami
                    </a>
                <?php } elseif ($tab_aktif === 'proses') { ?>
                    <h3>Tidak Ada Pesanan yang Sedang Diproses</h3>
                    <p>Semua pesanan Anda saat ini sudah selesai dikerjakan.</p>
                    <a href="?tab=selesai" class="tf-btn-modern">
                        <i class="fa-solid fa-circle-check"></i> Lihat Pesanan Selesai
                    </a>
                <?php } else { ?>
                    <h3>Belum Ada Pesanan yang Selesai</h3>
                    <p>Pesanan Anda yang sedang dikerjakan dapat dipantau di tab Sedang Diproses.</p>
                    <a href="?tab=proses" class="tf-btn-modern">
                        <i class="fa-solid fa-clock-rotate-left"></i> Lihat Pesanan Diproses
                    </a>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <!-- Mobile Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav">
        <a href="home.php">
            <i class="fa-solid fa-house"></i>
            <span>Beranda</span>
        </a>
        <a href="keranjang.php">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>Keranjang</span>
        </a>
        <a href="paketku.php" class="active">
            <i class="fa-solid fa-receipt"></i>
            <span>Pesanan</span>
        </a>
        <a href="chat.php">
            <i class="fa-solid fa-comments"></i>
            <span>Chat</span>
        </a>
        <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>Keluar</span>
        </a>
    </nav>
</body>
</html>
