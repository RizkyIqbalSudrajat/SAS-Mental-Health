<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Hanya Konsultan yang boleh mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Konsultan') {
    header("Location: login.php");
    exit;
}

$id_konsultan = $_SESSION['id_user'];

// =========================================================================
// LOGIKA 1: PROSES UPDATE STATUS AKTIF / TIDAK AKTIF PASIEN
// =========================================================================
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_pasien_status = mysqli_real_escape_string($koneksi, $_GET['id']);
    $status_baru = ($_GET['action'] === 'aktifkan') ? 'Aktif' : 'Tidak Aktif';
    
    // Validasi: Pastikan konsultan ini punya hak atas pasien tersebut
    $cek_hak = mysqli_query($koneksi, "SELECT 1 FROM sesi_konsultasi WHERE id_pasien = '$id_pasien_status' AND id_konsultan = '$id_konsultan'");
    if(mysqli_num_rows($cek_hak) > 0) {
        mysqli_query($koneksi, "UPDATE pasien SET status_pasien = '$status_baru' WHERE id_pasien = '$id_pasien_status'");
    }
    header("Location: rekammedis.php");
    exit;
}

// =========================================================================
// LOGIKA 2: FETCHING DAFTAR PASIEN (HANYA PASIEN MILIK KONSULTAN INI)
// =========================================================================
// Klausa dasar: Pasien HARUS ada di tabel sesi_konsultasi dengan id_konsultan ini
$where_clause = "p.id_pasien IN (SELECT DISTINCT id_pasien FROM sesi_konsultasi WHERE id_konsultan = '$id_konsultan')";

// Filter Pencarian Keyword (Nama / ID)
$search_query = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
if (!empty($search_query)) {
    $where_clause .= " AND (u.nama LIKE '%$search_query%' OR p.id_pasien LIKE '%$search_query%')";
}

// Filter Status Pasien Aktif / Tidak Aktif
$filter_status = isset($_GET['filter_status']) ? mysqli_real_escape_string($koneksi, $_GET['filter_status']) : 'Semua';
if ($filter_status !== 'Semua') {
    $where_clause .= " AND p.status_pasien = '$filter_status'";
}

