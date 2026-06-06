<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Hanya Admin yang boleh mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$id_admin = $_SESSION['id_user'];
$nama_admin = $_SESSION['nama'];

// =========================================================================
// LOGIKA 1: PROSES UPDATE STATUS SESI OLEH ADMIN
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_update_status'])) {
    $id_sesi_update = mysqli_real_escape_string($koneksi, $_POST['id_sesi']);
    $status_sesi_baru = mysqli_real_escape_string($koneksi, $_POST['status_sesi_baru']);

    $query_update_status = "UPDATE sesi_konsultasi SET status_sesi = '$status_sesi_baru' WHERE id_sesi = '$id_sesi_update'";
    if ($status_sesi_baru === 'Cancelled') {
            mysqli_query($koneksi, "UPDATE transaksi SET status_pembayaran = 'Refund' WHERE id_sesi = '$id_sesi_update'");
        }
    if (mysqli_query($koneksi, $query_update_status)) {
        echo "<script>alert('Status sesi berhasil diperbarui oleh Admin!'); window.location.href='pemesanansesi_admin.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui status sesi.');</script>";
    }
}

// =========================================================================
// LOGIKA 2: PROSES TAMBAH/EDIT CATATAN ADMIN
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_catatan_admin'])) {
    $id_sesi_catatan = mysqli_real_escape_string($koneksi, $_POST['id_sesi_catatan']);
    $catatan_admin = mysqli_real_escape_string($koneksi, $_POST['catatan_admin']);

    $query_catatan = "UPDATE sesi_konsultasi SET catatan_admin = '$catatan_admin' WHERE id_sesi = '$id_sesi_catatan'";
    if (mysqli_query($koneksi, $query_catatan)) {
        echo "<script>alert('Catatan operasional Admin berhasil disimpan!'); window.location.href='pemesanansesi_admin.php';</script>";
        exit;
    }
}

// =========================================================================
// LOGIKA 3: FETCHING DATA SEMUA SESI (DENGAN FILTER)
// =========================================================================
$where_clause = "1=1";

$search_keyword = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$filter_status = isset($_GET['filter_status']) ? mysqli_real_escape_string($koneksi, $_GET['filter_status']) : '';
$filter_tanggal = isset($_GET['filter_tanggal']) ? mysqli_real_escape_string($koneksi, $_GET['filter_tanggal']) : '';

if (!empty($search_keyword)) {
    $where_clause .= " AND (up.nama LIKE '%$search_keyword%' OR uk.nama LIKE '%$search_keyword%')";
}
if (!empty($filter_status) && $filter_status !== 'Semua') {
    $where_clause .= " AND s.status_sesi = '$filter_status'";
}
if (!empty($filter_tanggal)) {
    $where_clause .= " AND DATE(s.tanggal_waktu) = '$filter_tanggal'";
}

