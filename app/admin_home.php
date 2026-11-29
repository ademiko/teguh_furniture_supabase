<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN KETAT ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// === AMBIL DATA STATISTIK DARI DATABASE ===
// 1. Pesanan Baru (Belum di-ACC)
$q_new_orders = db_query($koneksi, "SELECT COUNT(*) as total FROM pesanan WHERE status_pesanan = 'Sedang Diproses'");
$new_orders = db_fetch_assoc($q_new_orders)['total'];

// 2. Total Pesanan
$q_all_orders = db_query($koneksi, "SELECT COUNT(*) as total FROM pesanan");
$all_orders = db_fetch_assoc($q_all_orders)['total'];

// 3. Total Pemasukan (DP + Cicilan yang Terkonfirmasi)
$q_dp = db_query($koneksi, "SELECT SUM(nominal_dp) as total FROM pesanan WHERE status_pembayaran IN ('Terkonfirmasi DP', 'Lunas')");
$dp_masuk = db_fetch_assoc($q_dp)['total'];
if(!$dp_masuk) $dp_masuk = 0;

// PERBAIKAN: Status cicilan di database adalah 'Diterima'
$q_cicilan = db_query($koneksi, "SELECT SUM(nominal_cicilan) as total FROM riwayat_cicilan WHERE status_cicilan = 'Diterima'");
$cicilan_masuk = 0;
if($q_cicilan) {
    $row_c = db_fetch_assoc($q_cicilan);
    $cicilan_masuk = $row_c['total'] ? $row_c['total'] : 0;
}
$revenue = $dp_masuk + $cicilan_masuk;

// 4. Ambil Data Rincian Pemasukan untuk Modal (Pop-up)
$rincian_pemasukan = [];
$q_rincian_dp = db_query($koneksi, "SELECT id_pesanan, nominal_dp as nominal, 'DP' as jenis, tanggal_pesan as tanggal FROM pesanan WHERE status_pembayaran IN ('Terkonfirmasi DP', 'Lunas') AND nominal_dp > 0");
if($q_rincian_dp) {
    while($r = db_fetch_assoc($q_rincian_dp)) {
        $rincian_pemasukan[] = $r;
    }
}
$q_rincian_cicilan = db_query($koneksi, "SELECT id_pesanan, nominal_cicilan as nominal, CONCAT('Cicilan ke-', cicilan_ke) as jenis, tanggal_upload as tanggal FROM riwayat_cicilan WHERE status_cicilan = 'Diterima'");
if($q_rincian_cicilan) {
    while($r = db_fetch_assoc($q_rincian_cicilan)) {
        $rincian_pemasukan[] = $r;
    }
}
// Urutkan rincian dari yang terbaru berdasarkan tanggal
usort($rincian_pemasukan, function($a, $b) {
    return strtotime($b['tanggal']) <=> strtotime($a['tanggal']);
});

// 5. Data untuk Grafik (Gabungan DP dan Cicilan Harian)
$labels_chart = [];
$data_chart = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    // Ubah nama hari ke bahasa Indonesia
    $hari_inggris = date('D', strtotime($date));
    $hari_indo = ['Mon'=>'Senin', 'Tue'=>'Selasa', 'Wed'=>'Rabu', 'Thu'=>'Kamis', 'Fri'=>'Jumat', 'Sat'=>'Sabtu', 'Sun'=>'Minggu'];
    $labels_chart[] = $hari_indo[$hari_inggris]; 
    
    // Cek Pemasukan DP di hari tersebut
    $q_dp_hari = db_query($koneksi, "SELECT SUM(nominal_dp) as total FROM pesanan WHERE DATE(tanggal_pesan) = '$date' AND status_pembayaran IN ('Terkonfirmasi DP', 'Lunas')");
    $dp_hari = $q_dp_hari ? (db_fetch_assoc($q_dp_hari)['total'] ?? 0) : 0;

    // Cek Pemasukan Cicilan di hari tersebut
    $q_cicilan_hari = db_query($koneksi, "SELECT SUM(nominal_cicilan) as total FROM riwayat_cicilan WHERE DATE(tanggal_upload) = '$date' AND status_cicilan = 'Diterima'");
    $cicilan_hari = $q_cicilan_hari ? (db_fetch_assoc($q_cicilan_hari)['total'] ?? 0) : 0;

    // Total pemasukan harian
    $data_chart[] = $dp_hari + $cicilan_hari;
}

