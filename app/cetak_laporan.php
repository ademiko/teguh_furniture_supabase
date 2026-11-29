<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    exit("Akses Ditolak. Anda bukan admin.");
}

// === SETTING WAKTU & BULAN ===
date_default_timezone_set('Asia/Jakarta');
$bulan_sekarang = date('m');
$tahun_sekarang = date('Y');
$nama_bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$bulan_cetak = $nama_bulan[(int)$bulan_sekarang] . ' ' . $tahun_sekarang;

$laporan_masuk = [];
$total_pemasukan = 0;

// 1. Ambil Data DP (Bulan Ini)
$q_dp = db_query($koneksi, "SELECT id_pesanan, tanggal_pesan as tanggal, id_produk, opsi_tambahan, nominal_dp as nominal, 'Uang Muka (DP)' as jenis FROM pesanan WHERE EXTRACT(MONTH FROM tanggal_pesan) = '$bulan_sekarang' AND EXTRACT(YEAR FROM tanggal_pesan) = '$tahun_sekarang' AND status_pembayaran IN ('Terkonfirmasi DP', 'Lunas') AND nominal_dp > 0");

if($q_dp) {
    while($r = db_fetch_assoc($q_dp)){
        $laporan_masuk[] = $r;
        $total_pemasukan += $r['nominal'];
    }
}

// 2. Ambil Data Cicilan (Bulan Ini)
$q_cicilan = db_query($koneksi, "SELECT c.id_pesanan, c.tanggal_upload as tanggal, p.id_produk, p.opsi_tambahan, c.nominal_cicilan as nominal, CONCAT('Cicilan ke-', c.cicilan_ke) as jenis FROM riwayat_cicilan c JOIN pesanan p ON c.id_pesanan = p.id_pesanan WHERE EXTRACT(MONTH FROM c.tanggal_upload) = '$bulan_sekarang' AND EXTRACT(YEAR FROM c.tanggal_upload) = '$tahun_sekarang' AND c.status_cicilan = 'Diterima'");

if($q_cicilan) {
    while($r = db_fetch_assoc($q_cicilan)){
        $laporan_masuk[] = $r;
        $total_pemasukan += $r['nominal'];
    }
}

