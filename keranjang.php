<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

// === AMBIL ID USER BESERTA DATA DIRI DARI DATABASE ===
$username = $_SESSION['username'];
// KODE DIEDIT: Pakai SELECT * agar tidak error jika kolom no_wa tidak ada di tabel users
$query_user = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username'");
$data_user = mysqli_fetch_assoc($query_user);
$id_user = $data_user ? $data_user['id'] : 0;

// Cek ketersediaan kolom email dan no_wa secara aman
$email_user = isset($data_user['email']) ? $data_user['email'] : '';
$no_wa_user = isset($data_user['no_wa']) ? $data_user['no_wa'] : (isset($data_user['no_telp']) ? $data_user['no_telp'] : '');

// === PROSES HAPUS ITEM DARI KERANJANG ===
if (isset($_GET['del'])) {
    $id_del = intval($_GET['del']);
    mysqli_query($koneksi, "DELETE FROM keranjang WHERE id_keranjang = '$id_del' AND id_user = '$id_user'");
    header("Location: keranjang.php");
    exit;
}

// === PROSES CHECKOUT ===
if (isset($_POST['checkout'])) {
    $id_keranjang_terpilih = $_POST['id_keranjang'] ?? [];
    
    if (!empty($id_keranjang_terpilih)) {
        $berhasil = 0;
        foreach ($id_keranjang_terpilih as $id_krj) {
            $id_krj = intval($id_krj);
            
            // Ambil data keranjang beserta harga dasar produk
            $q_cart = mysqli_query($koneksi, "SELECT k.*, p.harga_dasar FROM keranjang k JOIN produk p ON k.id_produk = p.id_produk WHERE k.id_keranjang = '$id_krj' AND k.id_user = '$id_user'");
            
            if ($cart_item = mysqli_fetch_assoc($q_cart)) {
                $id_prod = $cart_item['id_produk'];
                $luas = $cart_item['luas'];
                $opsi = $cart_item['opsi_tambahan'];
                $harga_dasar = $cart_item['harga_dasar'];
                
                // Kalkulasi total harga opsi tambahan
                $opsi_arr = json_decode($opsi, true);
                $total_opsi = 0;
                if (!empty($opsi_arr)) {
                    $opsi_in = implode(',', array_map('intval', $opsi_arr));
                    $q_op = mysqli_query($koneksi, "SELECT SUM(harga_tambahan) as tot_op FROM opsi_produk WHERE id_opsi IN ($opsi_in)");
                    if ($op_data = mysqli_fetch_assoc($q_op)) {
                        $total_opsi = $op_data['tot_op'] ?? 0;
                    }
                }
                
                // Rumus total harga
                $total_harga = ($harga_dasar * $luas) + $total_opsi;
                $tanggal = date('Y-m-d H:i:s');
                
                // Query insert sekarang menyertakan username, email, no_wa_user, dan opsi_tambahan
                $q_insert = "INSERT INTO pesanan (id_user, username, email, no_wa_user, id_produk, opsi_tambahan, luas_m2, total_harga, status_pesanan, status_pembayaran, tanggal_pesan) 
                             VALUES ('$id_user', '$username', '$email_user', '$no_wa_user', '$id_prod', '$opsi', '$luas', '$total_harga', 'Sedang Diproses', 'Belum Bayar', '$tanggal')";
                
                if (mysqli_query($koneksi, $q_insert)) {
                    // Otomatis hapus barang dari keranjang jika berhasil masuk ke pesanan
                    mysqli_query($koneksi, "DELETE FROM keranjang WHERE id_keranjang = '$id_krj'");
                    $berhasil++;
                }
            }
        }
        
        if ($berhasil > 0) {
            echo "<script>alert('Mantap! $berhasil pesanan berhasil dibuat.'); window.location='paketku.php';</script>";
            exit;
        } else {
            $error_db = mysqli_error($koneksi);
            echo "<script>alert('Gagal memproses pesanan: $error_db');</script>";
        }
    } else {
        echo "<script>alert('Silakan pilih minimal 1 produk terlebih dahulu!');</script>";
    }
}

