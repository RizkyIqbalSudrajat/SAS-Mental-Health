<?php
// Memanggil koneksi database
require 'koneksi.php';

// Jika form disubmit (tombol Daftar Sekarang ditekan)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Mengambil dan membersihkan inputan
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password_mentah = $_POST['password'];

    // Validasi Keamanan Backend
    if (strlen($password_mentah) < 8) {
        echo "<script>alert('Registrasi Gagal: Password harus minimal 8 karakter!');</script>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Registrasi Gagal: Format email tidak valid!');</script>";
    } else {
        // Cek apakah email sudah pernah didaftarkan
        $cek_email = mysqli_query($koneksi, "SELECT email FROM users WHERE email = '$email'");
        
        if (mysqli_num_rows($cek_email) > 0) {
            echo "<script>alert('Registrasi Gagal: Email ini sudah terdaftar! Silakan gunakan email lain atau langsung Login.');</script>";
        } else {
            // Enkripsi (Hashing) password sebelum disimpan
            $hashed_password = password_hash($password_mentah, PASSWORD_DEFAULT);
            $role = 'Pasien'; // Karena ini form registrasi umum

            // =========================================================
            // MULAI TRANSAKSI DATABASE (Memasukkan data ke 2 tabel)
            // =========================================================
            mysqli_begin_transaction($koneksi);

            try {
                // 1. Insert ke tabel parent (users)
                $query_users = "INSERT INTO users (nama, email, password, role) 
                                VALUES ('$nama', '$email', '$hashed_password', '$role')";
                mysqli_query($koneksi, $query_users);

                // 2. Mengambil ID (Primary Key) dari user yang baru saja dibuat
                $id_user_baru = mysqli_insert_id($koneksi);

                // 3. Insert ke tabel child (pasien) dengan ID yang sama
                $query_pasien = "INSERT INTO pasien (id_pasien, keluhan_utama) 
                                 VALUES ('$id_user_baru', NULL)";
                mysqli_query($koneksi, $query_pasien);

                // Simpan permanen jika tidak ada error!
                mysqli_commit($koneksi);

                // Alihkan (redirect) ke halaman login jika sukses
                echo "<script>
                        alert('Pendaftaran berhasil! Silakan login dengan akun baru Anda.'); 
                        window.location.href='index.php';
                      </script>";
                exit;

            } catch (Exception $e) {
                // Batalkan semua inputan jika terjadi error/gagal
                mysqli_rollback($koneksi);
                echo "<script>alert('Terjadi kesalahan pada server. Coba lagi nanti. Error: " . $e->getMessage() . "');</script>";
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
    <title>Daftar Akun - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f0fdfa 0%, #e0f2fe 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(13, 148, 136, 0.15);
            display: flex;
            max-width: 1000px;
            width: 100%;
            overflow: hidden;
            position: relative;
        }

        /* --- Info Section (Kiri) --- */
        .info-section {
            background: linear-gradient(135deg, #0f766e 0%, #0369a1 100%);
            color: white;
            padding: 50px 40px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .info-section::before {
            content: '';
            position: absolute;
            top: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            z-index: 0;
        }

        .info-content {
            position: relative;
            z-index: 1;
        }

        .info-section h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            font-weight: 700;
            line-height: 1.2;
        }

        .info-section p {
            font-size: 1rem;
            line-height: 1.6;
            opacity: 0.9;
        }

        .illustration {
            margin-top: 40px;
            font-size: 4rem;
            text-align: center;
        }

        /* --- Form Section (Kanan) --- */
        .form-section {
            padding: 50px 40px;
            flex: 1;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-section h2 {
            color: #1e293b;
            font-size: 1.8rem;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .subtitle {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 30px;
        }

        /* --- INPUT STYLES --- */
        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .input-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .input-group input:focus {
            border-color: #0d9488;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.1);
        }

        /* --- BUTTONS --- */
        .btn-primary, .btn-outline {
            display: block;
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary { 
            background: #0d9488; 
            color: white; 
            box-shadow: 0 4px 15px rgba(13, 148, 136, 0.2); 
            margin-top: 10px;
        }
        .btn-primary:hover { 
            background: #0f766e; 
            transform: translateY(-2px); 
            box-shadow: 0 6px 20px rgba(13, 148, 136, 0.3); 
        }

        .btn-outline { 
            background: transparent; 
            border: 2px solid #0d9488; 
            color: #0d9488; 
        }
        .btn-outline:hover { 
            background: #f0fdfa; 
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 25px 0;
            color: #94a3b8;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .divider::before, .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }

        .divider span {
            padding: 0 15px;
        }

        /* --- Responsiveness --- */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }
            .info-section {
                padding: 40px 25px;
                border-radius: 24px 24px 0 0;
            }
            .form-section {
                padding: 30px 25px;
            }
            .illustration {
                display: none; /* Disembunyikan di HP agar menghemat ruang */
            }
        }
    </style>
</head>
<body>

    <div class="login-container">
        
        <div class="info-section">
            <div class="info-content">
                <h1>SAS MentalHealth</h1>
                <p>Mulai perjalananmu menuju kesehatan mental yang lebih baik. Buat akun hari ini untuk mengakses fitur pemantauan mood harian, kuesioner psikologis, dan terhubung langsung dengan konsultan profesional kami.</p>
                <div class="illustration">
                    🌱 ✨ 💙
                </div>
            </div>
        </div>

        <div class="form-section">
            <h2>Daftar Akun Baru</h2>
            <p class="subtitle">Silakan lengkapi data di bawah ini untuk mendaftar sebagai pengguna.</p>

            <form action="" method="POST">
                <div class="input-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap Anda" required>
                </div>

                <div class="input-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="contoh@email.com" required>
                </div>
                
                <div class="input-group">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" minlength="8" required>
                </div>

                <button type="submit" class="btn-primary">Daftar Sekarang</button>
            </form>

            <div class="divider">
                <span>sudah punya akun?</span>
            </div>

            <div class="action-buttons">
                <a href="index.php" class="btn-outline">Kembali ke Halaman Login</a>
            </div>
        </div>
    </div>

</body>
</html>