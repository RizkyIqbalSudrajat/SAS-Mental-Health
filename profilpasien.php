<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pasien') {
    header("Location: login.php");
    exit;
}

$id_pasien = $_SESSION['id_user'];

// =========================================================================
// LOGIKA 1: PROSES UPDATE PROFIL (PASSWORD & FOTO)
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profil'])) {
    
    // 1. Proses Update Password (jika diisi)
    $password_baru = $_POST['password_baru'];
    if (!empty($password_baru)) {
        if (strlen($password_baru) < 8) {
            echo "<script>alert('Gagal: Kata sandi baru minimal 8 karakter!');</script>";
        } else {
            $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE users SET password = '$hashed_password' WHERE id_user = '$id_pasien'");
            $pesan_sukses = "Kata sandi berhasil diperbarui. ";
        }
    }

    // 2. Proses Update Foto Profil (jika ada file yang diupload)
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === 0) {
        $target_dir = "uploads/profil/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $file_name = basename($_FILES["foto_profil"]["name"]);
        $file_tmp = $_FILES["foto_profil"]["tmp_name"];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_types = ['jpg', 'jpeg', 'png'];
        $max_size = 2 * 1024 * 1024; // Maksimal 2MB
        
        if (!in_array($file_ext, $allowed_types)) {
            echo "<script>alert('Gagal: Format foto harus JPG, JPEG, atau PNG!');</script>";
        } elseif ($_FILES["foto_profil"]["size"] > $max_size) {
            echo "<script>alert('Gagal: Ukuran foto maksimal 2 MB!');</script>";
        } else {
            $new_file_name = "profil_" . $id_pasien . "_" . time() . "." . $file_ext;
            $target_file = $target_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $target_file)) {
                mysqli_query($koneksi, "UPDATE users SET foto_profil = '$new_file_name' WHERE id_user = '$id_pasien'");
                $pesan_sukses = (isset($pesan_sukses) ? $pesan_sukses : "") . "Foto profil berhasil diperbarui!";
            }
        }
    }
    
    if(isset($pesan_sukses)) {
        echo "<script>alert('$pesan_sukses'); window.location.href='profilpasien.php';</script>";
    }
}

// =========================================================================
// LOGIKA 2: PROSES MOCKUP VERIFIKASI BINUS
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['verifikasi_binus'])) {
    $email_binus = mysqli_real_escape_string($koneksi, $_POST['email_binus']);
    
    // Pengecekan sederhana apakah email mengandung binus.ac.id
    if (strpos($email_binus, 'binus.ac.id') !== false) {
        // Otomatis ubah status tanpa verifikasi email sungguhan
        mysqli_query($koneksi, "UPDATE pasien SET tipe_pasien = 'Binus', email_binus = '$email_binus' WHERE id_pasien = '$id_pasien'");
        echo "<script>alert('Verifikasi Berhasil! Akun Anda kini berstatus Binusian.'); window.location.href='profilpasien.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal: Harap gunakan email resmi yang berakhiran @binus.ac.id');</script>";
    }
}

