<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ADMIN KETAT ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// 🔽🔽🔽 KODE DIEDIT: LOGIKA VERIFIKASI PEMBAYARAN (ANTI-TYPO) 🔽🔽🔽
if (isset($_POST['verifikasi_bayar'])) {
    $id_aksi = intval($_POST['id_pesanan']);
    $jenis_bayar = $_POST['jenis_pembayaran']; 
    $nominal_input = intval($_POST['nominal_bayar']); // Input manual dari pop-up modal

    $cek_pesanan = db_query($koneksi, "SELECT total_harga, sudah_dibayar FROM pesanan WHERE id_pesanan = '$id_aksi'");
    $data_pesanan = db_fetch_assoc($cek_pesanan);
    
    $total_harga = intval($data_pesanan['total_harga']);
    $sudah_dibayar_lama = isset($data_pesanan['sudah_dibayar']) ? intval($data_pesanan['sudah_dibayar']) : 0;
    
    // Tarik nominal otomatis jika ini adalah Cicilan
    if ($jenis_bayar == 'Cicilan') {
        $q_cicilan_pending = db_query($koneksi, "SELECT nominal_cicilan FROM riwayat_cicilan WHERE id_pesanan = '$id_aksi' AND status_cicilan = 'Menunggu' ORDER BY id_cicilan DESC LIMIT 1");
        if($q_cicilan_pending && db_num_rows($q_cicilan_pending) > 0) {
            $dt_cicilan = db_fetch_assoc($q_cicilan_pending);
            $nominal_masuk = intval($dt_cicilan['nominal_cicilan']); // Pakai data asli dari database
        } else {
            $nominal_masuk = $nominal_input; // Fallback darurat
        }
    } else {
        $nominal_masuk = $nominal_input; // Jika ini DP awal, tetap pakai inputan admin
    }
    
    $total_uang_masuk = $sudah_dibayar_lama + $nominal_masuk;
    
    if ($total_uang_masuk >= $total_harga) {
        $status_bayar = 'Lunas';
        $status_pesan = 'Selesai';
        $pesan_alert = "Berhasil! Pembayaran LUNAS. Tagihan sudah terpenuhi seluruhnya.";
    } else {
        $status_bayar = 'Terkonfirmasi DP';
        $status_pesan = 'Disetujui'; 
        $pesan_alert = "Berhasil! $jenis_bayar diverifikasi. Sisa tagihan otomatis diperbarui.";
    }

    if ($sudah_dibayar_lama == 0) {
        // Jika ini pembayaran DP pertama
        $query_dp = "UPDATE pesanan SET 
                        sudah_dibayar = '$total_uang_masuk',
                        nominal_dp = '$nominal_masuk',
                        status_pembayaran = '$status_bayar',
                        status_pesanan = '$status_pesan'
                     WHERE id_pesanan = '$id_aksi'";
    } else {
        // Jika ini cicilan selanjutnya, update pesanan DAN riwayat cicilan
        $query_dp = "UPDATE pesanan SET 
                        sudah_dibayar = '$total_uang_masuk',
                        status_pembayaran = '$status_bayar',
                        status_pesanan = '$status_pesan'
                     WHERE id_pesanan = '$id_aksi'";
                     
        // Ubah status di riwayat_cicilan menjadi Diterima
        db_query($koneksi, "UPDATE riwayat_cicilan SET status_cicilan = 'Diterima' WHERE id_pesanan = '$id_aksi' AND status_cicilan = 'Menunggu'");
    }
                 
    if (db_query($koneksi, $query_dp)) {
        echo "<script>alert('$pesan_alert'); window.location.href='admin_datapesanan.php';</script>";
    } else {
        echo "<script>alert('Gagal memproses verifikasi pembayaran.');</script>";
    }
}
// 🔼🔼🔼 BATAS KODE DIEDIT 🔼🔼🔼

if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_aksi = intval($_GET['id']);
    $aksi = $_GET['aksi'];

    if ($aksi == 'acc_pesanan') {
        $query = "UPDATE pesanan SET status_pesanan = 'Disetujui' WHERE id_pesanan = '$id_aksi'";
        $pesan = "Pesanan berhasil disetujui! Pelanggan sekarang bisa membayar DP.";
    } elseif ($aksi == 'konfirmasi_lunas') {
        $query = "UPDATE pesanan SET status_pembayaran = 'Lunas', status_pesanan = 'Selesai' WHERE id_pesanan = '$id_aksi'";
        $pesan = "Pembayaran Lunas berhasil dikonfirmasi!";
    }

    if (isset($query) && db_query($koneksi, $query)) {
        echo "<script>alert('$pesan'); window.location.href='admin_datapesanan.php';</script>";
    } else {
        echo "<script>alert('Gagal memproses tindakan.');</script>";
    }
}

