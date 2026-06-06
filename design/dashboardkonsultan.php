<?php
session_start();
// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND (QUERY DB) DIHAPUS 
// UNTUK KEBUTUHAN PREVIEW DESAIN (MOCKUP)
// =========================================================================

$hari_ini = date('Y-m-d');

// --- DATA DUMMY IDENTITAS ---
$nama_konsultan = "Charles Ganteng";
$foto_profil = "charles.png"; // Berada di folder yang sama (design/)

// --- DATA DUMMY STATISTIK ---
$sesi_hari_ini = 4;
$total_pasien = 45;
$menunggu_konfirmasi = 2;
$pendapatan_bersih = 2500000;

$rata_rata_rating = "4.8";
$total_ulasan = 34;

// --- DATA DUMMY JADWAL MENDATANG ---
$dummy_jadwal = [
    [
        'nama_pasien' => 'Kimi',
        'tanggal_waktu' => date('Y-m-d', strtotime('+1 days')) . ' 10:00:00',
        'tipe_sesi' => 'Online',
        'status_sesi' => 'Approved'
    ],
    [
        'nama_pasien' => 'Andi Setiawan',
        'tanggal_waktu' => date('Y-m-d', strtotime('+2 days')) . ' 14:00:00',
        'tipe_sesi' => 'Onsite',
        'status_sesi' => 'Pending'
    ],
    [
        'nama_pasien' => 'Siti Nurbaya',
        'tanggal_waktu' => date('Y-m-d', strtotime('+3 days')) . ' 09:30:00',
        'tipe_sesi' => 'Online',
        'status_sesi' => 'Approved'
    ]
];

// --- DATA DUMMY TUGAS LAPORAN ---
$dummy_laporan_pending = [
    [
        'id_sesi' => '988',
        'nama_pasien' => 'Budi Santoso',
        'tanggal_waktu' => date('Y-m-d', strtotime('-1 days')) . ' 09:00:00'
    ],
    [
        'id_sesi' => '982',
        'nama_pasien' => 'Agus Pratama',
        'tanggal_waktu' => date('Y-m-d', strtotime('-3 days')) . ' 15:00:00'
    ]
];

