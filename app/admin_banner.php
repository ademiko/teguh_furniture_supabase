<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN KETAT ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Pastikan tabel banner tersedia
$koneksi->exec("
    CREATE TABLE IF NOT EXISTS public.pengaturan_banner (
        id SERIAL PRIMARY KEY,
        posisi VARCHAR(50) UNIQUE NOT NULL,
        judul VARCHAR(255) DEFAULT '',
        subjudul VARCHAR(255) DEFAULT '',
        gambar VARCHAR(255) NOT NULL,
        link_url VARCHAR(255) DEFAULT '',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");
$koneksi->exec("
    INSERT INTO public.pengaturan_banner (posisi, judul, subjudul, gambar, link_url)
    VALUES 
        ('kiri', 'Koleksi Pilihan', 'Furnitur Kayu Pilihan', 'images/furniturkiri.png', '#koleksi'),
        ('kanan_atas', 'Furniture Minimalis', 'Desain Estetik Modern', 'images/kananatas.png', '#koleksi'),
        ('kanan_bawah', 'Dekorasi Estetik', 'Kualitas Terbaik', 'images/kananbawah.png', '#koleksi')
    ON CONFLICT (posisi) DO NOTHING
");

$pesan_sukses = "";
$pesan_error = "";

// PROSES UPDATE BANNER
if (isset($_POST['simpan_banner'])) {
    $posisi = $_POST['posisi'];
    $judul = trim($_POST['judul'] ?? '');
    $subjudul = trim($_POST['subjudul'] ?? '');
    $link_url = trim($_POST['link_url'] ?? '#koleksi');

    if (in_array($posisi, ['kiri', 'kanan_atas', 'kanan_bawah'])) {
        // Cek apakah ada file upload baru
        $update_gambar = false;
        $gambar_db = '';

        if (isset($_FILES['gambar_banner']) && !empty($_FILES['gambar_banner']['name'])) {
            $file = $_FILES['gambar_banner'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

            if (in_array($ext, $allowed)) {
                $nama_file = "banner_" . $posisi . "_" . time() . "." . $ext;
                $dest_path = "banner/" . $nama_file;
                $uploaded = simpan_gambar_upload($file['tmp_name'], $dest_path, $file['type'] ?? '');
                
                if ($uploaded) {
                    $gambar_db = $uploaded;
                    $update_gambar = true;
                } else {
                    $pesan_error = "Gagal mengunggah gambar. Pastikan format file sesuai.";
                }
            } else {
                $pesan_error = "Format file tidak didukung. Gunakan JPG, PNG, atau WebP.";
            }
        }

        if (empty($pesan_error)) {
            $judul_esc = db_escape($koneksi, $judul);
            $subjudul_esc = db_escape($koneksi, $subjudul);
            $link_url_esc = db_escape($koneksi, $link_url);

            if ($update_gambar) {
                $gambar_esc = db_escape($koneksi, $gambar_db);
                $sql = "UPDATE pengaturan_banner SET judul = '$judul_esc', subjudul = '$subjudul_esc', gambar = '$gambar_esc', link_url = '$link_url_esc', updated_at = NOW() WHERE posisi = '$posisi'";
            } else {
                $sql = "UPDATE pengaturan_banner SET judul = '$judul_esc', subjudul = '$subjudul_esc', link_url = '$link_url_esc', updated_at = NOW() WHERE posisi = '$posisi'";
            }

            $res = db_query($koneksi, $sql);
            if ($res) {
                $pesan_sukses = "Banner (" . ucwords(str_replace('_', ' ', $posisi)) . ") berhasil diperbarui!";
            } else {
                $pesan_error = "Gagal memperbarui data banner di database.";
            }
        }
    }
}

// AMBIL DATA BANNER TERKINI
$banner_data = [];
$res_banner = db_query($koneksi, "SELECT * FROM pengaturan_banner ORDER BY id ASC");
if ($res_banner) {
    while ($row = db_fetch_assoc($res_banner)) {
        $banner_data[$row['posisi']] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Banner Beranda - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/modern-theme.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; }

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

        .container { max-width: 1200px; margin: 0 auto; padding: 25px 20px; }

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
            white-space: nowrap;
        }
        .menu-item:hover { background-color: #d1d1d1; }
        .menu-item.active { background-color: #4b5e2d; color: #fff; }

        .page-header {
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .page-header h2 {
            font-size: 1.5rem;
            color: #2b3820;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .page-header p {
            color: #666;
            font-size: 0.95rem;
            margin-top: 4px;
        }

        .alert-box {
            padding: 14px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

        /* Grid Banner Cards */
        .banner-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }
        @media(max-width: 992px) {
            .banner-grid { grid-template-columns: 1fr; }
        }

        .banner-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .banner-card-header {
            padding: 16px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #edf2f7;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .banner-badge {
            font-size: 0.78rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 99px;
            background: #e2e8f0;
            color: #475569;
            text-transform: uppercase;
        }
        .banner-badge.kiri { background: #dbeafe; color: #1e40af; }
        .banner-badge.atas { background: #fef3c7; color: #92400e; }
        .banner-badge.bawah { background: #dcfce7; color: #166534; }

        .banner-img-preview {
            width: 100%;
            height: 200px;
            background: #f1f5f9;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .banner-img-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        .banner-card:hover .banner-img-preview img {
            transform: scale(1.03);
        }

        .banner-card-body {
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            flex: 1;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .form-group label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #475569;
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.9rem;
            outline: none;
            transition: border-color 0.2s;
        }
        .form-control:focus {
            border-color: #4b5e2d;
        }
        .btn-save {
            margin-top: auto;
            background: #4b5e2d;
            color: #fff;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.2s, transform 0.1s;
        }
        .btn-save:hover {
            background: #3c4c23;
            transform: translateY(-2px);
        }
        .btn-preview-link {
            text-decoration: none;
            color: #4b5e2d;
            font-weight: 600;
            font-size: 0.88rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-preview-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="topbar">
        <div class="logo-area">
            <img src="images/logo.png" alt="Logo">
            <div class="logo-text">
                <span class="title">TEGUH FURNITURE</span>
                <span class="owner">Ade Miko (Admin Panel)</span>
                <span class="address">Kelola Tampilan Banner Beranda</span>
            </div>
        </div>
        <div>
            <a href="home.php" target="_blank" class="btn-preview-link" style="background:#fff; padding:8px 16px; border-radius:99px; border:1px solid #cbd5e1;">
                <i class="fa-solid fa-eye"></i> Lihat Beranda Toko
            </a>
        </div>
    </div>

    <div class="container">
        
        <div class="admin-menu">
            <a href="admin_home.php" class="menu-item"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a href="admin_produk.php" class="menu-item"><i class="fa-solid fa-box-open"></i> Produk</a>
            <a href="admin_datapesanan.php" class="menu-item"><i class="fa-solid fa-clipboard-list"></i> Data Pesanan</a>
            <a href="admin_ulasan.php" class="menu-item"><i class="fa-solid fa-star"></i> Ulasan</a>
            <a href="admin_banner.php" class="menu-item active"><i class="fa-solid fa-images"></i> Kelola Banner</a>
            <a href="cetak_laporan.php" target="_blank" class="menu-item" style="margin-left: auto; background-color: #e74c3c; color: white; border: none; box-shadow: 0 2px 5px rgba(231,76,60,0.4);"><i class="fa-solid fa-file-pdf"></i> Download Rekap PDF</a>
        </div>

        <div class="page-header">
            <div>
                <h2><i class="fa-solid fa-images" style="color: #4b5e2d;"></i> Manajemen Banner Beranda (Featured Grid)</h2>
                <p>Admin dapat bebas mengubah foto poster banner, judul, dan link target untuk 3 posisi banner beranda.</p>
            </div>
        </div>

        <?php if (!empty($pesan_sukses)) { ?>
            <div class="alert-box alert-success">
                <i class="fa-solid fa-circle-check fa-lg"></i>
                <span><?= htmlspecialchars($pesan_sukses); ?></span>
            </div>
        <?php } ?>

        <?php if (!empty($pesan_error)) { ?>
            <div class="alert-box alert-danger">
                <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                <span><?= htmlspecialchars($pesan_error); ?></span>
            </div>
        <?php } ?>

        <div class="banner-grid">

            <!-- 1. BANNER KIRI BESAR -->
            <?php 
                $b_kiri = $banner_data['kiri'] ?? [
                    'posisi' => 'kiri',
                    'judul' => 'Koleksi Pilihan',
                    'subjudul' => 'Furnitur Kayu Pilihan',
                    'gambar' => 'images/furniturkiri.png',
                    'link_url' => '#koleksi'
                ];
            ?>
            <div class="banner-card">
                <div class="banner-card-header">
                    <span style="font-weight:700; color:#1e293b;"><i class="fa-solid fa-image"></i> Banner Kiri (Utama)</span>
                    <span class="banner-badge kiri">Posisi Kiri Besar</span>
                </div>
                <div class="banner-img-preview">
                    <img src="<?= htmlspecialchars(get_image_url($b_kiri['gambar'])); ?>" alt="Banner Kiri">
                </div>
                <form action="admin_banner.php" method="POST" enctype="multipart/form-data" class="banner-card-body">
                    <input type="hidden" name="posisi" value="kiri">
                    
                    <div class="form-group">
                        <label>Ganti Gambar Banner:</label>
                        <input type="file" name="gambar_banner" class="form-control" accept="image/*">
                        <small style="color:#64748b; font-size:0.75rem;">Disarankan rasio tinggi (mis. 600x800px)</small>
                    </div>

                    <div class="form-group">
                        <label>Judul / Alt Teks:</label>
                        <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($b_kiri['judul']); ?>" placeholder="Contoh: Koleksi Pilihan">
                    </div>

                    <div class="form-group">
                        <label>Subjudul / Keterangan Singkat:</label>
                        <input type="text" name="subjudul" class="form-control" value="<?= htmlspecialchars($b_kiri['subjudul'] ?? ''); ?>" placeholder="Contoh: Diskon Furnitur Kayu">
                    </div>

                    <div class="form-group">
                        <label>Link Target (URL):</label>
                        <input type="text" name="link_url" class="form-control" value="<?= htmlspecialchars($b_kiri['link_url'] ?? '#koleksi'); ?>" placeholder="Contoh: #koleksi atau detail.php?id=1">
                    </div>

                    <button type="submit" name="simpan_banner" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Banner Kiri
                    </button>
                </form>
            </div>

            <!-- 2. BANNER KANAN ATAS -->
            <?php 
                $b_kanan_atas = $banner_data['kanan_atas'] ?? [
                    'posisi' => 'kanan_atas',
                    'judul' => 'Furniture Minimalis',
                    'subjudul' => 'Desain Estetik Modern',
                    'gambar' => 'images/kananatas.png',
                    'link_url' => '#koleksi'
                ];
            ?>
            <div class="banner-card">
                <div class="banner-card-header">
                    <span style="font-weight:700; color:#1e293b;"><i class="fa-solid fa-image"></i> Banner Kanan Atas</span>
                    <span class="banner-badge atas">Kanan Atas</span>
                </div>
                <div class="banner-img-preview">
                    <img src="<?= htmlspecialchars(get_image_url($b_kanan_atas['gambar'])); ?>" alt="Banner Kanan Atas">
                </div>
                <form action="admin_banner.php" method="POST" enctype="multipart/form-data" class="banner-card-body">
                    <input type="hidden" name="posisi" value="kanan_atas">
                    
                    <div class="form-group">
                        <label>Ganti Gambar Banner:</label>
                        <input type="file" name="gambar_banner" class="form-control" accept="image/*">
                        <small style="color:#64748b; font-size:0.75rem;">Disarankan rasio lebar (mis. 600x350px)</small>
                    </div>

                    <div class="form-group">
                        <label>Judul / Alt Teks:</label>
                        <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($b_kanan_atas['judul']); ?>" placeholder="Contoh: Furniture Minimalis">
                    </div>

                    <div class="form-group">
                        <label>Subjudul / Keterangan Singkat:</label>
                        <input type="text" name="subjudul" class="form-control" value="<?= htmlspecialchars($b_kanan_atas['subjudul'] ?? ''); ?>" placeholder="Contoh: Tren Ruang Tamu">
                    </div>

                    <div class="form-group">
                        <label>Link Target (URL):</label>
                        <input type="text" name="link_url" class="form-control" value="<?= htmlspecialchars($b_kanan_atas['link_url'] ?? '#koleksi'); ?>" placeholder="Contoh: #koleksi atau detail.php?id=2">
                    </div>

                    <button type="submit" name="simpan_banner" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Kanan Atas
                    </button>
                </form>
            </div>

            <!-- 3. BANNER KANAN BAWAH -->
            <?php 
                $b_kanan_bawah = $banner_data['kanan_bawah'] ?? [
                    'posisi' => 'kanan_bawah',
                    'judul' => 'Dekorasi Estetik',
                    'subjudul' => 'Kualitas Terbaik',
                    'gambar' => 'images/kananbawah.png',
                    'link_url' => '#koleksi'
                ];
            ?>
            <div class="banner-card">
                <div class="banner-card-header">
                    <span style="font-weight:700; color:#1e293b;"><i class="fa-solid fa-image"></i> Banner Kanan Bawah</span>
                    <span class="banner-badge bawah">Kanan Bawah</span>
                </div>
                <div class="banner-img-preview">
                    <img src="<?= htmlspecialchars(get_image_url($b_kanan_bawah['gambar'])); ?>" alt="Banner Kanan Bawah">
                </div>
                <form action="admin_banner.php" method="POST" enctype="multipart/form-data" class="banner-card-body">
                    <input type="hidden" name="posisi" value="kanan_bawah">
                    
                    <div class="form-group">
                        <label>Ganti Gambar Banner:</label>
                        <input type="file" name="gambar_banner" class="form-control" accept="image/*">
                        <small style="color:#64748b; font-size:0.75rem;">Disarankan rasio lebar (mis. 600x350px)</small>
                    </div>

                    <div class="form-group">
                        <label>Judul / Alt Teks:</label>
                        <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($b_kanan_bawah['judul']); ?>" placeholder="Contoh: Dekorasi Estetik">
                    </div>

                    <div class="form-group">
                        <label>Subjudul / Keterangan Singkat:</label>
                        <input type="text" name="subjudul" class="form-control" value="<?= htmlspecialchars($b_kanan_bawah['subjudul'] ?? ''); ?>" placeholder="Contoh: Garansi Kepuasan">
                    </div>

                    <div class="form-group">
                        <label>Link Target (URL):</label>
                        <input type="text" name="link_url" class="form-control" value="<?= htmlspecialchars($b_kanan_bawah['link_url'] ?? '#koleksi'); ?>" placeholder="Contoh: #koleksi atau detail.php?id=3">
                    </div>

                    <button type="submit" name="simpan_banner" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan Kanan Bawah
                    </button>
                </form>
            </div>

        </div>

    </div>

</body>
</html>
