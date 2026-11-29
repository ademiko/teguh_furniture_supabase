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
    <title>Bantuan & Konsultasi - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/modern-theme.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="js/page-transitions.js" defer></script>
    <style>
        body { 
            background-color: #f7f9f7; 
            color: #2b332c; 
            overflow-x: hidden; 
            display: flex; 
            flex-direction: column; 
            height: 100vh; 
            margin: 0;
        }
        
        /* NAVBAR UTAMA */
        .navbar-wrapper {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            z-index: 100;
            flex-shrink: 0;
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

        .nav-icons { display: flex; gap: 16px; align-items: center; margin-left: auto; }
        .nav-icons a.icon-btn { color: var(--text-main); text-decoration: none; width: 42px; height: 42px; border-radius: 50%; background: #f0f4f0; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; } 
        .nav-icons a.icon-btn i { color: var(--primary); font-size: 1.15rem; }
        .nav-icons a.icon-btn:hover { background: var(--primary); color: #fff; transform: translateY(-2px); }
        .nav-icons a.icon-btn:hover i { color: #fff; }

        .user-info { display: flex; align-items: center; gap: 14px; margin-left: 8px; border-left: 1.5px solid #e2eae3; padding-left: 18px; }
        .user-name { font-size: 0.92rem; font-weight: 600; color: #3f4d43; }
        .btn-logout { color: #dc2626; text-decoration: none; font-size: 0.88rem; font-weight: 700; background: #fee2e2; padding: 6px 14px; border-radius: 99px; }

        /* AREA CHAT */
        .chat-container { 
            flex: 1; 
            max-width: 860px; 
            width: 100%; 
            margin: 24px auto; 
            background: #ffffff; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.06); 
            display: flex; 
            flex-direction: column; 
            overflow: hidden; 
            border: 1px solid #edf2ed;
        }
        .chat-header { 
            background: linear-gradient(135deg, #1c2714 0%, #2d401e 100%); 
            color: #ffffff; 
            padding: 20px 28px; 
            display: flex; 
            align-items: center; 
            gap: 16px; 
        }
        .chat-header i { font-size: 2rem; color: #b5cfa5; }
        .chat-header-text h2 { font-size: 1.25rem; font-weight: 800; margin: 0 0 3px 0; }
        .chat-header-text p { font-size: 0.85rem; color: #d0e0c8; margin: 0; display: flex; align-items: center; gap: 6px; }
        .online-dot { width: 8px; height: 8px; background: #22c55e; border-radius: 50%; display: inline-block; }
        
        .chat-box { 
            flex: 1; 
            padding: 24px; 
            overflow-y: auto; 
            background-color: #f8faf8; 
            display: flex; 
            flex-direction: column; 
            gap: 16px; 
        }
        
        .message { 
            max-width: 75%; 
            padding: 14px 18px; 
            border-radius: 18px; 
            font-size: 0.95rem; 
            line-height: 1.5; 
            position: relative; 
            animation: tfFadeScaleIn 0.3s ease-out; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        
        .msg-bot { 
            background-color: #ffffff; 
            color: #1f2937; 
            align-self: flex-start; 
            border-bottom-left-radius: 4px; 
            border: 1px solid #e5eee7;
        }
        .msg-user { 
            background-color: var(--primary); 
            color: #ffffff; 
            align-self: flex-end; 
            border-bottom-right-radius: 4px; 
        }
        
        .chat-input-area { 
            padding: 16px 24px; 
            background: #ffffff; 
            border-top: 1px solid #edf2ed; 
            display: flex; 
            gap: 12px; 
            align-items: center; 
        }
        .chat-input-area input { 
            flex: 1; 
            padding: 14px 22px; 
            border: 1.5px solid #d9e3db; 
            border-radius: 99px; 
            outline: none; 
            font-size: 0.98rem; 
            transition: 0.25s; 
        }
        .chat-input-area input:focus { 
            border-color: var(--primary); 
            box-shadow: 0 0 0 4px rgba(45, 64, 30, 0.1); 
        }
        .btn-send { 
            background: var(--primary); 
            color: #ffffff; 
            border: none; 
            width: 48px; 
            height: 48px; 
            border-radius: 50%; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            cursor: pointer; 
            font-size: 1.15rem; 
            transition: all 0.25s ease; 
            box-shadow: 0 4px 12px var(--primary-glow);
        }
        .btn-send:hover { 
            background: var(--primary-hover); 
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .navbar { padding: 12px 16px; }
            .user-info { display: none; }
            .chat-container { margin: 10px 10px 75px 10px; border-radius: 16px; }
            .chat-header { padding: 14px 18px; }
            .chat-header i { font-size: 1.5rem; }
            .chat-header-text h2 { font-size: 1.1rem; }
            .message { max-width: 88%; font-size: 0.9rem; padding: 10px 14px; }
            .chat-input-area { padding: 12px 14px; }
            .chat-input-area input { padding: 10px 14px; font-size: 0.9rem; }
            .btn-send { width: 42px; height: 42px; font-size: 1rem; }
        }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="pg-chat">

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
            
            <div class="nav-icons">
                <a href="keranjang.php" class="icon-btn" title="Keranjang"><i class="fa-solid fa-cart-shopping"></i></a>
                <a href="home.php" class="icon-btn" title="Beranda"><i class="fa-solid fa-house"></i></a>
                
                <div class="user-info">
                    <span class="user-name">Hai, <?= htmlspecialchars($_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">Keluar</a>
                </div>
            </div>
        </nav>
    </div>

    <div class="chat-container animate-enter">
        <div class="chat-header">
            <i class="fa-solid fa-robot"></i>
            <div class="chat-header-text">
                <h2>Asisten Teguh Furniture</h2>
                <p><span class="online-dot"></span> Online & Siap Menjawab Pertanyaan Anda</p>
            </div>
        </div>
        
        <div class="chat-box" id="chatBox">
            <div class="message msg-bot">
                Halo, <strong><?= htmlspecialchars($_SESSION['username']); ?></strong>! 👋<br><br>
                Selamat datang di layanan konsultasi interaktif Teguh Furniture. Ada yang dapat kami bantu seputar furnitur, estimasi luas, atau pemesanan hari ini?<br><br>
                <em>Silakan ketik pertanyaan Anda, atau gunakan kata kunci seperti: <b>pesan</b>, <b>kalkulator</b>, <b>dp</b>, <b>status</b>, atau <b>keranjang</b>.</em>
            </div>
        </div>
        
        <div class="chat-input-area">
            <input type="text" id="userInput" placeholder="Tulis pertanyaan Anda seputar pesanan atau produk di sini..." autocomplete="off">
            <button class="btn-send" onclick="sendMessage()" title="Kirim"><i class="fa-solid fa-paper-plane"></i></button>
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

            appendMessage(text, "msg-user");
            userInput.value = "";

            setTimeout(() => {
                let botReply = getBotResponse(text.toLowerCase());
                appendMessage(botReply, "msg-bot");
            }, 500);
        }

        function appendMessage(text, className) {
            let msgDiv = document.createElement("div");
            msgDiv.className = "message " + className;
            msgDiv.innerHTML = text;
            chatBox.appendChild(msgDiv);
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        function getBotResponse(input) {
            if (input.includes("kalkulator") || input.includes("ukuran") || input.includes("custom") || input.includes("opsi") || input.includes("harga")) {
                return "Kalkulator estimasi di halaman detail produk dapat menghitung biaya berdasarkan luas (panjang x lebar) dan pilihan variasi finishing tambahan yang Anda pilih secara real-time.";
            }
            else if (input.includes("pesan") || input.includes("beli") || input.includes("order") || input.includes("cara")) {
                return "Untuk memesan, buka halaman Koleksi, pilih furnitur impian Anda, tentukan ukuran luas, lalu klik <b>Lanjut Pemesanan</b> atau masukkan terlebih dahulu ke keranjang belanja Anda.";
            } 
            else if (input.includes("keranjang") || input.includes("hapus") || input.includes("banyak")) {
                return "Anda dapat menampung beberapa furnitur di menu <b>Keranjang Belanja</b>. Centang item yang ingin di-checkout, dan sistem akan mengumpulkan pesanan secara praktis sekaligus.";
            }
            else if (input.includes("dp") || input.includes("uang muka") || input.includes("bayar") || input.includes("transfer")) {
                return "Setelah pesanan Anda diverifikasi toko, Anda dapat mentransfer DP ke rekening BCA resmi kami dan mengunggah bukti struk transfer di menu <b>Pesanan Saya</b>.";
            }
            else if (input.includes("status") || input.includes("resi") || input.includes("proses") || input.includes("lacak")) {
                return "Seluruh riwayat status seperti <i>Sedang Diproses</i>, <i>Disetujui</i>, hingga pelunasan dapat Anda pantau setiap saat secara transparan di halaman <b>Pesanan Saya</b>.";
            }
            else {
                return "Terima kasih atas pertanyaannya! Tim admin kami akan segera membantu Anda lebih detail jika Anda membutuhkan pesanan khusus kayu kustom atau konsultasi proyek interior.";
            }
        }
    </script>

    <!-- Mobile Bottom Navigation Bar -->
    <nav class="mobile-bottom-nav">
        <a href="home.php">
            <i class="fa-solid fa-house"></i>
            <span>Beranda</span>
        </a>
        <a href="keranjang.php">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>Keranjang</span>
        </a>
        <a href="paketku.php">
            <i class="fa-solid fa-receipt"></i>
            <span>Pesanan</span>
        </a>
        <a href="chat.php" class="active">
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
