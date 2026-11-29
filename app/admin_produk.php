<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN KETAT ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// === FITUR 1: HAPUS PRODUK SEPENUHNYA (HARD DELETE) ===
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    
    // 1. Ambil nama gambar produk utama
    $q_gbr = db_query($koneksi, "SELECT gambar_utama FROM produk WHERE id_produk = '$id_hapus'");
    if ($q_gbr && db_num_rows($q_gbr) > 0) {
        $data_gbr = db_fetch_assoc($q_gbr);
        if (!empty($data_gbr['gambar_utama']) && file_exists("images/" . $data_gbr['gambar_utama'])) {
            @unlink("images/" . $data_gbr['gambar_utama']);
        }
    }
    
    // 2. Hapus file fisik gambar opsi produk
    $q_gbr_opsi = db_query($koneksi, "SELECT gambar_opsi FROM opsi_produk WHERE id_produk = '$id_hapus'");
    if ($q_gbr_opsi && db_num_rows($q_gbr_opsi) > 0) {
        while ($data_opsi = db_fetch_assoc($q_gbr_opsi)) {
            if (!empty($data_opsi['gambar_opsi']) && file_exists("images/" . $data_opsi['gambar_opsi'])) {
                @unlink("images/" . $data_opsi['gambar_opsi']);
            }
        }
    }
    
    // 3. Bersihkan data relasi (opsi produk, ulasan produk, keranjang)
    db_query($koneksi, "DELETE FROM opsi_produk WHERE id_produk = '$id_hapus'");
    db_query($koneksi, "DELETE FROM ulasan_produk WHERE id_produk = '$id_hapus'");
    db_query($koneksi, "DELETE FROM keranjang WHERE id_produk = '$id_hapus'");
    
    // 4. Hapus data produk dari tabel produk
    $del = db_query($koneksi, "DELETE FROM produk WHERE id_produk = '$id_hapus'");
    
    if ($del) {
        echo "<script>alert('Produk berhasil dihapus sepenuhnya beserta asetnya!'); window.location.href='admin_produk.php';</script>";
    } else {
        echo "<script>alert('Gagal menghapus produk: Masih ada riwayat pesanan terkait.'); window.location.href='admin_produk.php';</script>";
    }
    exit;
}

// === FITUR 2: ARSIPKAN PRODUK (SOLDOUT) / AKTIFKAN KEMBALI ===
if (isset($_GET['toggle_arsip'])) {
    $id_toggle = intval($_GET['toggle_arsip']);
    $status_target = db_escape($koneksi, $_GET['status'] ?? 'arsip');
    
    db_query($koneksi, "UPDATE produk SET status_produk = '$status_target' WHERE id_produk = '$id_toggle'");
    header("Location: admin_produk.php?filter=" . ($status_target === 'arsip' ? 'arsip' : 'aktif'));
    exit;
}

// Filter Tab Produk (Semua, Aktif, Arsip/Sold Out)
$filter = isset($_GET['filter']) ? db_escape($koneksi, $_GET['filter']) : 'aktif';
$where_clause = "";
if ($filter === 'aktif') {
    $where_clause = "WHERE COALESCE(status_produk, 'aktif') = 'aktif'";
} elseif ($filter === 'arsip') {
    $where_clause = "WHERE status_produk = 'arsip'";
}

$query_produk = db_query($koneksi, "SELECT * FROM produk $where_clause ORDER BY id_produk DESC");

