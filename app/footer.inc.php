<?php
/**
 * Footer bersama Teguh Furniture.
 * Dipakai lewat: <?php include __DIR__ . '/footer.inc.php'; ?>
 *
 * >>> GANTI DATA DI BAWAH INI dengan data toko yang asli <<<
 */
$tf_info = [
    'alamat'  => 'Jl. Ronggo, Kebumen, Jawa Tengah',
    'wa_link' => 'https://wa.me/6281234567890',        // format: 62 + nomor tanpa 0
    'wa_text' => '0812-3456-7890',
    'email'   => 'teguhfurniture@gmail.com',
    'jam'     => 'Senin - Sabtu, 08.00 - 17.00 WIB',
];
$tf_sosmed = [
    ['ikon' => 'fa-brands fa-instagram',  'nama' => 'Instagram', 'url' => 'https://instagram.com/teguhfurniture'],
    ['ikon' => 'fa-brands fa-facebook-f', 'nama' => 'Facebook',  'url' => 'https://facebook.com/teguhfurniture'],
    ['ikon' => 'fa-brands fa-tiktok',     'nama' => 'TikTok',    'url' => 'https://tiktok.com/@teguhfurniture'],
    ['ikon' => 'fa-brands fa-whatsapp',   'nama' => 'WhatsApp',  'url' => $tf_info['wa_link']],
    ['ikon' => 'fa-brands fa-youtube',    'nama' => 'YouTube',   'url' => 'https://youtube.com/@teguhfurniture'],
];
?>
<footer class="tf-footer">
    <div class="tf-footer-inner">
        <div class="tf-footer-grid">

            <div class="tf-footer-col tf-footer-brand">
                <a href="home.php" class="tf-footer-logo">
                    <img src="images/logo.png" alt="Teguh Furniture">
                    <span>
                        <strong>TEGUH</strong>
                        <small>FURNITURE</small>
                    </span>
                </a>
                <p>Furnitur kayu pilihan dengan desain modern dan pengerjaan rapi, dibuat sesuai ukuran ruangan Anda.</p>
                <div class="tf-footer-social">
                    <?php foreach ($tf_sosmed as $s) { ?>
                        <a href="<?= htmlspecialchars($s['url']); ?>" target="_blank" rel="noopener noreferrer"
                           aria-label="<?= htmlspecialchars($s['nama']); ?>" title="<?= htmlspecialchars($s['nama']); ?>">
                            <i class="<?= htmlspecialchars($s['ikon']); ?>"></i>
                        </a>
                    <?php } ?>
                </div>
            </div>

            <div class="tf-footer-col">
                <h4>Menu</h4>
                <ul>
                    <li><a href="home.php">Beranda</a></li>
                    <li><a href="keranjang.php">Keranjang</a></li>
                    <li><a href="paketku.php">Pesanan Saya</a></li>
                    <li><a href="chat.php">Konsultasi &amp; Chat</a></li>
                    <li><a href="profile.php">Profil Saya</a></li>
                </ul>
            </div>

            <div class="tf-footer-col">
                <h4>Hubungi Kami</h4>
                <ul class="tf-footer-contact">
                    <li><i class="fa-solid fa-location-dot"></i><span><?= htmlspecialchars($tf_info['alamat']); ?></span></li>
                    <li><i class="fa-brands fa-whatsapp"></i><a href="<?= htmlspecialchars($tf_info['wa_link']); ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($tf_info['wa_text']); ?></a></li>
                    <li><i class="fa-regular fa-envelope"></i><a href="mailto:<?= htmlspecialchars($tf_info['email']); ?>"><?= htmlspecialchars($tf_info['email']); ?></a></li>
                    <li><i class="fa-regular fa-clock"></i><span><?= htmlspecialchars($tf_info['jam']); ?></span></li>
                </ul>
            </div>

            <div class="tf-footer-col">
                <h4>Pembayaran</h4>
                <p class="tf-footer-note">Transfer DP dan pelunasan lewat rekening resmi kami, lalu unggah bukti transfer di menu Pesanan Saya.</p>
                <span class="tf-footer-chip"><i class="fa-solid fa-building-columns"></i> Bank BCA</span>
                <span class="tf-footer-chip"><i class="fa-solid fa-shield-halved"></i> Pesanan terverifikasi</span>
            </div>

        </div>

        <div class="tf-footer-bottom">
            <span>&copy; <?= date('Y'); ?> Teguh Furniture. Seluruh hak cipta dilindungi.</span>
            <a href="#" class="tf-footer-top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;">
                Kembali ke atas <i class="fa-solid fa-arrow-up"></i>
            </a>
        </div>
    </div>
</footer>
