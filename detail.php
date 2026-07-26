<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

// === AMBIL DATA PRODUK BERDASARKAN ID DI URL ===
$id_produk = isset($_GET['id']) ? $_GET['id'] : 0;
$query_produk = mysqli_query($koneksi, "SELECT * FROM produk WHERE id_produk = '$id_produk'");
$produk = mysqli_fetch_assoc($query_produk);

if(!$produk) {
    header("Location: home.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail - <?= htmlspecialchars($produk['nama_produk']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* KODE CSS UTUH TIDAK DIEDIT SAMA SEKALI */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #e5e5e5; color: #333; overflow-x: hidden; }
        .container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }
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
        .search-bar button { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: #888; background: none; border: none; font-size: 1rem; cursor: pointer; } 
        .nav-icons { display: flex; gap: 20px; align-items: center; }
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } 
        .user-info { display: flex; align-items: center; gap: 15px; margin-left: 10px; border-left: 1px solid #ddd; padding-left: 20px; }
        .user-name { font-size: 0.9rem; font-weight: 600; color: #555; }
        .btn-logout { color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; }
        .product-top-section { display: flex; gap: 40px; padding: 40px 0 20px 0; }
        .product-gallery { width: 350px; }
        .main-img-box { width: 100%; height: 350px; background-color: #ffffff; border-radius: 12px; margin-bottom: 15px; overflow: hidden; display: flex; align-items: center; justify-content: center; }
        .main-img-box img { width: 100%; height: 100%; object-fit: cover; }
        .options-container { display: flex; flex-wrap: wrap; gap: 15px; margin-top: 10px; }
        .option-card { display: flex; flex-direction: column; align-items: center; width: 85px; text-align: center; }
        .thumb-box { width: 80px; height: 80px; background-color: #ffffff; border-radius: 8px; overflow: hidden; display: flex; align-items: center; justify-content: center; border: 2px solid transparent; transition: 0.3s; margin-bottom: 8px; }
        .thumb-box img { width: 100%; height: 100%; object-fit: cover; }
        .option-card:hover .thumb-box { border-color: #4b5e2d; } 
        .option-label { display: flex; flex-direction: column; align-items: center; cursor: pointer; font-size: 0.8rem; }
        .option-label input[type="checkbox"] { margin-bottom: 5px; cursor: pointer; width: 16px; height: 16px; accent-color: #4b5e2d; }
        .opsi-name { font-weight: 700; color: #333; margin-bottom: 3px; line-height: 1.1; }
        .opsi-price { color: #b58550; font-weight: 800; font-size: 0.75rem; }
        .product-info { flex: 1; padding-top: 10px; display: flex; flex-direction: column; }
        .product-info h1 { font-size: 2.2rem; line-height: 1.3; color: #000; font-weight: 800; margin-bottom: 15px; }
        .rating { font-size: 0.95rem; color: #555; margin-bottom: 15px; display: flex; align-items: center; gap: 5px; }
        .rating i { color: #f1c40f; }
        .rating span { color: #888; font-size: 0.85rem; }
        .price { font-size: 2.4rem; color: #b58550; font-weight: 800; margin-bottom: 20px; }
        .desc-short { font-size: 1rem; color: #111; font-weight: 600; line-height: 1.5; }
        
        .action-buttons { display: flex; justify-content: flex-end; gap: 15px; margin-top: auto; padding-right: 160px; }
        
        .btn { padding: 12px 20px; border-radius: 8px; font-size: 0.95rem; font-weight: 700; cursor: pointer; transition: 0.3s; border: none; }
        .btn-calc { background-color: #ffffff; color: #4b5e2d; border: 2px solid #4b5e2d; }
        .btn-calc:hover { background-color: #f0f0f0; }
        .btn-cart { background-color: #849673; color: #ffffff; }
        .btn-cart:hover { background-color: #6d7d5e; }
        .btn-book { background-color: #384e1b; color: #ffffff; }
        .btn-book:hover { background-color: #273812; }
        .full-width-section { width: 100%; background-color: #dcdcdc; border-top: 12px solid #ffffff; padding: 30px 0 80px 0; }
        .section-heading { font-size: 1.1rem; color: #444; font-weight: 800; margin-bottom: 20px; }
        .desc-long { font-size: 1rem; color: #333; line-height: 1.8; max-width: 900px; }

        /* STYLING POPUP KALKULATOR */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(3px); }
        .modal-content { background-color: #fff; width: 90%; max-width: 450px; border-radius: 15px; padding: 30px; box-shadow: 0 20px 50px rgba(0,0,0,0.2); position: relative; animation: slideDown 0.3s ease-out forwards; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        .close-modal { position: absolute; top: 20px; right: 25px; font-size: 1.5rem; color: #888; cursor: pointer; transition: 0.2s; }
        .close-modal:hover { color: #e74c3c; }
        .modal-header h3 { font-size: 1.3rem; color: #111; margin-bottom: 5px; font-weight: 800;}
        .modal-header p { font-size: 0.85rem; color: #666; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 0.9rem; font-weight: 600; color: #333; margin-bottom: 8px; }
        .input-group { position: relative; }
        .input-group input { width: 100%; padding: 12px 15px 12px 15px; border-radius: 8px; border: 1px solid #ccc; font-size: 1rem; outline: none; transition: 0.3s; }
        .input-group input:focus { border-color: #4b5e2d; box-shadow: 0 0 0 3px rgba(75, 94, 45, 0.1); }
        .input-group .unit { position: absolute; right: 15px; top: 50%; transform: translateY(-50%); color: #888; font-weight: 600; }
        .calc-result { background-color: #f8f9fa; border-radius: 8px; padding: 20px; margin-top: 25px; border-left: 4px solid #4b5e2d; }
        .res-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 0.9rem; color: #444; }
        .res-row:last-child { margin-bottom: 0; padding-top: 10px; border-top: 1px dashed #ccc; font-weight: 800; font-size: 1.1rem; color: #111; }
        .res-val { font-weight: 700; color: #b58550; }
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
        
        <form action="otwpesan.php" method="GET">
            
            <input type="hidden" name="id" value="<?= $id_produk; ?>">
            <input type="hidden" name="luas" id="hiddenLuas" value="1">
            
            <div class="product-top-section">
                <div class="product-gallery">
                    <div class="main-img-box">
                        <img src="images/<?= htmlspecialchars($produk['gambar_utama']); ?>" alt="<?= htmlspecialchars($produk['nama_produk']); ?>">
                    </div>
                    
                    <div class="options-container">
                        <?php
                        $query_opsi = mysqli_query($koneksi, "SELECT * FROM opsi_produk WHERE id_produk = '$id_produk'");
                        if(mysqli_num_rows($query_opsi) > 0) {
                            while($opsi = mysqli_fetch_assoc($query_opsi)) {
                        ?>
                        <div class="option-card">
                            <div class="thumb-box">
                                <img src="images/<?= htmlspecialchars($opsi['gambar_opsi']); ?>" alt="<?= htmlspecialchars($opsi['nama_opsi']); ?>">
                            </div>
                            <label class="option-label">
                                <input type="checkbox" name="opsi[]" class="opsi-checkbox" value="<?= $opsi['id_opsi']; ?>" data-harga="<?= $opsi['harga_tambahan']; ?>">
                                <span class="opsi-name"><?= htmlspecialchars($opsi['nama_opsi']); ?></span>
                                <span class="opsi-price">+Rp<?= number_format($opsi['harga_tambahan'], 0, ',', '.'); ?></span>
                            </label>
                        </div>
                        <?php 
                            }
                        } else {
                            echo "<p style='font-size:0.85rem; color:#777; margin-top:10px;'><i>Tidak ada opsi tambahan.</i></p>";
                        }
                        ?>
                    </div>
                </div>

                <div class="product-info">
                    <h1><?= htmlspecialchars($produk['nama_produk']); ?></h1>
                    
                    <?php
                    $q_rating = mysqli_query($koneksi, "SELECT AVG(rating) as avg_rating, COUNT(id_ulasan) as total_review 
                                                        FROM ulasan_produk 
                                                        WHERE id_produk = '$id_produk'");
                    $data_rating = mysqli_fetch_assoc($q_rating);

                    $avg_rating = $data_rating['avg_rating'] ? number_format($data_rating['avg_rating'], 1) : "0.0";
                    $total_review = $data_rating['total_review'] ? $data_rating['total_review'] : 0;
                    ?>

                    <div class="rating">
                        <i class="fa-solid fa-star"></i> <?= $avg_rating; ?>/5 <span><?= $total_review; ?> review</span>
                    </div>

                    <div class="price">Rp<?= number_format($produk['harga_dasar'], 0, ',', '.'); ?> <span style="font-size: 1rem; color: #888;">/ m²</span></div>
                    <div class="desc-short"><?= nl2br(htmlspecialchars($produk['deskripsi_singkat'])); ?></div>

                    <div class="action-buttons">
                        <button type="button" class="btn btn-calc" id="btnBukaKalkulator"><i class="fa-solid fa-calculator"></i> kalkulator harga</button>
                        <button type="submit" class="btn btn-book">Booking Sekarang</button>
                    </div>
                </div>
            </div>
            
        </form>
        </div>

    <div class="full-width-section">
        <div class="container">
            <h4 class="section-heading">DESKRIPSI PRODUK</h4>
            <div class="desc-long">
                <?= nl2br(htmlspecialchars($produk['deskripsi_lengkap'])); ?>
            </div>
        </div>
    </div>


    <div class="full-width-section">
        <div class="container">
            <h4 class="section-heading">PENILAIAN PRODUK</h4>
            <div class="desc-long">

                <?php
                $query_ulasan = mysqli_query($koneksi, "SELECT u.*, IFNULL(us.username, 'Pengguna Anonim') as username 
                                                        FROM ulasan_produk u 
                                                        LEFT JOIN users us ON u.id_user = us.id 
                                                        WHERE u.id_produk = '$id_produk'
                                                        ORDER BY u.id_ulasan DESC");

                if (mysqli_num_rows($query_ulasan) > 0) {
                    while ($r = mysqli_fetch_assoc($query_ulasan)) {
                ?>
                
                    <div style="background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; display: flex; gap: 15px; align-items: start; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                        <i class="fa-solid fa-user-circle" style="font-size: 45px; color: #ccc;"></i>
                        <div style="width: 100%;">
                            <div style="font-weight: 800; color: #333; font-size: 1.1rem;"><?= htmlspecialchars($r['username']); ?></div>
                            <div style="color: #f1c40f; margin: 5px 0;">
                                <?php for($i=1; $i<=$r['rating']; $i++) echo '★'; ?>
                            </div>
                            <div style="color: #444; font-size: 1rem; margin-bottom: 10px; line-height: 1.5;">
                                <?= htmlspecialchars($r['komentar']); ?>
                            </div>

                            <?php if (!empty($r['balasan_admin'])): ?>
                                <div style="background-color: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 4px solid #4b5e2d; margin-top: 15px;">
                                    <div style="font-weight: 700; font-size: 0.9rem; color: #4b5e2d; margin-bottom: 5px;">
                                        <i class="fa-solid fa-store"></i> Respon Penjual:
                                    </div>
                                    <div style="font-size: 0.95rem; color: #555; line-height: 1.5;">
                                        <?= nl2br(htmlspecialchars($r['balasan_admin'])); ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php 
                    }
                } else {
                    echo "<i>Belum ada penilaian untuk produk ini.</i>";
                }
                ?>
            </div>

        </div>
    </div>

    <div class="modal-overlay" id="modalKalkulator">
        <div class="modal-content">
            <i class="fa-solid fa-xmark close-modal" id="btnTutupKalkulator"></i>
            <div class="modal-header">
                <h3>Kalkulator Estimasi</h3>
                <p>Hitung kebutuhan berdasarkan luas lahan.</p>
            </div>
            
            <div class="form-group">
                <label>Panjang Ruangan (bisa desimal)</label>
                <div class="input-group">
                    <input type="number" id="inputPanjang" step="0.01" placeholder="Contoh: 2.5">
                    <span class="unit">meter</span>
                </div>
            </div>
            
            <div class="form-group">
                <label>Lebar / Tinggi Ruangan</label>
                <div class="input-group">
                    <input type="number" id="inputLebar" step="0.01" placeholder="Contoh: 3.2">
                    <span class="unit">meter</span>
                </div>
            </div>
            
            <div class="calc-result">
                <div class="res-row">
                    <span>Luas Total</span>
                    <span class="res-val" id="resLuas">0.00 m²</span>
                </div>
                <div class="res-row">
                    <span>Harga Dasar (x Luas)</span>
                    <span class="res-val" id="resHargaDasar">Rp0</span>
                </div>
                <div class="res-row">
                    <span>Total Opsi (Centang)</span>
                    <span class="res-val" id="resOpsi">Rp0</span>
                </div>
                <div class="res-row" style="margin-top: 10px; padding-top: 10px; border-top: 1px dashed #ccc;">
                    <span style="font-weight: 800; font-size: 1.1rem; color: #111;">Estimasi Total</span>
                    <span class="res-val" id="resGrandTotal" style="font-size: 1.1rem;">Rp0</span>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const modal = document.getElementById('modalKalkulator');
        const btnBuka = document.getElementById('btnBukaKalkulator');
        const btnTutup = document.getElementById('btnTutupKalkulator');
        
        const inputPanjang = document.getElementById('inputPanjang');
        const inputLebar = document.getElementById('inputLebar');
        const checkboxes = document.querySelectorAll('.opsi-checkbox');
        
        const resLuas = document.getElementById('resLuas');
        const resHargaDasar = document.getElementById('resHargaDasar');
        const resOpsi = document.getElementById('resOpsi');
        const resGrandTotal = document.getElementById('resGrandTotal');
        
        // Target input hidden di HTML Form
        const hiddenLuas = document.getElementById('hiddenLuas');
        
        const basePrice = <?= $produk['harga_dasar']; ?>;

        btnBuka.addEventListener('click', () => {
            modal.style.display = 'flex';
            hitungTotal();
        });

        btnTutup.addEventListener('click', () => {
            modal.style.display = 'none';
        });

        window.addEventListener('click', (e) => {
            if (e.target == modal) {
                modal.style.display = 'none';
            }
        });

        function formatRupiah(angka) {
            return 'Rp' + new Intl.NumberFormat('id-ID').format(angka);
        }

        function hitungTotal() {
            let p = parseFloat(inputPanjang.value) || 0;
            let l = parseFloat(inputLebar.value) || 0;
            
            let luas = p * l;
            
            if(luas > 0) { hiddenLuas.value = luas; } 
            else { hiddenLuas.value = 1; }
            
            let totalOpsi = 0;
            checkboxes.forEach(cb => {
                if(cb.checked) {
                    totalOpsi += parseFloat(cb.getAttribute('data-harga')) || 0;
                }
            });
            
            let hargaDasarTotal = luas * basePrice;
            let grandTotal = hargaDasarTotal + totalOpsi;
            
            resLuas.textContent = luas.toFixed(2) + ' m²';
            resHargaDasar.textContent = formatRupiah(hargaDasarTotal);
            resOpsi.textContent = formatRupiah(totalOpsi);
            resGrandTotal.textContent = formatRupiah(grandTotal);
        }

        inputPanjang.addEventListener('input', hitungTotal);
        inputLebar.addEventListener('input', hitungTotal);
        checkboxes.forEach(cb => {
            cb.addEventListener('change', hitungTotal);
        });

    </script>
</body>
</html>