// === AMBIL DATA KERANJANG UNTUK DITAMPILKAN ===
$query_keranjang = mysqli_query($koneksi, "SELECT k.*, p.nama_produk, p.gambar_utama, p.harga_dasar 
                                           FROM keranjang k 
                                           JOIN produk p ON k.id_produk = p.id_produk 
                                           WHERE k.id_user = '$id_user' 
                                           ORDER BY k.created_at DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* === KODE CSS DASAR === */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f6f9; color: #333; overflow-x: hidden; padding-bottom: 100px; }
        .container { max-width: 1000px; margin: 0 auto; padding: 0 20px; }
        
        /* NAVBAR */
        .navbar-wrapper { background-color: #e5e5e5; border-bottom: 12px solid #ffffff; position: sticky; top: 0; z-index: 100; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; max-width: 1150px; margin: 0 auto; }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo img { height: 65px; object-fit: contain; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.1; }
        .logo-text .teguh { font-weight: 900; font-size: 1.3rem; color: #000; }
        .logo-text .furniture { font-weight: 700; font-size: 0.95rem; color: #4b5e2d; }
        .search-bar { flex: 1; max-width: 500px; margin: 0 30px; position: relative; }
        .search-bar input { width: 100%; padding: 10px 40px 10px 20px; border-radius: 25px; border: 1px solid #ccc; outline: none; font-size: 1rem; }
        .search-bar button { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #888; cursor: pointer; font-size: 1.1rem; }
        .search-bar button:hover { color: #4b5e2d; }
        .nav-icons { display: flex; gap: 20px; align-items: center; }
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } 
        .user-info { display: flex; align-items: center; gap: 15px; margin-left: 10px; border-left: 1px solid #ddd; padding-left: 20px; }
        .user-name { font-size: 0.9rem; font-weight: 600; color: #555; }
        .btn-logout { color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; }

        /* === UI KERANJANG === */
        .page-title { font-size: 1.5rem; font-weight: 800; margin: 30px 0 20px; color: #111; }
        
        .cart-header { background: #fff; padding: 15px 20px; border-radius: 8px; display: flex; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 15px; font-weight: 700; color: #555; }
        .cart-header .col-produk { flex: 1; padding-left: 15px; }
        .cart-header .col-harga { width: 150px; text-align: right; }
        .cart-header .col-aksi { width: 80px; text-align: center; }

        .cart-item { background: #fff; padding: 20px; border-radius: 8px; display: flex; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 15px; transition: 0.3s; }
        .cart-item:hover { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        
        .custom-checkbox { width: 20px; height: 20px; accent-color: #4b5e2d; cursor: pointer; margin-right: 15px; }
        
        .item-info { display: flex; flex: 1; gap: 15px; align-items: center; }
        .item-img { width: 90px; height: 90px; border-radius: 8px; object-fit: cover; border: 1px solid #eee; }
        .item-details h3 { font-size: 1.1rem; color: #111; margin-bottom: 5px; }
        .item-desc { font-size: 0.85rem; color: #666; line-height: 1.4; }
        .item-badge { display: inline-block; background: #e8f5e9; color: #27ae60; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: bold; margin-top: 5px; }
        
        .item-price-total { width: 150px; text-align: right; font-weight: 800; font-size: 1.1rem; color: #b58550; }
        
        .item-action { width: 80px; text-align: center; }
        .btn-delete { color: #e74c3c; font-size: 1.2rem; transition: 0.3s; cursor: pointer; text-decoration: none; }
        .btn-delete:hover { color: #c0392b; transform: scale(1.1); }

        /* === BOTTOM BAR (FIXED) === */
        .bottom-bar { background-color: #fff; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; position: fixed; bottom: 0; left: 50%; transform: translateX(-50%); width: 100%; max-width: 1000px; box-shadow: 0 -4px 10px rgba(0,0,0,0.05); z-index: 90; border-top-left-radius: 12px; border-top-right-radius: 12px; }
        .bottom-left { display: flex; align-items: center; gap: 10px; font-weight: 600; color: #333; }
        .bottom-right { display: flex; align-items: center; gap: 25px; }
        .total-section { text-align: right; }
        .total-label { font-size: 0.9rem; color: #555; font-weight: 600; }
        .total-price { font-size: 1.8rem; font-weight: 900; color: #b58550; line-height: 1.1; }
        
        .btn-checkout { background-color: #384e1b; color: #ffffff; border: none; padding: 12px 35px; border-radius: 8px; font-size: 1.1rem; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-checkout:hover { background-color: #273812; }
        .btn-checkout:disabled { background-color: #ccc; cursor: not-allowed; }

        /* EMPTY STATE */
        .empty-cart { text-align: center; padding: 50px 20px; background: #fff; border-radius: 12px; margin-top: 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .empty-cart i { font-size: 5rem; color: #ddd; margin-bottom: 20px; }
        .empty-cart h2 { color: #333; margin-bottom: 10px; }
        .empty-cart p { color: #777; margin-bottom: 20px; }
        .btn-belanja { background-color: #4b5e2d; color: #fff; padding: 10px 25px; text-decoration: none; border-radius: 8px; font-weight: bold; transition: 0.3s; display: inline-block;}
        .btn-belanja:hover { background-color: #384e1b; }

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
                <form action="home.php" method="GET" style="margin: 0; display: flex; width: 100%; position: relative;">
                    <input type="text" name="cari" placeholder="cari furniture impianmu">
                    <button type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>
            
            <div class="nav-icons">
                <a href="keranjang.php" style="color: #4b5e2d;"><i class="fa-solid fa-cart-shopping"></i></a>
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
        <h2 class="page-title">Keranjang Belanja</h2>

        <?php if (mysqli_num_rows($query_keranjang) > 0) { ?>
            
            <div class="cart-header">
                <input type="checkbox" class="custom-checkbox" id="checkMaster" checked>
                <div class="col-produk">Produk</div>
                <div class="col-harga">Subtotal</div>
                <div class="col-aksi">Aksi</div>
            </div>

            <form action="" method="POST" id="formKeranjang">
                
                <?php 
                while ($item = mysqli_fetch_assoc($query_keranjang)) { 
                    // Hitung Opsi Tambahan
                    $opsi_arr = json_decode($item['opsi_tambahan'], true);
                    $total_opsi = 0;
                    $nama_opsi_text = "Tanpa opsi tambahan";
                    
                    if (!empty($opsi_arr)) {
                        $opsi_in = implode(',', array_map('intval', $opsi_arr));
                        $q_op = mysqli_query($koneksi, "SELECT nama_opsi, harga_tambahan FROM opsi_produk WHERE id_opsi IN ($opsi_in)");
                        $arr_nama = [];
                        while ($op = mysqli_fetch_assoc($q_op)) {
                            $total_opsi += $op['harga_tambahan'];
                            $arr_nama[] = $op['nama_opsi'];
                        }
                        $nama_opsi_text = implode(', ', $arr_nama);
                    }

                    // Hitung Subtotal (Harga Dasar x Luas) + Total Opsi
                    $harga_luas = $item['harga_dasar'] * $item['luas'];
                    $subtotal_item = $harga_luas + $total_opsi;
                ?>
                
                <div class="cart-item">
                    <input type="checkbox" class="custom-checkbox item-checkbox" name="id_keranjang[]" value="<?= $item['id_keranjang']; ?>" data-harga="<?= $subtotal_item; ?>" checked>
                    
                    <div class="item-info">
                        <img src="images/<?= htmlspecialchars($item['gambar_utama']); ?>" alt="Gambar Produk" class="item-img">
                        <div class="item-details">
                            <h3><?= htmlspecialchars($item['nama_produk']); ?></h3>
                            <div class="item-desc">
                                Luas: <strong><?= $item['luas']; ?> m²</strong> <br>
                                Opsi: <em><?= htmlspecialchars($nama_opsi_text); ?></em>
                            </div>
                            <span class="item-badge">Harga Dasar: Rp<?= number_format($item['harga_dasar'], 0, ',', '.'); ?>/m²</span>
                        </div>
                    </div>
                    
                    <div class="item-price-total">
                        Rp<?= number_format($subtotal_item, 0, ',', '.'); ?>
                    </div>
                    
                    <div class="item-action">
                        <a href="keranjang.php?del=<?= $item['id_keranjang']; ?>" class="btn-delete" title="Hapus dari keranjang" onclick="return confirm('Hapus produk ini dari keranjang?');">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                    </div>
                </div>
                
                <?php } ?>

                <div class="bottom-bar">
                    <div class="bottom-left">
                        <input type="checkbox" class="custom-checkbox" id="checkSemuaBawah" checked>
                        <span>Pilih Semua</span>
                    </div>
                    <div class="bottom-right">
                        <div class="total-section">
                            <div class="total-label">Total Belanja</div>
                            <div class="total-price" id="grandTotalText">Rp0</div>
                        </div>
                        <button type="submit" name="checkout" class="btn-checkout" id="btnCheckout">Pesan Sekarang (<span id="totalChecked">0</span>)</button>
                    </div>
                </div>
            </form>

        <?php } else { ?>
            <div class="empty-cart">
                <i class="fa-solid fa-cart-arrow-down"></i>
                <h2>Keranjangmu masih kosong nih!</h2>
                <p>Yuk, cari furniture impianmu dan wujudkan ruangan idaman sekarang.</p>
                <a href="home.php" class="btn-belanja">Belanja Sekarang</a>
            </div>
        <?php } ?>

    </div>

    <script>
        const itemCheckboxes = document.querySelectorAll('.item-checkbox');
        const checkMaster = document.getElementById('checkMaster');
        const checkSemuaBawah = document.getElementById('checkSemuaBawah');
        const grandTotalText = document.getElementById('grandTotalText');
        const totalCheckedText = document.getElementById('totalChecked');
        const btnCheckout = document.getElementById('btnCheckout');

        function formatRupiah(angka) {
            return 'Rp' + new Intl.NumberFormat('id-ID').format(angka);
        }

        function hitungTotalKeranjang() {
            let total = 0;
            let count = 0;
            let allChecked = true;

            itemCheckboxes.forEach(cb => {
                if (cb.checked) {
                    total += parseFloat(cb.getAttribute('data-harga')) || 0;
                    count++;
                } else {
                    allChecked = false;
                }
            });

            grandTotalText.textContent = formatRupiah(total);
            totalCheckedText.textContent = count;
            
            btnCheckout.disabled = count === 0;

            if(itemCheckboxes.length > 0) {
                if(checkMaster) checkMaster.checked = allChecked;
                if(checkSemuaBawah) checkSemuaBawah.checked = allChecked;
            }
        }

        function toggleSemua(status) {
            itemCheckboxes.forEach(cb => {
                cb.checked = status;
            });
            hitungTotalKeranjang();
        }

        if(checkMaster) {
            checkMaster.addEventListener('change', function() { toggleSemua(this.checked); });
        }
        if(checkSemuaBawah) {
            checkSemuaBawah.addEventListener('change', function() { toggleSemua(this.checked); });
        }

        itemCheckboxes.forEach(cb => {
            cb.addEventListener('change', hitungTotalKeranjang);
        });

        if(itemCheckboxes.length > 0) {
            hitungTotalKeranjang();
        }
    </script>
</body>
</html>