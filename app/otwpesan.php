<?php
session_start();
require 'koneksi.php'; 

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

// Ambil ID Produk dari URL
$id_produk = isset($_GET['id']) ? intval($_GET['id']) : 1; 

// Query Data Produk
$query_produk = db_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id_produk'");
$produk = db_fetch_assoc($query_produk);

if(!$produk) {
    header("Location: home.php");
    exit;
}

// Tangkap luas dan opsi
$luas_terpilih = isset($_GET['luas']) ? floatval($_GET['luas']) : 1.00;
$opsi_terpilih = isset($_GET['opsi']) ? (is_array($_GET['opsi']) ? $_GET['opsi'] : [$_GET['opsi']]) : [];

if (!empty($opsi_terpilih)) {
    $opsi_in = implode(',', array_map('intval', $opsi_terpilih));
    $query_opsi = db_query($koneksi, "SELECT * FROM opsi_produk WHERE id_produk = '$id_produk' AND id_opsi IN ($opsi_in)");
} else {
    $query_opsi = false; 
}

$dummy_alamat = "Jalan Tenis Meja No. 99, Surakarta";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Pra Pesan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #ffffff; color: #333; overflow-x: hidden; } 
        .container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }
        .navbar-wrapper { background-color: #e5e5e5; border-bottom: 12px solid #ffffff; position: sticky; top: 0; z-index: 100; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; max-width: 1150px; margin: 0 auto; }
        .logo { display: flex; align-items: center; gap: 12px; }
        .logo img { height: 65px; object-fit: contain; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.1; }
        .logo-text .teguh { font-weight: 900; font-size: 1.3rem; color: #000; }
        .logo-text .furniture { font-weight: 700; font-size: 0.95rem; color: #4b5e2d; }
        .search-bar { flex: 1; max-width: 500px; margin: 0 30px; position: relative; }
        .search-bar input { width: 100%; padding: 10px 40px 10px 20px; border-radius: 25px; border: 1px solid #ccc; outline: none; font-size: 1rem; }
        .search-bar i { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: #888; }
        .nav-icons { display: flex; gap: 20px; align-items: center; }
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } 
        .user-info { display: flex; align-items: center; gap: 15px; margin-left: 10px; border-left: 1px solid #ddd; padding-left: 20px; }
        .user-name { font-size: 0.9rem; font-weight: 600; color: #555; }
        .btn-logout { color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; }
        
        .status-bar { display: flex; justify-content: center; gap: 50px; margin: 30px 0; font-weight: 600; color: #333; }
        .status-item { padding: 8px 20px; border-radius: 20px; font-size: 1.05rem; }
        .status-active { background-color: #9cb176; color: #111; }
        
        .checkout-container { max-width: 900px; margin: 0 auto 100px auto; }
        .product-card-wrapper { background-color: #f0f0f0; padding: 20px; display: flex; gap: 15px; align-items: flex-start; margin-bottom: 15px; }
        .custom-checkbox { width: 22px; height: 22px; accent-color: #777; cursor: pointer; margin-top: 60px; }
        .product-card { background-color: #ffffff; border-radius: 12px; padding: 20px; display: flex; gap: 25px; flex: 1; position: relative; }
        .img-placeholder { width: 160px; height: 160px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .img-placeholder img { width: 100%; height: 100%; object-fit: cover; }
        .product-details { flex: 1; }
        .product-details h2 { font-size: 1.6rem; font-weight: 800; color: #000; margin-bottom: 10px; }
        .rating { font-size: 0.9rem; color: #888; margin-bottom: 10px; display: flex; align-items: center; gap: 5px; }
        .rating i { color: #f1c40f; }
        .price { font-size: 1.8rem; color: #b58550; font-weight: 800; margin-bottom: 15px; }
        .desc { font-size: 0.95rem; color: #111; font-weight: 600; line-height: 1.4; }
        
        .qty-box { position: absolute; bottom: 20px; right: 20px; background-color: #d1d1d1; border-radius: 20px; display: flex; align-items: center; padding: 5px 15px; gap: 10px; }
        .qty-box input { width: 60px; background: transparent; border: none; text-align: right; font-size: 1.1rem; font-weight: 800; color: #333; outline: none; }
        .qty-box span { font-size: 1.1rem; font-weight: 800; color: #555; }
        
        .opsi-fiks-container { margin-bottom: 20px; }
        .opsi-fiks-title { font-size: 1.1rem; color: #111; font-weight: 800; margin-bottom: 10px; padding-left: 5px; }
        .opsi-fiks-item { background-color: #ffffff; padding: 15px 20px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 10px; }
        .opsi-fiks-label { display: flex; align-items: center; gap: 15px; cursor: pointer; }
        .opsi-fiks-checkbox { width: 20px; height: 20px; accent-color: #4b5e2d; cursor: pointer; }
        .opsi-fiks-name { font-weight: 700; color: #333; font-size: 1rem; }
        .opsi-fiks-price { font-weight: 800; color: #b58550; font-size: 1.1rem; }
        
        .info-box { background-color: #f0f0f0; padding: 15px 20px; margin-bottom: 15px; border-radius: 8px; }
        .info-title { font-size: 0.9rem; color: #555; margin-bottom: 5px; }
        .info-content { font-size: 1rem; font-weight: 700; color: #111; display: flex; align-items: center; gap: 10px; }
        .icon-danger { color: #ff0000; font-size: 1.2rem; }
        
        .bottom-bar { background-color: #dcdcdc; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; position: fixed; bottom: 0; left: 50%; transform: translateX(-50%); width: 100%; max-width: 900px; z-index: 90; }
        .bottom-left { display: flex; align-items: center; gap: 10px; font-weight: 600; color: #333; }
        .bottom-right { display: flex; align-items: center; gap: 25px; }
        .total-section { text-align: right; }
        .total-price { font-size: 1.8rem; font-weight: 800; color: #b58550; line-height: 1; }
        .total-label { font-size: 0.85rem; color: #555; font-weight: 600; }
        
        .btn-pesan { background-color: #384e1b; color: #ffffff; border: none; padding: 15px 30px; border-radius: 8px; font-size: 1.05rem; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-pesan:hover { background-color: #273812; }
        
        .btn-cart { background-color: #849673; color: #ffffff; border: none; padding: 15px 30px; border-radius: 8px; font-size: 1.05rem; font-weight: 700; cursor: pointer; transition: 0.3s; }
        .btn-cart:hover { background-color: #6d7d5e; }
        
        .alamat-container { display: flex; flex-direction: column; gap: 10px; margin-top: 10px; }
        .form-control { width: 100%; padding: 10px 15px; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95rem; font-family: inherit; outline: none; transition: 0.3s; }
        .form-control:focus { border-color: #4b5e2d; }
        textarea.form-control { resize: vertical; min-height: 80px; }
        .btn-lokasi { background-color: #e5e5e5; border: 1px solid #ccc; padding: 8px 15px; border-radius: 6px; cursor: pointer; font-weight: 600; color: #333; display: flex; align-items: center; gap: 8px; width: fit-content; transition: 0.2s; }
        .btn-lokasi:hover { background-color: #d1d1d1; }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="pg-otwpesan">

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
                <input type="text" placeholder="cari furniture impianmu">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            
            <div class="nav-icons">
                <i class="fa-solid fa-cart-shopping"></i>
                <i class="fa-solid fa-comment-dots"></i>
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
        <div class="status-bar">
            <div class="status-item status-active">Sedang Diproses</div>
            <div class="status-item">Desain</div>
            <div class="status-item">Pemasangan</div>
            <div class="status-item">Selesai</div>
        </div>

        <form action="paketaktif.php" method="POST">
            
            <input type="hidden" name="id_produk" value="<?= $id_produk; ?>">
            <input type="hidden" name="total_harga" id="inputTotalHarga" value="0">

            <div class="checkout-container">
                <div class="product-card-wrapper">
                    <input type="checkbox" class="custom-checkbox" id="checkProduk" checked>
                    <div class="product-card">
                        <div class="img-placeholder">
                            <img src="<?= htmlspecialchars(get_image_url($produk['gambar_utama'])); ?>" alt="<?= htmlspecialchars($produk['nama_produk']); ?>">
                        </div>
                        <div class="product-details">
                            <h2><?= htmlspecialchars($produk['nama_produk']); ?></h2>
                            <div class="rating">
                                <i class="fa-solid fa-star"></i> <?= htmlspecialchars($produk['rating']); ?>/5 <span><?= htmlspecialchars($produk['jumlah_review']); ?></span>
                            </div>
                            <div class="price">Rp<?= number_format($produk['harga_dasar'], 0, ',', '.'); ?> <span style="font-size: 1rem; color: #888;">/ m²</span></div>
                            <div class="desc"><?= nl2br(htmlspecialchars($produk['deskripsi_singkat'])); ?></div>
                        </div>

                        <div class="qty-box">
                            <input type="number" id="inputLuas" name="luas_m2" value="<?= $luas_terpilih; ?>" step="0.01" min="0.1" title="Luas dalam m2">
                            <span>m²</span>
                        </div>
                    </div>
                </div>

                <?php if($query_opsi && db_num_rows($query_opsi) > 0) { ?>
                <div class="opsi-fiks-container">
                    <h3 class="opsi-fiks-title">Opsi Tambahan Terpilih</h3>
                    <?php while($opsi = db_fetch_assoc($query_opsi)) { ?>
                    <div class="opsi-fiks-item">
                        <label class="opsi-fiks-label">
                            <input type="checkbox" class="opsi-fiks-checkbox" name="opsi[]" value="<?= $opsi['id_opsi']; ?>" checked data-harga="<?= $opsi['harga_tambahan']; ?>">
                            <span class="opsi-fiks-name"><?= htmlspecialchars($opsi['nama_opsi']); ?></span>
                        </label>
                        <span class="opsi-fiks-price">+Rp<?= number_format($opsi['harga_tambahan'], 0, ',', '.'); ?></span>
                    </div>
                    <?php } ?>
                </div>
                <?php } ?>
                
                <div class="info-box">
                    <div class="info-title">Alamat Pengiriman / Pemasangan:</div>
                    <div class="alamat-container">
                        <button type="button" class="btn-lokasi" id="btnGetLocation">
                            <i class="fa-solid fa-location-crosshairs"></i> Gunakan Lokasi Saat Ini
                        </button>
                        <p id="lokasiStatus" style="font-size: 0.8rem; color: #666; display: none; margin-top:-5px;"></p>
                        
                        <textarea name="alamat_lengkap" id="inputAlamat" class="form-control" placeholder="Ketik alamat lengkap manual atau klik tombol di atas..." required><?= htmlspecialchars($dummy_alamat); ?></textarea>
                        
                        <input type="text" name="patokan_rumah" class="form-control" placeholder="Patokan Rumah (Contoh: Pagar hitam, sebelah warung madura)">
                    </div>
                </div>

                <div class="info-box">
                    <div class="info-title">Metode pembayaran:</div>
                    <div class="info-content">
                        <i class="fa-solid fa-triangle-exclamation icon-danger"></i> HUBUNGI PENJUAL UNTUK LEBIH LANJUT
                    </div>
                </div>

                <div class="info-box">
                    <div class="info-title">Mohon Perhatikan:</div>
                    <div class="info-content" style="font-size: 0.9rem;">
                        <i class="fa-solid fa-triangle-exclamation icon-danger"></i> Setelah Proses Pesan selesai mohon untuk konfirmasi lebih lanjut, ke Nomor Whats Up yang tertera. Terimakasih
                    </div>
                </div>
            </div> 

            <div class="bottom-bar">
                <div class="bottom-left">
                    <input type="checkbox" class="custom-checkbox" id="checkSemua" style="margin-top:0;" checked>
                    <span>Pilih Semua</span>
                </div>
                <div class="bottom-right">
                    <div class="total-section">
                        <div class="total-price" id="displayTotalBawah">Rp0</div>
                        <div class="total-label">Estimasi Total</div>
                    </div>
                    
                    <button type="submit" formaction="proseskeranjang.php" formmethod="POST" class="btn-cart">
                        <i class="fa-solid fa-cart-shopping"></i> Masukan Keranjang
                    </button>
                    <button type="submit" class="btn-pesan">Pesan Sekarang</button>
                </div>
            </div>
            
        </form>
    </div>

    <script>
        const inputLuas = document.getElementById('inputLuas');
        const checkboxesOpsi = document.querySelectorAll('.opsi-fiks-checkbox');
        const checkProduk = document.getElementById('checkProduk');
        const displayTotalBawah = document.getElementById('displayTotalBawah');
        const checkSemua = document.getElementById('checkSemua');
        const inputTotalHarga = document.getElementById('inputTotalHarga'); 
        
        const basePrice = <?= $produk['harga_dasar']; ?>;

        function formatRupiah(angka) {
            return 'Rp' + new Intl.NumberFormat('id-ID').format(angka);
        }

        function hitungTotal() {
            let total = 0;
            if(checkProduk.checked) {
                let luas = parseFloat(inputLuas.value) || 0;
                total += (luas * basePrice);
            }
            checkboxesOpsi.forEach(cb => {
                if (cb.checked) {
                    total += parseFloat(cb.getAttribute('data-harga')) || 0;
                }
            });
            displayTotalBawah.textContent = formatRupiah(total);
            inputTotalHarga.value = total; 
        }

        checkSemua.addEventListener('change', function() {
            const isChecked = this.checked;
            checkProduk.checked = isChecked;
            checkboxesOpsi.forEach(cb => { cb.checked = isChecked; });
            hitungTotal();
        });

        function periksaPilihSemua() {
            let allChecked = checkProduk.checked;
            checkboxesOpsi.forEach(cb => { if(!cb.checked) { allChecked = false; } });
            checkSemua.checked = allChecked;
        }

        inputLuas.addEventListener('input', hitungTotal);
        checkProduk.addEventListener('change', () => { hitungTotal(); periksaPilihSemua(); });
        checkboxesOpsi.forEach(cb => { cb.addEventListener('change', () => { hitungTotal(); periksaPilihSemua(); }); });

        hitungTotal();

        const btnGetLocation = document.getElementById('btnGetLocation');
        const inputAlamat = document.getElementById('inputAlamat');
        const lokasiStatus = document.getElementById('lokasiStatus');

        btnGetLocation.addEventListener('click', () => {
            if (navigator.geolocation) {
                lokasiStatus.style.display = 'block';
                lokasiStatus.textContent = "Meminta izin dan melacak lokasi...";
                lokasiStatus.style.color = "#888";
                
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const lat = position.coords.latitude;
                        const lon = position.coords.longitude;
                        lokasiStatus.textContent = "Koordinat ditemukan! Menerjemahkan ke alamat teks...";
                        
                        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`)
                            .then(response => response.json())
                            .then(data => {
                                if(data && data.display_name) {
                                    inputAlamat.value = data.display_name;
                                    lokasiStatus.textContent = "Alamat berhasil dilacak!";
                                    lokasiStatus.style.color = "#4b5e2d";
                                } else {
                                    lokasiStatus.textContent = "Gagal menerjemahkan alamat. Silakan ketik manual.";
                                    lokasiStatus.style.color = "#ff0000";
                                }
                            })
                            .catch(error => {
                                lokasiStatus.textContent = "Terjadi kesalahan jaringan.";
                                lokasiStatus.style.color = "#ff0000";
                            });
                    },
                    (error) => {
                        lokasiStatus.textContent = "Izin lokasi ditolak atau gagal mendeteksi.";
                        lokasiStatus.style.color = "#ff0000";
                    }
                );
            } else {
                alert("Browser tidak mendukung fitur lokasi otomatis.");
            }
        });
    </script>
</body>
</html>
