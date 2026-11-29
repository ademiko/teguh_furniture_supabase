<?php
// === KODE GABUNGAN: PINTU GERBANG SEKALIGUS HALAMAN LOGIN ===
session_start();

// 1. CEK STATUS LOGIN
if (isset($_SESSION['login'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_home.php");
        exit;
    } else {
        header("Location: home.php");
        exit;
    }
}

// 2. KODE PROSES LOGIN
require 'koneksi.php';

$error_msg = "";
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email = '$email'";
    $result = db_query($koneksi, $query);

    if (db_num_rows($result) === 1) {
        $user = db_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: admin_home.php"); 
                exit;
            } else {
                header("Location: home.php"); 
                exit;
            }
        } else {
            $error_msg = "Password yang Anda masukkan salah.";
        }
    } else {
        $error_msg = "Akun dengan email tersebut belum terdaftar.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Masuk ke Akun</title>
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
            font-size: 2.5rem; 
            color: #1a1e1b; 
            line-height: 1.25; 
            margin-bottom: 24px; 
            font-weight: 700; 
        }

        .left-panel h1 span {
            color: var(--primary);
            position: relative;
        }
        
        .login-card { 
            background: rgba(255, 255, 255, 0.92); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-radius: 20px; 
            padding: 40px; 
            width: 100%; 
            box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.08), 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid rgba(255, 255, 255, 0.8);
            position: relative;
        }

        .alert-error {
            background-color: #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1px solid #fecaca;
        }
        
        .input-wrapper { 
            margin-bottom: 20px; 
            display: flex; 
            flex-direction: column; 
        }

        .input-wrapper label { 
            font-weight: 600; 
            font-size: 0.9rem; 
            color: #374151; 
            margin-bottom: 8px; 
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
        
        .forgot-pass { 
            text-align: right; 
            margin-top: -6px; 
            margin-bottom: 24px; 
        }

        .forgot-pass a { 
            color: #4b6632; 
            text-decoration: none; 
            font-size: 0.88rem; 
            font-weight: 600;
        }
        .forgot-pass a:hover {
            color: var(--primary);
            text-decoration: underline;
        }
        
        .btn-login { 
            width: 100%;
            padding: 14px 20px;
            font-size: 1.05rem;
            letter-spacing: 0.5px;
            cursor: pointer;
        }

        .register-link {
            text-align: center;
            margin-top: 24px;
            font-size: 0.92rem;
            color: #4b5563;
        }
        .register-link a {
            color: var(--primary); 
            font-weight: 700;
            text-decoration: none;
        }
        .register-link a:hover {
            text-decoration: underline;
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
            transition: transform 0.5s ease;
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
            .left-panel h1 { text-align: center; font-size: 2rem; }
            .brand-badge { margin: 0 auto 16px auto; display: table; }
            .visual-section { width: 100%; height: 350px; }
            .img-kursi { right: 50%; transform: translateX(50%) scaleX(-1); width: 340px; bottom: 0; }
            .img-pohon { right: 50%; transform: translateX(160px); width: 150px; bottom: 0; }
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
                <i class="fa-solid fa-couch"></i> Interior Premium
            </div>
            <h1>Selamat Datang di<br><span>Teguh Furniture</span></h1>
            
            <div class="login-card">
                <?php if (!empty($error_msg)): ?>
                    <div class="alert-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?= htmlspecialchars($error_msg); ?></span>
                    </div>
                <?php endif; ?>

                <form action="index.php" method="POST">
                    <div class="input-wrapper">
                        <label for="email">Alamat Email</label>
                        <div class="input-inner">
                            <i class="fa-regular fa-envelope"></i>
                            <input type="email" id="email" name="email" placeholder="nama@email.com" required autocomplete="email">
                        </div>
                    </div>
                    
                    <div class="input-wrapper">
                        <label for="password">Kata Sandi</label>
                        <div class="input-inner">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="password" name="password" placeholder="••••••••" required>
                        </div>
                    </div>
                    
                    <div class="forgot-pass">
                        <a href="lupa_password.php">Lupa Kata Sandi?</a>
                    </div>
                    
                    <button type="submit" name="login" class="tf-btn-modern btn-login">
                        <span>Masuk Sekarang</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                    
                    <div class="register-link">
                        Belum punya akun? <a href="register.php">Daftar sekarang</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="visual-section animate-scale-in">
            <img src="images/kursi.png" alt="Kursi Teguh Furniture" class="img-kursi">
            <img src="images/pohon.png" alt="Dekorasi Alam" class="img-pohon">
        </div>
    </div>
</body>
</html>
