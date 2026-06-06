<?php
session_start();

// Memanggil file koneksi database
require 'koneksi.php';

// Jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ambil data teks dari form
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $no_telp = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $spesialisasi = mysqli_real_escape_string($koneksi, $_POST['spesialisasi']);
    $tipe_konsultan = mysqli_real_escape_string($koneksi, $_POST['tipe_konsultan']);
    $password_mentah = $_POST['password'];

    // Validasi Keamanan Input
    if (strlen($password_mentah) < 8) {
        echo "<script>alert('Registrasi Gagal: Password harus minimal 8 karakter!');</script>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Registrasi Gagal: Format email tidak valid!');</script>";
    } else {
        // Cek duplikasi email di tabel users
        $cek_email = mysqli_query($koneksi, "SELECT email FROM users WHERE email = '$email'");
        
        if (mysqli_num_rows($cek_email) > 0) {
            echo "<script>alert('Registrasi Gagal: Email ini sudah terdaftar!');</script>";
        } else {
            
            // --- PROSES UPLOAD FILE SERTIFIKAT ---
            $target_dir = "uploads/sertifikat/";
            
            // Membuat folder secara otomatis jika belum tersedia di server
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file_name = basename($_FILES["sertifikat"]["name"]);
            $file_tmp = $_FILES["sertifikat"]["tmp_name"];
            $file_size = $_FILES["sertifikat"]["size"]; // Mengambil ukuran file dalam bytes
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Membuat nama file unik menggunakan timestamp
            $new_file_name = uniqid() . '_' . time() . '.' . $file_ext;
            $target_file = $target_dir . $new_file_name;
            
            // Ekstensi file yang diizinkan oleh sistem
            $allowed_types = ['pdf', 'jpg', 'jpeg', 'png'];
            
            // Batas maksimal ukuran file: 2 MB (2 * 1024 * 1024 bytes) -> Validasi cadangan di sisi server
            $max_size = 2 * 1024 * 1024; 
            
            if (!in_array($file_ext, $allowed_types)) {
                echo "<script>alert('Registrasi Gagal: Format file sertifikat hanya boleh PDF, JPG, JPEG, atau PNG!');</script>";
            } elseif ($file_size > $max_size) {
                // Peringatan jika entah bagaimana file > 2MB lolos dari JavaScript
                echo "<script>alert('Registrasi Gagal: Ukuran file maksimal 2 MB! Harap kompres file Anda.');</script>";
            } else {
                // Memindahkan file dari folder sementara ke folder penyimpanan permanen
                if (move_uploaded_file($file_tmp, $target_file)) {
                    
                    // --- PROSES MEMASUKKAN DATA KE DATABASE ---
                    $hashed_password = password_hash($password_mentah, PASSWORD_DEFAULT);
                    $role = 'Konsultan';
                    
                    // Memulai transaksi database
                    mysqli_begin_transaction($koneksi);

                    try {
                        // 1. Masukkan data identitas ke tabel parent (users)
                        $query_users = "INSERT INTO users (nama, email, password, role) 
                                        VALUES ('$nama', '$email', '$hashed_password', '$role')";
                        mysqli_query($koneksi, $query_users);

                        // 2. Ambil ID User yang baru saja dihasilkan (Auto Increment)
                        $id_user_baru = mysqli_insert_id($koneksi);

                        // 3. Masukkan data pelengkap ke tabel child (konsultan) 
                        // SESUAI PERMINTAAN: Status langsung di set 'Approved' untuk bypass review
                        $query_konsultan = "INSERT INTO konsultan (id_konsultan, no_telp, spesialisasi, tipe_konsultan, dokumen_lisensi, status_validasi) 
                                            VALUES ('$id_user_baru', '$no_telp', '$spesialisasi', '$tipe_konsultan', '$target_file', 'Approved')";
                        mysqli_query($koneksi, $query_konsultan);

                        // Komit transaksi jika kedua operasi berhasil
                        mysqli_commit($koneksi);

                        echo "<script>
                                alert('Pendaftaran berhasil! (Sistem Bypass: Akun Anda langsung berstatus Approved untuk keperluan review). Silakan login.'); 
                                window.location.href='index.php';
                              </script>";
                        exit;

                    } catch (Exception $e) {
                        // Batalkan transaksi dan hapus file jika salah satu operasi database gagal
                        mysqli_rollback($koneksi);
                        if(file_exists($target_file)) { 
                            unlink($target_file); 
                        }
                        echo "<script>alert('Terjadi kesalahan pada server. Silakan coba lagi nanti.');</script>";
                    }
                } else {
                    echo "<script>alert('Terjadi kesalahan saat mengunggah file sertifikat!');</script>";
                }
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
    <title>Registrasi Konsultan - SAS Health</title>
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
            background: linear-gradient(135deg, #0369a1 0%, #0f766e 100%);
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
            background: rgba(255, 255, 255, 0.08);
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

        /* --- DISCLAIMER BOX (PERINGATAN REVIEW) --- */
        .disclaimer-box {
            background: rgba(255, 255, 255, 0.15);
            border-left: 4px solid #fde047;
            padding: 15px 20px;
            margin-top: 30px;
            border-radius: 0 8px 8px 0;
            font-size: 0.85rem;
            line-height: 1.5;
            color: #f8fafc;
            backdrop-filter: blur(5px);
        }

        .disclaimer-box strong {
            color: #fde047;
            display: block;
            margin-bottom: 5px;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        /* --- Form Section (Kanan) --- */
        .form-section {
            padding: 40px 40px;
            flex: 1;
            background: #ffffff;
            overflow-y: auto;
            max-height: 90vh; /* Agar form bisa di-scroll di desktop jika kepanjangan */
        }

        .form-section::-webkit-scrollbar {
            width: 6px;
        }
        .form-section::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 10px;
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

        .input-group input, .input-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .input-group input:focus, .input-group select:focus {
            border-color: #0d9488;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.1);
        }

        /* UPLOAD BUTTON */
        .file-input {
            padding: 8px 10px !important;
            background-color: #f8fafc !important;
            border: 2px dashed #0ea5e9 !important;
            color: #475569;
            cursor: pointer;
        }

        .file-input::-webkit-file-upload-button {
            background-color: #e0f2fe;
            color: #0369a1;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            margin-right: 15px;
            transition: all 0.3s ease;
        }

        .file-input::-webkit-file-upload-button:hover {
            background-color: #bae6fd;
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
                max-height: none; /* Hilangkan max-height di HP agar scroll natural */
                overflow-y: visible;
            }
            .illustration {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="login-container">
        <!-- BAGIAN KIRI (INFORMASI) -->
        <div class="info-section">
            <div class="info-content">
                <h1>Bergabung Bersama Kami</h1>
                <p>Jadilah bagian dari ekosistem kesehatan mental kami. Dengan menjadi konsultan di platform ini, Anda membantu menciptakan ruang aman dan memberikan dampak positif bagi mereka yang membutuhkan dukungan.</p>
                
                <div class="illustration">
                    🤝 🌿
                </div>

                <div class="disclaimer-box">
                    <strong>⚠️ MODE REVIEW (BYPASS VERIFIKASI)</strong>
                    Pendaftaran konsultan pada aplikasi aslinya memerlukan proses verifikasi secara manual oleh Admin. Namun, <b>khusus untuk kebutuhan review fungsi dan UI/UX ini</b>, fitur verifikasi telah dinonaktifkan sementara. Status pendaftaran Anda akan <b>langsung disetujui (Approved)</b> dan bisa digunakan untuk login.
                </div>
            </div>
        </div>

        <!-- BAGIAN KANAN (FORM PENDAFTARAN) -->
        <div class="form-section">
            <h2>Daftar sebagai Konsultan</h2>
            <p class="subtitle">Lengkapi data diri dan unggah dokumen keahlian Anda.</p>

            <form action="" method="POST" enctype="multipart/form-data" id="formRegister">
                
                <div class="input-group">
                    <label for="nama">Nama Lengkap (beserta gelar)</label>
                    <input type="text" id="nama" name="nama" placeholder="Contoh: Dr. Budi Santoso, M.Psi" required>
                </div>

                <div class="input-group">
                    <label for="email">Email Profesional</label>
                    <input type="email" id="email" name="email" placeholder="email@domain.com" required>
                </div>

                <div class="input-group">
                    <label for="no_telp">Nomor Telepon / WhatsApp</label>
                    <input type="tel" id="no_telp" name="no_telp" placeholder="081234567890" required>
                </div>

                <div class="input-group">
                    <label for="spesialisasi">Spesialisasi Fokus Konseling</label>
                    <input type="text" id="spesialisasi" name="spesialisasi" placeholder="Contoh: Psikologi Klinis, Psikologi Remaja" required>
                </div>

                <div class="input-group">
                    <label for="tipe_konsultan">Kategori Konsultan</label>
                    <select id="tipe_konsultan" name="tipe_konsultan" required>
                        <option value="Non-Binus" selected>Non-Binus (Konsultan Umum)</option>
                        <option value="Binus">Binus (Konsultan Internal Kampus)</option>
                    </select>
                </div>
                
                <div class="input-group">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" minlength="8" required>
                </div>

                <div class="input-group">
                    <label for="sertifikat">Bukti Sertifikat / Izin Praktik (PDF/JPG/PNG, Maks. 2MB)</label>
                    <input type="file" id="sertifikat" name="sertifikat" class="file-input" accept=".pdf, .jpg, .jpeg, .png" required>
                </div>

                <button type="submit" class="btn-primary">Kirim Pendaftaran</button>
            </form>

            <div class="divider">
                <span>sudah punya akun?</span>
            </div>

            <div class="action-buttons">
                <a href="index.php" class="btn-outline">Kembali ke Halaman Login</a>
            </div>
        </div>
    </div>

    <!-- Validasi File Upload (JS) -->
    <script>
        document.getElementById('sertifikat').addEventListener('change', function() {
            // Cek apakah ada file yang dipilih
            if (this.files && this.files[0]) {
                const maxSize = 2 * 1024 * 1024; // 2 MB dalam bytes
                const fileSize = this.files[0].size;

                if (fileSize > maxSize) {
                    alert('UKURAN FILE TERLALU BESAR!\n\nMaksimal ukuran file yang diizinkan adalah 2 MB. Silakan kompres file Anda terlebih dahulu dan pilih kembali.');
                    this.value = ''; // Mengosongkan inputan file agar file besar batal ditambahkan
                }
            }
        });
    </script>
</body>
</html>