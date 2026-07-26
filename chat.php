<?php
session_start();
require 'koneksi.php';

// === PROTEKSI HALAMAN ===
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot Bantuan - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #e5e5e5; color: #333; overflow-x: hidden; display: flex; flex-direction: column; height: 100vh; }
        
        /* NAVBAR UTAMA */
        .navbar-wrapper { background-color: #e5e5e5; border-bottom: 12px solid #ffffff; z-index: 100; flex-shrink: 0; }
        .navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 20px; max-width: 1150px; margin: 0 auto; }
        .logo { display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; }
        .logo img { height: 65px; object-fit: contain; }
        .logo-text { display: flex; flex-direction: column; line-height: 1.1; }
        .logo-text .teguh { font-weight: 900; font-size: 1.3rem; color: #000; }
        .logo-text .furniture { font-weight: 700; font-size: 0.95rem; color: #4b5e2d; }
        .nav-icons { display: flex; gap: 20px; align-items: center; margin-left: auto; }
        .nav-icons a { color: inherit; text-decoration: none; }
        .nav-icons i { color: #4b5e2d; font-size: 1.4rem; cursor: pointer; } 
        .user-info { display: flex; align-items: center; gap: 15px; margin-left: 10px; border-left: 1px solid #ddd; padding-left: 20px; }
        .user-name { font-size: 0.9rem; font-weight: 600; color: #555; }
        .btn-logout { color: #e74c3c; text-decoration: none; font-size: 0.9rem; font-weight: bold; }

        /* AREA CHAT */
        .chat-container { flex: 1; max-width: 800px; width: 100%; margin: 20px auto; background: #fff; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); display: flex; flex-direction: column; overflow: hidden; }
        .chat-header { background: #4b5e2d; color: #fff; padding: 20px; display: flex; align-items: center; gap: 15px; }
        .chat-header i { font-size: 2rem; }
        .chat-header-text h2 { font-size: 1.2rem; margin-bottom: 3px; }
        .chat-header-text p { font-size: 0.85rem; opacity: 0.8; }
        
        .chat-box { flex: 1; padding: 20px; overflow-y: auto; background-color: #f9f9f9; display: flex; flex-direction: column; gap: 15px; }
        
        .message { max-width: 75%; padding: 12px 16px; border-radius: 15px; font-size: 0.95rem; line-height: 1.4; position: relative; animation: fadeIn 0.3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .msg-bot { background-color: #e5e5e5; color: #333; align-self: flex-start; border-bottom-left-radius: 0; }
        .msg-user { background-color: #4b5e2d; color: #fff; align-self: flex-end; border-bottom-right-radius: 0; }
        
        .chat-input-area { padding: 15px 20px; background: #fff; border-top: 1px solid #eee; display: flex; gap: 10px; align-items: center; }
        .chat-input-area input { flex: 1; padding: 12px 20px; border: 1px solid #ccc; border-radius: 25px; outline: none; font-size: 1rem; transition: 0.3s; }
        .chat-input-area input:focus { border-color: #4b5e2d; }
        .btn-send { background: #4b5e2d; color: #fff; border: none; width: 45px; height: 45px; border-radius: 50%; display: flex; justify-content: center; align-items: center; cursor: pointer; font-size: 1.1rem; transition: 0.2s; }
        .btn-send:hover { background: #384e1b; }
    </style>
</head>
<body>

    <div class="navbar-wrapper">
        <nav class="navbar">
            <div class="logo">
                <a href="home.php" style="text-decoration: none; display: flex; align-items: center; gap: 12px; color: inherit;">
                    <img src="images/logo.png" alt="Teguh Furniture">
                    <div class="logo-text">
                        <span class="teguh">TEGUH</span>
                        <span class="furniture">FURNITURE</span>
                    </div>
                </a>
            </div>
            
            <div class="nav-icons">
                <a href="keranjang.php"><i class="fa-solid fa-cart-shopping"></i></a>
                <a href="chat.php"><i class="fa-solid fa-comment-dots" style="color: #8c653a;"></i></a> 
                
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

    <div class="chat-container">
        <div class="chat-header">
            <i class="fa-solid fa-robot"></i>
            <div class="chat-header-text">
                <h2>Asisten Teguh Furniture</h2>
                <p>Online - Siap membantu Anda</p>
            </div>
        </div>
        
        <div class="chat-box" id="chatBox">
            <div class="message msg-bot">
                Halo, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>! 👋<br><br>
                Selamat datang di layanan bantuan otomatis Teguh Furniture. Ada yang bisa saya bantu hari ini?<br><br>
                <em>Coba ketik kata kunci seperti: <b>pesan</b>, <b>ukuran</b>, <b>keranjang</b>, <b>dp</b>, <b>cicil</b>, <b>status</b>, atau <b>ulasan</b>.</em>
            </div>
        </div>
        
        <div class="chat-input-area">
            <input type="text" id="userInput" placeholder="Ketik pertanyaan Anda di sini..." autocomplete="off">
            <button class="btn-send" onclick="sendMessage()"><i class="fa-solid fa-paper-plane"></i></button>
        </div>
    </div>

    <script>
        const chatBox = document.getElementById("chatBox");
        const userInput = document.getElementById("userInput");

        userInput.addEventListener("keypress", function(event) {
            if (event.key === "Enter") {
                event.preventDefault();
                sendMessage();
            }
        });

        function sendMessage() {
            let text = userInput.value.trim();
            if (text === "") return;

            // Tampilkan Pesan User
            appendMessage(text, "msg-user");
            userInput.value = "";

            // Simulasi Bot Sedang Mengetik
            setTimeout(() => {
                let botReply = getBotResponse(text.toLowerCase());
                appendMessage(botReply, "msg-bot");
            }, 600);
        }

        function appendMessage(text, className) {
            let msgDiv = document.createElement("div");
            msgDiv.className = "message " + className;
            msgDiv.innerHTML = text;
            chatBox.appendChild(msgDiv);
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        // ==========================================
        // OTAK BOT: DICTIONARY KEYWORD DIPERLENGKAP
        // ==========================================
        function getBotResponse(input) {
            // 1. Seputar Pemesanan & Kalkulator Ukuran
            if (input.includes("kalkulator") || input.includes("ukuran") || input.includes("custom") || input.includes("opsi") || input.includes("harga")) {
                return "Kalkulator harga di halaman produk berfungsi untuk memberi estimasi biaya berdasarkan luas (panjang x lebar) dan opsi tambahan (seperti laci/kaca). Harga akhir akan dikonfirmasi oleh admin setelah Anda checkout.";
            }
            else if (input.includes("pesan") || input.includes("beli") || input.includes("order") || input.includes("cara")) {
                return "Untuk memesan, buka halaman Home, pilih produk, isi estimasi ukuran di Kalkulator Harga, lalu klik <b>Booking Sekarang</b> (langsung bayar) atau masukkan ke <b>Keranjang</b> (jika ingin membeli banyak sekaligus).";
            } 
            
            // 2. Seputar Keranjang
            else if (input.includes("keranjang") || input.includes("hapus") || input.includes("banyak")) {
                return "Anda bisa memasukkan banyak produk ke keranjang dan checkout sekaligus. Jika ada barang yang ingin dibatalkan, tekan ikon tempat sampah berwarna merah di halaman Keranjang sebelum checkout.";
            }

            // 3. Seputar Pembayaran (DP, Rekening, E-Wallet)
            else if (input.includes("rekening") || input.includes("tf") || input.includes("transfer") || input.includes("dana") || input.includes("gopay") || input.includes("ovo")) {
                return "Pembayaran DP atau cicilan ditransfer ke <b>Bank BCA No. Rek: 1234 5678 90 A/N: Teguh Furniture</b>. Saat ini kami hanya menerima transfer bank, namun Anda tetap bisa mentransfer dari E-Wallet (Dana, OVO, Gopay) ke rekening BCA tersebut.";
            }
            else if (input.includes("dp") || input.includes("bayar") || input.includes("bukti") || input.includes("upload")) {
                return "Pembayaran DP dilakukan di halaman <b>Pesanan Saya</b>. Klik tombol <b>Info Pembayaran / Kirim DP</b> pada pesanan Anda, masukkan nomor WhatsApp, lalu unggah foto bukti transfer/struk.";
            }

            // 4. Seputar Cicilan & Pelunasan
            else if (input.includes("cicil") || input.includes("lunas") || input.includes("sisa") || input.includes("tagihan")) {
                return "Untuk melunasi sisa tagihan secara dicicil, masuk ke menu <b>Pesanan Saya</b>, klik <b>Info Detail</b> pada pesanan yang sudah DP, masukkan nominal yang ingin dibayar, dan upload buktinya di form <b>Upload Bukti Cicilan</b>.";
            }

            // 5. Seputar Status Pesanan & Verifikasi
            else if (input.includes("status") || input.includes("proses") || input.includes("verifikasi") || input.includes("menunggu") || input.includes("acc")) {
                return "Status <b>'Sedang Diproses'</b> berarti pesanan baru masuk dan menunggu persetujuan admin. Jika statusnya <b>'Menunggu Konfirmasi'</b>, berarti bukti transfer Anda sudah masuk dan sedang dicek keabsahannya oleh admin.";
            }

            // 6. Seputar Ulasan & Rating
            else if (input.includes("ulasan") || input.includes("rating") || input.includes("bintang") || input.includes("nilai") || input.includes("review")) {
                return "Anda hanya bisa memberikan rating dan ulasan jika pesanan Anda sudah berstatus <b>Selesai</b> (lunas dan barang dikonfirmasi selesai oleh admin). Tombol <b>Beri Ulasan</b> akan otomatis muncul di halaman detail pesanan tersebut.";
            }

            // 7. Kontak Admin
            else if (input.includes("admin") || input.includes("kontak") || input.includes("hubungi") || input.includes("whatsapp")) {
                return "Jika Anda butuh bantuan teknis lebih lanjut, silakan hubungi admin kami melalui WhatsApp (jam kerja) atau datang langsung ke workshop Teguh Furniture di Kebumen.";
            }

            // 8. Sapaan Ramah
            else if (input.includes("halo") || input.includes("hai") || input.includes("hi") || input.includes("pagi") || input.includes("siang") || input.includes("sore") || input.includes("malam")) {
                return "Halo! Ada yang bisa saya bantu terkait cara penggunaan aplikasi Teguh Furniture?";
            }
            else if (input.includes("terima kasih") || input.includes("thanks") || input.includes("makasih") || input.includes("oke") || input.includes("ok")) {
                return "Sama-sama! Jangan ragu untuk bertanya lagi jika Anda butuh bantuan. Selamat berbelanja! 😊";
            }

            // 9. Jika Bot Tidak Mengerti
            else {
                return "Maaf, saya kurang mengerti maksud Anda. Silakan coba gunakan kata kunci yang lebih singkat, misalnya: <b>pesan</b>, <b>ukuran</b>, <b>keranjang</b>, <b>dp</b>, <b>cicil</b>, <b>status</b>, atau <b>ulasan</b>.";
            }
        }
    </script>
</body>
</html>