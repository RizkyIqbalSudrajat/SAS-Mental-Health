<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Hanya Admin yang boleh mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php");
    exit;
}

$id_admin = $_SESSION['id_user'];
$nama_admin = $_SESSION['nama'];

// Mengambil Foto Profil Admin untuk Sidebar/Header
$q_admin_data = mysqli_query($koneksi, "SELECT foto_profil FROM users WHERE id_user = '$id_admin'");
$admin_data = mysqli_fetch_assoc($q_admin_data);
$foto_profil_admin = !empty($admin_data['foto_profil']) ? 'uploads/profil/' . $admin_data['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($nama_admin) . '&background=1e293b&color=fff';

// Validasi Parameter ID Konsultan
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('ID Konsultan tidak valid!'); window.location.href='daftarkonsultan_admin.php';</script>";
    exit;
}
$id_konsul = mysqli_real_escape_string($koneksi, $_GET['id']);

// =========================================================================
// LOGIKA 1: UPDATE DATA PROFIL & STATUS KONSULTAN OLEH ADMIN
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profil'])) {
    $nama_baru = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $no_telp_baru = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $spesialisasi_baru = mysqli_real_escape_string($koneksi, $_POST['spesialisasi']);
    $tipe_baru = mysqli_real_escape_string($koneksi, $_POST['tipe_konsultan']);
    $status_validasi_baru = mysqli_real_escape_string($koneksi, $_POST['status_validasi']);
    $status_akun_baru = mysqli_real_escape_string($koneksi, $_POST['status_konsultan']);

    // Update tabel users
    mysqli_query($koneksi, "UPDATE users SET nama = '$nama_baru' WHERE id_user = '$id_konsul'");
    // Update tabel konsultan
    $query_update_k = "UPDATE konsultan SET 
                        no_telp = '$no_telp_baru', 
                        spesialisasi = '$spesialisasi_baru', 
                        tipe_konsultan = '$tipe_baru',
                        status_validasi = '$status_validasi_baru',
                        status_konsultan = '$status_akun_baru'
                       WHERE id_konsultan = '$id_konsul'";

    if (mysqli_query($koneksi, $query_update_k)) {
        echo "<script>alert('Profil dan status konsultan berhasil diperbarui!'); window.location.href='detailkonsultan_admin.php?id=$id_konsul';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui data konsultan.');</script>";
    }
}

