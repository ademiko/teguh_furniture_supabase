<?php
session_start();
require 'koneksi.php';

// Cek apakah user datang dari halaman verifikasi, jika tidak tendang kembali ke login
if (!isset($_SESSION['reset_email'])) {
    header("Location: index.php");
    exit;
}

$email_target = $_SESSION['reset_email'];

if (isset($_POST['simpan_password'])) {
    $password_baru = $_POST['password_baru'];
    $konfirmasi = $_POST['konfirmasi_password'];

    if ($password_baru !== $konfirmasi) {
        echo "<script>alert('Konfirmasi sandi tidak cocok!');</script>";
    } else {
        // Enkripsi sandi baru menggunakan hashing
        $password_hashed = password_hash($password_baru, PASSWORD_DEFAULT);

        // Update database
        $query_update = "UPDATE users SET password = '$password_hashed' WHERE email = '$email_target'";
        if (mysqli_query($koneksi, $query_update)) {
            // Hapus sesi reset agar tidak disalahgunakan
            unset($_SESSION['reset_email']);
            
            echo "<script>
                    alert('Sandi berhasil diubah! Silakan login dengan sandi baru Anda.');
                    window.location.href='index.php';
                  </script>";
            exit;
        } else {
            echo "<script>alert('Gagal mereset sandi. Coba lagi.');</script>";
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
        .visual-section { flex: 1.2; position: relative; height: 500px; z-index: 5; }
        .img-kursi { position: absolute; bottom: -70px; right: 100px; width: 500px; transform: scaleX(-1); z-index: 10; }
        .img-pohon { position: absolute; bottom: -70px; right: -100px; width: 250px; z-index: 2; }
    </style>
</head>
<body>
    <div class="floor"></div>
    <div class="container">
        
        <div class="left-panel">
            <h1>Buat Sandi Baru</h1>
            <p>Akun ditemukan. Silakan masukkan sandi baru untuk <strong><?= htmlspecialchars($email_target); ?></strong>.</p>
            
            <div class="login-card">
                <form action="" method="POST">
                    <div class="input-wrapper">
                        <label>Sandi Baru</label>
                        <input type="password" name="password_baru" required>
                    </div>
                    <div class="input-wrapper">
                        <label>Ulangi Sandi Baru</label>
                        <input type="password" name="konfirmasi_password" required>
                    </div>
                    
                    <button type="submit" name="simpan_password" class="btn-login">Simpan Sandi</button>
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