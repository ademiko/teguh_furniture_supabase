<?php
// === KODE LOGIKA LOGIN PHP ===
session_start();
require 'koneksi.php';

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($koneksi, $query);

    if (mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);

        if (password_verify($password, $user['password'])) {
            // Set Sesi Memori
            $_SESSION['login'] = true;
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Pengecekan Arah Dasbor
            if ($user['role'] === 'admin') {
                header("Location: admin.php"); 
                exit;
            } else {
                header("Location: home.php"); 
                exit;
            }
        } else {
            echo "<script>alert('Password salah bro!');</script>";
        }
    } else {
        echo "<script>alert('Email tidak ditemukan!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Login</title>
    <style>
        /* === KODE CSS DESAIN === */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        body { 
            background-color: #dcdcdc; 
            min-height: 100vh; 
            display: flex; 
            flex-direction: column; 
            overflow-x: hidden; 
            position: relative; 
        }
        
        .floor { 
            position: absolute; 
            bottom: 0; 
            left: 0; 
            width: 100%; 
            height: 22vh; 
            background-color: #ffffff; 
            z-index: -1; 
        }
        
        .container { 
            display: flex; 
            width: 100%; 
            max-width: 1150px; 
            min-height: 100vh; 
            margin: 0 auto; 
            align-items: center; 
            justify-content: space-between; 
            padding: 0 40px; 
            /* Jarak mutlak dihapus biar bisa tumpang tindih */
            position: relative; 
            z-index: 1; 
        }
        
        .left-panel { 
            flex: 1; 
            max-width: 450px; 
            /* DIUBAH: z-index diturunin jadi 1 biar kotak form ada DI BELAKANG kursi */
            z-index: 1; 
            transform: translateY(-20px); 
        }
        
        .left-panel h1 { 
            font-size: 2.2rem; 
            color: #000; 
            line-height: 1.3; 
            margin-bottom: 30px; 
            font-weight: 500; 
        }
        
        .login-card { 
            background-color: #ffffff; 
            border-radius: 15px; 
            padding: 40px; 
            width: 100%; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
            border: none; 
        }
        
        .input-wrapper { margin-bottom: 25px; display: flex; flex-direction: column; }
        .input-wrapper label { font-weight: 700; font-size: 1rem; color: #333; margin-bottom: 5px; }
        .input-wrapper input { border: none; border-bottom: 1px solid #777; padding: 8px 0; font-size: 1.1rem; background: transparent; transition: 0.3s; }
        .input-wrapper input:focus { outline: none; border-bottom: 2px solid #000; }
        
        .forgot-pass { text-align: right; margin-top: -10px; margin-bottom: 30px; }
        .forgot-pass a { color: #18A0FB; text-decoration: none; font-size: 0.95rem; }
        
        .btn-login { 
            background-color: #dcdcdc; 
            color: #000; 
            border: none; 
            border-radius: 20px; 
            padding: 10px 0; 
            width: 160px; 
            font-size: 1.1rem; 
            font-weight: 600; 
            cursor: pointer; 
            display: block; 
            margin: 0 auto; 
            transition: 0.3s; 
        }
        .btn-login:hover { background-color: #c4c4c4; }

        .register-link {
            text-align: center;
            margin-top: 25px;
            font-size: 0.95rem;
            color: #000;
        }
        .register-link a {
            color: #18A0FB; 
            text-decoration: none;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
        
        /* ========================================================================= */
        /* --- KODE REVISI TUMPANG TINDIH & ARAH KURSI --- */
        /* ========================================================================= */
        .visual-section { 
            flex: 1.2; 
            position: relative; 
            height: 500px; 
            /* DIUBAH: z-index dinaikin biar bagian gambar selalu DI DEPAN form */
            z-index: 5; 
        }
        
        .img-kursi { 
            position: absolute; 
            bottom: -70px; /* Kaki tetap nyebur ke lantai putih */
            
            /* DIUBAH: Angka right dibesarkan biar kursi ketarik ke KIRI numpuk di atas form */
            right: 100px; 
            
            width: 500px; /* Ukuran dibikin pas */
            
            /* DIUBAH: Dibalik lagi arahnya biar lampu di kanan! */
            transform: scaleX(-1); 
            
            z-index: 10; /* Kursi di posisi paling depan */
        }
        
        .img-pohon { 
            position: absolute; 
            bottom: -70px; 
            
            /* DIUBAH: Posisi disesuaikan nempel di kanan kursi */
            right: -100px; 
            
            width: 250px; 
            z-index: 2; /* Pohon di belakang kursi */
        }
        /* ========================================================================= */

        @media (max-width: 1024px) {
            .floor { height: 15vh; }
            .container { flex-direction: column; justify-content: flex-start; padding: 50px 20px; height: auto; }
            .left-panel { width: 100%; max-width: 100%; transform: translateY(0); margin-bottom: 50px; }
            .left-panel h1 { text-align: center; font-size: 2rem; }
            .login-card { max-width: 450px; margin: 0 auto; }
            .visual-section { width: 100%; height: 400px; }
            /* Penyesuaian HP biar nggak berantakan */
            .img-kursi { right: 50%; transform: translateX(45%) scaleX(-1); width: 380px; bottom: 0; }
            .img-pohon { right: 50%; transform: translateX(180px); width: 160px; bottom: 0; }
        }
    </style>
</head>
<body>
    <div class="floor"></div>
    <div class="container">
        
        <div class="left-panel">
            <h1>wellcome<br>Login to continue to<br>Teguh Furniture</h1>
            
            <div class="login-card">
                <form action="login.php" method="POST">
                    <div class="input-wrapper">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="input-wrapper">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                    
                    <div class="forgot-pass">
                        <a href="#">lupa password</a>
                    </div>
                    
                    <button type="submit" name="login" class="btn-login">login</button>
                    
                    <div class="register-link">
                        Belum terdaftar? <a href="register.php">Daftar di sini</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="visual-section">
            <img src="images/kursi.png" alt="Kursi" class="img-kursi">
            <img src="images/pohon.png" alt="Pohon" class="img-pohon">
        </div>
        
    </div>
</body>
</html>