// Hitung total untuk badge tab
$count_aktif = db_fetch_assoc(db_query($koneksi, "SELECT COUNT(*) as total FROM produk WHERE COALESCE(status_produk, 'aktif') = 'aktif'"))['total'] ?? 0;
$count_arsip = db_fetch_assoc(db_query($koneksi, "SELECT COUNT(*) as total FROM produk WHERE status_produk = 'arsip'"))['total'] ?? 0;
$count_semua = db_fetch_assoc(db_query($koneksi, "SELECT COUNT(*) as total FROM produk"))['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/modern-theme.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="js/page-transitions.js" defer></script>
    <style>
        body { background-color: #f7f9f7; color: #2b332c; margin: 0; }
        
        .topbar {
            background: #ffffff;
            padding: 16px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e5eee7;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        }
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-area img { height: 48px; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.2; }
        .logo-text .title { font-weight: 800; font-size: 1.2rem; color: var(--primary); text-transform: uppercase; letter-spacing: 0.5px; }
        .logo-text .owner { font-size: 0.88rem; font-weight: 600; color: #374151; }
        
        .container { max-width: 1200px; margin: 0 auto; padding: 30px 24px; }

        .header-action {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .admin-menu {
            display: flex;
            gap: 10px;
            background-color: #ffffff;
            padding: 8px;
            border-radius: 99px;
            border: 1px solid #e5eee7;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
        }
        .menu-item {
            padding: 9px 22px;
            border-radius: 99px;
            text-decoration: none;
            color: #526155;
            font-weight: 700;
            font-size: 0.92rem;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: 0.25s;
        }
        .menu-item:hover { background-color: #f1f5f2; color: var(--primary); }
        .menu-item.active { background-color: var(--primary); color: #ffffff; }

        .btn-tambah {
            background-color: var(--primary);
            color: #ffffff !important;
            text-decoration: none;
            padding: 11px 24px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 14px var(--primary-glow);
            transition: 0.25s;
        }
        .btn-tambah:hover { background-color: var(--primary-hover); transform: translateY(-2px); }

        /* FILTER TABS (AKTIF, ARSIP / SOLDOUT, SEMUA) */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 24px;
            border-bottom: 1.5px solid #e5eee7;
            padding-bottom: 12px;
        }
        .filter-tab {
            text-decoration: none;
            padding: 8px 18px;
            border-radius: 99px;
            font-weight: 700;
            font-size: 0.9rem;
            color: #64748b;
            background: #ffffff;
            border: 1px solid #e2eae3;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }
        .filter-tab.active {
            background: #eef5eb;
            color: var(--primary);
            border-color: #b5cfa5;
        }
        .filter-count {
            background: rgba(0,0,0,0.06);
            padding: 2px 8px;
            border-radius: 99px;
            font-size: 0.8rem;
        }
        .filter-tab.active .filter-count {
            background: var(--primary);
            color: #fff;
        }

        /* PRODUCT CARDS */
        .product-card {
            background-color: #ffffff;
            border: 1.5px solid #edf2ed;
            border-radius: 18px;
            padding: 20px 24px;
            display: flex;
            gap: 24px;
            margin-bottom: 18px;
            transition: all 0.3s ease;
            position: relative;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            align-items: center;
        }
        .product-card:hover {
            border-color: #b5cfa5;
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(45, 64, 30, 0.08);
        }
        .product-card.is-arsip {
            opacity: 0.82;
            background-color: #fafafa;
            border-color: #e5e5e5;
        }

        .product-img {
            width: 140px;
            height: 140px;
            background-color: #f7faf7;
            border-radius: 14px;
            overflow: hidden;
            flex-shrink: 0;
            border: 1px solid #edf2ed;
            position: relative;
        }
        .product-img img { width: 100%; height: 100%; object-fit: cover; }
        
        .soldout-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            background: rgba(220, 38, 38, 0.9);
            color: #ffffff;
            padding: 4px 10px;
            border-radius: 99px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .product-info { flex: 1; display: flex; flex-direction: column; }
        .product-info h3 { font-size: 1.35rem; color: #1a2217; font-weight: 800; margin: 0 0 6px 0; }
        .product-info .price { font-size: 1.4rem; color: var(--primary); font-weight: 800; margin-bottom: 10px; }
        .product-info .desc { font-size: 0.92rem; color: #526155; line-height: 1.6; margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }

        /* BUTTON ACTIONS FOR ADMIN */
        .admin-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-width: 160px;
            align-items: flex-end;
        }
        .btn-act {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
            width: 100%;
            justify-content: center;
        }
        .btn-act-view { background: #f1f5f2; color: #2d401e; border: 1px solid #d9e3db; }
        .btn-act-view:hover { background: var(--primary); color: #ffffff; }

        .btn-act-edit { background: #e0f2fe; color: #0369a1; }
        .btn-act-edit:hover { background: #0284c7; color: #ffffff; }

        .btn-act-arsip { background: #fef3c7; color: #92400e; }
        .btn-act-arsip:hover { background: #d97706; color: #ffffff; }

        .btn-act-aktif { background: #dcfce7; color: #166534; }
        .btn-act-aktif:hover { background: #16a34a; color: #ffffff; }

        .btn-act-delete { background: #fee2e2; color: #dc2626; }
        .btn-act-delete:hover { background: #ef4444; color: #ffffff; }

        .empty-state { text-align: center; padding: 60px 20px; background: #ffffff; border-radius: 18px; color: #64748b; margin-top: 20px; border: 1px solid #edf2ed; }
        .empty-state i { font-size: 3.5rem; color: #cbdad0; margin-bottom: 16px; }

        @media (max-width: 768px) {
            .product-card { flex-direction: column; align-items: flex-start; }
            .admin-actions { width: 100%; flex-direction: row; flex-wrap: wrap; }
            .btn-act { flex: 1; }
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
                <span class="owner">Panel Admin Utama</span>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 15px;">
            <a href="home.php" target="_blank" style="font-size: 0.9rem; font-weight: 700; color: var(--primary); text-decoration: none; padding: 6px 14px; background: #eef5eb; border-radius: 99px;">
                <i class="fa-solid fa-eye"></i> Pratinjau Toko
            </a>
            <a href="logout.php" style="color: #ef4444; text-decoration: none; font-size: 1.25rem;" title="Keluar">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </div>

    <div class="container animate-enter">
        <div class="header-action">
            <div class="admin-menu">
                <a href="admin_home.php" class="menu-item"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="admin_produk.php" class="menu-item active"><i class="fa-solid fa-box-open"></i> Produk</a>
                <a href="admin_datapesanan.php" class="menu-item"><i class="fa-solid fa-clipboard-list"></i> Data Pesanan</a>
                <a href="admin_ulasan.php" class="menu-item"><i class="fa-solid fa-star"></i> Ulasan</a>
                <a href="admin_banner.php" class="menu-item"><i class="fa-solid fa-images"></i> Kelola Banner</a>
            </div>

            <a href="admin_tambahproduk.php" class="btn-tambah"><i class="fa-solid fa-plus"></i> Tambah Produk Baru</a>
        </div>

        <!-- FILTER TAB STATUS PRODUK -->
        <div class="filter-tabs">
            <a href="admin_produk.php?filter=aktif" class="filter-tab <?= $filter === 'aktif' ? 'active' : ''; ?>">
                <i class="fa-solid fa-box-archive"></i> Produk Aktif / Dijual
                <span class="filter-count"><?= $count_aktif; ?></span>
            </a>
            <a href="admin_produk.php?filter=arsip" class="filter-tab <?= $filter === 'arsip' ? 'active' : ''; ?>">
                <i class="fa-solid fa-tags"></i> Diarsipkan (Sold Out / Habis)
                <span class="filter-count"><?= $count_arsip; ?></span>
            </a>
            <a href="admin_produk.php?filter=semua" class="filter-tab <?= $filter === 'semua' ? 'active' : ''; ?>">
                <i class="fa-solid fa-list-check"></i> Semua Produk
                <span class="filter-count"><?= $count_semua; ?></span>
            </a>
        </div>

        <div class="product-list">
            <?php 
            if(db_num_rows($query_produk) > 0) {
                while($row = db_fetch_assoc($query_produk)) { 
                    $is_arsip = ($row['status_produk'] ?? 'aktif') === 'arsip';
            ?>
                <div class="product-card <?= $is_arsip ? 'is-arsip' : ''; ?>">
                    <div class="product-img">
                        <img src="<?= htmlspecialchars(get_image_url($row['gambar_utama'])); ?>" alt="<?= htmlspecialchars($row['nama_produk']); ?>">
                        <?php if ($is_arsip): ?>
                            <span class="soldout-badge"><i class="fa-solid fa-ban"></i> Habis / Arsip</span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="product-info">
                        <h3>
                            <?= htmlspecialchars($row['nama_produk']); ?>
                            <?php if ($is_arsip): ?>
                                <span style="font-size: 0.8rem; color: #dc2626; font-weight: 700; background: #fee2e2; padding: 2px 8px; border-radius: 99px;">Diarsipkan dari Toko</span>
                            <?php endif; ?>
                        </h3>
                        
                        <div class="price">Rp<?= number_format($row['harga_dasar'], 0, ',', '.'); ?> <span style="font-size: 0.9rem; color: #64748b;">/ m²</span></div>
                        
                        <div class="desc">
                            <?= nl2br(htmlspecialchars($row['deskripsi_singkat'])); ?>
                        </div>
                    </div>

                    <div class="admin-actions">
                        <a href="admin_detail_produk.php?id=<?= $row['id_produk']; ?>" class="btn-act btn-act-view">
                            <i class="fa-solid fa-eye"></i> Detail
                        </a>
                        <a href="admin_editproduk.php?id=<?= $row['id_produk']; ?>" class="btn-act btn-act-edit">
                            <i class="fa-solid fa-pen-to-square"></i> Edit
                        </a>

                        <?php if (!$is_arsip): ?>
                            <!-- TOMBOL ARSIPKAN (HABIS / SOLDOUT) -->
                            <a href="admin_produk.php?toggle_arsip=<?= $row['id_produk']; ?>&status=arsip" class="btn-act btn-act-arsip" onclick="return confirm('Arsipkan produk ini? Produk yang diarsipkan tidak akan tampil di etalase toko pelanggan.');" title="Sembunyikan produk karena stok habis">
                                <i class="fa-solid fa-box-archive"></i> Arsipkan (Habis)
                            </a>
                        <?php else: ?>
                            <!-- TOMBOL AKTIFKAN KEMBALI -->
                            <a href="admin_produk.php?toggle_arsip=<?= $row['id_produk']; ?>&status=aktif" class="btn-act btn-act-aktif" onclick="return confirm('Aktifkan kembali produk ini ke etalase toko?');">
                                <i class="fa-solid fa-check"></i> Munculkan Kembali
                            </a>
                        <?php endif; ?>

                        <!-- TOMBOL HAPUS SEPENUHNYA (HARD DELETE DENGAN ASSET CLEANUP) -->
                        <a href="admin_produk.php?hapus=<?= $row['id_produk']; ?>" class="btn-act btn-act-delete" onclick="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus produk ini sepenuhnya dari database beserta seluruh file gambar opsinya?');">
                            <i class="fa-solid fa-trash-can"></i> Hapus
                        </a>
                    </div>
                </div>
            <?php 
                } 
            } else { 
            ?>
                <div class="empty-state animate-scale-in">
                    <i class="fa-solid fa-box-open"></i>
                    <h3 style="margin: 0 0 6px 0; color: #1a2217;">Tidak Ada Produk Dalam Kategori Ini</h3>
                    <p style="margin: 0 0 16px 0;">Silakan pilih tab kategori lain atau tambahkan produk baru ke katalog toko Anda.</p>
                    <a href="admin_tambahproduk.php" class="btn-tambah" style="margin: 0 auto; display: inline-flex;">
                        <i class="fa-solid fa-plus"></i> Tambah Produk Sekarang
                    </a>
                </div>
            <?php } ?>
        </div>
    </div>
</body>
</html>