// 3. Urutkan berdasarkan tanggal masuk (Dari yang paling awal ke terbaru)
usort($laporan_masuk, function($a, $b) {
    return strtotime($a['tanggal']) - strtotime($b['tanggal']);
});
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mendownload Laporan...</title>
    <!-- 🔽 Library GRATIS untuk merubah HTML ke PDF langsung 🔽 -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        /* === GAYA KHUSUS KERTAS A4 === */
        body {
            font-family: 'Times New Roman', Times, serif; 
            background-color: #525659; 
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
        }
        .kertas {
            background-color: #fff;
            width: 210mm;
            min-height: 297mm;
            padding: 20mm;
            box-sizing: border-box;
        }
        
        /* === KOP SURAT === */
        .kop-surat {
            text-align: center;
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .kop-surat h1 { margin: 0; font-size: 26px; text-transform: uppercase; letter-spacing: 2px; color: #333;}
        .kop-surat p { margin: 5px 0 0 0; font-size: 14px; color: #444; }
        
        /* === JUDUL LAPORAN === */
        .judul-laporan {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 5px;
        }
        .periode {
            text-align: center;
            font-size: 14px;
            margin-bottom: 30px;
        }

        /* === TABEL DATA === */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            font-size: 13px;
        }
        th, td {
            border: 1px solid #000;
            padding: 10px 8px;
        }
        th {
            background-color: #e8e8e8; 
            text-align: center;
            font-weight: bold;
        }
        td.angka { text-align: right; }
        td.tengah { text-align: center; }
        
        /* Baris Total */
        .baris-total {
            font-weight: bold;
            background-color: #e8e8e8;
        }

        /* === TANDA TANGAN === */
        .tanda-tangan {
            width: 100%;
            display: flex;
            justify-content: flex-end;
            margin-top: 50px;
        }
        .ttd-box {
            text-align: center;
            width: 250px;
        }
        .ttd-nama {
            margin-top: 80px; 
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <!-- 🔽 Tambahkan ID area-cetak di sini 🔽 -->
    <div class="kertas" id="area-cetak">
        <!-- KOP SURAT -->
        <div class="kop-surat">
            <h1>TEGUH FURNITURE</h1>
            <p>Jl. Ronggo, Kebumen, Jawa Tengah | WhatsApp: 0812-XXXX-XXXX</p>
            <p>Email: admin@teguhfurniture.com | Website: www.teguhfurniture.com</p>
        </div>

        <div class="judul-laporan">LAPORAN PEMASUKAN KEUANGAN</div>
        <div class="periode">Periode: Bulan <?= $bulan_cetak ?></div>

        <!-- TABEL RINCIAN -->
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="15%">Tanggal Masuk</th>
                    <th width="15%">ID Pesanan</th>
                    <th width="15%">ID Produk</th>
                    <th width="25%">Keterangan Transaksi</th>
                    <th width="25%">Nominal (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if(count($laporan_masuk) > 0) {
                    $no = 1;
                    foreach($laporan_masuk as $data) {
                ?>
                    <tr>
                        <td class="tengah"><?= $no++; ?></td>
                        <td class="tengah"><?= date('d/m/Y', strtotime($data['tanggal'])); ?></td>
                        <td class="tengah">#<?= htmlspecialchars($data['id_pesanan']); ?></td>
                        <td class="tengah">PRD-<?= htmlspecialchars($data['id_produk']); ?></td>
                        <td>
                            <?= htmlspecialchars($data['jenis']); ?> 
                            <br><span style="color: #666; font-size: 11px;">Opsi: <?= htmlspecialchars($data['opsi_tambahan'] ?: 'Standar'); ?></span>
                        </td>
                        <td class="angka"><?= number_format($data['nominal'], 0, ',', '.'); ?></td>
                    </tr>
                <?php 
                    }
                } else { 
                ?>
                    <tr>
                        <td colspan="6" class="tengah" style="padding: 20px;"><i>Belum ada transaksi pemasukan pada bulan ini.</i></td>
                    </tr>
                <?php } ?>
                
                <!-- BARIS TOTAL -->
                <tr class="baris-total">
                    <td colspan="5" style="text-align: right; padding-right: 15px; font-size: 14px;">TOTAL PEMASUKAN BULAN INI</td>
                    <td class="angka" style="font-size: 14px;">Rp <?= number_format($total_pemasukan, 0, ',', '.'); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- TANDA TANGAN -->
        <div class="tanda-tangan">
            <div class="ttd-box">
                <p>Kebumen, <?= date('d') . ' ' . $nama_bulan[(int)date('m')] . ' ' . date('Y'); ?></p>
                <p>Mengetahui,</p>
                <div class="ttd-nama">Teguh</div>
                <p style="margin:0; font-size:14px;">( Admin Utama )</p>
            </div>
        </div>
    </div>

    <!-- 🔽 SCRIPT OTOMATIS DOWNLOAD PDF 🔽 -->
    <script>
        window.onload = function() {
            // Ambil elemen HTML yang mau dicetak
            const elemen = document.getElementById('area-cetak');
            
            // Konfigurasi PDF-nya
            const opsi = {
                margin:       0,
                filename:     'Laporan_Keuangan_Teguh_Furniture_<?= $bulan_cetak ?>.pdf',
                image:        { type: 'jpeg', quality: 1 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            // Proses langsung jadi PDF dan Otomatis Download
            html2pdf().set(opsi).from(elemen).save().then(function() {
                // Biar makin keren, tab-nya otomatis ketutup sendiri setelah beres download!
                setTimeout(function() {
                    window.close();
                }, 1000);
            });
        }
    </script>

</body>
</html>