// =========================================================================
// FETCHING DATA KONSULTAN
// =========================================================================
$q_konsul = mysqli_query($koneksi, "
    SELECT u.nama, u.email, u.foto_profil, u.created_at,
           k.no_telp, k.spesialisasi, k.tipe_konsultan, k.dokumen_lisensi, k.status_validasi, k.status_konsultan 
    FROM users u 
    JOIN konsultan k ON u.id_user = k.id_konsultan 
    WHERE u.id_user = '$id_konsul'
");
if (mysqli_num_rows($q_konsul) == 0) {
    echo "<script>alert('Data Konsultan tidak ditemukan!'); window.location.href='daftarkonsultan_admin.php';</script>";
    exit;
}
$konsul = mysqli_fetch_assoc($q_konsul);
$foto_k = !empty($konsul['foto_profil']) ? 'uploads/profil/' . $konsul['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($konsul['nama']) . '&background=e0f2fe&color=0369a1';

// Mengambil Rating
$q_rating = mysqli_query($koneksi, "SELECT AVG(nilai_rating) as avg_rating, COUNT(id_rating) as total_ulasan FROM rating WHERE id_konsultan = '$id_konsul'");
$rating_data = mysqli_fetch_assoc($q_rating);
$rata_rata_rating = $rating_data['avg_rating'] ? number_format($rating_data['avg_rating'], 1) : "0.0";
$total_ulasan = $rating_data['total_ulasan'] ?? 0;

// Mengambil Pendapatan Keseluruhan (Hanya status Success)
$q_pendapatan = mysqli_query($koneksi, "SELECT SUM(nominal) as total_pendapatan FROM transaksi WHERE id_konsultan = '$id_konsul' AND status_pembayaran = 'Success'");
$pendapatan_data = mysqli_fetch_assoc($q_pendapatan);
$total_pendapatan = $pendapatan_data['total_pendapatan'] ? $pendapatan_data['total_pendapatan'] : 0;

// Menghitung Total Sesi
$q_total_sesi = mysqli_query($koneksi, "SELECT COUNT(id_sesi) as total_sesi FROM sesi_konsultasi WHERE id_konsultan = '$id_konsul'");
$total_sesi = mysqli_fetch_assoc($q_total_sesi)['total_sesi'];

// Fetching Histori Sesi
$q_sesi = mysqli_query($koneksi, "
    SELECT s.*, u.nama as nama_pasien, l.file_laporan
    FROM sesi_konsultasi s
    JOIN users u ON s.id_pasien = u.id_user
    LEFT JOIN laporan_sesi l ON s.id_sesi = l.id_sesi
    WHERE s.id_konsultan = '$id_konsul'
    ORDER BY s.tanggal_waktu DESC
");

// Fetching Histori Transaksi
$q_transaksi = mysqli_query($koneksi, "
    SELECT t.*, u.nama as nama_pasien 
    FROM transaksi t
    JOIN users u ON t.id_pasien = u.id_user
    WHERE t.id_konsultan = '$id_konsul'
    ORDER BY t.tanggal_bayar DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Konsultan - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        .dashboard-body {
            background-color: #f1f5f9;
            padding: 0;
            align-items: flex-start;
            display: block;
        }

        .dashboard-layout {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* SIDEBAR ADMIN */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 5px;
            color: #f8fafc;
        }

        .sidebar-header p {
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            flex: 1;
        }

        .sidebar-menu li a {
            display: block;
            padding: 15px 25px;
            color: #94a3b8;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .sidebar-menu li:hover a,
        .sidebar-menu li.active a {
            background: rgba(255, 255, 255, 0.05);
            color: white;
            border-left: 4px solid #38bdf8;
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        .logout-btn {
            color: #fca5a5;
            text-decoration: none;
            font-weight: 600;
            display: block;
        }

        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .topbar h1 {
            color: #1e293b;
            font-size: 1.8rem;
        }

        .text-muted {
            color: #64748b;
            margin-top: 5px;
            font-size: 0.95rem;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            background: white;
            color: #0f172a;
            font-weight: 600;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            transition: 0.2s;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
        }

        .btn-back:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            transform: translateX(-2px);
        }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f1f5f9;
            margin-bottom: 25px;
        }

        .card-header {
            font-size: 1.1rem;
            color: #1e293b;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* PROFILE SECTION */
        .profile-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #e0f2fe;
        }

        .profile-header h2 {
            font-size: 1.3rem;
            color: #1e293b;
        }

        .profile-header p {
            font-size: 0.9rem;
            color: #64748b;
        }

        .stats-row {
            display: flex;
            justify-content: space-around;
            width: 100%;
            background: #f8fafc;
            border-radius: 8px;
            padding: 15px;
            border: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-item h3 {
            font-size: 1.2rem;
            color: #0ea5e9;
        }

        .stat-item p {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            margin-top: 4px;
        }

        /* FORM EDIT */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
        }

        .form-control {
            width: 100%;
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            outline: none;
            font-size: 0.9rem;
            font-family: inherit;
            background: white;
        }

        .form-control:focus {
            border-color: #0ea5e9;
        }

        .btn-primary {
            background: #0ea5e9;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 600;
            width: 100%;
            transition: 0.2s;
        }

        .btn-primary:hover {
            background: #0284c7;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid #cbd5e1;
            color: #475569;
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }

        .btn-outline:hover {
            background: #f8fafc;
        }

        /* TABS */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 10px;
        }

        .tab-btn {
            background: none;
            border: none;
            font-size: 0.95rem;
            font-weight: 600;
            color: #64748b;
            padding: 8px 15px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: 0.2s;
        }

        .tab-btn:hover {
            color: #0ea5e9;
        }

        .tab-btn.active {
            color: #0ea5e9;
            border-color: #0ea5e9;
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        /* DATA TABLES */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 12px 10px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
        }

        .data-table th {
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        .data-table td {
            color: #334155;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge.success {
            background: #dcfce7;
            color: #166534;
        }

        .badge.danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge.warning {
            background: #fef3c7;
            color: #b45309;
        }

        .badge.neutral {
            background: #f1f5f9;
            color: #475569;
        }

        .badge.blue {
            background: #e0f2fe;
            color: #0369a1;
        }

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }
        .table-responsive { width: 100%; overflow-x: auto; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; z-index: 1000; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; margin-top: 0px !important; padding-right: 5px !important; font-size: 1.8rem !important; }
            
            /* HEADER RESPONSIVE FIX */
            .topbar { 
                display: flex !important;
                flex-direction: row !important;
                align-items: flex-start !important; 
                justify-content: space-between !important;
                gap: 10px !important;
                margin-bottom: 20px !important;
                position: relative !important;
            }
            .topbar > div:first-child { 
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
            .btn-back { margin-top: 5px; }
            
            .content-grid { grid-template-columns: 1fr; }
            .stats-row { flex-direction: column; gap: 15px; }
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
                <li class="active"><a href="daftarkonsultan_admin.php">👨‍⚕️ Daftar Konsultan</a></li>
                <li><a href="pesanadmin.php">💬 Pesan & Chat</a></li>
                <li><a href="transaksiadmin.php">💰 Pendapatan & Transaksi</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="index.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Detail Konsultan</h1>
                        <p class="text-muted">Kelola data, izin, dan tinjau riwayat kinerja konsultan secara komprehensif.</p>
                    </div>
                </div>
                <a href="daftarkonsultan_admin.php" class="btn-back">⬅ Kembali ke Daftar</a>
            </header>

            <div class="content-grid">

                <!-- KOLOM KIRI: EDIT PROFIL & STATUS -->
                <div>
                    <div class="card">
                        <div class="profile-header">
                            <img src="<?php echo htmlspecialchars($foto_k); ?>" alt="Avatar" class="avatar" style="<?php echo ($konsul['status_konsultan'] == 'Tidak Aktif') ? 'filter: grayscale(100%); opacity: 0.8;' : ''; ?>">
                            <div>
                                <h2><?php echo htmlspecialchars($konsul['nama']); ?></h2>
                                <p>ID: K-<?php echo $id_konsul; ?> | <?php echo htmlspecialchars($konsul['email']); ?></p>
                                <p style="font-size: 0.8rem; margin-top: 5px;">Bergabung: <?php echo date('d M Y', strtotime($konsul['created_at'])); ?></p>
                            </div>
                        </div>

                        <div class="stats-row">
                            <div class="stat-item">
                                <h3><?php echo $rata_rata_rating; ?> <span style="font-size: 0.9rem;">★</span></h3>
                                <p><?php echo $total_ulasan; ?> Ulasan</p>
                            </div>
                            <div class="stat-item">
                                <h3><?php echo $total_sesi; ?></h3>
                                <p>Total Sesi</p>
                            </div>
                            <div class="stat-item">
                                <h3 style="color: #166534;">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></h3>
                                <p>Pendapatan</p>
                            </div>
                        </div>

                        <div class="card-header" style="margin-bottom: 15px; padding-bottom: 5px; font-size: 1rem;">Ubah Data & Status</div>

                        <form action="" method="POST">
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($konsul['nama']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Nomor Telepon</label>
                                <input type="text" name="no_telp" class="form-control" value="<?php echo htmlspecialchars($konsul['no_telp']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Spesialisasi Klinis</label>
                                <input type="text" name="spesialisasi" class="form-control" value="<?php echo htmlspecialchars($konsul['spesialisasi']); ?>">
                            </div>
                            <div class="form-group">
                                <label>Tipe Konsultan</label>
                                <select name="tipe_konsultan" class="form-control">
                                    <option value="Binus" <?php echo ($konsul['tipe_konsultan'] == 'Binus') ? 'selected' : ''; ?>>Internal Binus</option>
                                    <option value="Non-Binus" <?php echo ($konsul['tipe_konsultan'] == 'Non-Binus') ? 'selected' : ''; ?>>Non-Binus (Eksternal)</option>
                                </select>
                            </div>

                            <hr style="border: 0; border-top: 1px dashed #cbd5e1; margin: 20px 0;">

                            <div class="form-group">
                                <label style="color:#0ea5e9;">Status Validasi Dokumen</label>
                                <select name="status_validasi" class="form-control" style="font-weight: 600;">
                                    <option value="Pending" <?php echo ($konsul['status_validasi'] == 'Pending') ? 'selected' : ''; ?>>⏳ Pending</option>
                                    <option value="Approved" <?php echo ($konsul['status_validasi'] == 'Approved') ? 'selected' : ''; ?>>✅ Approved</option>
                                    <option value="Rejected" <?php echo ($konsul['status_validasi'] == 'Rejected') ? 'selected' : ''; ?>>❌ Rejected</option>
                                </select>
                                <?php if (!empty($konsul['dokumen_lisensi'])): ?>
                                    <a href="<?php echo htmlspecialchars($konsul['dokumen_lisensi']); ?>" target="_blank" class="btn-outline" style="margin-top: 8px; font-size: 0.75rem;">📄 Tinjau Sertifikat/Lisensi</a>
                                <?php else: ?>
                                    <p style="font-size:0.75rem; color:#ef4444; margin-top:5px;">Dokumen lisensi belum diunggah.</p>
                                <?php endif; ?>
                            </div>

                            <div class="form-group">
                                <label style="color:#0ea5e9;">Status Operasional Akun</label>
                                <select name="status_konsultan" class="form-control" style="font-weight: 600;">
                                    <option value="Aktif" <?php echo ($konsul['status_konsultan'] == 'Aktif') ? 'selected' : ''; ?>>🟢 Aktif (Tersedia)</option>
                                    <option value="Tidak Aktif" <?php echo ($konsul['status_konsultan'] == 'Tidak Aktif') ? 'selected' : ''; ?>>🔴 Tidak Aktif (Suspend)</option>
                                </select>
                            </div>

                            <button type="submit" name="update_profil" class="btn-primary" style="margin-top: 10px;">Simpan Perubahan</button>
                        </form>
                    </div>
                </div>

                <!-- KOLOM KANAN: HISTORI SESI & TRANSAKSI -->
                <div>
                    <div class="card" style="height: 100%; display: flex; flex-direction: column;">

                        <div class="filter-tabs">
                            <button class="tab-btn active" onclick="switchTab('histori_sesi', this)">Riwayat Sesi</button>
                            <button class="tab-btn" onclick="switchTab('histori_transaksi', this)">Riwayat Transaksi</button>
                        </div>

                        <!-- TAB: HISTORI SESI -->
                        <div id="histori_sesi" class="tab-content active" style="flex: 1; overflow-y: auto;">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Sesi & Waktu</th>
                                            <th>Pasien</th>
                                            <th>Tipe</th>
                                            <th>Status</th>
                                            <th>Laporan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if (mysqli_num_rows($q_sesi) > 0) {
                                            while ($s = mysqli_fetch_assoc($q_sesi)) {
                                                $badgeClass = 'neutral';
                                                if ($s['status_sesi'] === 'Completed') $badgeClass = 'success';
                                                elseif ($s['status_sesi'] === 'Cancelled') $badgeClass = 'danger';
                                                elseif ($s['status_sesi'] === 'Pending') $badgeClass = 'warning';
                                                elseif ($s['status_sesi'] === 'Approved') $badgeClass = 'success';
                                        ?>
                                                <tr>
                                                    <td>
                                                        <b>#ID-<?php echo $s['id_sesi']; ?></b><br>
                                                        <span style="font-size:0.8rem; color:#64748b;"><?php echo date('d M Y, H:i', strtotime($s['tanggal_waktu'])); ?></span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($s['nama_pasien']); ?></td>
                                                    <td><?php echo $s['tipe_sesi']; ?></td>
                                                    <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $s['status_sesi']; ?></span></td>
                                                    <td>
                                                        <?php if ($s['file_laporan']): ?>
                                                            <a href="uploads/laporan/<?php echo htmlspecialchars($s['file_laporan']); ?>" target="_blank" style="color:#0ea5e9; text-decoration:none; font-weight:600; font-size:0.85rem;">PDF</a>
                                                        <?php else: ?>
                                                            <span style="color:#94a3b8; font-size:0.85rem;">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                        <?php
                                            }
                                        } else {
                                            echo "<tr><td colspan='5' style='text-align:center; padding:20px; color:#94a3b8;'>Belum ada histori sesi untuk konsultan ini.</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB: HISTORI TRANSAKSI -->
                        <div id="histori_transaksi" class="tab-content" style="flex: 1; overflow-y: auto;">
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Waktu Transaksi</th>
                                            <th>ID Sesi</th>
                                            <th>Pasien</th>
                                            <th>Nominal (Rp)</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if (mysqli_num_rows($q_transaksi) > 0) {
                                            while ($t = mysqli_fetch_assoc($q_transaksi)) {
                                                $trxBadge = 'warning';
                                                if ($t['status_pembayaran'] === 'Success') $trxBadge = 'success';
                                                elseif ($t['status_pembayaran'] === 'Failed') $trxBadge = 'danger';
                                                elseif ($t['status_pembayaran'] === 'Refund') $trxBadge = 'blue';
                                        ?>
                                                <tr>
                                                    <td><?php echo $t['tanggal_bayar'] ? date('d M Y, H:i', strtotime($t['tanggal_bayar'])) : '-'; ?></td>
                                                    <td><b>#ID-<?php echo $t['id_sesi']; ?></b></td>
                                                    <td><?php echo htmlspecialchars($t['nama_pasien']); ?></td>
                                                    <td style="font-weight: 600; color: #1e293b;"><?php echo number_format($t['nominal'], 0, ',', '.'); ?></td>
                                                    <td><span class="badge <?php echo $trxBadge; ?>"><?php echo $t['status_pembayaran']; ?></span></td>
                                                </tr>
                                        <?php
                                            }
                                        } else {
                                            echo "<tr><td colspan='5' style='text-align:center; padding:20px; color:#94a3b8;'>Belum ada histori transaksi masuk.</td></tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- SCRIPTS UNTUK TABS & SIDEBAR -->
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        function switchTab(tabId, element) {
            // Ubah tombol aktif
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            element.classList.add('active');

            // Ubah konten tab aktif
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
        }
    </script>
</body>

</html>