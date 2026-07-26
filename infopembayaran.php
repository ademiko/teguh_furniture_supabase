<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

$id_pesanan = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_pesanan === 0) {
    header("Location: home.php");
    exit;
}

if (!is_dir('images/bukti')) {
    mkdir('images/bukti', 0777, true);
}

if (isset($_POST['btn_upload_bukti'])) {
    $no_wa = mysqli_real_escape_string($koneksi, $_POST['no_wa']);
    $nama_file = $_FILES['bukti_transfer']['name'];
    $tmp_file = $_FILES['bukti_transfer']['tmp_name'];
    $ext = pathinfo($nama_file, PATHINFO_EXTENSION);
    $nama_file_baru = 'bukti_' . $id_pesanan . '_' . time() . '.' . $ext;
    
    if (move_uploaded_file($tmp_file, 'images/bukti/' . $nama_file_baru)) {
        mysqli_query($koneksi, "UPDATE pesanan SET 
                                no_wa_user = '$no_wa', 
                                bukti_transfer = '$nama_file_baru', 
                                status_pembayaran = 'Menunggu Konfirmasi' 
                                WHERE id_pesanan = '$id_pesanan'");
        header("Location: infopembayaran.php?id=" . $id_pesanan);
        exit;
    } else {
        $error_upload = "Gagal mengunggah foto struk.";
    }
}

if (isset($_POST['btn_upload_cicilan'])) {
    $nominal_cicilan = intval($_POST['nominal_cicilan']); 
    $nama_file = $_FILES['bukti_transfer']['name'];
    $tmp_file = $_FILES['bukti_transfer']['tmp_name'];
    $ext = pathinfo($nama_file, PATHINFO_EXTENSION);
    
    $cek_cicilan = mysqli_query($koneksi, "SELECT COUNT(id_cicilan) as total_cicilan FROM riwayat_cicilan WHERE id_pesanan = '$id_pesanan'");
    $data_cicilan = mysqli_fetch_assoc($cek_cicilan);
    $cicilan_ke = $data_cicilan['total_cicilan'] + 1;
    
    $nama_file_baru = 'cicilan_' . $id_pesanan . '_ke' . $cicilan_ke . '_' . time() . '.' . $ext;
    
    if (move_uploaded_file($tmp_file, 'images/bukti/' . $nama_file_baru)) {
        mysqli_query($koneksi, "INSERT INTO riwayat_cicilan (id_pesanan, cicilan_ke, nominal_cicilan, bukti_transfer, status_cicilan) VALUES ('$id_pesanan', '$cicilan_ke', '$nominal_cicilan', '$nama_file_baru', 'Menunggu')");
        mysqli_query($koneksi, "UPDATE pesanan SET status_pembayaran = 'Menunggu Konfirmasi Cicilan' WHERE id_pesanan = '$id_pesanan'");
        echo "<script>alert('Bukti cicilan ke-$cicilan_ke berhasil dikirim! Tagihan Anda akan diperbarui setelah admin melakukan konfirmasi.'); window.location.href='infopembayaran.php?id=$id_pesanan';</script>";
        exit;
    } else {
        $error_upload = "Gagal mengunggah foto struk.";
    }
}

$query_pesanan = mysqli_query($koneksi, "SELECT p.*, pr.nama_produk, pr.gambar_utama, pr.rating, pr.jumlah_review, pr.deskripsi_singkat, pr.harga_dasar 
                                         FROM pesanan p 
                                         JOIN produk pr ON p.id_produk = pr.id_produk 
                                         WHERE p.id_pesanan = '$id_pesanan'");
$data = mysqli_fetch_assoc($query_pesanan);

if (!$data) {
    header("Location: home.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Info Pembayaran</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #ffffff; color: #333; overflow-x: hidden; } 
        .container { max-width: 900px; margin: 0 auto; padding: 0 20px 100px 20px; }
        .navbar-wrapper { background-color: #e5e5e5; border-bottom: 12px solid #ffffff; position: sticky; top: 0; z-index: 100; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; max-width: 1150px; margin: 0 auto; }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo a { display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; } 
        .logo img { height: 65px; object-fit: contain; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.1; }
        .logo-text .teguh { font-weight: 900; font-size: 1.3rem; color: #000; }
        .logo-text .furniture { font-weight: 700; font-size: 0.95rem; color: #4b5e2d; }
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
        .status-bar { display: flex; justify-content: center; gap: 50px; margin: 30px 0; font-weight: 600; color: #333; }
        .status-item { padding: 8px 20px; border-radius: 20px; font-size: 1.05rem; }
        .status-active { background-color: #9cb176; color: #111; }
        .content-area { background-color: #e5e5e5; padding: 35px; border-radius: 8px; margin-top: 20px; }
        .product-card { background-color: #ffffff; border-radius: 12px; padding: 20px; display: flex; gap: 25px; position: relative; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .img-placeholder { width: 160px; height: 160px; background-color: #f0f0f0; border-radius: 12px; overflow: hidden; }
        .img-placeholder img { width: 100%; height: 100%; object-fit: cover; }
        .product-details { flex: 1; }
        .product-details h2 { font-size: 1.6rem; font-weight: 800; color: #000; margin-bottom: 10px; }
        .rating { font-size: 0.9rem; color: #888; margin-bottom: 10px; display: flex; align-items: center; gap: 5px; }
        .rating i { color: #f1c40f; }
        .price { font-size: 1.8rem; color: #b58550; font-weight: 800; margin-bottom: 15px; }
        .desc { font-size: 0.95rem; color: #111; font-weight: 600; line-height: 1.4; }
        .qty-box { position: absolute; bottom: 20px; right: 20px; background-color: #e5e5e5; border-radius: 20px; display: flex; align-items: center; padding: 5px 15px; gap: 15px; font-weight: 800; font-size: 1.1rem; color: #555; }
        .info-row { border-top: 2px solid #ffffff; padding: 15px 0; display: flex; flex-direction: column; justify-content: center; }
        .info-row-title { font-size: 0.85rem; color: #555; margin-bottom: 5px; font-weight: 600; }
        .info-row-text { font-size: 1.1rem; color: #111; font-weight: 600; }
        .pembayaran-row { display: flex; justify-content: space-between; align-items: center; border-top: 2px solid #ffffff; padding: 15px 0; }
        .dp-badge { background-color: #9cb176; color: #111; padding: 8px 30px; border-radius: 8px; font-weight: 700; font-size: 1.1rem; }
        .upload-section { background-color: #ffffff; padding: 25px; border-radius: 8px; margin-top: 15px; border: 2px dashed #9cb176; }
        .upload-section h3 { margin-bottom: 15px; color: #111; font-weight: 800; }
        .upload-section p { font-size: 0.95rem; color: #555; margin-bottom: 20px; line-height: 1.5; }
        .bank-box { background-color: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #b58550; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 0.9rem; font-weight: 600; margin-bottom: 8px; color: #333; }
        .form-control { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 1rem; }
        .btn-upload { background-color: #384e1b; color: #ffffff; border: none; padding: 12px 25px; border-radius: 6px; font-weight: 700; cursor: pointer; transition: 0.3s; width: 100%; }
        .btn-upload:hover { background-color: #273812; }
        .status-badge { display: inline-block; padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 700; }
        .status-menunggu { background-color: #f1c40f; color: #000; }
        .status-sukses { background-color: #2ecc71; color: #fff; }
    </style>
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
                <form action="home.php" method="GET" style="margin: 0; display: flex; width: 100%; position: relative;">
                    <input type="text" name="cari" placeholder="cari furniture impianmu">
                    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
                </div>
            <div class="nav-icons">
                <a href="keranjang.php"><i class="fa-solid fa-cart-shopping"></i></a>
                <a href="chat.php"><i class="fa-solid fa-comment-dots"></i></a>
                <div class="user-info">
                    <span class="user-name">Halo, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Logout</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="container">
        
    <?php
        $stat_pesan = strtolower(trim($data['status_pesanan']));
        $st_1 = $st_2 = $st_3 = $st_4 = '';

        if ($stat_pesan == 'desain') {
            $st_2 = 'status-active';
        } elseif ($stat_pesan == 'pemasangan') {
            $st_3 = 'status-active';
        } elseif ($stat_pesan == 'selesai') {
            $st_4 = 'status-active';
        } else {
            $st_1 = 'status-active';
        }
    ?>
        <div class="status-bar">
            <div class="status-item <?= $st_1 ?>">Sedang Diproses</div>
            <div class="status-item <?= $st_2 ?>">Desain</div>
            <div class="status-item <?= $st_3 ?>">Pemasangan</div>
            <div class="status-item <?= $st_4 ?>">Selesai</div>
        </div>

        <div class="content-area">
            <div class="product-card">
                <div class="img-placeholder">
                    <img src="images/<?= htmlspecialchars($data['gambar_utama']); ?>" alt="Produk">
                </div>
                <div class="product-details">
                    <h2><?= htmlspecialchars($data['nama_produk']); ?></h2>
                    
                    <?php
                    $id_produk_rating = $data['id_produk'];
                    $q_rating = mysqli_query($koneksi, "SELECT AVG(rating) as avg_rating, COUNT(id_ulasan) as total_review 
                                                        FROM ulasan_produk 
                                                        WHERE id_produk = '$id_produk_rating'");
                    $data_rating = mysqli_fetch_assoc($q_rating);

                    $avg_rating = $data_rating['avg_rating'] ? number_format($data_rating['avg_rating'], 1) : "0.0";
                    $total_review = $data_rating['total_review'] ? $data_rating['total_review'] : 0;
                    ?>
                    
                    <div class="rating">
                        <i class="fa-solid fa-star"></i> <?= $avg_rating; ?>/5 <span><?= $total_review; ?> review</span>
                    </div>
                    <div class="price">Rp<?= number_format($data['harga_dasar'], 0, ',', '.'); ?></div>
                    <div class="desc"><?= nl2br(htmlspecialchars($data['deskripsi_singkat'])); ?></div>
                </div>
                <div class="qty-box">
                    <i class="fa-solid fa-minus"></i>
                    <span><?= htmlspecialchars($data['luas_m2']); ?></span>
                    <i class="fa-solid fa-plus"></i>
                </div>
            </div>

            <?php if ($data['status_pembayaran'] === 'Belum Bayar') { ?>
                <div class="upload-section">
                    <h3>Silakan Lakukan Pembayaran DP</h3>
                    <p>Total estimasi pesanan Anda adalah <b>Rp<?= number_format($data['total_harga'], 0, ',', '.'); ?></b>. Untuk memulai proses pengerjaan, silakan transfer DP kesepakatan ke rekening berikut:</p>
                    <div class="bank-box">
                        <strong>Bank BCA</strong><br>
                        No. Rek: 1234 5678 90<br>
                        A/N: Teguh Furniture
                    </div>
                    <?php if(isset($error_upload)) echo "<p style='color:red;'>$error_upload</p>"; ?>
                    <form action="" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label>Nomor WhatsApp Anda</label>
                            <input type="number" name="no_wa" class="form-control" placeholder="Contoh: 08123456789" required>
                        </div>
                        <div class="form-group">
                            <label>Upload Bukti Transfer (Foto/Struk)</label>
                            <input type="file" name="bukti_transfer" class="form-control" accept="image/*" required>
                        </div>
                        <button type="submit" name="btn_upload_bukti" class="btn-upload">Kirim Bukti Pembayaran</button>
                    </form>
                </div>

            <?php } elseif ($data['status_pembayaran'] === 'Menunggu Konfirmasi' || $data['status_pembayaran'] === 'Menunggu Konfirmasi Cicilan') { ?>
                <div class="info-row">
                    <div class="info-row-title">Konfirmasi Pesanan:</div>
                    <div class="info-row-text">
                        <span class="status-badge status-menunggu">Menunggu Verifikasi Admin</span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-row-title">Nomor WhatsApp:</div>
                    <div class="info-row-text"><?= htmlspecialchars($data['no_wa_user']); ?></div>
                </div>
                <div class="pembayaran-row">
                    <div>
                        <div class="info-row-title">Pembayaran</div>
                        <div class="info-row-text">Sedang dicek...</div>
                    </div>
                </div>

            <?php } else { ?>
                <div class="info-row">
                    <div class="info-row-title">Konfirmasi Pesanan:</div>
                    <div class="info-row-text">
                        Terkonfirmasi <i class="fa-solid fa-circle-check" style="color: #2ecc71; margin-left:5px;"></i>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-row-title">Nomor WhatsApp:</div>
                    <div class="info-row-text"><?= htmlspecialchars($data['no_wa_user']); ?></div>
                </div>
                <div class="pembayaran-row">
                    <div>
                        <div class="info-row-title">Pembayaran</div>
                        <div class="info-row-text">Rp<?= number_format(isset($data['nominal_dp']) ? $data['nominal_dp'] : 0, 0, ',', '.'); ?></div>
                    </div>
                    <div class="dp-badge">DP</div>
                </div>

                <?php
                $total_harga = isset($data['total_harga']) ? floatval($data['total_harga']) : 0;
                $sudah_dibayar = isset($data['sudah_dibayar']) ? floatval($data['sudah_dibayar']) : 0;
                $sisa_tagihan = $total_harga - $sudah_dibayar;
                if ($sisa_tagihan < 0) $sisa_tagihan = 0;
                ?>
                
                <div style="background-color: #ffffff; padding: 20px; border-radius: 8px; margin-top: 15px;">
                    <div style="font-size: 0.85rem; color: #555; margin-bottom: 8px; font-weight: 600;">Rincian Keuangan:</div>
                    <div style="font-size: 1.05rem; font-weight: 700; line-height: 1.6;">
                        <div style="color: #000;">Total Harga: Rp<?= number_format($total_harga, 0, ',', '.'); ?></div>
                        <div style="color: #2ecc71;">Sudah Dibayar: Rp<?= number_format($sudah_dibayar, 0, ',', '.'); ?></div>
                        <div style="color: #e74c3c;">Sisa Tagihan: Rp<?= number_format($sisa_tagihan, 0, ',', '.'); ?></div>
                    </div>
                </div>

                <?php if ($sisa_tagihan > 0) { ?>
                <div style="background-color: #ffffff; padding: 20px; border-radius: 8px; margin-top: 15px; border: 2px dashed #4b5e2d;">
                    <h3 style="color: #000; font-size: 1.1rem; font-weight: 800; margin-bottom: 15px;">
                        <?= ($sudah_dibayar > 0) ? 'Upload Bukti Cicilan' : 'Upload Bukti DP'; ?>
                    </h3>
                    
                    <form action="" method="POST" enctype="multipart/form-data">
                        <label style="display: block; font-size: 0.9rem; font-weight: 600; margin-bottom: 8px; color: #333;">Nominal Transfer (Rp)</label>
                        <input type="number" name="nominal_cicilan" placeholder="Contoh: 500000" required style="margin-bottom: 15px; width: 100%; border: 1px solid #ccc; padding: 10px; border-radius: 6px; background-color: #f8f9fa;">
                        
                        <label style="display: block; font-size: 0.9rem; font-weight: 600; margin-bottom: 8px; color: #333;">Upload Foto/Struk Bukti</label>
                        <input type="file" name="bukti_transfer" accept="image/*" required style="margin-bottom: 15px; width: 100%; border: 1px solid #ccc; padding: 10px; border-radius: 6px; background-color: #f8f9fa;">
                        
                        <button type="submit" name="btn_upload_cicilan" style="background-color: #384e1b; color: #fff; width: 100%; padding: 12px; border: none; border-radius: 6px; font-weight: bold; font-size: 1rem; cursor: pointer;">
                            <?= ($sudah_dibayar > 0) ? 'Kirim Bukti Cicilan' : 'Kirim Bukti DP'; ?>
                        </button>
                    </form>
                </div>
                
                <?php } else { ?>
                    <div style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-top: 15px; font-weight: bold; text-align: center;">
                        <i class="fa-solid fa-circle-check"></i> Pembayaran Lunas
                    </div>
                    
                    <?php if (strtolower($data['status_pesanan']) == 'selesai') { 
                        $cek_ulasan = mysqli_query($koneksi, "SELECT id_ulasan FROM ulasan_produk WHERE id_pesanan = '{$data['id_pesanan']}'");
                        if (mysqli_num_rows($cek_ulasan) == 0) { ?>
                            <div style="border: 2px dashed #384e1b; padding: 20px; border-radius: 8px; margin-top: 15px; background: #fff;">
                                <h3 style="color:#384e1b; margin-bottom: 10px;">Beri Penilaian Produk</h3>
                                <form action="proses_ulasan.php" method="POST">
                                    <input type="hidden" name="id_pesanan" value="<?= $data['id_pesanan']; ?>">
                                    <input type="hidden" name="id_produk" value="<?= $data['id_produk']; ?>">
                                    <select name="rating" required style="width: 100%; padding: 10px; margin-bottom: 10px;">
                                        <option value="5">★★★★★ (Sangat Puas)</option>
                                        <option value="4">★★★★ (Puas)</option>
                                        <option value="3">★★★ (Cukup)</option>
                                        <option value="2">★★ (Kurang)</option>
                                        <option value="1">★ (Sangat Buruk)</option>
                                    </select>
                                    <textarea name="komentar" placeholder="Tulis ulasan Anda di sini..." required style="width: 100%; height: 80px; padding: 10px;"></textarea>
                                    <button type="submit" name="kirim_ulasan" style="width: 100%; padding: 10px; background: #384e1b; color: #fff; border: none; border-radius: 5px; margin-top: 10px; cursor: pointer;">Kirim Ulasan</button>
                                </form>
                            </div>
                        <?php } else { ?>
                            <div style="background-color: #e2e3e5; color: #383d41; padding: 15px; border-radius: 8px; margin-top: 15px; text-align: center;">
                                <i class="fa-solid fa-star"></i> Anda sudah memberikan ulasan untuk pesanan ini.
                            </div>
                        <?php }
                    } ?>
                <?php } ?>

            <?php } ?>

        </div>
    </div>
</body>
</html>