// --- DATA DUMMY MOOD ALERT ---
$dummy_mood_alert = [
    [
        'nama_pasien' => 'Siti Aminah',
        'tanggal' => date('Y-m-d', strtotime('-2 days')),
        'emosi' => 'Sangat Sedih',
        'deskripsi' => 'Merasa cemas luar biasa menghadapi ujian akhir dan merasa tidak berguna.'
    ],
    [
        'nama_pasien' => 'Kimi',
        'tanggal' => date('Y-m-d', strtotime('-4 days')),
        'emosi' => 'Sedih',
        'deskripsi' => 'Kepikiran masalah keluarga di rumah.'
    ]
];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Konsultan - BAC MentalHealth (Demo)</title>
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
        }

        .dashboard-layout {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 0.85rem;
            color: #bae6fd;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            flex: 1;
        }

        .sidebar-menu li a {
            display: block;
            padding: 15px 25px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .sidebar-menu li:hover a,
        .sidebar-menu li.active a {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 4px solid #bae6fd;
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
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

        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            object-fit: cover;
            border: 2px solid #0ea5e9;
            transition: transform 0.2s;
            background: white;
        }

        .avatar:hover {
            transform: scale(1.05);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f1f5f9;
            position: relative;
            overflow: hidden;
        }

        .stat-card h3 {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .stat-card .value {
            font-size: 1.6rem;
            color: #0f766e;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 20px;
            background: #dcfce7;
            color: #166534;
        }

        .badge.neutral {
            background: #f1f5f9;
            color: #475569;
        }

        .badge.danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f1f5f9;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 10px;
        }

        .card-header h2 {
            font-size: 1.15rem;
            color: #1e293b;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
        }

        .data-table th {
            color: #64748b;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .data-table td {
            color: #334155;
            font-size: 0.95rem;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #b45309;
        }

        .status-badge.approved {
            background: #dcfce7;
            color: #15803d;
        }

        .btn-primary-small {
            background: #0d9488;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: 0.2s;
            text-decoration: none;
        }

        .btn-primary-small:hover {
            background: #0f766e;
        }

        .btn-outline-small {
            background: transparent;
            border: 1px solid #0d9488;
            color: #0d9488;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: 0.2s;
            text-decoration: none;
        }

        .btn-outline-small:hover {
            background: #f0fdfa;
        }

        /* LIST STYLES FOR ALERTS & REPORTS */
        .alert-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .alert-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px;
            background: #f8fafc;
            border-radius: 8px;
            border-left: 4px solid #ef4444;
        }

        .alert-item.warning {
            border-left-color: #f59e0b;
        }

        .alert-info h4 {
            font-size: 0.95rem;
            color: #1e293b;
            margin-bottom: 3px;
        }

        .alert-info p {
            font-size: 0.8rem;
            color: #64748b;
            line-height: 1.4;
        }

        /* =======================================================
           RESPONSIVE MOBILE CSS
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }
        
        /* Pelindung tabel agar bisa digeser di layar kecil */
        .table-responsive { width: 100%; overflow-x: auto; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            .topbar { flex-direction: column; align-items: flex-start; gap: 15px; position: relative; margin-bottom: 20px;}
            .topbar > div:first-child { display: flex; align-items: center; width: 100%; } 
            
            .user-profile { position: absolute; right: 0; top: 0; }
            
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .content-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 576px) {
            .stats-grid { grid-template-columns: 1fr; }
        }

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
            .user-profile, .topbar > a { 
                position: static !important; 
                flex-shrink: 0 !important; 
                margin-top: 2px !important;
            }
            .avatar, .avatar-admin { 
                width: 42px !important; 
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
                <h2>🌱 SAS Health</h2>
                <p>Portal Konsultan</p>
            </div>
            <ul class="sidebar-menu">
                <li class="active"><a href="dashboardkonsultan.php">📊 Dashboard Utama</a></li>
                <li><a href="manajemen_jadwal.php">📅 Manajemen Jadwal</a></li>
                <li><a href="daftarsesi.php">🤝 Daftar Sesi</a></li>
                <li><a href="rekammedis.php">📂 Rekam Medis Pasien</a></li>
                <li><a href="pesankonsultan.php">💬 Pesan & Chat</a></li>
                <li><a href="ratingkonsultan.php">⭐ Rating & Ulasan</a></li>
                <li><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
            </ul>
            <div class="sidebar-footer">
                <!-- Tautan menuju luar folder design/ -->
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            
            <!-- BANNER PERINGATAN MODE DEMO -->
            <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
                ⚠️ Mode Demo (UI/UX Review): Data statistik, laporan, dan riwayat sesi di bawah ini merupakan data dummy statis.
            </div>

            <header class="topbar">
                <div>
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Selamat datang, <?php echo htmlspecialchars($nama_konsultan); ?></h1>
                        <p class="text-muted">Ringkasan aktivitas klinis dan jadwal Anda hari ini.</p>
                    </div>
                </div>
                <div class="user-profile" style="display: flex; gap: 15px; align-items: center;">
                    <div style="text-align: right;">
                        <span style="display: block; font-size: 0.85rem; color: #64748b; font-weight: bold;">Kinerja Anda</span>
                        <span style="color: #f59e0b; font-weight: 700;">★ <?php echo $rata_rata_rating; ?> <small style="color: #94a3b8;">(<?php echo $total_ulasan; ?> Ulasan)</small></span>
                    </div>
                    <a href="profilkonsultan.php" title="Lihat Profil">
                        <img src="<?php echo htmlspecialchars($foto_profil); ?>" alt="Profil Konsultan" class="avatar" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($nama_konsultan); ?>&background=0D8ABC&color=fff';">
                    </a>
                </div>
            </header>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Pasien Anda</h3>
                    <div class="value"><?php echo $total_pasien; ?> <span class="badge neutral">Orang</span></div>
                </div>
                <div class="stat-card">
                    <h3>Sesi Hari Ini</h3>
                    <div class="value"><?php echo $sesi_hari_ini; ?> <span class="badge">Sesi Aktif</span></div>
                </div>
                <div class="stat-card">
                    <h3>Menunggu Konfirmasi</h3>
                    <div class="value"><?php echo $menunggu_konfirmasi; ?>
                        <?php if ($menunggu_konfirmasi > 0): ?>
                            <span class="badge danger">Perlu Tindakan</span>
                        <?php else: ?>
                            <span class="badge neutral">Aman</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%); border: none;">
                    <h3 style="color: #bae6fd;">Pendapatan Bersih</h3>
                    <div class="value" style="color: white; font-size: 1.4rem;">Rp <?php echo number_format($pendapatan_bersih, 0, ',', '.'); ?></div>
                </div>
            </div>

            <div class="content-grid">
                <div class="card">
                    <div class="card-header">
                        <h2>Jadwal Terdekat</h2>
                        <a href="daftarsesi.php" class="btn-outline-small">Kelola Sesi</a>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Pasien</th>
                                    <th>Tanggal & Waktu</th>
                                    <th>Media</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (count($dummy_jadwal) > 0) {
                                    foreach ($dummy_jadwal as $row) {
                                        $waktu = date('d M Y, H:i', strtotime($row['tanggal_waktu']));
                                        $badge_class = strtolower($row['status_sesi']);
                                ?>
                                        <tr>
                                            <td style="font-weight: 500; color: #0f766e;"><?php echo htmlspecialchars($row['nama_pasien']); ?></td>
                                            <td style="white-space: nowrap;"><?php echo $waktu; ?> WIB</td>
                                            <td><?php echo htmlspecialchars($row['tipe_sesi']); ?></td>
                                            <td><span class="status-badge <?php echo $badge_class; ?>"><?php echo $row['status_sesi']; ?></span></td>
                                            <td>
                                                <a href="daftarsesi.php" class="btn-primary-small">Detail</a>
                                            </td>
                                        </tr>
                                <?php
                                    }
                                } else {
                                    echo "<tr><td colspan='5' style='text-align: center; color: #94a3b8; padding: 20px;'>Belum ada jadwal sesi mendatang.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>Tugas Laporan</h2>
                    </div>
                    <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 15px;">Sesi yang sudah selesai namun belum Anda unggah laporan klinisnya.</p>
                    <ul class="alert-list">
                        <?php
                        if (count($dummy_laporan_pending) > 0) {
                            foreach ($dummy_laporan_pending as $lp) {
                                $tgl_laporan = date('d M Y', strtotime($lp['tanggal_waktu']));
                        ?>
                                <li class="alert-item warning">
                                    <div style="font-size: 1.2rem;">📝</div>
                                    <div class="alert-info">
                                        <h4><?php echo htmlspecialchars($lp['nama_pasien']); ?></h4>
                                        <p>Sesi tgl: <?php echo $tgl_laporan; ?> (#<?php echo $lp['id_sesi']; ?>)</p>
                                        <a href="daftarsesi.php?tab=completed" style="font-size: 0.8rem; color: #d97706; font-weight: bold; text-decoration: none; margin-top: 5px; display: inline-block;">+ Tambah Laporan</a>
                                    </div>
                                </li>
                        <?php
                            }
                        } else {
                            echo "<div style='text-align: center; padding: 20px;'><span style='font-size: 2rem;'>🎉</span><p style='color: #94a3b8; font-size: 0.85rem; margin-top: 10px;'>Semua laporan sudah diselesaikan!</p></div>";
                        }
                        ?>
                    </ul>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="border-bottom: none; margin-bottom: 10px;">
                    <h2>Perhatian Khusus Pasien (7 Hari Terakhir)</h2>
                </div>
                <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 20px;">Pasien di bawah naungan Anda yang menunjukkan indikator "Sedih" atau "Sangat Sedih" pada Jurnal Mood Tracker mereka baru-akhir ini.</p>

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 15px;">
                    <?php
                    if (count($dummy_mood_alert) > 0) {
                        foreach ($dummy_mood_alert as $alert) {
                            $is_sangat = ($alert['emosi'] == 'Sangat Sedih') ? true : false;
                            $border_color = $is_sangat ? 'border-left: 4px solid #ef4444;' : 'border-left: 4px solid #f59e0b;';
                            $emoji = $is_sangat ? '😭' : '😥';
                    ?>
                            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; <?php echo $border_color; ?>">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                    <h4 style="font-size: 0.95rem; color: #1e293b;"><?php echo htmlspecialchars($alert['nama_pasien']); ?></h4>
                                    <span style="font-size: 0.75rem; color: #64748b;"><?php echo date('d M Y', strtotime($alert['tanggal'])); ?></span>
                                </div>
                                <p style="font-size: 0.85rem; font-weight: 600; color: <?php echo $is_sangat ? '#ef4444' : '#d97706'; ?>; margin-bottom: 5px;"><?php echo $emoji . ' ' . $alert['emosi']; ?></p>
                                <p style="font-size: 0.85rem; color: #475569; font-style: italic;">"<?php echo !empty($alert['deskripsi']) ? htmlspecialchars($alert['deskripsi']) : 'Tidak ada deksripsi jurnal.'; ?>"</p>
                            </div>
                    <?php
                        }
                    } else {
                        echo "<p style='color: #10b981; font-size: 0.9rem; font-weight: 500;'>✅ Semua pasien Anda terpantau memiliki indikator mood yang stabil minggu ini.</p>";
                    }
                    ?>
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