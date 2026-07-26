<?php
// === KODE LOGIKA PHP DIMULAI DI SINI ===
require 'koneksi.php';

if (isset($_POST['register'])) {
    $email = $_POST['email'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $password_conf = $_POST['password_confirmation'];
    $referral_code = $_POST['referral_code'];

    // Cek password sama atau tidak
    if ($password !== $password_conf) {
        echo "<script>alert('Password tidak cocok!');</script>";
    } else {
        
        // Cek apakah email sudah ada di database
        $cek_email = mysqli_query($koneksi, "SELECT email FROM users WHERE email = '$email'");
        
        if (mysqli_num_rows($cek_email) > 0) {
            // Jika email sudah terdaftar, keluarkan peringatan rapi dan batalkan proses
            echo "<script>
                    alert('Oops! Email tersebut sudah terdaftar bro. Silakan gunakan email lain atau langsung Login.'); 
                    window.location.href='register.php';
                  </script>";
        } else {

            // Tentukan Role (Pangkat)
            $role = 'user';
            if ($referral_code === 'TOKOKU') {
                $role = 'admin';
            }

            // Enkripsi password
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);

            // Simpan ke database
            $query = "INSERT INTO users (username, email, password, role) VALUES ('$username', '$email', '$password_hashed', '$role')";
            
            if (mysqli_query($koneksi, $query)) {
                // 🔽🔽🔽 KODE DIEDIT: Langsung pindah ke login.php secara instan tanpa pop-up 🔽🔽🔽
                header("Location: index.php");
                exit;
                // 🔼🔼🔼 BATAS KODE DIEDIT 🔼🔼🔼
            } else {
                echo "<script>alert('Gagal registrasi, terjadi kesalahan sistem!');</script>";
            }
            
        } // Penutup dari pengecekan email
    }
}
// === BATAS KODE LOGIKA PHP ===
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teguh Furniture - Sign Up</title>
    <style>
        /* === KODE CSS DESAIN === */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #e2e2e2; min-height: 100vh; display: flex; flex-direction: column; overflow-x: hidden; position: relative; }
        .floor { position: absolute; bottom: 0; left: 0; width: 100%; height: 20vh; background-color: #ffffff; z-index: -1; }
        .container { display: flex; width: 100%; max-width: 1100px; min-height: 100vh; margin: 0 auto; align-items: center; justify-content: space-between; padding: 0 40px; position: relative; z-index: 1; }
        .left-panel { flex: 1; max-width: 500px; z-index: 10; transform: translateY(-20px); }
        .left-panel h1 { font-size: 2.1rem; color: #000; line-height: 1.2; margin-bottom: 20px; font-weight: 500; }
        .left-panel h1 strong { font-weight: 700; }
        .signup-card { background-color: #ffffff; border-radius: 15px; padding: 25px 35px; width: 100%; box-shadow: 0 10px 30px rgba(0,0,0,0.03); }
        .input-wrapper { margin-bottom: 14px; display: flex; flex-direction: column; }
        .input-wrapper label { font-weight: 700; font-size: 0.9rem; color: #333; margin-bottom: 5px; text-transform: capitalize; }
        .input-wrapper input { border: none; border-bottom: 2px solid #b0b0b0; padding: 5px 0; font-size: 1rem; background: transparent; transition: 0.3s; }
        .input-wrapper input:focus { outline: none; border-bottom: 2px solid #000; }
        .btn-submit { background-color: #dcdcdc; color: #000; border: none; border-radius: 12px; padding: 10px 0; width: 140px; font-size: 1rem; font-weight: 700; cursor: pointer; display: block; margin: 20px auto 0 auto; transition: 0.3s; }
        .btn-submit:hover { background-color: #c4c4c4; }
        .visual-section { flex: 1; position: relative; height: 600px; }
        .img-kursi { position: absolute; bottom: -30px; right: 140px; width: 420px; z-index: 3; transform: scaleX(-1); }
        .img-pohon { position: absolute; bottom: -30px; right: 0px; width: 180px; z-index: 2; }
        
        @media (max-width: 1024px) {
            .floor { height: 15vh; }
            .container { flex-direction: column; justify-content: flex-start; padding: 50px 20px; height: auto; }
            .left-panel { width: 100%; max-width: 100%; margin-bottom: 60px; transform: translateY(0); }
            .left-panel h1 { text-align: center; font-size: 2rem; }
            .signup-card { max-width: 450px; margin: 0 auto; }
            .visual-section { width: 100%; height: 400px; }
            .img-kursi { right: 50%; transform: translateX(45%) scaleX(-1); width: 340px; bottom: 0; }
            .img-pohon { right: 50%; transform: translateX(180px); width: 140px; bottom: 0; }
        }
    </style>
</head>
<body>
    <div class="floor"></div>
    <div class="container">
        <div class="left-panel">
            <h1>wellcome<br>Sign Up to continue to<br><strong>Teguh Furniture</strong></h1>
            
            <div class="signup-card">
                <form action="register.php" method="POST">
                    <div class="input-wrapper">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="input-wrapper">
                        <label>user name</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="input-wrapper">
                        <label>password</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="input-wrapper">
                        <label>Ulangi Password</label>
                        <input type="password" name="password_confirmation" required>
                    </div>
                    <div class="input-wrapper">
                        <label>Kode Referal (Opsional)</label>
                        <input type="text" name="referral_code" placeholder="Kosongkan jika pelanggan biasa">
                    </div>
                    <button type="submit" name="register" class="btn-submit">sign up</button>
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