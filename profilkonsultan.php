<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Hanya untuk Konsultan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Konsultan') {
    header("Location: login.php");
    exit;
}

$id_konsultan = $_SESSION['id_user'];

// =========================================================================
// LOGIKA UPDATE PROFIL (FOTO, NO TELP, PASSWORD)
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profil'])) {
    $pesan_sukses = "";

    // 1. Update Nomor Telepon
    $no_telp_baru = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    mysqli_query($koneksi, "UPDATE konsultan SET no_telp = '$no_telp_baru' WHERE id_konsultan = '$id_konsultan'");
    $pesan_sukses .= "Data kontak diperbarui. ";

    // 2. Update Password (Jika Diisi)
    $password_baru = $_POST['password_baru'];
    if (!empty($password_baru)) {
        if (strlen($password_baru) < 8) {
            echo "<script>alert('Gagal: Kata sandi baru minimal 8 karakter!');</script>";
        } else {
            $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE users SET password = '$hashed_password' WHERE id_user = '$id_konsultan'");
            $pesan_sukses .= "Kata sandi diubah. ";
        }
    }

    // 3. Update Foto Profil (Jika ada upload)
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === 0) {
        $target_dir = "uploads/profil/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $file_name = basename($_FILES["foto_profil"]["name"]);
        $file_tmp = $_FILES["foto_profil"]["tmp_name"];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_types = ['jpg', 'jpeg', 'png'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($file_ext, $allowed_types)) {
            echo "<script>alert('Gagal: Format foto harus JPG, JPEG, atau PNG!');</script>";
        } elseif ($_FILES["foto_profil"]["size"] > $max_size) {
            echo "<script>alert('Gagal: Ukuran foto maksimal 2 MB!');</script>";
        } else {
            $new_file_name = "profil_konsul_" . $id_konsultan . "_" . time() . "." . $file_ext;
            $target_file = $target_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $target_file)) {
                mysqli_query($koneksi, "UPDATE users SET foto_profil = '$new_file_name' WHERE id_user = '$id_konsultan'");
                $pesan_sukses .= "Foto profil diperbarui!";
            }
        }
    }

    if (!empty($pesan_sukses)) {
        echo "<script>alert('$pesan_sukses'); window.location.href='profilkonsultan.php';</script>";
    }
}