// 6. Total Produk
$q_products = db_query($koneksi, "SELECT COUNT(*) as total FROM produk");
$total_products = db_fetch_assoc($q_products)['total'];

// 7. Ambil Data Produk Terlaris (Peringkat 1, 2, 3 saja)
$q_top_products = db_query($koneksi, "
    SELECT pr.id_produk, pr.nama_produk, pr.gambar_utama, pr.harga_dasar, pr.harga_display,
           COUNT(ps.id_pesanan) as total_terjual
    FROM produk pr
    LEFT JOIN pesanan ps ON pr.id_produk = ps.id_produk
    GROUP BY pr.id_produk, pr.nama_produk, pr.gambar_utama, pr.harga_dasar, pr.harga_display
    ORDER BY total_terjual DESC, pr.id_produk ASC
    LIMIT 3
");
$top_products = [];
if($q_top_products) {
    while($tp = db_fetch_assoc($q_top_products)) {
        $top_products[] = $tp;
    }
}

// === AMBIL DATA PESANAN YANG BUTUH TINDAKAN (Limit 5 terbaru) ===
$q_action_needed = db_query($koneksi, "SELECT * FROM pesanan WHERE status_pesanan = 'Sedang Diproses' OR status_pembayaran = 'Menunggu Konfirmasi' OR status_pembayaran = 'Menunggu Konfirmasi Cicilan' ORDER BY tanggal_pesan DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/modern-theme.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="js/page-transitions.js" defer></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; }
        
        /* === TOP BAR === */
        .topbar {
            background-color: #e5e5e5;
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 3px solid #d1d1d1;
        }
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-area img { height: 50px; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.2; }
        .logo-text .title { font-weight: 900; font-size: 1.2rem; color: #4b5e2d; text-transform: uppercase;}
        .logo-text .owner { font-size: 0.9rem; font-weight: 600; color: #111; }
        .logo-text .address { font-size: 0.8rem; color: #555; }
        .topbar-icon { font-size: 1.5rem; color: #4b5e2d; cursor: pointer; transition: 0.3s;}
        .topbar-icon:hover { transform: rotate(90deg); }

        /* === MAIN CONTAINER === */
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }

        /* === MENU NAVIGASI (TAB) === */
        .admin-menu {
            display: flex;
            gap: 15px;
            background-color: #e5e5e5;
            padding: 10px;
            border-radius: 10px;
            margin-bottom: 25px;
            overflow-x: auto;
        }
        .menu-item {
            padding: 10px 25px;
            border-radius: 8px;
            text-decoration: none;
            color: #555;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.3s;
        }
        .menu-item:hover { background-color: #d1d1d1; }
        .menu-item.active { background-color: #4b5e2d; color: #fff; }

        /* === GRID LAYOUT UTAMA === */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        /* === AREA KIRI (Statistik & Grafik) === */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        .card {
            background-color: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.03);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 5px solid #ccc;
            text-decoration: none;
            color: inherit;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.08);
        }
        .card.card-orange { border-color: #e67e22; }
        .card.card-blue { border-color: #3498db; }
        .card.card-green { border-color: #4b5e2d; }
        .card.card-gold { border-color: #b58550; }
        .card.card-gold:hover { transform: translateY(-4px); box-shadow: 0 10px 20px rgba(181, 133, 80, 0.25); }
        
        .card-info h4 { font-size: 0.9rem; color: #888; text-transform: uppercase; margin-bottom: 5px; }
        .card-info h2 { font-size: 2rem; color: #111; font-weight: 900; }
        .card-icon {
            width: 50px; height: 50px;
            border-radius: 50%;
            display: flex; justify-content: center; align-items: center;
            font-size: 1.5rem; color: #fff;
        }
        .bg-orange { background-color: #e67e22; }
        .bg-blue { background-color: #3498db; }
        .bg-green { background-color: #4b5e2d; }
        .bg-gold { background-color: #b58550; }

        .chart-box {
            background-color: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.03);
        }
        .chart-box h3 { font-size: 1.1rem; color: #111; margin-bottom: 15px; }

        /* === AREA KANAN (Tabel Tindakan & Produk) === */
        .side-box {
            background-color: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.03);
            margin-bottom: 20px;
        }
        .side-box h3 { font-size: 1.1rem; color: #111; margin-bottom: 15px; display: flex; justify-content: space-between;}
        
        /* Tabel Action */
        .action-list { display: flex; flex-direction: column; gap: 10px; }
        .action-item {
            background-color: #f8f9fa;
            border-radius: 8px; padding: 12px;
            border-left: 4px solid #e74c3c;
            display: flex; justify-content: space-between; align-items: center;
        }
        .action-item.wait-pay { border-color: #f1c40f; }
        .action-text h5 { font-size: 0.95rem; color: #111; }
        .action-text p { font-size: 0.8rem; color: #666; margin-top: 3px;}
        .btn-action {
            background-color: #333; color: #fff; text-decoration: none;
            padding: 6px 12px; border-radius: 6px; font-size: 0.8rem; font-weight: bold;
            transition: 0.2s;
        }
        .btn-action:hover { background-color: #111; }

        /* === MODAL RINCIAN PEMASUKAN === */
        .modal {
            display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center;
        }
        .modal-content {
            background-color: #fff; padding: 25px; border-radius: 12px; width: 90%; max-width: 450px;
            max-height: 80vh; overflow-y: auto; box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            animation: fadeIn 0.3s;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 2px solid #eee; padding-bottom: 10px;}
        .modal-header h3 { font-size: 1.2rem; color: #111; }
        .close-btn { font-size: 1.5rem; cursor: pointer; color: #888; transition: 0.3s; }
        .close-btn:hover { color: #e74c3c; }
        .rincian-list { display: flex; flex-direction: column; gap: 10px; }
        .rincian-item { display: flex; justify-content: space-between; padding: 12px; background-color: #f8f9fa; border-left: 4px solid #b58550; border-radius: 6px; }
        .rincian-kiri { display: flex; flex-direction: column; }
        .rincian-kiri strong { font-size: 1rem; color: #333; }
        .rincian-kiri span { font-size: 0.85rem; color: #666; font-weight: 600; margin-top: 3px; }
        .rincian-kanan { font-weight: 900; color: #2ecc71; display: flex; align-items: center; font-size: 1.05rem;}

        @media (max-width: 900px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>

    <div class="topbar">
        <div class="logo-area">
            <img src="images/logo.png" alt="Logo">
            <div class="logo-text">
                <span class="title">Teguh Furniture</span>
                <span class="owner">Teguh (Admin Utama)</span>
                <span class="address">Jl. Ronggo, Kebumen</span>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 15px;">
            <a href="home.php" style="font-size: 0.88rem; font-weight: 700; color: #384e1b; text-decoration: none; padding: 6px 14px; background: #eef5eb; border-radius: 99px; display: inline-flex; align-items: center; gap: 6px;">
                <i class="fa-solid fa-eye"></i> Pratinjau Toko
            </a>
            <a href="logout.php" style="color: inherit; text-decoration: none;" title="Logout">
                <i class="fa-solid fa-right-from-bracket topbar-icon" style="color: #e74c3c;"></i>
            </a>
        </div>
        </div>

    <div class="container">
        
        <div class="admin-menu">
            <a href="#" class="menu-item active"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="admin_produk.php" class="menu-item"><i class="fa-solid fa-box-open"></i> Produk</a>
            <a href="admin_datapesanan.php" class="menu-item"><i class="fa-solid fa-clipboard-list"></i> Data Pesanan</a>
            <a href="admin_ulasan.php" class="menu-item"><i class="fa-solid fa-star"></i> Ulasan</a>
            <a href="admin_banner.php" class="menu-item"><i class="fa-solid fa-images"></i> Kelola Banner</a>
            
            <a href="cetak_laporan.php" target="_blank" class="menu-item" style="margin-left: auto; background-color: #e74c3c; color: white; border: none; box-shadow: 0 2px 5px rgba(231,76,60,0.4);"><i class="fa-solid fa-file-pdf"></i> Download Rekap PDF</a>
            </div>

        <div class="dashboard-grid">
            
            <div class="left-col">
                <div class="stats-cards">
                    <!-- 1. PESANAN BARU (KLIK KE DATA PESANAN FILTER BARU) -->
                    <a href="admin_datapesanan.php?status=baru" class="card card-orange" title="Klik untuk lihat pesanan baru">
                        <div class="card-info">
                            <h4>Pesanan Baru</h4>
                            <h2><?= $new_orders; ?></h2>
                        </div>
                        <div class="card-icon bg-orange"><i class="fa-solid fa-bell"></i></div>
                    </a>

                    <!-- 2. TOTAL PESANAN (KLIK KE SEMUA DATA PESANAN) -->
                    <a href="admin_datapesanan.php" class="card card-blue" title="Klik untuk lihat semua data pesanan">
                        <div class="card-info">
                            <h4>Total Pesanan</h4>
                            <h2><?= $all_orders; ?></h2>
                        </div>
                        <div class="card-icon bg-blue"><i class="fa-solid fa-cart-flatbed"></i></div>
                    </a>
                    
                    <!-- 3. TOTAL PEMASUKAN (KLIK UNTUK BUKA MODAL RINCIAN) -->
                    <div class="card card-gold" onclick="document.getElementById('modalRincian').style.display='flex'" title="Klik untuk lihat rincian transaksi DP & cicilan">
                        <div class="card-info">
                            <h4>Total Pemasukan</h4>
                            <h2>Rp<?= number_format($revenue, 0, ',', '.'); ?></h2>
                        </div>
                        <div class="card-icon bg-gold"><i class="fa-solid fa-wallet"></i></div>
                    </div>

                    <!-- 4. TOTAL PRODUK (KLIK KE KELOLA PRODUK) -->
                    <a href="admin_produk.php" class="card card-green" title="Klik untuk kelola katalog produk">
                        <div class="card-info">
                            <h4>Total Produk</h4>
                            <h2><?= $total_products; ?></h2>
                        </div>
                        <div class="card-icon bg-green"><i class="fa-solid fa-couch"></i></div>
                    </a>
                </div>

                <div class="chart-box">
                    <h3>Grafik Pendapatan (DP & Cicilan)</h3>
                    <canvas id="revenueChart" height="100"></canvas>
                </div>
            </div>

            <div class="right-col">
                
                <div class="side-box">
                    <h3>Butuh Tindakan <i class="fa-solid fa-circle-exclamation" style="color:#e74c3c;"></i></h3>
                    <div class="action-list">
                        <?php 
                        if(db_num_rows($q_action_needed) > 0) {
                            while($act = db_fetch_assoc($q_action_needed)) { 
                                // Tentukan warna dan teks berdasarkan status
                                $is_payment = ($act['status_pembayaran'] == 'Menunggu Konfirmasi' || $act['status_pembayaran'] == 'Menunggu Konfirmasi Cicilan');
                                $border_class = $is_payment ? 'wait-pay' : '';
                                $status_text = $is_payment ? 'Cek Bukti Transfer' : 'Menunggu ACC Admin';
                        ?>
                            <div class="action-item <?= $border_class; ?>">
                                <div class="action-text">
                                    <h5>#<?= $act['id_pesanan']; ?> - <?= htmlspecialchars($act['username']); ?></h5>
                                    <p><?= $status_text; ?></p>
                                </div>
                                <a href="admin_datapesanan.php" class="btn-action">Proses</a>
                            </div>
                        <?php 
                            }
                        } else {
                            echo "<p style='color:#888; font-size:0.9rem; text-align:center;'>Semua pesanan sudah ditangani.</p>";
                        }
                        ?>
                    </div>
                </div>

                <div class="side-box">
                    <h3>Produk Terlaris <i class="fa-solid fa-crown" style="color:#f39c12;"></i></h3>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php if(!empty($top_products)) { 
                            foreach($top_products as $index => $tp) {
                                $rank = $index + 1;
                                $rank_bg = $rank == 1 ? '#f39c12' : ($rank == 2 ? '#95a5a6' : ($rank == 3 ? '#cd7f32' : '#e0e0e0'));
                                $rank_color = $rank <= 3 ? '#fff' : '#555';
                                $img_url = !empty($tp['gambar_utama']) ? get_image_url($tp['gambar_utama']) : '';
                        ?>
                            <div style="display:flex; gap:12px; align-items:center; padding: 8px; border-radius: 8px; background-color: #fafbfc; border: 1px solid #f0f0f0;">
                                <div style="position: relative; width:54px; height:54px; flex-shrink: 0;">
                                    <?php if(!empty($img_url)) { ?>
                                        <img src="<?= htmlspecialchars($img_url); ?>" alt="<?= htmlspecialchars($tp['nama_produk']); ?>" style="width:100%; height:100%; object-fit:cover; border-radius:8px; border:1px solid #e5e7eb;">
                                    <?php } else { ?>
                                        <div style="width:100%; height:100%; background-color:#eef2f5; border-radius:8px; display:flex; align-items:center; justify-content:center; color:#999; font-size:1.2rem;">
                                            <i class="fa-solid fa-couch"></i>
                                        </div>
                                    <?php } ?>
                                    <span style="position: absolute; top:-4px; left:-4px; background:<?= $rank_bg ?>; color:<?= $rank_color ?>; font-size:0.65rem; font-weight:700; width:18px; height:18px; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:0 2px 4px rgba(0,0,0,0.15);">
                                        <?= $rank ?>
                                    </span>
                                </div>
                                <div style="flex:1; min-width: 0;">
                                    <a href="admin_detail_produk.php?id=<?= $tp['id_produk']; ?>" style="text-decoration:none; color:inherit;">
                                        <h4 style="font-size:0.9rem; color:#111; margin-bottom:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= htmlspecialchars($tp['nama_produk']); ?>">
                                            <?= htmlspecialchars($tp['nama_produk']); ?>
                                        </h4>
                                    </a>
                                    <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.8rem; color:#666;">
                                        <span style="color:#27ae60; font-weight:600;">
                                            <?= intval($tp['total_terjual']) ?> pesanan
                                        </span>
                                        <a href="admin_detail_produk.php?id=<?= $tp['id_produk']; ?>" style="color:#384e1b; font-size:0.75rem; text-decoration:none;">
                                            Detail <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php 
                            }
                        } else { 
                        ?>
                            <div style="text-align:center; padding: 20px; color:#888;">
                                <i class="fa-solid fa-box-open" style="font-size: 2rem; color:#ccc; margin-bottom: 8px;"></i>
                                <p style="font-size:0.85rem;">Belum ada data produk terlaris.</p>
                            </div>
                        <?php } ?>
                    </div>
                </div>

            </div>
        </div>

    </div>

    <div id="modalRincian" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fa-solid fa-file-invoice-dollar" style="color: #b58550;"></i> Rincian Pemasukan</h3>
                <span class="close-btn" onclick="document.getElementById('modalRincian').style.display='none'">&times;</span>
            </div>
            <div class="rincian-list">
                <?php if(count($rincian_pemasukan) > 0) { 
                    foreach($rincian_pemasukan as $rincian) { ?>
                    <div class="rincian-item">
                        <div class="rincian-kiri">
                            <strong>Pesanan #<?= $rincian['id_pesanan']; ?></strong>
                            <span>Status: <?= $rincian['jenis']; ?></span>
                        </div>
                        <div class="rincian-kanan">
                            + Rp<?= number_format($rincian['nominal'], 0, ',', '.'); ?>
                        </div>
                    </div>
                <?php } 
                } else { ?>
                    <p style="text-align: center; color: #888; padding: 20px;">Belum ada uang masuk.</p>
                <?php } ?>
            </div>
        </div>
    </div>

    <script>
        // Tangkap data dari PHP ke JavaScript
        const chartLabels = <?= json_encode($labels_chart); ?>;
        const chartData = <?= json_encode($data_chart); ?>;

        const ctx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Pemasukan (Rp)',
                    data: chartData, 
                    borderColor: '#b58550',
                    backgroundColor: 'rgba(181, 133, 80, 0.2)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4 // Bikin garisnya melengkung halus
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { 
                    y: { 
                        beginAtZero: true,
                        ticks: {
                            stepSize: 500000 // Fleksibel kelipatan 500.000
                        }
                    } 
                }
            }
        });

        // Tutup modal kalau user klik area luar kotak putih
        window.onclick = function(event) {
            let modal = document.getElementById('modalRincian');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }
    </script>
</body>
</html>
