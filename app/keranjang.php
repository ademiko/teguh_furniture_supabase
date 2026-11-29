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
$query_user = db_query($koneksi, "SELECT * FROM users WHERE username = '$username'");
$data_user = db_fetch_assoc($query_user);
$id_user = $data_user ? $data_user['id'] : 0;

$email_user = isset($data_user['email']) ? $data_user['email'] : '';
$no_wa_user = isset($data_user['no_wa']) ? $data_user['no_wa'] : (isset($data_user['no_telp']) ? $data_user['no_telp'] : '');

// === PROSES HAPUS ITEM DARI KERANJANG ===
if (isset($_GET['del'])) {
    $id_del = intval($_GET['del']);
    db_query($koneksi, "DELETE FROM keranjang WHERE id_keranjang = '$id_del' AND id_user = '$id_user'");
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
            
            $q_cart = db_query($koneksi, "SELECT k.*, p.harga_dasar FROM keranjang k JOIN produk p ON k.id_produk = p.id_produk WHERE k.id_keranjang = '$id_krj' AND k.id_user = '$id_user'");
            
            if ($cart_item = db_fetch_assoc($q_cart)) {
                $id_prod = $cart_item['id_produk'];
                $luas = $cart_item['luas'];
                $opsi = $cart_item['opsi_tambahan'];
                $harga_dasar = $cart_item['harga_dasar'];
                
                $opsi_arr = json_decode($opsi, true);
                $total_opsi = 0;
                if (!empty($opsi_arr)) {
                    $opsi_in = implode(',', array_map('intval', $opsi_arr));
                    $q_opsi = db_query($koneksi, "SELECT SUM(harga_tambahan) as total FROM opsi_produk WHERE id_opsi IN ($opsi_in)");
                    $res_opsi = db_fetch_assoc($q_opsi);
                    $total_opsi = $res_opsi['total'] ?? 0;
                }
                
                $total_harga = ($harga_dasar * $luas) + $total_opsi;
                $tgl_pesan = date('Y-m-d H:i:s');
                
                $query_insert = "INSERT INTO pesanan (id_user, id_produk, luas, opsi_tambahan, total_harga, status_pesanan, status_pembayaran, tanggal_pesan, nominal_dp, nama_pemesan, email_pemesan, no_wa) 
                                 VALUES ('$id_user', '$id_prod', '$luas', '$opsi', '$total_harga', 'Sedang Diproses', 'Belum Bayar', '$tgl_pesan', 0, '$username', '$email_user', '$no_wa_user')";
                
                if (db_query($koneksi, $query_insert)) {
                    db_query($koneksi, "DELETE FROM keranjang WHERE id_keranjang = '$id_krj' AND id_user = '$id_user'");
                    $berhasil++;
                }
            }
        }
        
        if ($berhasil > 0) {
            header("Location: paketku.php?checkout=success");
            exit;
        } else {
            echo "<script>alert('Gagal memproses pesanan.'); window.location.href='keranjang.php';</script>";
        }
    } else {
        echo "<script>alert('Pilih minimal satu produk untuk di-checkout!'); window.location.href='keranjang.php';</script>";
    }
}

