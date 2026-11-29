<?php
session_start();
require 'koneksi.php';

$alert_type = "";
$alert_msg = "";

// === PROSES 1: CEK AKUN & BUAT OTP ===
if (isset($_POST['cek_akun'])) {
    $email = db_escape($koneksi, $_POST['email']);
    $username = db_escape($koneksi, $_POST['username']);

    $query = "SELECT * FROM users WHERE email = '$email' AND username = '$username'";
    $result = db_query($koneksi, $query);

    if (db_num_rows($result) === 1) {
        $otp = rand(1000, 9999);
        
        $_SESSION['otp_reset'] = $otp;
        $_SESSION['reset_email'] = $email;
        $_SESSION['tahap_otp'] = true;
        
        $alert_type = "success";
        $alert_msg = "Kode OTP verifikasi Anda adalah: <strong>$otp</strong> (Simulasi pengiriman).";
    } else {
        $alert_type = "error";
        $alert_msg = "Data akun tidak ditemukan. Mohon cek kembali Email dan Username Anda.";
    }
}

// === PROSES 2: VERIFIKASI OTP ===
if (isset($_POST['verifikasi_otp'])) {
    $input_otp = $_POST['otp_input'];
    
    if (isset($_SESSION['otp_reset']) && $input_otp == $_SESSION['otp_reset']) {
        header("Location: reset_password.php");
        exit;
    } else {
        $alert_type = "error";
        $alert_msg = "Kode OTP tidak cocok! Silakan cek kembali.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi - Teguh Furniture</title>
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

        .alert-box {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .alert-success {
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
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

        .register-link { 
            text-align: center; 
            margin-top: 22px; 
            font-size: 0.92rem; 
            color: #4b5563; 
        }
        .register-link a { 
            color: var(--primary); 
            text-decoration: none; 
            font-weight: 700;
        }
        .register-link a:hover { text-decoration: underline; }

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
            .left-panel h1 { text-align: center; }
            .left-panel p.subtext { text-align: center; }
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
                <i class="fa-solid fa-key"></i> Pemulihan Akun
            </div>

            <?php if (!isset($_SESSION['tahap_otp'])) { ?>
                <h1>Lupa Kata Sandi?</h1>
                <p class="subtext">Masukkan Email dan Username yang terdaftar. Kami akan memberikan kode verifikasi keamanan.</p>
                
                <div class="login-card">
                    <?php if (!empty($alert_msg)): ?>
                        <div class="alert-box alert-<?= $alert_type; ?>">
                            <i class="fa-solid <?= $alert_type == 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'; ?>"></i>
                            <div><?= $alert_msg; ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <div class="input-wrapper">
                            <label for="email">Alamat Email Terdaftar</label>
                            <div class="input-inner">
                                <i class="fa-regular fa-envelope"></i>
                                <input type="email" id="email" name="email" placeholder="nama@email.com" required>
                            </div>
                        </div>

                        <div class="input-wrapper">
                            <label for="username">Nama Pengguna (Username)</label>
                            <div class="input-inner">
                                <i class="fa-regular fa-user"></i>
                                <input type="text" id="username" name="username" placeholder="Username akun" required>
                            </div>
                        </div>
                        
                        <button type="submit" name="cek_akun" class="tf-btn-modern btn-login">
                            <span>Kirim Kode OTP</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                        
                        <div class="register-link">
                            Ingat kata sandi? <a href="index.php">Masuk di sini</a>
                        </div>
                    </form>
                </div>
                
            <?php } else { ?>
                <h1>Verifikasi OTP</h1>
                <p class="subtext">Masukkan 4 digit kode OTP verifikasi keamanan Anda.</p>
                
                <div class="login-card">
                    <?php if (!empty($alert_msg)): ?>
                        <div class="alert-box alert-<?= $alert_type; ?>">
                            <i class="fa-solid <?= $alert_type == 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'; ?>"></i>
                            <div><?= $alert_msg; ?></div>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <div class="input-wrapper">
                            <label for="otp_input">Kode OTP (4 Digit)</label>
                            <div class="input-inner">
                                <i class="fa-solid fa-shield-halved"></i>
                                <input type="number" id="otp_input" name="otp_input" placeholder="Contoh: 1234" required style="letter-spacing: 4px; font-weight: 700; font-size: 1.2rem;">
                            </div>
                        </div>
                        
                        <button type="submit" name="verifikasi_otp" class="tf-btn-modern btn-login">
                            <span>Verifikasi & Lanjut</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                        
                        <div class="register-link">
                            <a href="lupa_password.php" onclick="<?php unset($_SESSION['tahap_otp']); ?>"><i class="fa-solid fa-arrow-left"></i> Batal & Kembali</a>
                        </div>
                    </form>
                </div>
            <?php } ?>

        </div>
        
        <div class="visual-section animate-scale-in">
            <img src="images/kursi.png" alt="Kursi Modern" class="img-kursi">
            <img src="images/pohon.png" alt="Pohon Alami" class="img-pohon">
        </div>
    </div>
</body>
</html>
