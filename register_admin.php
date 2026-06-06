<?php
session_start();
require 'koneksi.php';

// Proses Registrasi
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password_mentah = $_POST['password'];

    // Validasi Sederhana
    if (strlen($password_mentah) < 8) {
        echo "<script>alert('Pendaftaran Gagal: Kata sandi minimal 8 karakter!');</script>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Pendaftaran Gagal: Format email tidak valid!');</script>";
    } else {
        // Cek apakah email sudah terdaftar
        $cek_email = mysqli_query($koneksi, "SELECT email FROM users WHERE email = '$email'");
        
        if (mysqli_num_rows($cek_email) > 0) {
            echo "<script>alert('Pendaftaran Gagal: Email ini sudah terdaftar di sistem!');</script>";
        } else {
            // Hash Password untuk keamanan
            $hashed_password = password_hash($password_mentah, PASSWORD_DEFAULT);
            $role = 'Admin';

            // Memulai Transaksi Database
            mysqli_begin_transaction($koneksi);

            try {
                // 1. Masukkan ke tabel users
                $query_users = "INSERT INTO users (nama, email, password, role) VALUES ('$nama', '$email', '$hashed_password', '$role')";
                mysqli_query($koneksi, $query_users);

                // 2. Ambil ID User yang baru terbuat
                $id_admin_baru = mysqli_insert_id($koneksi);

                // 3. Masukkan ke tabel admin
                $query_admin = "INSERT INTO admin (id_admin) VALUES ('$id_admin_baru')";
                mysqli_query($koneksi, $query_admin);

                // Simpan permanen ke database
                mysqli_commit($koneksi);

                echo "<script>
                        alert('Registrasi Admin Berhasil! Silakan login.');
                        window.location.href='login.php';
                      </script>";
                exit;

            } catch (Exception $e) {
                // Batalkan jika terjadi error (misalnya struktur tabel tidak sesuai)
                mysqli_rollback($koneksi);
                echo "<script>alert('Terjadi kesalahan pada server. Registrasi dibatalkan.');</script>";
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
    <title>Registrasi Admin - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px;
        }
        .register-container {
            background: #ffffff; border-radius: 20px; padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2); max-width: 450px; width: 100%;
        }
        .header-text { text-align: center; margin-bottom: 30px; }
        .header-text h1 { color: #1e293b; font-size: 1.8rem; margin-bottom: 5px; }
        .header-text p { color: #64748b; font-size: 0.9rem; }
        
        .input-group { margin-bottom: 20px; }
        .input-group label { display: block; margin-bottom: 8px; color: #334155; font-weight: 600; font-size: 0.9rem; }
        .input-group input { 
            width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; 
            font-size: 1rem; outline: none; transition: all 0.3s ease; background: #f8fafc;
        }
        .input-group input:focus { border-color: #0ea5e9; background: #ffffff; box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1); }
        
        .btn-primary { 
            display: block; width: 100%; padding: 12px; border-radius: 8px; text-align: center; 
            font-size: 1rem; font-weight: 600; cursor: pointer; transition: 0.3s; border: none;
            background: #0ea5e9; color: white; margin-top: 10px;
        }
        .btn-primary:hover { background: #0284c7; }
        
        .footer-text { text-align: center; margin-top: 20px; font-size: 0.9rem; color: #64748b; }
        .footer-text a { color: #0ea5e9; text-decoration: none; font-weight: 600; }
        .footer-text a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="register-container">
        <div class="header-text">
            <div style="font-size: 3rem; margin-bottom: 10px;">🛡️</div>
            <h1>Registrasi Admin</h1>
            <p>Buat akun untuk masuk ke Pusat Kendali Sistem.</p>
        </div>

        <form action="" method="POST">
            <div class="input-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" placeholder="Masukkan nama Anda" required>
            </div>

            <div class="input-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="email@domain.com" required>
            </div>

            <div class="input-group">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" required>
            </div>

            <button type="submit" class="btn-primary">Daftar sebagai Admin</button>
        </form>

        <div class="footer-text">
            Sudah punya akun? <a href="index.php">Masuk di sini</a>
        </div>
    </div>

</body>
</html>