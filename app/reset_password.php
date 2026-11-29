<?php
session_start();
require 'koneksi.php';

// Cek apakah user datang dari halaman verifikasi, jika tidak tendang kembali ke login
if (!isset($_SESSION['reset_email'])) {
    header("Location: index.php");
    exit;
}

$email_target = $_SESSION['reset_email'];
$error_msg = "";

if (isset($_POST['simpan_password'])) {
    $password_baru = $_POST['password_baru'];
    $konfirmasi = $_POST['konfirmasi_password'];

    if ($password_baru !== $konfirmasi) {
        $error_msg = "Konfirmasi kata sandi tidak cocok. Mohon ulangi.";
    } else {
        $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);

        $query_update = "UPDATE users SET password = '$password_hashed' WHERE email = '$email_target'";
        if (db_query($koneksi, $query_update)) {
            unset($_SESSION['reset_email']);
            unset($_SESSION['tahap_otp']);
            unset($_SESSION['otp_reset']);
            
            header("Location: index.php?reset=success");
            exit;
        } else {
            $error_msg = "Gagal memperbarui sandi, silakan coba beberapa saat lagi.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Sandi Baru - Teguh Furniture</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/modern-theme.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="js/page-transitions.js" defer></script>
    <style>
        body { 
            background: linear-gradient(135deg, #f1f5f2 0%, #e2e8e3 100%);
            min-height: 100vh; 
            display: flex; 
            flex-direction: column; 
            justify-content: center;
            align-items: center;
            overflow-x: hidden; 
            position: relative; 
            margin: 0;
            padding: 20px;
        }

        .ambient-glow {
            position: absolute;
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(75, 94, 45, 0.15) 0%, rgba(255, 255, 255, 0) 70%);
            border-radius: 50%;
            top: 10%;
            left: 5%;
            z-index: 0;
            pointer-events: none;
            filter: blur(40px);
        }
        
        .floor { 
            position: absolute; 
            bottom: 0; 
            left: 0; 
            width: 100%; 
            height: 25vh; 
            background: linear-gradient(to top, #ffffff, rgba(255, 255, 255, 0.7)); 
            z-index: 0; 
            border-top: 1px solid rgba(255, 255, 255, 0.8);
        }
        
        .container { 
            display: flex; 
            width: 100%; 
            max-width: 1100px; 
            min-height: 85vh; 
            margin: 0 auto; 
            align-items: center; 
            justify-content: space-between; 
            gap: 40px;
            position: relative; 
            z-index: 2; 
        }
        
        .left-panel { 
            flex: 1; 
            max-width: 460px; 
            z-index: 3; 
        }
        
        .brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #e4ece0;
            color: var(--primary);
            padding: 6px 14px;
            border-radius: 99px;
            font-size: 0.85rem;
            font-weight: 700;
            margin-bottom: 16px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .left-panel h1 { 
            font-size: 2.3rem; 
            color: #1a1e1b; 
            line-height: 1.25; 
            margin-bottom: 10px; 
            font-weight: 700; 
        }
        .left-panel p.subtext { 
            color: #526155; 
            margin-bottom: 24px; 
            line-height: 1.6; 
            font-size: 0.95rem; 
        }

        .login-card { 
            background: rgba(255, 255, 255, 0.92); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 20px; 
            padding: 36px 40px; 
            width: 100%; 
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.8);
        }

        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.88rem;
            font-weight: 500;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #fecaca;
        }
        
        .input-wrapper { 
            margin-bottom: 18px; 
            display: flex; 
            flex-direction: column; 
        }
        .input-wrapper label { 
            font-weight: 600; 
            font-size: 0.9rem; 
            color: #374151; 
            margin-bottom: 6px; 
        }
        .input-inner {
            position: relative;
            display: flex;
            align-items: center;
        }
        .input-inner i {
            position: absolute;
            left: 14px;
            color: #8e9c94;
            font-size: 1rem;
            pointer-events: none;
        }
        .input-inner input { 
            width: 100%;
            border: 1.5px solid #d1d9d4; 
            border-radius: 12px;
            padding: 12px 14px 12px 42px; 
            font-size: 1rem; 
            background: #ffffff; 
            color: #1f2937;
            transition: all 0.25s ease;
        }
        .input-inner input:focus { 
            outline: none; 
            border-color: var(--primary); 
            box-shadow: 0 0 0 4px rgba(45, 64, 30, 0.12);
        }
        
        .btn-login { 
            width: 100%;
            padding: 14px 20px;
            font-size: 1.05rem;
            cursor: pointer;
            margin-top: 10px;
        }

        .visual-section { 
            flex: 1.2; 
            position: relative; 
            height: 480px; 
            z-index: 5; 
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .img-kursi { 
            position: absolute; 
            bottom: -30px; 
            right: 40px; 
            width: 480px; 
            transform: scaleX(-1); 
            z-index: 10; 
            filter: drop-shadow(0 25px 35px rgba(0, 0, 0, 0.15));
            transition: transform 0.4s ease;
        }
        .img-pohon { 
            position: absolute; 
            bottom: -30px; 
            right: -60px; 
            width: 240px; 
            z-index: 2; 
            filter: drop-shadow(0 15px 20px rgba(0, 0, 0, 0.1));
        }
        .visual-section:hover .img-kursi {
            transform: scaleX(-1) translateY(-6px);
        }

        @media (max-width: 1024px) {
            .floor { height: 15vh; }
            .container { flex-direction: column; justify-content: flex-start; padding: 30px 15px; min-height: auto; }
            .left-panel { width: 100%; max-width: 480px; margin-bottom: 40px; }
            .left-panel h1, .left-panel p.subtext { text-align: center; }
            .brand-badge { margin: 0 auto 16px auto; display: table; }
            .visual-section { width: 100%; height: 320px; }
            .img-kursi { right: 50%; transform: translateX(50%) scaleX(-1); width: 320px; bottom: 0; }
            .img-pohon { right: 50%; transform: translateX(150px); width: 130px; bottom: 0; }
            .visual-section:hover .img-kursi { transform: translateX(50%) scaleX(-1) translateY(-4px); }
        }
    </style>
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>
    <div class="ambient-glow"></div>
    <div class="floor"></div>
    
    <div class="container">
        <div class="left-panel animate-enter">
            <div class="brand-badge">
                <i class="fa-solid fa-lock"></i> Pengaturan Sandi Baru
            </div>
            <h1>Buat Kata Sandi Baru</h1>
            <p class="subtext">Silakan masukkan kata sandi baru yang aman untuk akun <strong><?= htmlspecialchars($email_target); ?></strong>.</p>
            
            <div class="login-card">
                <?php if (!empty($error_msg)): ?>
                    <div class="alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($error_msg); ?></span>
                    </div>
                <?php endif; ?>

                <form action="" method="POST">
                    <div class="input-wrapper">
                        <label for="password_baru">Kata Sandi Baru</label>
                        <div class="input-inner">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password_baru" name="password_baru" placeholder="Minimal 6 karakter" required>
                        </div>
                    </div>

                    <div class="input-wrapper">
                        <label for="konfirmasi_password">Ulangi Kata Sandi Baru</label>
                        <div class="input-inner">
                            <i class="fa-solid fa-shield-halved"></i>
                            <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi kata sandi baru" required>
                        </div>
                    </div>
                    
                    <button type="submit" name="simpan_password" class="tf-btn-modern btn-login">
                        <span>Perbarui Kata Sandi</span>
                        <i class="fa-solid fa-check"></i>
                    </button>
                </form>
            </div>
        </div>
        
        <div class="visual-section animate-scale-in">
            <img src="images/kursi.png" alt="Kursi Modern" class="img-kursi">
            <img src="images/pohon.png" alt="Pohon Alami" class="img-pohon">
        </div>
    </div>
</body>
</html>