// MENGAMBIL u.foto_profil KE DALAM QUERY
$query_pasien = mysqli_query($koneksi, "
    SELECT p.*, u.nama, u.foto_profil 
    FROM pasien p
    JOIN users u ON p.id_pasien = u.id_user
    WHERE $where_clause
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekam Medis Pasien - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; display: block; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        
        /* SIDEBAR */
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease;}
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; color: #bae6fd; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
        .sidebar-menu li a { display: block; padding: 15px 25px; color: rgba(255,255,255,0.8); text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #bae6fd; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }
        
        /* MAIN CONTENT & TOPBAR */
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; font-size: 0.95rem; }
        
        /* FILTER FORM */
        .filter-form-row { display: flex; gap: 15px; align-items: flex-end; margin-bottom: 25px; background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; flex-wrap: wrap;}
        .filter-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px;}
        .filter-group label { font-size: 0.85rem; font-weight: 600; color: #475569; }
        .filter-group input, .filter-group select { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; background: white;}
        .filter-group input:focus, .filter-group select:focus { border-color: #0d9488; }
        .btn-filter { background: #0d9488; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; height: 42px;}
        .btn-filter:hover { background: #0f766e; }
        .btn-reset { background: #f1f5f9; color: #475569; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; transition: 0.2s; height: 42px; display: inline-flex; align-items: center;}
        .btn-reset:hover { background: #e2e8f0; }
        
        /* LIST LAYOUT PENGGANTI CARD GRID */
        .session-list { display: flex; flex-direction: column; gap: 15px; }
        .list-item { background: #ffffff; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 20px; transition: 0.2s; }
        .list-item:hover { border-color: #cbd5e1; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .list-item.completed { opacity: 0.85; background: #f8fafc; }
        
        .list-item-left { display: flex; align-items: center; gap: 15px; width: 260px; flex-shrink: 0; border-right: 1px dashed #cbd5e1; padding-right: 15px;}
        .patient-avatar { width: 55px; height: 55px; background: #e0f2fe; color: #0369a1; font-weight: 700; font-size: 1.2rem; display: flex; justify-content: center; align-items: center; border-radius: 50%; object-fit: cover; border: 2px solid #cbd5e1; }
        
        .date-time { display: flex; flex-direction: column; gap: 4px; }
        .date-time strong { color: #1e293b; font-size: 1rem; }
        .date-time span { color: #64748b; font-size: 0.85rem; font-weight: 600; }
        
        .list-item-center { flex-grow: 1; display: flex; flex-direction: column; gap: 6px; }
        .list-item-center p { font-size: 0.85rem; color: #64748b; line-height: 1.4; }
        .list-item-center strong { color: #475569; }
        
        .session-id-tipe { display: flex; gap: 10px; align-items: center; font-size: 0.8rem; font-weight: 600; color: #475569; margin-top: 5px;}
        .session-id-tipe span { background: #f1f5f9; padding: 4px 8px; border-radius: 6px; }

        .list-item-right { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; min-width: 180px; flex-shrink: 0;}
        .action-buttons { display: flex; flex-direction: column; gap: 8px; width: 100%;}

        /* BADGES & BUTTONS */
        .status-badge { padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; text-align: center; }
        .status-badge.success { background: #dcfce7; color: #15803d; }
        .status-badge.neutral { background: #e2e8f0; color: #475569; }
        
        .btn-primary-small { background: #0ea5e9; color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; font-size: 0.85rem; font-weight: 600; transition: 0.2s; text-align: center; text-decoration: none;}
        .btn-primary-small:hover { background: #0284c7; }
        .btn-outline-small { background: transparent; border: 1px solid #cbd5e1; color: #475569; padding: 10px 15px; border-radius: 8px; cursor: pointer; font-size: 0.85rem; font-weight: 600; transition: 0.2s; text-decoration: none; text-align: center;}
        .btn-outline-small:hover { background: #f1f5f9; color: #1e293b;}
        .btn-outline-green { border-color: #10b981; color: #10b981; }
        .btn-outline-green:hover { background: #f0fdfa; color: #059669; }

        /* =======================================================
           RESPONSIVE MOBILE CSS 
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }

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
            
            .filter-form-row { flex-direction: column; align-items: stretch; padding: 15px;}
            .filter-group select, .filter-group input { width: 100%; min-width: auto;}
            
            /* Responsive List Item */
            .list-item { flex-direction: column; align-items: flex-start; gap: 15px; }
            .list-item-left { border-right: none; border-bottom: 1px dashed #cbd5e1; width: 100%; padding-bottom: 15px; padding-right: 0;}
            .list-item-right { width: 100%; align-items: stretch; flex-direction: row; justify-content: space-between; border-top: 1px dashed #cbd5e1; padding-top:15px; margin-top:5px;}
            .action-buttons { width: auto; flex: 1; margin-left: 15px;}
        }
        
        @media (max-width: 576px) {
            .list-item-right { flex-direction: column; align-items: stretch; }
            .action-buttons { margin-left: 0; }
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
                <li class="active"><a href="rekammedis.php">📂 Rekam Medis Pasien</a></li>
                <li><a href="pesankonsultan.php">💬 Pesan & Chat</a></li>
                <li><a href="ratingkonsultan.php">⭐ Rating & Ulasan</a></li>
                <li><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
            </ul>
            <div class="sidebar-footer"><a href="index.php" class="logout-btn">🚪 Keluar</a></div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Rekam Medis Pasien</h1>
                        <p class="text-muted">Kelola data pasien Anda. Anda hanya dapat melihat pasien yang memesan sesi dengan Anda.</p>
                    </div>
                </div>
            </header>

            <form action="" method="GET" class="filter-form-row">
                <div class="filter-group">
                    <label>Cari Pasien</label>
                    <input type="text" name="search" placeholder="Masukkan ID / Nama pasien..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="filter-group">
                    <label>Filter Status Akun</label>
                    <select name="filter_status">
                        <option value="Semua" <?php echo ($filter_status === 'Semua') ? 'selected' : ''; ?>>-- Tampilkan Semua --</option>
                        <option value="Aktif" <?php echo ($filter_status === 'Aktif') ? 'selected' : ''; ?>>🟢 Hanya Akun Aktif</option>
                        <option value="Tidak Aktif" <?php echo ($filter_status === 'Tidak Aktif') ? 'selected' : ''; ?>>⚪ Hanya Tidak Aktif</option>
                    </select>
                </div>
                <button type="submit" class="btn-filter">Terapkan Filter</button>
                <?php if(!empty($search_query) || $filter_status !== 'Semua'): ?>
                    <a href="rekammedis.php" class="btn-reset">Reset Pencarian</a>
                <?php endif; ?>
            </form>

            <div class="session-list">
                <?php
                if (mysqli_num_rows($query_pasien) > 0) {
                    while ($pasien = mysqli_fetch_assoc($query_pasien)) {
                        $is_aktif = ($pasien['status_pasien'] === 'Aktif');
                        $card_class = $is_aktif ? 'list-item' : 'list-item completed';
                        
                        $foto_pasien = !empty($pasien['foto_profil']) ? 'uploads/profil/' . $pasien['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($pasien['nama']) . '&background=e0f2fe&color=0369a1';
                        $img_style = $is_aktif ? '' : 'filter: grayscale(100%); opacity: 0.7;';
                ?>
                <div class="<?php echo $card_class; ?>">
                    
                    <div class="list-item-left">
                        <img src="<?php echo htmlspecialchars($foto_pasien); ?>" alt="Avatar" class="patient-avatar" style="<?php echo $img_style; ?>" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($pasien['nama']); ?>&background=e0f2fe&color=0369a1';">
                        <div class="date-time">
                            <strong><?php echo htmlspecialchars($pasien['nama']); ?></strong>
                            <span>ID: P-<?php echo $pasien['id_pasien']; ?></span>
                        </div>
                    </div>

                    <div class="list-item-center">
                        <p><strong>Fokus Terapi:</strong> <?php echo htmlspecialchars($pasien['fokus_terapi']); ?></p>
                        <p><strong>Keluhan Utama:</strong> <span style="font-style: italic;"><?php echo htmlspecialchars($pasien['keluhan_utama'] ? mb_strimwidth($pasien['keluhan_utama'], 0, 80, "...") : 'Tidak ada catatan keluhan.'); ?></span></p>
                    </div>
                    
                    <div class="list-item-right">
                        <span class="status-badge <?php echo $is_aktif ? 'success' : 'neutral'; ?>" style="align-self: flex-end;">
                            <?php echo $pasien['status_pasien']; ?>
                        </span>
                        
                        <div class="action-buttons">
                            <a href="detailpasien_konsultan.php?id=<?php echo $pasien['id_pasien']; ?>" class="btn-primary-small">Lihat Data Pasien</a>
                            
                            <?php if ($is_aktif): ?>
                                <a href="rekammedis.php?action=nonaktifkan&id=<?php echo $pasien['id_pasien']; ?>" class="btn-outline-small" onclick="return confirm('Ubah status pasien menjadi Tidak Aktif?')">Ubah ke Tidak Aktif</a>
                            <?php else: ?>
                                <a href="rekammedis.php?action=aktifkan&id=<?php echo $pasien['id_pasien']; ?>" class="btn-outline-small btn-outline-green" onclick="return confirm('Aktifkan kembali pasien ini?')">Aktifkan Kembali</a>
                            <?php endif; ?>
                        </div>
                    </div>

                </div>
                <?php
                    }
                } else {
                    echo "<p style='color: #64748b; text-align: center; padding: 40px; background:white; border-radius:12px; border:1px dashed #cbd5e1;'>Data pasien tidak ditemukan atau Anda belum memiliki riwayat pasien.</p>";
                }
                ?>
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