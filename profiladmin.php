<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Hanya Admin yang boleh mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$id_admin = $_SESSION['id_user'];

// =========================================================================
// LOGIKA 1: PROSES UPDATE PROFIL (NAMA, PASSWORD & FOTO)
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profil'])) {
    
    $nama_baru = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $pesan_sukses = "";

    // Update Nama
    mysqli_query($koneksi, "UPDATE users SET nama = '$nama_baru' WHERE id_user = '$id_admin'");
    $pesan_sukses .= "Nama berhasil diperbarui. ";

    // 1. Proses Update Password (jika diisi)
    $password_baru = $_POST['password_baru'];
    if (!empty($password_baru)) {
        if (strlen($password_baru) < 8) {
            echo "<script>alert('Gagal: Kata sandi baru minimal 8 karakter!');</script>";
        } else {
            $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE users SET password = '$hashed_password' WHERE id_user = '$id_admin'");
            $pesan_sukses .= "Kata sandi berhasil diperbarui. ";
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
            $new_file_name = "admin_" . $id_admin . "_" . time() . "." . $file_ext;
            $target_file = $target_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $target_file)) {
                mysqli_query($koneksi, "UPDATE users SET foto_profil = '$new_file_name' WHERE id_user = '$id_admin'");
                $pesan_sukses .= "Foto profil berhasil diperbarui!";
                // Update session nama jika berubah
                $_SESSION['nama'] = $nama_baru;
            }
        }
    } else {
        // Tetap update session nama meski foto tidak diganti
        $_SESSION['nama'] = $nama_baru;
    }
    
    if(!empty($pesan_sukses)) {
        echo "<script>alert('$pesan_sukses'); window.location.href='profiladmin.php';</script>";
    }
}

// =========================================================================
// FETCHING DATA ADMIN
// =========================================================================
$query_data = mysqli_query($koneksi, "
    SELECT nama, email, foto_profil, created_at 
    FROM users 
    WHERE id_user = '$id_admin'
");
$admin = mysqli_fetch_assoc($query_data);

$foto_profil = !empty($admin['foto_profil']) ? $admin['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($admin['nama']) . '&background=1e293b&color=fff';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Admin - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        
        /* SIDEBAR ADMIN (GELAP) */
        .sidebar { width: 260px; background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease;}
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); }
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; color: #f8fafc; }
        .sidebar-header p { font-size: 0.85rem; color: #94a3b8; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
        .sidebar-menu li a { display: block; padding: 15px 25px; color: #94a3b8; text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.05); color: white; border-left: 4px solid #38bdf8; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }
        
        /* MAIN CONTENT */
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; }

        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .card { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        .card h2 { font-size: 1.3rem; color: #1e293b; margin-bottom: 20px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; }

        /* FORM STYLES */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 0.9rem; font-weight: 600; color: #475569; margin-bottom: 8px; }
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; transition: border-color 0.2s; }
        .form-control:focus { border-color: #0ea5e9; }
        .form-control[disabled], .form-control[readonly] { background-color: #f1f5f9; cursor: not-allowed; color: #64748b; }

        .btn-primary { background: #0ea5e9; color: white; border: none; padding: 12px 20px; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; transition: 0.2s; width: 100%; }
        .btn-primary:hover { background: #0284c7; }

        /* Profil Foto Setup */
        .profile-photo-container { display: flex; align-items: center; gap: 20px; margin-bottom: 25px; }
        .profile-photo { width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid #1e293b; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1); }
        .file-input { font-size: 0.85rem; color: #64748b; }

        /* Admin Info Box */
        .admin-box { background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border: 1px solid #cbd5e1; border-radius: 12px; padding: 25px; margin-bottom: 20px; }
        .admin-box h3 { color: #1e293b; font-size: 1.1rem; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .admin-box p { color: #475569; font-size: 0.9rem; line-height: 1.5; margin-bottom: 15px; }
        .badge-verified { display: inline-block; background: #0ea5e9; color: white; padding: 5px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; margin-bottom: 15px; }

        /* =======================================================
           RESPONSIVE MOBILE CSS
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
    </style>
</head>
<body class="dashboard-body">

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>🛡️ SAS Admin</h2>
                <p>Pusat Kendali Sistem</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardadmin.php">📊 Dashboard Utama</a></li>
                <li><a href="pemesanansesi_admin.php">📅 Daftar Pemesanan Sesi</a></li>
                <li><a href="daftarpasien_admin.php">🧑‍🤝‍🧑 Daftar Pasien</a></li>
                <li><a href="daftarkonsultan_admin.php">👨‍⚕️ Daftar Konsultan</a></li>
                <li><a href="pesanadmin.php">💬 Pesan & Chat</a></li>
                <li><a href="transaksiadmin.php">💰 Pendapatan & Transaksi</a></li>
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
                        <h1>Profil Administrator</h1>
                        <p class="text-muted">Kelola kredensial akun dan akses pengelola sistem.</p>
                    </div>
                </div>
            </header>

            <div class="content-grid">
                
                <div class="card">
                    <h2>Pengaturan Akun</h2>
                    <form action="" method="POST" enctype="multipart/form-data">
                        
                        <div class="profile-photo-container">
                            <?php
                                // Jika $foto_profil berisi URL ui-avatars, langsung pakai. Jika tidak, tambahkan direktori.
                                $img_src = (strpos($foto_profil, 'http') === 0) ? $foto_profil : 'uploads/profil/' . $foto_profil;
                            ?>
                            <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Foto Profil Admin" class="profile-photo" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($admin['nama']); ?>&background=1e293b&color=fff';">
                            <div>
                                <label style="font-size: 0.85rem; font-weight:600; color:#475569; display:block; margin-bottom:5px;">Ubah Foto Profil (Opsional)</label>
                                <input type="file" name="foto_profil" class="file-input" accept=".jpg, .jpeg, .png">
                                <p style="font-size: 0.75rem; color: #94a3b8; margin-top: 4px;">Maks. 2MB (JPG/PNG)</p>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Nama Pengelola (Admin)</label>
                            <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($admin['nama']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Email Akses Utama</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($admin['email']); ?>" readonly>
                            <small style="color: #94a3b8;">*Alamat email terikat pada sistem keamanan, tidak dapat diubah.</small>
                        </div>

                        <div class="form-group">
                            <label>Ubah Kata Sandi Baru</label>
                            <input type="password" name="password_baru" class="form-control" placeholder="Isi hanya jika ingin mengganti sandi">
                        </div>

                        <button type="submit" name="update_profil" class="btn-primary">Simpan Perubahan Akun</button>
                    </form>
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