$query_sesi = mysqli_query($koneksi, "
    SELECT 
        s.*, 
        up.nama as nama_pasien, 
        up.foto_profil as foto_pasien, 
        uk.nama as nama_konsultan,
        t.status_pembayaran,
        l.file_laporan
    FROM sesi_konsultasi s
    JOIN users up ON s.id_pasien = up.id_user
    LEFT JOIN users uk ON s.id_konsultan = uk.id_user
    LEFT JOIN transaksi t ON s.id_sesi = t.id_sesi
    LEFT JOIN laporan_sesi l ON s.id_sesi = l.id_sesi
    WHERE $where_clause
    ORDER BY s.tanggal_waktu DESC
");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Sesi Konsultasi (Admin) - BAC MentalHealth</title>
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

        /* SIDEBAR ADMIN (GELAP) */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            z-index: 1000; /* Ditingkatkan untuk overlay mobile */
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

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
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

        /* FILTER FORM */
        .filter-form-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 25px;
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f8fafc;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            outline: none;
            background: white;
        }

        .btn-filter {
            background: #0ea5e9;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            height: 42px;
        }

        .btn-filter:hover {
            background: #0284c7;
        }

        .btn-reset {
            background: #f1f5f9;
            color: #475569;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: 0.2s;
            height: 42px;
            display: inline-flex;
            align-items: center;
        }

        .btn-reset:hover {
            background: #e2e8f0;
        }

        /* CARD GRID */
        .session-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .session-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f1f5f9;
            transition: 0.2s;
            display: flex;
            flex-direction: column;
        }

        .session-card:hover {
            transform: translateY(-3px);
            border-color: #bae6fd;
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.08);
        }

        .session-card.completed {
            opacity: 0.85;
            background: #f8fafc;
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #e2e8f0;
        }

        .users-info {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .user-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #cbd5e1;
            background: #e0f2fe;
            color: #0369a1;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
            font-size: 0.8rem;
        }

        .card-details {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
            color: #475569;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #b45309;
        }

        .status-badge.approved {
            background: #dcfce7;
            color: #15803d;
        }

        .status-badge.completed {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-badge.cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .card-actions {
            margin-top: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .action-row {
            display: flex;
            gap: 10px;
        }

        .status-select {
            flex: 1;
            padding: 8px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            outline: none;
            font-size: 0.85rem;
            color: #334155;
            background: #f8fafc;
        }

        .btn-primary-small {
            background: #0ea5e9;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.2s;
            text-align: center;
            flex: 1;
            text-decoration: none;
        }

        .btn-primary-small:hover {
            background: #0284c7;
        }

        .btn-outline-small {
            background: transparent;
            border: 1px solid #cbd5e1;
            color: #475569;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.2s;
            text-align: center;
            flex: 1;
        }

        .btn-outline-small:hover {
            background: #f8fafc;
            color: #1e293b;
        }

        /* MODAL */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: #ffffff;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
            animation: slideDown 0.3s ease-out forwards;
            display: flex;
            flex-direction: column;
            max-height: 90vh;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 1.25rem;
            color: #1e293b;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.8rem;
            color: #64748b;
            cursor: pointer;
            line-height: 1;
        }

        .modal-body {
            padding: 25px;
            overflow-y: auto;
        }

        .modal-footer {
            padding: 20px 25px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
            border-bottom-left-radius: 15px;
            border-bottom-right-radius: 15px;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
        }

        .info-group {
            margin-bottom: 15px;
        }

        .info-group h4 {
            font-size: 0.9rem;
            color: #0f172a;
            margin-bottom: 5px;
            border-left: 3px solid #0ea5e9;
            padding-left: 10px;
        }

        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            color: #475569;
            font-style: italic;
        }

        textarea.form-control {
            width: 100%;
            height: 100px;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            outline: none;
            font-size: 0.9rem;
            resize: none;
            font-family: inherit;
        }

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; }
            .sidebar.open { left: 0; }
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            .topbar { flex-direction: column; align-items: flex-start; gap: 15px; position: relative; margin-bottom: 20px;}
            .topbar-left { display: flex; align-items: center; width: 100%; }
            
            .filter-form-row { flex-direction: column; align-items: stretch; padding: 15px;}
            .filter-group select, .filter-group input { width: 100%; }
            
            .session-grid { grid-template-columns: 1fr; }
            .action-row { flex-direction: column; }
            
            .modal-content { width: 95%; padding-bottom: 20px; }
            .modal-footer { flex-direction: column; }
            .modal-footer button { width: 100% !important; margin-bottom: 10px; }
        }
        /* =======================================================
           PERBAIKAN RESPONSIVITAS KHUSUS HEADER / TOPBAR (MOBILE)
           ======================================================= */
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

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>🛡️ SAS Admin</h2>
                <p>Pusat Kendali Sistem</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardadmin.php">📊 Dashboard Utama</a></li>
                <li class="active"><a href="pemesanansesi_admin.php">📅 Daftar Pemesanan Sesi</a></li>
                <li><a href="daftarpasien_admin.php">🧑‍🤝‍🧑 Daftar Pasien</a></li>
                <li><a href="daftarkonsultan_admin.php">👨‍⚕️ Daftar Konsultan</a></li>
                <li><a href="pesanadmin.php">💬 Pesan & Chat</a></li>
                <li><a href="transaksiadmin.php">💰 Pendapatan & Transaksi</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="index.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Daftar Seluruh Pemesanan Sesi</h1>
                        <p class="text-muted">Kelola status, jadwal, dan pencatatan operasional sesi konsultasi di platform.</p>
                    </div>
                </div>
            </header>

            <form action="" method="GET" class="filter-form-row">
                <div class="filter-group">
                    <label>Cari Nama (Pasien/Konsultan)</label>
                    <input type="text" name="search" placeholder="Masukkan nama..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                </div>

                <div class="filter-group">
                    <label>Status Sesi</label>
                    <select name="filter_status">
                        <option value="Semua" <?php echo ($filter_status === 'Semua') ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="Pending" <?php echo ($filter_status === 'Pending') ? 'selected' : ''; ?>>⏳ Menunggu (Pending)</option>
                        <option value="Approved" <?php echo ($filter_status === 'Approved') ? 'selected' : ''; ?>>✅ Dikonfirmasi (Approved)</option>
                        <option value="Completed" <?php echo ($filter_status === 'Completed') ? 'selected' : ''; ?>>🎯 Selesai (Completed)</option>
                        <option value="Cancelled" <?php echo ($filter_status === 'Cancelled') ? 'selected' : ''; ?>>❌ Dibatalkan (Cancelled)</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Tanggal Sesi</label>
                    <input type="date" name="filter_tanggal" value="<?php echo htmlspecialchars($filter_tanggal); ?>">
                </div>

                <button type="submit" class="btn-filter">Terapkan Filter</button>
                <?php if (!empty($search_keyword) || (!empty($filter_status) && $filter_status !== 'Semua') || !empty($filter_tanggal)): ?>
                    <a href="pemesanansesi_admin.php" class="btn-reset">Reset</a>
                <?php endif; ?>
            </form>

            <div class="session-grid">
                <?php
                if (mysqli_num_rows($query_sesi) > 0) {
                    while ($sesi = mysqli_fetch_assoc($query_sesi)) {
                        $status_lower = strtolower($sesi['status_sesi']);
                        $card_completed_class = ($status_lower === 'completed' || $status_lower === 'cancelled') ? 'completed' : '';

                        $tanggal_format = date('d F Y', strtotime($sesi['tanggal_waktu']));
                        $waktu_format = date('H:i', strtotime($sesi['tanggal_waktu'])) . ' WIB';

                        // Menyiapkan Foto Avatar
                        $inisial_pasien = strtoupper(substr($sesi['nama_pasien'], 0, 2));
                        $nama_konsul_tampil = !empty($sesi['nama_konsultan']) ? htmlspecialchars($sesi['nama_konsultan']) : 'Belum Ditentukan';
                        $inisial_konsul = !empty($sesi['nama_konsultan']) ? strtoupper(substr($sesi['nama_konsultan'], 0, 2)) : '??';
                        $foto_pasien = !empty($sesi['foto_pasien']) ? 'uploads/profil/' . $sesi['foto_pasien'] : 'https://ui-avatars.com/api/?name=' . urlencode($sesi['nama_pasien']) . '&background=e0f2fe&color=0369a1';

                        // Keamanan data untuk Javascript
                        $safe_keluhan = htmlspecialchars($sesi['keluhan_awal'] ?? '', ENT_QUOTES, 'UTF-8');
                        $safe_catatan_konsultan = htmlspecialchars($sesi['catatan_konsultan'] ?? '', ENT_QUOTES, 'UTF-8');
                        $safe_catatan_admin = htmlspecialchars($sesi['catatan_admin'] ?? '', ENT_QUOTES, 'UTF-8');
                        $safe_file_laporan = htmlspecialchars($sesi['file_laporan'] ?? '', ENT_QUOTES, 'UTF-8');
                ?>
                        <div class="session-card <?php echo $card_completed_class; ?>">
                            <div class="card-top">
                                <div class="users-info">
                                    <div class="user-row">
                                        <img src="<?php echo htmlspecialchars($foto_pasien); ?>" alt="Pasien" class="user-avatar" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="user-avatar" style="display:none;"><?php echo $inisial_pasien; ?></div>
                                        <div>
                                            <h4 style="font-size: 0.95rem; color: #1e293b; margin-bottom:2px;"><?php echo htmlspecialchars($sesi['nama_pasien']); ?></h4>
                                            <span style="font-size: 0.7rem; color: #64748b; background: #e2e8f0; padding: 2px 6px; border-radius: 4px;">Pasien</span>
                                        </div>
                                    </div>
                                    <div class="user-row" style="margin-top: 5px;">
                                        <div class="user-avatar" style="background:#f1f5f9; color:#475569; border-color:#e2e8f0;"><?php echo $inisial_konsul; ?></div>
                                        <div>
                                            <h4 style="font-size: 0.9rem; color: #475569; margin-bottom:2px;"><?php echo $nama_konsul_tampil; ?></h4>
                                            <span style="font-size: 0.7rem; color: #94a3b8; background: #f8fafc; padding: 2px 6px; border-radius: 4px; border: 1px solid #e2e8f0;">Konsultan</span>
                                        </div>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <span class="status-badge <?php echo $status_lower; ?>"><?php echo htmlspecialchars($sesi['status_sesi']); ?></span>
                                    <p style="font-size: 0.7rem; color: #94a3b8; margin-top: 5px; font-weight: bold;">#ID-<?php echo $sesi['id_sesi']; ?></p>
                                </div>
                            </div>

                            <div class="card-details">
                                <div class="detail-item"><span class="icon">📅</span><span><?php echo $tanggal_format; ?> | <?php echo $waktu_format; ?></span></div>
                                <div class="detail-item"><span class="icon">💻</span><span>Tipe Sesi: <b><?php echo htmlspecialchars($sesi['tipe_sesi']); ?></b></span></div>
                            </div>

                            <div class="card-actions">
                                <form action="" method="POST" style="display: flex; gap: 8px; width: 100%;">
                                    <input type="hidden" name="id_sesi" value="<?php echo $sesi['id_sesi']; ?>">
                                    <select name="status_sesi_baru" class="status-select" onchange="this.form.submit()">
                                        <option value="Pending" <?php echo $sesi['status_sesi'] === 'Pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                        <option value="Approved" <?php echo $sesi['status_sesi'] === 'Approved' ? 'selected' : ''; ?>>✅ Approved</option>
                                        <option value="Ongoing" <?php echo $sesi['status_sesi'] === 'Ongoing' ? 'selected' : ''; ?>>🔄 Ongoing</option>
                                        <option value="Completed" <?php echo $sesi['status_sesi'] === 'Completed' ? 'selected' : ''; ?>>🎯 Completed</option>
                                        <option value="Cancelled" <?php echo $sesi['status_sesi'] === 'Cancelled' ? 'selected' : ''; ?>>❌ Cancelled</option>
                                    </select>
                                    <input type="hidden" name="submit_update_status" value="1">
                                </form>

                                <div class="action-row">
                                    <button class="btn-primary-small" style="background: #1e293b;" onclick="bukaModalCatatanAdmin('<?php echo $sesi['id_sesi']; ?>', '<?php echo $safe_catatan_admin; ?>')">
                                        📝 Catatan Admin
                                    </button>

                                    <button class="btn-outline-small" onclick="bukaModalDetail('<?php echo addslashes(htmlspecialchars($sesi['nama_pasien'])); ?>', '<?php echo addslashes($nama_konsul_tampil); ?>', '<?php echo $sesi['id_sesi']; ?>', '<?php echo $tanggal_format; ?>', '<?php echo $waktu_format; ?>', '<?php echo htmlspecialchars($sesi['tipe_sesi']); ?>', '<?php echo htmlspecialchars($sesi['status_pembayaran'] ?? 'Unpaid'); ?>', '<?php echo $safe_keluhan; ?>', '<?php echo $safe_catatan_konsultan; ?>', '<?php echo $safe_catatan_admin; ?>', '<?php echo $safe_file_laporan; ?>')">
                                        🔍 Lihat Detail
                                    </button>
                                </div>
                            </div>
                        </div>
                <?php
                    }
                } else {
                    echo "<p style='color: #64748b; grid-column: 1/-1; text-align: center; padding: 40px; border: 1px dashed #cbd5e1; border-radius: 12px; background: white;'>Tidak ada pemesanan sesi yang ditemukan.</p>";
                }
                ?>
            </div>
        </main>
    </div>

    <div id="modalCatatanAdmin" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>📝 Catatan Operasional Admin</h2>
                <button class="close-btn" onclick="document.getElementById('modalCatatanAdmin').style.display='none'">&times;</button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id_sesi_catatan" id="input_id_sesi_catatan">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="font-size:0.9rem; font-weight:600; color:#475569;">Catatan / Log Penanganan Sesi</label>
                        <p style="font-size: 0.8rem; color: #94a3b8; margin-bottom: 5px;">Catatan ini hanya bisa dilihat oleh Admin untuk keperluan pelacakan operasional.</p>
                        <textarea name="catatan_admin" id="input_isi_catatan" class="form-control" placeholder="Contoh: Sudah dihubungi via WA untuk konfirmasi jadwal..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-small" style="width:auto;" onclick="document.getElementById('modalCatatanAdmin').style.display='none'">Batal</button>
                    <button type="submit" name="submit_catatan_admin" class="btn-primary-small" style="width:auto; background:#1e293b;">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalDetail" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h2>🔍 Detail Pemesanan Sesi</h2>
                <button class="close-btn" onclick="document.getElementById('modalDetail').style.display='none'">&times;</button>
            </div>
            <div class="modal-body">

                <div style="display: flex; justify-content: space-between; background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 20px;">
                    <div>
                        <p style="font-size: 0.8rem; color: #64748b;">Pasien</p>
                        <h4 style="font-size: 1rem; color: #1e293b;" id="det_pasien">Nama</h4>
                    </div>
                    <div style="text-align: right;">
                        <p style="font-size: 0.8rem; color: #64748b;">Konsultan</p>
                        <h4 style="font-size: 1rem; color: #1e293b;" id="det_konsultan">Nama</h4>
                    </div>
                </div>

                <div class="info-group">
                    <h4>Informasi Pemesanan</h4>
                    <ul style="list-style: none; padding: 0; font-size: 0.85rem; color: #334155; display: flex; flex-direction: column; gap: 6px; margin-left: 10px;">
                        <li><strong>ID Sesi:</strong> #<span id="det_id"></span></li>
                        <li><strong>Jadwal:</strong> <span id="det_tgl"></span> | <span id="det_waktu"></span></li>
                        <li><strong>Tipe Sesi:</strong> <span id="det_tipe"></span></li>
                        <li><strong>Status Pembayaran:</strong> <span id="det_bayar" style="padding: 2px 6px; border-radius: 4px; font-weight: bold;"></span></li>
                    </ul>
                </div>

                <div class="info-group">
                    <h4>Keluhan Awal Pasien</h4>
                    <div class="info-box" id="det_keluhan">Keluhan</div>
                </div>

                <div class="info-group">
                    <h4>Catatan Internal Konsultan</h4>
                    <div class="info-box" id="det_cat_konsultan" style="border-left: 4px solid #f59e0b;">Catatan</div>
                </div>

                <div class="info-group">
                    <h4>Catatan Operasional Admin</h4>
                    <div class="info-box" id="det_cat_admin" style="border-left: 4px solid #1e293b;">Catatan</div>
                </div>

                <div class="info-group" id="container_laporan" style="display: none;">
                    <h4>Berkas Laporan Akhir</h4>
                    <div style="background: #e0f2fe; padding: 12px; border-radius: 8px; border: 1px solid #bae6fd; display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.85rem; color: #0369a1; font-weight: bold;">📄 File Laporan PDF Tersedia</span>
                        <a href="#" id="link_download_laporan" target="_blank" class="btn-primary-small" style="width: auto; background: #0284c7; padding: 6px 15px;">Unduh / Lihat</a>
                    </div>
                </div>

            </div>
            <div class="modal-footer">
                <button class="btn-outline-small" style="width: auto;" onclick="document.getElementById('modalDetail').style.display='none'">Tutup Jendela</button>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        function bukaModalCatatanAdmin(idSesi, catatanLama) {
            document.getElementById('input_id_sesi_catatan').value = idSesi;
            document.getElementById('input_isi_catatan').value = catatanLama;
            document.getElementById('modalCatatanAdmin').style.display = 'flex';
        }

        function bukaModalDetail(pasien, konsultan, id, tgl, waktu, tipe, bayar, keluhan, catKonsultan, catAdmin, fileLaporan) {
            document.getElementById('det_pasien').innerText = pasien;
            document.getElementById('det_konsultan').innerText = konsultan;
            document.getElementById('det_id').innerText = id;
            document.getElementById('det_tgl').innerText = tgl;
            document.getElementById('det_waktu').innerText = waktu;
            document.getElementById('det_tipe').innerText = tipe;

            let elBayar = document.getElementById('det_bayar');
            elBayar.innerText = bayar === 'Success' ? 'LUNAS' : 'BELUM LUNAS';
            elBayar.style.backgroundColor = bayar === 'Success' ? '#dcfce7' : '#fee2e2';
            elBayar.style.color = bayar === 'Success' ? '#166534' : '#991b1b';

            document.getElementById('det_keluhan').innerText = keluhan ? `"${keluhan}"` : 'Pasien tidak menulis keluhan.';
            document.getElementById('det_cat_konsultan').innerText = catKonsultan ? catKonsultan : 'Konsultan belum memberikan catatan pada sesi ini.';
            document.getElementById('det_cat_admin').innerText = catAdmin ? catAdmin : 'Belum ada catatan admin.';

            let containerLaporan = document.getElementById('container_laporan');
            let linkLaporan = document.getElementById('link_download_laporan');
            if (fileLaporan !== '') {
                containerLaporan.style.display = 'block';
                linkLaporan.href = 'uploads/laporan/' + fileLaporan;
            } else {
                containerLaporan.style.display = 'none';
            }

            document.getElementById('modalDetail').style.display = 'flex';
        }

        // Penutupan Modal jika klik area gelap
        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.style.display = "none";
            }
        }
    </script>
</body>

</html>