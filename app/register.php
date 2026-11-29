<?php
// === KODE LOGIKA PHP DIMULAI DI SINI ===
require 'koneksi.php';

$error_msg = "";
if (isset($_POST['register'])) {
    $email = $_POST['email'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $password_conf = $_POST['password_confirmation'];
    $referral_code = $_POST['referral_code'];

    // Cek password sama atau tidak
    if ($password !== $password_conf) {
        $error_msg = "Konfirmasi kata sandi tidak cocok. Mohon ulangi.";
    } else {
        // Cek apakah email sudah ada di database
        $cek_email = db_query($koneksi, "SELECT email FROM users WHERE email = '$email'");
        
        if (db_num_rows($cek_email) > 0) {
            $error_msg = "Email tersebut sudah terdaftar. Silakan gunakan email lain atau langsung Masuk.";
        } else {
            // Tentukan Role
            $role = 'user';
            if ($referral_code === 'TOKOKU') {
                $role = 'admin';
            }

            // Enkripsi password
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);

            // Simpan ke database
            $query = "INSERT INTO users (username, email, password, role) VALUES ('$username', '$email', '$password_hashed', '$role')";
            
            if (db_query($koneksi, $query)) {
                header("Location: index.php?registered=success");
                exit;
            } else {
                $error_msg = "Gagal mendaftar akun, terjadi kendala pada sistem.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Buat Akun Baru</title>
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
            padding: 30px 20px;
        }

        .ambient-glow {
            position: absolute;
            width: 480px;
            height: 480px;
            background: radial-gradient(circle, rgba(75, 94, 45, 0.15) 0%, rgba(255, 255, 255, 0) 70%);
            border-radius: 50%;
            top: 5%;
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
            max-width: 480px; 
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
            margin-bottom: 22px; 
            font-weight: 700; 
        }
        .left-panel h1 span {
            color: var(--primary);
        }
        
        .signup-card { 
            background: rgba(255, 255, 255, 0.92); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 20px; 
            padding: 32px 36px; 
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
            margin-bottom: 14px; 
            display: flex; 
            flex-direction: column; 
        }
        .input-wrapper label { 
            font-weight: 600; 
            font-size: 0.88rem; 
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
            font-size: 0.95rem;
            pointer-events: none;
        }
        .input-inner input { 
            width: 100%;
            border: 1.5px solid #d1d9d4; 
            border-radius: 12px;
            padding: 10px 14px 10px 40px; 
            font-size: 0.95rem; 
            background: #ffffff; 
            color: #1f2937;
            transition: all 0.25s ease;
        }
        .input-inner input:focus { 
            outline: none; 
            border-color: var(--primary); 
            box-shadow: 0 0 0 4px rgba(45, 64, 30, 0.12);
        }

        .btn-submit { 
            width: 100%;
            padding: 13px 20px;
            font-size: 1.02rem;
            letter-spacing: 0.5px;
            cursor: pointer;
            margin-top: 10px;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #4b5563;
        }
        .login-link a {
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
        }
        .login-link a:hover {
            text-decoration: underline;
        }

        .visual-section { 
            flex: 1.2; 
            position: relative; 
            height: 520px; 
            z-index: 5; 
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .img-kursi { 
            position: absolute; 
            bottom: -20px; 
            right: 50px; 
            width: 460px; 
            z-index: 3; 
            transform: scaleX(-1); 
            filter: drop-shadow(0 25px 35px rgba(0, 0, 0, 0.15));
            transition: transform 0.4s ease;
        }
        .img-pohon { 
            position: absolute; 
            bottom: -20px; 
            right: -50px; 
            width: 220px; 
            z-index: 2; 
            filter: drop-shadow(0 15px 20px rgba(0, 0, 0, 0.1));
        }
        .visual-section:hover .img-kursi {
            transform: scaleX(-1) translateY(-6px);
        }

        @media (max-width: 1024px) {
            .floor { height: 15vh; }
            .container { flex-direction: column; justify-content: flex-start; padding: 20px 10px; min-height: auto; }
            .left-panel { width: 100%; max-width: 480px; margin-bottom: 40px; }
            .left-panel h1 { text-align: center; font-size: 1.9rem; }
            .brand-badge { margin: 0 auto 14px auto; display: table; }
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
                <i class="fa-solid fa-user-plus"></i> Gabung Bersama Kami
            </div>
            <h1>Daftar Akun Baru di<br><span>Teguh Furniture</span></h1>
            
            <div class="signup-card">
                <?php if (!empty($error_msg)): ?>
                    <div class="alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($error_msg); ?></span>
                    </div>
                <?php endif; ?>

                <form action="register.php" method="POST">
                    <div class="input-wrapper">
                        <label for="email">Alamat Email</label>
                        <div class="input-inner">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" id="email" name="email" placeholder="nama@email.com" required autocomplete="email">
                        </div>
                    </div>
                    
                    <div class="input-wrapper">
                        <label for="username">Nama Pengguna (Username)</label>
                        <div class="input-inner">
                            <i class="fa-regular fa-user"></i>
                            <input type="text" id="username" name="username" placeholder="johndoe" required>
                        </div>
                    </div>
                    
                    <div class="input-wrapper">
                        <label for="password">Kata Sandi</label>
                        <div class="input-inner">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required>
                        </div>
                    </div>
                    
                    <div class="input-wrapper">
                        <label for="password_confirmation">Ulangi Kata Sandi</label>
                        <div class="input-inner">
                            <i class="fa-solid fa-shield-halved"></i>
                            <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi" required>
                        </div>
                    </div>
                    
                    <div class="input-wrapper">
                        <label for="referral_code">Kode Referral (Opsional)</label>
                        <div class="input-inner">
                            <i class="fa-solid fa-ticket"></i>
                            <input type="text" id="referral_code" name="referral_code" placeholder="Kosongkan jika pembeli biasa">
                        </div>
                    </div>
                    
                    <button type="submit" name="register" class="tf-btn-modern btn-submit">
                        <span>Daftar Sekarang</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>

                    <div class="login-link">
                        Sudah punya akun? <a href="index.php">Masuk di sini</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="visual-section animate-scale-in">
            <img src="images/kursi.png" alt="Kursi Modern" class="img-kursi">
            <img src="images/pohon.png" alt="Pohon Tropis" class="img-pohon">
        </div>
    </div>
</body>
</html>