// === AMBIL DAFTAR BARANG DI KERANJANG ===
$query_keranjang = db_query($koneksi, "
    SELECT k.*, p.nama_produk, p.gambar_utama, p.harga_dasar 
    FROM keranjang k 
    JOIN produk p ON k.id_produk = p.id_produk 
    WHERE k.id_user = '$id_user' 
    ORDER BY k.id_keranjang DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/modern-theme.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="js/page-transitions.js" defer></script>
    <style>
        body { 
            background-color: #f7f9f7; 
            color: #2b332c; 
            overflow-x: hidden; 
            padding-bottom: 120px; 
            margin: 0;
        }
        .container { 
            max-width: 1050px; 
            margin: 0 auto; 
            padding: 0 24px; 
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
        .nav-icons a.icon-btn:hover i { color: #fff; }

        .user-info { display: flex; align-items: center; gap: 14px; margin-left: 8px; border-left: 1.5px solid #e2eae3; padding-left: 18px; }
        .user-name { font-size: 0.92rem; font-weight: 600; color: #3f4d43; }
        .btn-logout { color: #dc2626; text-decoration: none; font-size: 0.88rem; font-weight: 700; background: #fee2e2; padding: 6px 14px; border-radius: 99px; }

        /* HEADER PAGE */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 32px 0 24px 0;
        }
        .page-title { 
            font-size: 1.8rem; 
            font-weight: 800; 
            color: #1a2217; 
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .page-title i { color: var(--primary); }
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

        /* CART LIST */
        .cart-header { 
            background: #ffffff; 
            padding: 16px 24px; 
            border-radius: 14px; 
            display: flex; 
            align-items: center; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.03); 
            margin-bottom: 16px; 
            font-weight: 700; 
            color: #4b5563; 
            border: 1px solid #edf2ed;
        }
        .cart-header .col-produk { flex: 1; padding-left: 18px; }
        .cart-header .col-harga { width: 170px; text-align: right; }
        .cart-header .col-aksi { width: 80px; text-align: center; }

        .cart-item { 
            background: #ffffff; 
            padding: 22px 24px; 
            border-radius: 18px; 
            display: flex; 
            align-items: center; 
            box-shadow: 0 4px 14px rgba(0,0,0,0.03); 
            margin-bottom: 16px; 
            transition: all 0.3s ease; 
            border: 1px solid #edf2ed;
        }
        .cart-item:hover { 
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(45, 64, 30, 0.08); 
            border-color: #d1ded3;
        }
        
        .custom-checkbox { 
            width: 22px; 
            height: 22px; 
            accent-color: var(--primary); 
            cursor: pointer; 
            margin-right: 18px; 
        }
        
        .item-info { 
            display: flex; 
            flex: 1; 
            gap: 20px; 
            align-items: center; 
        }
        .item-img { 
            width: 95px; 
            height: 95px; 
            border-radius: 14px; 
            object-fit: cover; 
            border: 1px solid #eef3ef; 
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        }
        .item-details h3 { 
            font-size: 1.15rem; 
            font-weight: 800; 
            color: #1a2217; 
            margin-bottom: 6px; 
        }
        .item-desc { 
            font-size: 0.9rem; 
            color: #556658; 
            line-height: 1.5; 
        }
        .item-badge { 
            display: inline-block; 
            background: var(--primary-light); 
            color: var(--primary); 
            padding: 4px 10px; 
            border-radius: 99px; 
            font-size: 0.78rem; 
            font-weight: 700; 
            margin-top: 8px; 
        }
        
        .item-price-total { 
            width: 170px; 
            text-align: right; 
            font-weight: 800; 
            font-size: 1.25rem; 
            color: var(--primary); 
        }
        
        .item-action { width: 80px; text-align: center; }
        .btn-delete { 
            color: #9ca3af; 
            font-size: 1.2rem; 
            transition: all 0.2s ease; 
            cursor: pointer; 
            text-decoration: none; 
            padding: 8px;
            border-radius: 8px;
        }
        .btn-delete:hover { 
            color: #ef4444; 
            background: #fee2e2;
            transform: scale(1.1); 
        }

        /* BOTTOM BAR (STICKY CHECKOUT) */
        .bottom-bar { 
            background: rgba(255, 255, 255, 0.95); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 18px 36px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            position: fixed; 
            bottom: 0; 
            left: 50%; 
            transform: translateX(-50%); 
            width: 100%; 
            max-width: 1050px; 
            box-shadow: 0 -8px 25px rgba(0,0,0,0.08); 
            z-index: 90; 
            border-top-left-radius: 24px; 
            border-top-right-radius: 24px; 
            border: 1px solid rgba(0,0,0,0.06);
            border-bottom: none;
        }
        .bottom-left { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
            font-weight: 700; 
            color: #374151; 
        }
        .bottom-right { 
            display: flex; 
            align-items: center; 
            gap: 28px; 
        }
        .total-section { text-align: right; }
        .total-label { font-size: 0.88rem; color: #6b7280; font-weight: 600; margin-bottom: 2px; }
        .total-price { font-size: 1.85rem; font-weight: 900; color: var(--primary); line-height: 1.1; }
        
        .btn-checkout { 
            background-color: var(--primary); 
            color: #ffffff; 
            border: none; 
            padding: 14px 38px; 
            border-radius: 99px; 
            font-size: 1.05rem; 
            font-weight: 800; 
            cursor: pointer; 
            transition: all 0.25s ease; 
            box-shadow: 0 4px 15px var(--primary-glow);
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .btn-checkout:hover { 
            background-color: var(--primary-hover); 
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(45, 64, 30, 0.3);
        }
        .btn-checkout:disabled { 
            background-color: #cbd5e1; 
            cursor: not-allowed; 
            box-shadow: none;
            transform: none;
        }

        /* EMPTY STATE */
        .empty-cart { 
            text-align: center; 
            padding: 70px 24px; 
            background: #ffffff; 
            border-radius: 24px; 
            margin-top: 20px; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.04); 
            border: 1px solid #edf2ed;
        }
        .empty-cart i { 
            font-size: 4.5rem; 
            color: #cbdad0; 
            margin-bottom: 20px; 
        }
        .empty-cart h2 { 
            color: #1a2217; 
            margin-bottom: 8px; 
            font-weight: 800;
        }
        .empty-cart p { 
            color: #64748b; 
            margin-bottom: 24px; 
            max-width: 420px;
            margin-left: auto;
            margin-right: auto;
        }

        @media (max-width: 768px) {
            .navbar { flex-direction: column; gap: 14px; padding: 14px 16px; }
            .search-bar { width: 100%; max-width: 100%; margin: 0; }
            .cart-header { display: none; }
            .cart-item { flex-direction: column; align-items: flex-start; gap: 14px; padding: 16px; }
            .item-info { width: 100%; }
            .item-img { width: 80px; height: 80px; }
            .item-price-total { text-align: left; width: 100%; display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed #e2eae3; padding-top: 10px; }
            .bottom-bar { 
                bottom: 65px; /* Pas di atas mobile bottom nav */
                flex-direction: column; 
                gap: 12px; 
                padding: 12px 16px; 
                border-radius: 16px 16px 0 0; 
                box-shadow: 0 -6px 20px rgba(0,0,0,0.08);
            }
            .bottom-right { width: 100%; justify-content: space-between; }
            .btn-checkout { padding: 10px 18px; font-size: 0.92rem; }
            .user-info { display: none; }
        }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="pg-keranjang">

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
                    <input type="text" name="cari" placeholder="Cari furniture impianmu...">
                    <button type="submit">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>
            
            <div class="nav-icons">
                <a href="keranjang.php" class="icon-btn" style="background: var(--primary);" title="Keranjang">
                    <i class="fa-solid fa-cart-shopping" style="color: #fff;"></i>
                </a>
                <a href="chat.php" class="icon-btn" title="Chat Admin">
                    <i class="fa-solid fa-comment-dots"></i>
                </a>
                <div class="user-info">
                    <span class="user-name">Hai, <?= htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Keluar</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="container animate-enter">
        <div class="page-header">
            <h2 class="page-title"><i class="fa-solid fa-cart-shopping"></i> Keranjang Belanja</h2>
            <a href="home.php" class="btn-back-home">
                <i class="fa-solid fa-arrow-left"></i> Lanjut Belanja
            </a>
        </div>

        <?php if (db_num_rows($query_keranjang) > 0) { ?>
            
            <div class="cart-header">
                <input type="checkbox" class="custom-checkbox" id="checkMaster" checked>
                <div class="col-produk">Detail Produk</div>
                <div class="col-harga">Subtotal</div>
                <div class="col-aksi">Aksi</div>
            </div>

            <form action="" method="POST" id="formKeranjang">
                
                <?php 
                while ($item = db_fetch_assoc($query_keranjang)) { 
                    $opsi_arr = json_decode($item['opsi_tambahan'], true);
                    $total_opsi = 0;
                    $nama_opsi_text = "Tanpa opsi kustom tambahan";
                    
                    if (!empty($opsi_arr)) {
                        $opsi_in = implode(',', array_map('intval', $opsi_arr));
                        $q_op = db_query($koneksi, "SELECT nama_opsi, harga_tambahan FROM opsi_produk WHERE id_opsi IN ($opsi_in)");
                        $arr_nama = [];
                        while ($op = db_fetch_assoc($q_op)) {
                            $total_opsi += $op['harga_tambahan'];
                            $arr_nama[] = $op['nama_opsi'];
                        }
                        $nama_opsi_text = implode(', ', $arr_nama);
                    }

                    $harga_luas = $item['harga_dasar'] * $item['luas'];
                    $subtotal_item = $harga_luas + $total_opsi;
                ?>
                
                <div class="cart-item">
                    <input type="checkbox" class="custom-checkbox item-checkbox" name="id_keranjang[]" value="<?= $item['id_keranjang']; ?>" data-harga="<?= $subtotal_item; ?>" checked>
                    
                    <div class="item-info">
                        <img src="<?= htmlspecialchars(get_image_url($item['gambar_utama'])); ?>" alt="Gambar Produk" class="item-img">
                        <div class="item-details">
                            <h3><?= htmlspecialchars($item['nama_produk']); ?></h3>
                            <div class="item-desc">
                                Ukuran Luas: <strong><?= $item['luas']; ?> m²</strong> <br>
                                Opsi Pilihan: <em><?= htmlspecialchars($nama_opsi_text); ?></em>
                            </div>
                            <span class="item-badge">Harga Dasar: Rp<?= number_format($item['harga_dasar'], 0, ',', '.'); ?>/m²</span>
                        </div>
                    </div>
                    
                    <div class="item-price-total">
                        Rp<?= number_format($subtotal_item, 0, ',', '.'); ?>
                    </div>
                    
                    <div class="item-action">
                        <a href="keranjang.php?del=<?= $item['id_keranjang']; ?>" class="btn-delete" title="Hapus dari keranjang" onclick="return confirm('Hapus produk ini dari keranjang belanja Anda?');">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                    </div>
                </div>
                
                <?php } ?>

                <div class="bottom-bar">
                    <div class="bottom-left">
                        <input type="checkbox" class="custom-checkbox" id="checkSemuaBawah" checked>
                        <span>Pilih Semua Barang</span>
                    </div>
                    <div class="bottom-right">
                        <div class="total-section">
                            <div class="total-label">Total Pembayaran</div>
                            <div class="total-price" id="grandTotalText">Rp0</div>
                        </div>
                        <button type="submit" name="checkout" class="btn-checkout" id="btnCheckout">
                            <span>Checkout Sekarang</span>
                            <span style="background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 99px; font-size: 0.9rem;" id="totalChecked">0</span>
                        </button>
                    </div>
                </div>
            </form>

        <?php } else { ?>
            <div class="empty-cart animate-scale-in">
                <i class="fa-solid fa-cart-shopping"></i>
                <h2>Keranjang Belanja Anda Masih Kosong</h2>
                <p>Temukan sentuhan keindahan furnitur kayu berkualitas untuk menghidupkan ruang hunian impian Anda sekarang.</p>
                <a href="home.php" class="tf-btn-modern">
                    <i class="fa-solid fa-store"></i> Jelajahi Koleksi Sekarang
                </a>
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

    <!-- Mobile Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav">
        <a href="home.php">
            <i class="fa-solid fa-house"></i>
            <span>Beranda</span>
        </a>
        <a href="keranjang.php" class="active">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>Keranjang</span>
        </a>
        <a href="paketku.php">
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
