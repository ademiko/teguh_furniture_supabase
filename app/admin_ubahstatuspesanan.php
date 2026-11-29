<?php
session_start();
require 'koneksi.php';

// Proteksi Halaman Admin
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Logika Update Status
if (isset($_POST['update_status'])) {
    $id_pesanan = intval($_POST['id_pesanan']);
    $status_baru = db_escape($koneksi, $_POST['status_baru']);
    
    $query_update = "UPDATE pesanan SET status_pesanan = '$status_baru' WHERE id_pesanan = '$id_pesanan'";
    
    if (db_query($koneksi, $query_update)) {
        echo "<script>alert('Berhasil! Status pesanan #$id_pesanan telah diubah menjadi $status_baru.'); window.location.href='admin_ubahstatuspesanan.php';</script>";
    } else {
        echo "<script>alert('Gagal mengubah status pesanan.');</script>";
    }
}

// Ambil data pesanan yang SUDAH BAYAR DP (sudah_dibayar > 0)
$query_pesanan = db_query($koneksi, "SELECT * FROM pesanan WHERE sudah_dibayar > 0 ORDER BY id_pesanan DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Ubah Status Pesanan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; }
        .topbar { background-color: #e5e5e5; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #d1d1d1; position: sticky; top: 0; z-index: 100;}
        .logo-area { display: flex; align-items: center; gap: 15px; }
        .logo-area img { height: 50px; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.2; }
        .logo-text .title { font-weight: 900; font-size: 1.2rem; color: #4b5e2d; text-transform: uppercase;}
        .logo-text .owner { font-size: 0.9rem; font-weight: 600; color: #111; }
        .logo-text .address { font-size: 0.8rem; color: #555; }
        .topbar-icon { font-size: 1.5rem; color: #4b5e2d; cursor: pointer; transition: 0.3s;}
        .topbar-icon:hover { transform: rotate(90deg); }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .header-action { display: flex; gap: 20px; align-items: center; margin-bottom: 25px; flex-wrap: wrap; }
        .admin-menu { display: flex; gap: 15px; background-color: #e5e5e5; padding: 10px; border-radius: 10px; overflow-x: auto; }
        .menu-item { padding: 10px 25px; border-radius: 8px; text-decoration: none; color: #555; font-weight: 700; font-size: 0.95rem; display: flex; align-items: center; gap: 8px; transition: 0.3s; }
        .menu-item:hover { background-color: #d1d1d1; }
        .menu-item.active { background-color: #4b5e2d; color: #fff; }
        .table-container { background-color: #ffffff; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .table-title { font-size: 1.5rem; font-weight: 900; color: #111; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 10px; display: flex; justify-content: space-between; align-items: center;}
        table { width: 100%; border-collapse: collapse; }
        thead { background-color: #f8f9fa; text-align: left; }
        th { padding: 15px; font-weight: 800; color: #4b5e2d; font-size: 0.95rem; border-bottom: 2px solid #ddd; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid #eee; font-size: 0.95rem; vertical-align: middle; }
        .btn-kembali { background-color: #888; color: white; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.85rem; }
        .btn-kembali:hover { background-color: #666; }
        .form-status { display: flex; gap: 10px; align-items: center; }
        .select-status { padding: 8px; border-radius: 6px; border: 1px solid #ccc; outline: none; font-weight: 600; font-size: 0.9rem; }
        .btn-simpan { background-color: #28a745; color: white; border: none; padding: 8px 15px; border-radius: 6px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-simpan:hover { background-color: #218838; }
        .badge-bayar { background-color: #d4edda; color: #155724; padding: 5px 10px; border-radius: 15px; font-size: 0.8rem; font-weight: bold; }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
    <script src="js/responsive.js" defer></script>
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
        <a href="logout.php" style="color: inherit; text-decoration: none;" title="Logout">
            <i class="fa-solid fa-right-from-bracket topbar-icon" style="color: #e74c3c;"></i>
        </a>
    </div>

    <div class="container">
        <div class="header-action">
            <div class="admin-menu">
                <a href="admin_home.php" class="menu-item"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="admin_produk.php" class="menu-item"><i class="fa-solid fa-box-open"></i> Produk</a>
                <a href="admin_datapesanan.php" class="menu-item active"><i class="fa-solid fa-clipboard-list"></i> Data Pesanan</a>
                <a href="admin_ulasan.php" class="menu-item"><i class="fa-solid fa-star"></i> ulasan</a>
                <a href="admin_banner.php" class="menu-item"><i class="fa-solid fa-images"></i> Kelola Banner</a>
            </div>
        </div>

        <div class="table-container">
            <div class="table-title">
                <span><i class="fa-solid fa-bars-progress"></i> Update Status Pesanan (Progres)</span>
                <a href="admin_datapesanan.php" class="btn-kembali"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Status Saat Ini</th>
                        <th>Ubah Progres</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if($query_pesanan && db_num_rows($query_pesanan) > 0) {
                        while($row = db_fetch_assoc($query_pesanan)) { 
                            $status_sekarang = isset($row['status_pesanan']) ? $row['status_pesanan'] : 'Sedang Diproses';
                    ?>
                        <tr>
                            <td>
                                <strong>#<?= htmlspecialchars($row['id_pesanan']); ?></strong><br>
                                <span class="badge-bayar">DP/Lunas</span>
                            </td>
                            <td><strong><?= htmlspecialchars(isset($row['username']) ? $row['username'] : 'User'); ?></strong></td>
                            <td><strong style="color: #b58550;"><?= htmlspecialchars($status_sekarang); ?></strong></td>
                            <td>
                                <form action="" method="POST" class="form-status">
                                    <input type="hidden" name="id_pesanan" value="<?= $row['id_pesanan']; ?>">
                                    <select name="status_baru" class="select-status" required>
                                        <option value="Sedang Diproses" <?= ($status_sekarang == 'Sedang Diproses' || $status_sekarang == 'Disetujui') ? 'selected' : ''; ?>>Sedang Diproses</option>
                                        <option value="Desain" <?= ($status_sekarang == 'Desain') ? 'selected' : ''; ?>>Desain</option>
                                        <option value="Pemasangan" <?= ($status_sekarang == 'Pemasangan') ? 'selected' : ''; ?>>Pemasangan</option>
                                        <option value="Selesai" <?= ($status_sekarang == 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn-simpan"><i class="fa-solid fa-check"></i> Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php 
                        } 
                    } else { 
                    ?>
                        <tr><td colspan="4" style="text-align: center; padding: 30px; color: #888;">Belum ada pesanan yang membayar DP.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