// =========================================================================
// FETCHING DATA KONSULTAN
// =========================================================================
$query_data = mysqli_query($koneksi, "
    SELECT u.nama, u.email, u.foto_profil, k.no_telp, k.spesialisasi, k.tipe_konsultan, k.status_validasi, k.dokumen_lisensi 
    FROM users u 
    JOIN konsultan k ON u.id_user = k.id_konsultan 
    WHERE u.id_user = '$id_konsultan'
");
$user = mysqli_fetch_assoc($query_data);

$foto_profil = !empty($user['foto_profil']) ? $user['foto_profil'] : 'default_avatar.png';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Konsultan - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        
        /* SIDEBAR KONSULTAN */
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease;}
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; color: #bae6fd; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
        .sidebar-menu li a { display: block; padding: 15px 25px; color: rgba(255,255,255,0.8); text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #bae6fd; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }
        
        /* MAIN CONTENT */
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; }

        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .card h2 { font-size: 1.2rem; color: #1e293b; margin-bottom: 20px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;}
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; transition: border-color 0.2s; }
        .form-control:focus { border-color: #0d9488; }
        .form-control[readonly] { background-color: #f8fafc; cursor: not-allowed; color: #64748b; border-color: #e2e8f0; }

        .btn-primary { background: #0d9488; color: white; border: none; padding: 12px 20px; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; transition: 0.2s; width: 100%; margin-top: 10px;}
        .btn-primary:hover { background: #0f766e; }

        /* Profil Foto */
        .profile-photo-container { display: flex; align-items: center; gap: 20px; margin-bottom: 25px; background: #f0fdfa; padding: 20px; border-radius: 12px; border: 1px dashed #5eead4; }
        .profile-photo { width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid #0ea5e9; background: white; }
        .file-input { font-size: 0.85rem; color: #64748b; }
        
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 700; display: inline-block; }
        .status-badge.approved { background: #dcfce7; color: #166534; }
        .status-badge.pending { background: #fef3c7; color: #b45309; }
        .status-badge.rejected { background: #fee2e2; color: #991b1b; }

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; z-index: 1000; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            /* Mengubah Grid menjadi 1 kolom agar menurun di HP */
            .content-grid { grid-template-columns: 1fr !important; }
        }

        @media (max-width: 480px) {
            /* Menyesuaikan foto profil agar tidak berdesakan di layar sangat kecil */
            .profile-photo-container { flex-direction: column; align-items: flex-start; gap: 10px; }
        }

        /* =======================================================
           PERBAIKAN RESPONSIVITAS KHUSUS HEADER / TOPBAR (MOBILE)
           ======================================================= */
        @media (max-width: 992px) {
            .topbar { 
                display: flex !important;
                flex-direction: row !important;
                align-items: flex-start !important; 
                justify-content: space-between !important;
                gap: 10px !important;
                margin-bottom: 20px !important;
                position: relative !important;
            }
            .topbar-left, .topbar > div:first-child { 
                display: flex !important; 
                align-items: flex-start !important; 
                flex: 1 !important; 
                gap: 12px !important;
            }
            .topbar h1 { 
                font-size: 1.25rem !important; 
                line-height: 1.3 !important;
                margin-bottom: 4px !important;
                margin-top: 2px !important;
            }
            .topbar .text-muted {
                font-size: 0.8rem !important; 
                line-height: 1.4 !important;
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

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>🌱 SAS Health</h2>
                <p>Portal Konsultan</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardkonsultan.php">📊 Dashboard Utama</a></li>
                <li><a href="manajemen_jadwal.php">📅 Manajemen Jadwal</a></li>
                <li><a href="daftarsesi.php">🤝 Daftar Sesi</a></li>
                <li><a href="rekammedis.php">📂 Rekam Medis Pasien</a></li>
                <li><a href="pesankonsultan.php">💬 Pesan & Chat</a></li>
                <li><a href="ratingkonsultan.php">⭐ Rating & Ulasan</a></li>
                <li><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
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
                        <h1>Profil Konsultan</h1>
                        <p class="text-muted">Kelola informasi kontak dan pengaturan keamanan akun Anda.</p>
                    </div>
                </div>
            </header>

            <div class="content-grid">
                
                <div class="card">
                    <h2>Pengaturan Akun & Kontak</h2>
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="profile-photo-container">
                            <img src="uploads/profil/<?php echo htmlspecialchars($foto_profil); ?>" alt="Foto Profil" class="profile-photo" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['nama']); ?>&background=0D8ABC&color=fff';">
                            <div>
                                <label style="font-size: 0.85rem; font-weight:bold; color:#0f766e; display:block; margin-bottom:5px;">Perbarui Foto Profil</label>
                                <input type="file" name="foto_profil" class="file-input" accept=".jpg, .jpeg, .png">
                                <p style="font-size: 0.75rem; color: #64748b; margin-top: 4px;">Disarankan rasio 1:1, Maks. 2MB</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Nomor Telepon / WhatsApp</label>
                            <input type="text" name="no_telp" class="form-control" value="<?php echo htmlspecialchars($user['no_telp']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Ubah Kata Sandi</label>
                            <input type="password" name="password_baru" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah sandi">
                        </div>

                        <button type="submit" name="update_profil" class="btn-primary">Simpan Perubahan</button>
                    </form>
                </div>

                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px;">
                        <h2 style="margin: 0; border: none; padding: 0;">Data Profesional</h2>
                        <span class="status-badge <?php echo strtolower($user['status_validasi']); ?>">
                            Status: <?php echo htmlspecialchars($user['status_validasi']); ?>
                        </span>
                    </div>

                    <div class="form-group">
                        <label>Nama Lengkap & Gelar</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['nama']); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Email Terdaftar</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Fokus Spesialisasi</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['spesialisasi']); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Kategori Konsultan</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['tipe_konsultan']); ?>" readonly>
                        <small style="color: #94a3b8; font-size: 0.8rem; display: block; margin-top: 5px;">*Jika ada kesalahan data profesional, silakan hubungi Admin Sistem.</small>
                    </div>
                    
                    <div class="form-group" style="margin-top: 25px;">
                        <label>Dokumen Lisensi</label>
                        <a href="<?php echo htmlspecialchars($user['dokumen_lisensi']); ?>" target="_blank" style="display: inline-block; background: #e2e8f0; color: #475569; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; font-weight: bold;">📄 Lihat Dokumen yang Diunggah</a>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }
    </script>
</body>
</html>