// Filter Status Pesanan (Semua atau Pesanan Baru/Pending)
$filter_status = isset($_GET['status']) ? db_escape($koneksi, $_GET['status']) : '';
$where_sql = "";
if ($filter_status === 'baru') {
    $where_sql = "WHERE status_pesanan = 'Sedang Diproses' OR status_pembayaran = 'Menunggu Konfirmasi' OR status_pembayaran = 'Menunggu Konfirmasi Cicilan'";
}

$query_pesanan = db_query($koneksi, "SELECT * FROM pesanan $where_sql ORDER BY id_pesanan DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - History Pesanan</title>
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
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header-action { display: flex; gap: 20px; align-items: center; margin-bottom: 25px; flex-wrap: wrap; }
        .admin-menu { display: flex; gap: 15px; background-color: #e5e5e5; padding: 10px; border-radius: 10px; overflow-x: auto; }
        .menu-item { padding: 10px 25px; border-radius: 8px; text-decoration: none; color: #555; font-weight: 700; font-size: 0.95rem; display: flex; align-items: center; gap: 8px; transition: 0.3s; }
        .menu-item:hover { background-color: #d1d1d1; }
        .menu-item.active { background-color: #4b5e2d; color: #fff; }
        .table-container { background-color: #ffffff; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); overflow-x: auto; }
        .table-title { font-size: 1.5rem; font-weight: 900; color: #111; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; min-width: 900px; }
        thead { background-color: #f8f9fa; text-align: left; }
        th { padding: 15px; font-weight: 800; color: #4b5e2d; font-size: 0.95rem; border-bottom: 2px solid #ddd; text-transform: uppercase; }
        td { padding: 15px; border-bottom: 1px solid #eee; font-size: 0.95rem; vertical-align: middle; }
        tbody tr:hover { background-color: #fdfdfd; }
        .info-keuangan { display: flex; flex-direction: column; gap: 4px; }
        .info-keuangan span { font-size: 0.85rem; font-weight: 600; }
        .info-total { color: #555; }
        .info-masuk { color: #28a745; }
        .info-sisa { color: #e74c3c; font-size: 0.95rem !important; font-weight: 800 !important;}
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; display: inline-block; margin-bottom: 4px; }
        .badge-pending { background-color: #fff3cd; color: #856404; } 
        .badge-proses { background-color: #e2e3e5; color: #383d41; } 
        .badge-acc { background-color: #d4edda; color: #155724; } 
        .badge-selesai { background-color: #cce5ff; color: #004085; } 
        .btn-aksi { padding: 8px 12px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.85rem; display: inline-block; cursor: pointer; border: none; transition: 0.3s; }
        .btn-lihat { background-color: #17a2b8; color: white; }
        .btn-lihat:hover { background-color: #138496; }
        .btn-acc { background-color: #384e1b; color: white; }
        .btn-acc:hover { background-color: #273812; }
        .btn-dp { background-color: #f39c12; color: white; }
        .btn-dp:hover { background-color: #e67e22; }
        .btn-lunas { background-color: #28a745; color: white; }
        .btn-lunas:hover { background-color: #218838; }
        .btn-cicilan { background-color: #007bff; color: white; }
        .btn-cicilan:hover { background-color: #0069d9; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); backdrop-filter: blur(4px); }
        .modal-content { background-color: #fff; margin: 5% auto; padding: 25px; border-radius: 12px; width: 90%; max-width: 500px; position: relative; box-shadow: 0 5px 20px rgba(0,0,0,0.2); animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        .close-btn { position: absolute; top: 15px; right: 20px; font-size: 1.8rem; font-weight: bold; color: #888; cursor: pointer; transition: 0.3s; }
        .close-btn:hover { color: #e74c3c; }
        .modal-img { width: 100%; max-height: 70vh; object-fit: contain; border-radius: 8px; margin-top: 15px; background-color: #f4f4f4; }
        .empty-state { text-align: center; padding: 50px; color: #888; }
        .empty-state i { font-size: 3rem; margin-bottom: 15px; color: #ccc; }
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
            <div class="table-title" style="display: flex; justify-content: space-between; align-items: center;">
            <span>Riwayat Transaksi & Pembayaran</span>
                <a href="admin_ubahstatuspesanan.php" class="btn-aksi" style="background-color: #384e1b; color: white; padding: 10px 15px; text-decoration: none; border-radius: 8px;"><i class="fa-solid fa-bars-progress"></i> Ubah Status Pesanan</a>
                </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID Pesanan</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Info Pembayaran</th>
                        <th>Status Transaksi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if($query_pesanan && db_num_rows($query_pesanan) > 0) {
                        while($row = db_fetch_assoc($query_pesanan)) { 
                            
                            $status_pesanan = isset($row['status_pesanan']) ? $row['status_pesanan'] : 'Sedang Diproses';
                            $status_pembayaran = isset($row['status_pembayaran']) ? $row['status_pembayaran'] : 'Belum Bayar';
                            
                            $badge_pesanan = 'badge-proses';
                            if (strtolower($status_pesanan) == 'disetujui') $badge_pesanan = 'badge-acc';
                            if (strtolower($status_pesanan) == 'selesai') $badge_pesanan = 'badge-selesai';

                            $badge_bayar = 'badge-pending';
                            if (strtolower($status_pembayaran) == 'terkonfirmasi dp' || strtolower($status_pembayaran) == 'menunggu konfirmasi cicilan') $badge_bayar = 'badge-acc';
                            if (strtolower($status_pembayaran) == 'lunas') $badge_bayar = 'badge-selesai';
                            
                            $total_harga = isset($row['total_harga']) ? intval($row['total_harga']) : 0;
                            $sudah_dibayar = isset($row['sudah_dibayar']) ? intval($row['sudah_dibayar']) : 0;
                            $sisa_tagihan = $total_harga - $sudah_dibayar;
                            if($sisa_tagihan < 0) $sisa_tagihan = 0;
                            
                            $status_pesan_lower = strtolower($status_pesanan);
                            $status_bayar_lower = strtolower($status_pembayaran);

                            // 🔽🔽🔽 KODE DIEDIT: CEK BUKTI TERBARU (DARI CICILAN JIKA ADA) 🔽🔽🔽
                            $bukti_tampil = $row['bukti_transfer'];
                            if ($status_bayar_lower == 'menunggu konfirmasi cicilan') {
                                $q_cicilan = db_query($koneksi, "SELECT bukti_transfer FROM riwayat_cicilan WHERE id_pesanan = '{$row['id_pesanan']}' ORDER BY id_cicilan DESC LIMIT 1");
                                if ($q_cicilan && db_num_rows($q_cicilan) > 0) {
                                    $dt_cicilan = db_fetch_assoc($q_cicilan);
                                    $bukti_tampil = $dt_cicilan['bukti_transfer'];
                                }
                            }
                            // 🔼🔼🔼 BATAS KODE DIEDIT 🔼🔼🔼
                    ?>
                        <tr>
                            <td><strong>#<?= htmlspecialchars($row['id_pesanan']); ?></strong></td>
                            <td><?= isset($row['tanggal_pesan']) ? date('d M Y', strtotime($row['tanggal_pesan'])) : '-'; ?></td>
                            <td><strong><?= htmlspecialchars(isset($row['username']) ? $row['username'] : 'User'); ?></strong></td>
                            <td>
                                <div class="info-keuangan">
                                    <span class="info-total">Total: Rp<?= number_format($total_harga, 0, ',', '.'); ?></span>
                                    <span class="info-masuk">Masuk: Rp<?= number_format($sudah_dibayar, 0, ',', '.'); ?></span>
                                    <span class="info-sisa">Sisa: Rp<?= number_format($sisa_tagihan, 0, ',', '.'); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $badge_pesanan; ?>">Pesanan: <?= htmlspecialchars($status_pesanan); ?></span><br>
                                <span class="badge <?= $badge_bayar; ?>">Bayar: <?= htmlspecialchars($status_pembayaran); ?></span>
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
                                    <?php if(!empty($bukti_tampil)) { ?>
                                        <button class="btn-aksi btn-lihat" onclick="bukaModalBukti('<?= htmlspecialchars(get_image_url($bukti_tampil)); ?>')"><i class="fa-solid fa-image"></i> Bukti</button>
                                    <?php } else { ?>
                                        <span style="font-size: 0.8rem; color: #888; align-self: center;">Belum ada bukti</span>
                                    <?php } ?>

                                    <?php if($status_pesan_lower != 'disetujui' && $status_pesan_lower != 'selesai') { ?>
                                        <a href="?aksi=acc_pesanan&id=<?= $row['id_pesanan']; ?>" class="btn-aksi btn-acc" onclick="return confirm('Setujui pesanan ini agar pelanggan bisa mulai bayar DP?');"><i class="fa-solid fa-check-double"></i> ACC Pesanan</a>
                                    <?php } ?>
                                </div>

                                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                    <?php if($status_pesan_lower == 'disetujui') { ?>
                                        
                                        <?php if($sudah_dibayar == 0 && $status_bayar_lower == 'menunggu konfirmasi') { ?>
                                            <button class="btn-aksi btn-dp" onclick="bukaModalBayar('<?= $row['id_pesanan']; ?>', '<?= $sisa_tagihan; ?>', 'DP')"><i class="fa-solid fa-money-bill-wave"></i> Verifikasi DP</button>
                                        
                                        <?php } elseif($sudah_dibayar > 0 && $status_bayar_lower == 'menunggu konfirmasi cicilan') { ?>
                                            <button class="btn-aksi btn-cicilan" onclick="bukaModalBayar('<?= $row['id_pesanan']; ?>', '<?= $sisa_tagihan; ?>', 'Cicilan')"><i class="fa-solid fa-hand-holding-dollar"></i> Konfirmasi Cicilan</button>
                                        <?php } ?>
                                        
                                    <?php } ?>
                                </div>
                                </td>
                        </tr>
                    <?php 
                        } 
                    } else { 
                    ?>
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <i class="fa-solid fa-receipt"></i>
                                    <h3>Belum Ada Transaksi</h3>
                                    <p>Data pesanan pelanggan akan muncul di sini.</p>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

    </div>

    <div id="buktiModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="tutupModalBukti()">&times;</span>
            <h3 style="color: #4b5e2d; border-bottom: 2px solid #eee; padding-bottom: 10px;">Bukti Transfer Terbaru</h3>
            <img id="imgBukti" src="" alt="Bukti Transfer" class="modal-img">
        </div>
    </div>

    <div id="bayarModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="tutupModalBayar()">&times;</span>
            <h3 id="modal_title_bayar" style="color: #f39c12; border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 15px;"><i class="fa-solid fa-cash-register"></i> Verifikasi Pembayaran</h3>
            
            <form action="" method="POST">
                <input type="hidden" name="id_pesanan" id="id_pesanan_bayar">
                <input type="hidden" name="jenis_pembayaran" id="jenis_pembayaran">
                
                <div style="margin-bottom: 15px; background: #fff3cd; padding: 10px; border-radius: 6px; border-left: 4px solid #f39c12;">
                    <span style="font-size: 0.9rem; color: #856404; font-weight: bold;">Sisa Tagihan Saat Ini: Rp<span id="text_sisa_tagihan">0</span></span>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: bold; margin-bottom: 8px; font-size: 0.95rem;">Nominal Yang Ditransfer Pelanggan (Rp)</label>
                    <input type="number" name="nominal_bayar" placeholder="Contoh: 500000" required style="width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; outline:none;">
                    <small style="color: #888; display: block; margin-top: 5px;">Input nominal DP. Jika ini verifikasi Cicilan, sistem akan otomatis menarik data riil dari struk bukti transfer.</small>
                </div>
                
                <button type="submit" name="verifikasi_bayar" class="btn-aksi btn-dp" style="width: 100%; padding: 12px; font-size: 1.05rem;"><i class="fa-solid fa-check"></i> Konfirmasi Uang Masuk</button>
            </form>
        </div>
    </div>

    <script>
        function bukaModalBukti(imageSrc) {
            document.getElementById("imgBukti").src = imageSrc;
            document.getElementById("buktiModal").style.display = "block";
        }
        function tutupModalBukti() {
            document.getElementById("buktiModal").style.display = "none";
        }

        function bukaModalBayar(id, sisa, jenis) {
            document.getElementById("id_pesanan_bayar").value = id;
            document.getElementById("jenis_pembayaran").value = jenis;
            document.getElementById("modal_title_bayar").innerHTML = '<i class="fa-solid fa-cash-register"></i> Verifikasi ' + jenis;
            
            let sisaFormat = new Intl.NumberFormat('id-ID').format(sisa);
            document.getElementById("text_sisa_tagihan").innerText = sisaFormat;
            document.getElementById("bayarModal").style.display = "block";
        }
        function tutupModalBayar() {
            document.getElementById("bayarModal").style.display = "none";
        }

        window.onclick = function(event) {
            var modalBukti = document.getElementById("buktiModal");
            var modalBayar = document.getElementById("bayarModal");
            if (event.target == modalBukti) modalBukti.style.display = "none";
            if (event.target == modalBayar) modalBayar.style.display = "none";
        }
    </script>
</body>
</html>
