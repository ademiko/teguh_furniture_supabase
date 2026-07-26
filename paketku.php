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
    $no_wa = mysqli_real_escape_string($koneksi, $_POST['no_wa']);
    $nama_file = $_FILES['bukti_transfer']['name'];
    $tmp_file = $_FILES['bukti_transfer']['tmp_name'];
    $ext = pathinfo($nama_file, PATHINFO_EXTENSION);
    $nama_file_baru = 'bukti_' . $id_pesanan_post . '_' . time() . '.' . $ext;
    
    if (!is_dir('images/bukti')) {
        mkdir('images/bukti', 0777, true);
    }
    
    if (move_uploaded_file($tmp_file, 'images/bukti/' . $nama_file_baru)) {
        mysqli_query($koneksi, "UPDATE pesanan SET 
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
$query_get_user = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$username_aktif'");
$data_user = mysqli_fetch_assoc($query_get_user);
$id_user = $data_user ? $data_user['id'] : 0;

// === AMBIL SEMUA PESANAN MILIK USER INI (Urutkan terbaru) ===
$query_pesanan = "SELECT p.*, pr.nama_produk, pr.gambar_utama 
                  FROM pesanan p 
                  JOIN produk pr ON p.id_produk = pr.id_produk 
                  WHERE p.id_user = '$id_user' 
                  ORDER BY p.tanggal_pesan DESC";
$result_pesanan = mysqli_query($koneksi, $query_pesanan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Pesanan Saya</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #e5e5e5; color: #333; overflow-x: hidden; }
        .container { max-width: 900px; margin: 0 auto; padding: 40px 20px 100px 20px; }

        /* NAVBAR */
        .navbar-wrapper { background-color: #e5e5e5; border-bottom: 12px solid #ffffff; position: sticky; top: 0; z-index: 100; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; max-width: 1150px; margin: 0 auto; }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo img { height: 65px; object-fit: contain; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.1; }
        .logo-text .teguh { font-weight: 900; font-size: 1.3rem; color: #000; }
        .logo-text .furniture { font-weight: 700; font-size: 0.95rem; color: #4b5e2d; }

        /* CSS SEARCH BAR */
        .search-bar { flex: 1; max-width: 500px; margin: 0 30px; position: relative; }
        .search-bar input { width: 100%; padding: 10px 40px 10px 20px; border-radius: 25px; border: 1px solid #ccc; outline: none; font-size: 1rem; }
        .search-bar button { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #888; cursor: pointer; font-size: 1.1rem; }
        .search-bar button:hover { color: #4b5e2d; }

        .nav-icons { display: flex; gap: 20px; align-items: center; }
        .nav-icons a { color: inherit; text-decoration: none; }
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } 
        .user-info { display: flex; align-items: center; gap: 15px; margin-left: 10px; border-left: 1px solid #ddd; padding-left: 20px; }
        .user-name { font-size: 0.9rem; font-weight: 600; color: #555; }
        .btn-logout { color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; }

        /* HEADER HALAMAN */
        .page-title { text-align: center; font-size: 1.8rem; font-weight: 800; color: #111; margin-bottom: 30px; }

        /* DAFTAR PESANAN */
        .pesanan-card {
            background-color: #ffffff;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            align-items: flex-start;
            transition: 0.3s;
        }
        .pesanan-card:hover { transform: translateY(-4px); box-shadow: 0 8px 15px rgba(0,0,0,0.1); }

        .pesanan-img { width: 120px; height: 120px; border-radius: 8px; overflow: hidden; background-color: #f0f0f0; flex-shrink: 0; }
        .pesanan-img img { width: 100%; height: 100%; object-fit: cover; }
        
        .pesanan-info { flex: 1; }
        .pesanan-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
        .pesanan-header h3 { font-size: 1.3rem; color: #111; font-weight: 800; margin-bottom: 5px; }
        .pesanan-header .tanggal { font-size: 0.85rem; color: #888; font-weight: 600; }
        
        .detail-teks { font-size: 0.95rem; color: #555; margin-bottom: 5px; font-weight: 600; }
        .harga-teks { font-size: 1.2rem; color: #b58550; font-weight: 800; margin-top: 10px; }

        .pesanan-action { display: flex; flex-direction: column; gap: 10px; align-items: flex-end; min-width: 160px; }
        
        /* BADGE STATUS */
        .badge { padding: 6px 12px; border-radius: 6px; font-size: 0.85rem; font-weight: 700; text-align: center; width: 100%; }
        .badge-proses { background-color: #e5e5e5; color: #333; }
        .badge-acc { background-color: #9cb176; color: #111; }
        .badge-bayar { background-color: #f1c40f; color: #000; }
        .badge-lunas { background-color: #2ecc71; color: #fff; }

        .btn-lihat { background-color: #384e1b; color: #fff; text-decoration: none; padding: 8px 15px; border-radius: 6px; font-weight: 700; font-size: 0.9rem; text-align: center; width: 100%; transition: 0.2s; border: none; cursor: pointer; display: block; }
        .btn-lihat:hover { background-color: #273812; }
        .empty-state { text-align: center; padding: 50px; background: #fff; border-radius: 12px; color: #555; }
        .empty-state i { font-size: 3rem; color: #ccc; margin-bottom: 15px; }
        .empty-state h3 { font-weight: 800; color: #111; margin-bottom: 5px; }
    </style>
</head>
<body>

    <div class="navbar-wrapper">
        <nav class="navbar">
            <div class="logo">
                <img src="images/logo.png" alt="Teguh Furniture">
                <div class="logo-text">
                    <span class="teguh">TEGUH</span>
                    <span class="furniture">FURNITURE</span>
                </div>
            </div>
            
            <div class="search-bar">
                <form action="home.php" method="GET" style="margin: 0; position: relative; display: flex; width: 100%;">
                    <input type="text" name="cari" placeholder="cari furniture impianmu">
                    <button type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
                </div>

            <div class="nav-icons">
                <a href="keranjang.php" style="color: inherit; text-decoration: none;"><i class="fa-solid fa-cart-shopping"></i></a>
                <a href="chat.php" style="color: inherit; text-decoration: none;"><i class="fa-solid fa-comment-dots"></i></a>
                <div class="user-info">
                    <span class="user-name">Halo, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Logout</a>
                </div>
                
                <a href="home.php" style="color: #4b5e2d; font-size: 1.4rem; text-decoration: none; padding-left: 15px; border-left: 1px solid #ddd;" title="Kembali">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                </div>
        </nav>
    </div>

    <div class="container">
        <h2 class="page-title">Daftar Pesanan Saya</h2>

        <?php if(mysqli_num_rows($result_pesanan) > 0) { ?>
            <?php while($row = mysqli_fetch_assoc($result_pesanan)) { ?>
                <div class="pesanan-card">
                    <div class="pesanan-img">
                        <img src="images/<?= htmlspecialchars($row['gambar_utama']); ?>" alt="Produk">
                    </div>
                    
                    <div class="pesanan-info">
                        <div class="pesanan-header">
                            <div>
                                <h3><?= htmlspecialchars($row['nama_produk']); ?></h3>
                                <div class="tanggal">ID Pesanan: #<?= $row['id_pesanan']; ?> &nbsp;|&nbsp; <?= date('d M Y, H:i', strtotime($row['tanggal_pesan'])); ?></div>
                            </div>
                        </div>
                        <div class="detail-teks"><i class="fa-solid fa-ruler-combined"></i> Luas: <?= $row['luas_m2']; ?> m²</div>
                        <div class="harga-teks">Total: Rp<?= number_format($row['total_harga'], 0, ',', '.'); ?></div>
                        
                        <?php if($row['status_pembayaran'] == 'Menunggu Konfirmasi') { ?>
                        <div id="form-dp-<?= $row['id_pesanan']; ?>" style="display: none; background-color: #f8f9fa; border: 2px dashed #9cb176; padding: 20px; border-radius: 8px; margin-top: 15px;">
                            <h4 style="margin-bottom: 10px; color: #111; font-size: 1.1rem; font-weight: 800;">Silakan Lakukan Pembayaran DP</h4>
                            <p style="font-size: 0.9rem; color: #555; margin-bottom: 15px;">Total estimasi pesanan Anda adalah <b>Rp<?= number_format($row['total_harga'], 0, ',', '.'); ?></b>. Transfer DP ke rekening berikut:</p>
                            
                            <div style="background-color: #fff; padding: 12px; border-left: 4px solid #b58550; margin-bottom: 15px; font-size: 0.95rem; border-radius: 4px;">
                                <strong>Bank BCA</strong><br>No. Rek: 1234 5678 90<br>A/N: Teguh Furniture
                            </div>
                            
                            <form action="" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="id_pesanan" value="<?= $row['id_pesanan']; ?>">
                                
                                <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 5px; color: #333;">Nomor WhatsApp Anda</label>
                                <input type="number" name="no_wa" placeholder="Contoh: 08123456789" required style="width: 100%; padding: 10px; margin-bottom: 12px; border: 1px solid #ccc; border-radius: 6px; outline: none;">
                                
                                <label style="display: block; font-size: 0.85rem; font-weight: 700; margin-bottom: 5px; color: #333;">Upload Bukti Transfer (Foto/Struk)</label>
                                <input type="file" name="bukti_transfer" accept="image/*" required style="width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 6px; outline: none; background-color: #fff;">
                                
                                <button type="submit" name="btn_upload_dp_cepat" style="background-color: #384e1b; color: #ffffff; border: none; padding: 12px 20px; border-radius: 6px; font-weight: 700; cursor: pointer; width: 100%; transition: 0.2s;">Kirim Bukti Pembayaran</button>
                            </form>
                        </div>
                        <?php } ?>
                    </div>

                    <div class="pesanan-action">
                        <?php 
                        if($row['status_pesanan'] == 'Disetujui') {
                            echo '<div class="badge badge-acc"><i class="fa-solid fa-check-double"></i> Disetujui Admin</div>';
                        } elseif(strtolower($row['status_pesanan']) == 'selesai') {
                            echo '<div class="badge badge-lunas"><i class="fa-solid fa-check-double"></i> Pesanan Selesai</div>';
                        } else {
                            echo '<div class="badge badge-proses"><i class="fa-solid fa-clock"></i> Sedang Diproses</div>';
                        }

                        if($row['status_pembayaran'] == 'Terkonfirmasi DP' || strtolower($row['status_pembayaran']) == 'lunas') {
                            echo '<div class="badge badge-lunas"><i class="fa-solid fa-money-bill-wave"></i> DP/Lunas</div>';
                        } elseif($row['status_pembayaran'] == 'Menunggu Konfirmasi') {
                            echo '<div class="badge badge-bayar"><i class="fa-solid fa-spinner"></i> Cek Pembayaran</div>';
                        } else {
                            echo '<div class="badge badge-proses"><i class="fa-solid fa-wallet"></i> Belum Bayar</div>';
                        }
                        ?>

                        <div style="display: flex; gap: 8px; width: 100%; margin-top: auto;">
                            <?php if($row['status_pembayaran'] == 'Menunggu Konfirmasi') { ?>
                                <a href="infopembayaran.php?id=<?= $row['id_pesanan']; ?>" class="btn-lihat" style="flex: 1; padding: 10px 5px; font-size: 0.85rem;">Info Detail</a>
                                <button type="button" class="btn-lihat" style="flex: 1; padding: 10px 5px; font-size: 0.85rem; background-color: #f1c40f; color: #000;" onclick="document.getElementById('form-dp-<?= $row['id_pesanan']; ?>').style.display = (document.getElementById('form-dp-<?= $row['id_pesanan']; ?>').style.display == 'none') ? 'block' : 'none';">Kirim DP</button>
                            
                            <?php } elseif(strtolower($row['status_pesanan']) == 'selesai') { ?>
                                <a href="infopembayaran.php?id=<?= $row['id_pesanan']; ?>" class="btn-lihat" style="background-color: #2ecc71; flex: 1;">Beri Ulasan</a>
                            
                            <?php } elseif($row['status_pesanan'] == 'Sedang Diproses') { ?>
                                <button type="button" class="btn-lihat" style="background-color: #ccc; cursor: not-allowed; flex: 1;" disabled>Menunggu ACC Admin</button>
                            
                            <?php } else { ?>
                                <a href="infopembayaran.php?id=<?= $row['id_pesanan']; ?>" class="btn-lihat" style="flex: 1;">Info Pembayaran</a>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="empty-state">
                <i class="fa-solid fa-box-open"></i>
                <h3>Belum Ada Pesanan</h3>
                <p>Anda belum membuat pesanan apapun. Yuk, jelajahi koleksi kami!</p>
            </div>
        <?php } ?>
    </div>
</body>
</html>