// =========================================================================
// FETCHING DATA PASIEN
// =========================================================================
$query_data = mysqli_query($koneksi, "
    SELECT u.nama, u.email, u.foto_profil, p.tipe_pasien, p.email_binus 
    FROM users u 
    JOIN pasien p ON u.id_user = p.id_pasien 
    WHERE u.id_user = '$id_pasien'
");
$user = mysqli_fetch_assoc($query_data);

$foto_profil = !empty($user['foto_profil']) ? $user['foto_profil'] : 'default_avatar.png';
$is_binus = ($user['tipe_pasien'] === 'Binus');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; }
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; color: #bae6fd; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
        .sidebar-menu li a { display: block; padding: 15px 25px; color: rgba(255,255,255,0.8); text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #bae6fd; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }
        
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; }

        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .card h2 { font-size: 1.3rem; color: #1e293b; margin-bottom: 20px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 0.9rem; font-weight: 600; color: #475569; margin-bottom: 8px; }
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; transition: border-color 0.2s; }
        .form-control:focus { border-color: #0d9488; }
        .form-control[disabled], .form-control[readonly] { background-color: #f1f5f9; cursor: not-allowed; color: #64748b; }

        .btn-primary { background: #0d9488; color: white; border: none; padding: 12px 20px; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; transition: 0.2s; width: 100%; }
        .btn-primary:hover { background: #0f766e; }

        /* Profil Foto Setup */
        .profile-photo-container { display: flex; align-items: center; gap: 20px; margin-bottom: 25px; }
        .profile-photo { width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid #0ea5e9; box-shadow: 0 4px 10px rgba(14, 165, 233, 0.2); }
        .file-input { font-size: 0.85rem; color: #64748b; }

        /* Binus Verification Box */
        .binus-box { background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%); border: 1px solid #7dd3fc; border-radius: 12px; padding: 25px; margin-bottom: 20px; }
        .binus-box h3 { color: #0369a1; font-size: 1.1rem; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .binus-box p { color: #0c4a6e; font-size: 0.9rem; line-height: 1.5; margin-bottom: 15px; }
        
        .badge-verified { display: inline-block; background: #10b981; color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; margin-bottom: 15px; }

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }
        .topbar-left { display: flex; align-items: center; width: 100%; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; z-index: 1000; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            .topbar { flex-direction: column; align-items: flex-start; gap: 15px; position: relative; margin-bottom: 20px;}
            
            /* Mengubah Grid menjadi 1 kolom agar menurun di HP */
            .content-grid { grid-template-columns: 1fr !important; }
        }

        @media (max-width: 480px) {
            /* Menyesuaikan foto profil agar tidak berdesakan di layar sangat kecil */
            .profile-photo-container { flex-direction: column; align-items: flex-start; gap: 10px; }
        }
        @media (max-width: 992px) {
            .topbar { 
                display: flex !important;
                flex-direction: row !important; /* Menjaga elemen tetap sebaris */
                align-items: flex-start !important; 
                justify-content: space-between !important;
                gap: 10px !important;
                margin-bottom: 20px !important;
                position: relative !important;
            }
            .topbar-left, .topbar > div:first-child { 
                display: flex !important; 
                align-items: flex-start !important; 
                flex: 1 !important; /* Mengambil sisa ruang agar teks bisa membungkus ke bawah */
                gap: 12px !important;
            }
            .topbar h1 { 
                font-size: 1.25rem !important; /* Mengecilkan ukuran font judul di HP */
                line-height: 1.3 !important;
                margin-bottom: 4px !important;
                margin-top: 2px !important;
            }
            .topbar .text-muted {
                font-size: 0.8rem !important; /* Mengecilkan teks deskripsi */
                line-height: 1.4 !important;
            }
            .user-profile, .topbar > a { 
                position: static !important; /* Menghapus posisi absolute agar tidak menabrak teks */
                flex-shrink: 0 !important; /* Mencegah foto profil menjadi gepeng */
                margin-top: 2px !important;
            }
            .avatar, .avatar-admin { 
                width: 42px !important; /* Menyesuaikan ukuran avatar untuk layar kecil */
                height: 42px !important; 
            }
            .menu-btn {
                margin-top: 0px !important;
                padding-right: 5px !important;
                font-size: 1.8rem !important;
            }
        }
    </style>
</head>
<body class="dashboard-body">

    <!-- OVERLAY UNTUK MENUTUP SIDEBAR DI MOBILE -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>🌱 BAC Health</h2>
                <p>Portal Pasien</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardpasien.php">🏠 Beranda Saya</a></li>
                <li><a href="pesansesi.php">📅 Pesan Sesi Baru</a></li>
                <li><a href="jadwalkonsultasi.php">🤝 Jadwal Konsultasi</a></li>
                <li><a href="selfmonitoring.php">📊 Self-Monitoring</a></li>
                <li><a href="pesanpasien.php">💬 Pesan (Bisa Anonim)</a></li>
                <li><a href="#">💳 Tagihan & Riwayat</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Profil Saya</h1>
                        <p class="text-muted">Kelola informasi pribadi, kata sandi, dan status keanggotaan Anda.</p>
                    </div>
                </div>
            </header>

            <div class="content-grid">
                
                <div class="card">
                    <h2>Pengaturan Akun</h2>
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="profile-photo-container">
                            <img src="uploads/profil/<?php echo htmlspecialchars($foto_profil); ?>" alt="Foto Profil" class="profile-photo" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['nama']); ?>&background=0D8ABC&color=fff';">
                            <div>
                                <label style="font-size: 0.85rem; font-weight:600; color:#475569; display:block; margin-bottom:5px;">Ubah Foto Profil (Opsional)</label>
                                <input type="file" name="foto_profil" class="file-input" accept=".jpg, .jpeg, .png">
                                <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 4px;">Maks. 2MB (JPG/PNG)</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Nama Lengkap</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['nama']); ?>" readonly>
                            <small style="color: #94a3b8;">*Nama tidak dapat diubah setelah registrasi.</small>
                        </div>

                        <div class="form-group">
                            <label>Email Utama</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label>Ubah Kata Sandi</label>
                            <input type="password" name="password_baru" class="form-control" placeholder="Isi hanya jika ingin mengganti sandi">
                        </div>

                        <button type="submit" name="update_profil" class="btn-primary">Simpan Perubahan</button>
                    </form>
                </div>

                <div class="card">
                    <h2>Verifikasi Keanggotaan</h2>
                    
                    <?php if ($is_binus): ?>
                        <div class="binus-box" style="background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%); border-color: #86efac;">
                            <h3>🎓 Status: Mahasiswa Binus</h3>
                            <span class="badge-verified">✓ Terverifikasi</span>
                            <p style="color: #166534;">Selamat! Akun Anda telah terhubung sebagai Binusian.</p>
                            <p style="color: #166534; font-size: 0.85rem;"><b>Benefit Anda:</b> Anda dapat menikmati layanan sesi konsultasi secara <b>GRATIS</b> jika Anda memilih dan menjadwalkan sesi dengan Konsultan berlabel <b>Internal Binus</b> di menu pemesanan.</p>
                        </div>

                        <div class="form-group">
                            <label>Email Binus yang Terdaftar</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['email_binus']); ?>" readonly>
                        </div>

                    <?php else: ?>
                        <div class="binus-box">
                            <h3>🎓 Apakah Anda Mahasiswa Binus?</h3>
                            <p>Verifikasi akun Anda menggunakan email resmi Binus untuk mendapatkan <b>Layanan Konsultasi Gratis 100%</b> khusus dengan konselor internal kampus Binus.</p>
                        </div>

                        <form action="" method="POST">
                            <div class="form-group">
                                <label>Masukkan Email Binus (@binus.ac.id)</label>
                                <input type="email" name="email_binus" class="form-control" placeholder="contoh: nama.mahasiswa@binus.ac.id" required>
                            </div>
                            <button type="submit" name="verifikasi_binus" class="btn-primary" style="background: #0ea5e9;">Verifikasi Sekarang</button>
                        </form>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>

    <!-- SCRIPT UNTUK TOGGLE SIDEBAR MOBILE -->
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }
    </script>
</body>
</html>