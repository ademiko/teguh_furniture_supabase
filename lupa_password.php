<?php
session_start();
require 'koneksi.php';

// === PROSES 1: CEK AKUN & BUAT OTP ===
if (isset($_POST['cek_akun'])) {
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);

    // Cek apakah email dan username cocok di database
    $query = "SELECT * FROM users WHERE email = '$email' AND username = '$username'";
    $result = mysqli_query($koneksi, $query);

    if (mysqli_num_rows($result) === 1) {
        // Buat Kode OTP Acak (4 Digit)
        $otp = rand(1000, 9999);
        
        // Simpan ke session
        $_SESSION['otp_reset'] = $otp;
        $_SESSION['reset_email'] = $email;
        $_SESSION['tahap_otp'] = true; // Tandai bahwa user masuk ke tahap input OTP
        
        // Tampilkan OTP via Alert (Simulasi Localhost)
        echo "<script>
                alert('SIMULASI (Localhost):\\n\\nKode OTP Rahasia Anda adalah: $otp\\n\\n*Di aplikasi sungguhan, kode ini akan dikirim via Email atau WhatsApp.*');
              </script>";
    } else {
        echo "<script>alert('Data tidak cocok! Pastikan Email dan Username benar.');</script>";
    }
}

// === PROSES 2: VERIFIKASI OTP ===
if (isset($_POST['verifikasi_otp'])) {
    $input_otp = $_POST['otp_input'];
    
    // Cek apakah OTP yang diketik sama dengan yang di session
    if ($input_otp == $_SESSION['otp_reset']) {
        // Jika OTP benar, arahkan ke halaman reset password
        header("Location: reset_password.php");
        exit;
    } else {
        echo "<script>alert('Kode OTP salah bro! Silakan coba lagi.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Sandi - Teguh Furniture</title>
    <style>
        /* === DESAIN IDENTIK DENGAN LOGIN === */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #dcdcdc; min-height: 100vh; display: flex; flex-direction: column; overflow-x: hidden; position: relative; }
        .floor { position: absolute; bottom: 0; left: 0; width: 100%; height: 22vh; background-color: #ffffff; z-index: -1; }
        .container { display: flex; width: 100%; max-width: 1150px; min-height: 100vh; margin: 0 auto; align-items: center; justify-content: space-between; padding: 0 40px; position: relative; z-index: 1; }
        .left-panel { flex: 1; max-width: 450px; z-index: 1; transform: translateY(-20px); }
        .left-panel h1 { font-size: 2.2rem; color: #000; line-height: 1.3; margin-bottom: 10px; font-weight: 500; }
        .left-panel p { color: #555; margin-bottom: 30px; line-height: 1.5; font-size: 0.95rem; }
        .login-card { background-color: #ffffff; border-radius: 15px; padding: 40px; width: 100%; box-shadow: 0 10px 25px rgba(0,0,0,0.05); border: none; }
        .input-wrapper { margin-bottom: 25px; display: flex; flex-direction: column; }
        .input-wrapper label { font-weight: 700; font-size: 1rem; color: #333; margin-bottom: 5px; }
        .input-wrapper input { border: none; border-bottom: 1px solid #777; padding: 8px 0; font-size: 1.1rem; background: transparent; transition: 0.3s; }
        .input-wrapper input:focus { outline: none; border-bottom: 2px solid #000; }
        .btn-login { background-color: #dcdcdc; color: #000; border: none; border-radius: 20px; padding: 10px 0; width: 160px; font-size: 1.1rem; font-weight: 600; cursor: pointer; display: block; margin: 30px auto 0 auto; transition: 0.3s; }
        .btn-login:hover { background-color: #c4c4c4; }
        .register-link { text-align: center; margin-top: 25px; font-size: 0.95rem; color: #000; }
        .register-link a { color: #18A0FB; text-decoration: none; }
        .register-link a:hover { text-decoration: underline; }
        .visual-section { flex: 1.2; position: relative; height: 500px; z-index: 5; }
        .img-kursi { position: absolute; bottom: -70px; right: 100px; width: 500px; transform: scaleX(-1); z-index: 10; }
        .img-pohon { position: absolute; bottom: -70px; right: -100px; width: 250px; z-index: 2; }
    </style>
</head>
<body>
    <div class="floor"></div>
    <div class="container">
        
        <div class="left-panel">
            
            <?php if (!isset($_SESSION['tahap_otp'])) { ?>
                <h1>Lupa Sandi?</h1>
                <p>Masukkan Email dan Username Anda. Kami akan mengirimkan kode OTP untuk verifikasi.</p>
                
                <div class="login-card">
                    <form action="" method="POST">
                        <div class="input-wrapper">
                            <label>Email Terdaftar</label>
                            <input type="email" name="email" required>
                        </div>
                        <div class="input-wrapper">
                            <label>Username</label>
                            <input type="text" name="username" required>
                        </div>
                        
                        <button type="submit" name="cek_akun" class="btn-login">Kirim OTP</button>
                        
                        <div class="register-link">
                            Ingat sandi Anda? <a href="index.php">Login di sini</a>
                        </div>
                    </form>
                </div>
                
            <?php } else { ?>
                <h1>Verifikasi OTP</h1>
                <p>Masukkan 4 digit kode rahasia yang baru saja muncul di layar Anda.</p>
                
                <div class="login-card">
                    <form action="" method="POST">
                        <div class="input-wrapper">
                            <label>Kode OTP</label>
                            <input type="number" name="otp_input" placeholder="Contoh: 1234" required style="letter-spacing: 5px; font-weight: bold;">
                        </div>
                        
                        <button type="submit" name="verifikasi_otp" class="btn-login">Verifikasi</button>
                        
                        <div class="register-link">
                            <a href="lupa_password.php" onclick="<?php unset($_SESSION['tahap_otp']); ?>">Batal & Kembali</a>
                        </div>
                    </form>
                </div>
            <?php } ?>

        </div>
        
        <div class="visual-section">
            <img src="images/kursi.png" alt="Kursi" class="img-kursi">
            <img src="images/pohon.png" alt="Pohon" class="img-pohon">
        </div>
        
    </div>
</body>
</html>