<?php
session_start();
// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND (QUERY DB) DIHAPUS 
// UNTUK KEBUTUHAN PREVIEW DESAIN (MOCKUP)
// =========================================================================

// --- DATA DUMMY PASIEN ---
$pasien = [
    'id_pasien' => '55',
    'nama' => 'Mas Kimi',
    'email' => 'maskimi@example.com',
    'foto_profil' => 'kimi.jpg', // Berada di folder design/
    'status_pasien' => 'Aktif',
    'fokus_terapi' => 'Manajemen Kecemasan & Insomnia',
    'keluhan_utama' => 'Saya sering merasa cemas saat berada di keramaian dan mengalami kesulitan tidur (insomnia) selama beberapa minggu terakhir.'
];

$foto_pasien = !empty($pasien['foto_profil']) ? $pasien['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($pasien['nama']) . '&background=e0f2fe&color=0369a1';

// --- DATA DUMMY KUESIONER ---
$hasil_kuis = [
    'Kecemasan' => ['skor' => 24, 'kategori' => 'Berat', 'pct' => 80, 'color' => '#ef4444', 'bg' => '#ef4444'],
    'Stres'     => ['skor' => 15, 'kategori' => 'Sedang', 'pct' => 50, 'color' => '#f97316', 'bg' => '#f97316'],
    'Depresi'   => ['skor' => 8,  'kategori' => 'Ringan', 'pct' => 26.6, 'color' => '#f59e0b', 'bg' => '#f59e0b']
];

// --- DATA DUMMY MOOD TRACKER ---
$counts = ['Sangat Sedih' => 2, 'Sedih' => 4, 'Biasa Saja' => 10, 'Senang' => 7, 'Sangat Senang' => 3];

$dummy_hist_mood = [
    ['tanggal' => date('Y-m-d'), 'emosi' => 'Senang', 'deskripsi' => 'Hari ini cukup produktif dan bisa tidur nyenyak semalam.'],
    ['tanggal' => date('Y-m-d', strtotime('-2 days')), 'emosi' => 'Sedih', 'deskripsi' => 'Merasa panik lagi saat harus presentasi di depan kelas.'],
    ['tanggal' => date('Y-m-d', strtotime('-4 days')), 'emosi' => 'Biasa Saja', 'deskripsi' => 'Kegiatan berjalan normal seperti biasa.']
];

// --- DATA DUMMY RIWAYAT SESI ---
$dummy_riwayat_sesi = [
    [
        'id_sesi' => '1024',
        'status_sesi' => 'Completed',
        'nama_konsultan' => 'Dr. Budi Santoso, M.Psi',
        'tanggal_waktu' => date('Y-m-d H:i:s', strtotime('-7 days +10 hours')),
        'tipe_sesi' => 'Online',
        'catatan_konsultan' => 'Sesi pertama berjalan lancar. Pasien mulai mengidentifikasi penyebab cemasnya.',
        'file_laporan' => 'laporan_1024.pdf'
    ],
    [
        'id_sesi' => '1040',
        'status_sesi' => 'Approved',
        'nama_konsultan' => 'Charles Ganteng',
        'tanggal_waktu' => date('Y-m-d H:i:s', strtotime('+2 days +14 hours')),
        'tipe_sesi' => 'Onsite',
        'catatan_konsultan' => 'Persiapkan terapi grounding.',
        'file_laporan' => ''
    ]
];

// --- DATA DUMMY TRANSAKSI ---
$dummy_transaksi = [
    [
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-8 days +15 hours')),
        'id_sesi' => '1024',
        'tanggal_sesi' => date('Y-m-d', strtotime('-7 days')),
        'nama_konsultan' => 'Dr. Budi Santoso, M.Psi',
        'nominal' => 150000,
        'status_pembayaran' => 'Success'
    ],
    [
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-1 days +9 hours')),
        'id_sesi' => '1040',
        'tanggal_sesi' => date('Y-m-d', strtotime('+2 days')),
        'nama_konsultan' => 'Charles Ganteng',
        'nominal' => 150000,
        'status_pembayaran' => 'Success'
    ]
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pasien (Admin) - BAC MentalHealth (Demo)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f1f5f9;
            padding: 0;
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
            margin-bottom: 30px;
        }

        .topbar h1 {
            color: #1e293b;
            font-size: 1.8rem;
        }

        .text-muted {
            color: #64748b;
            margin-top: 5px;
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

        /* Grid Layout Utama */
        .content-grid {
            display: grid;
            grid-template-columns: 1.2fr 1.3fr;
            gap: 25px;
        }

        /* Profile Box */
        .profile-box {
            display: flex;
            gap: 20px;
            align-items: center;
            margin-bottom: 15px;
        }

        .avatar {
            width: 70px;
            height: 70px;
            background: #e0f2fe;
            color: #0369a1;
            font-weight: bold;
            font-size: 1.8rem;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #cbd5e1;
        }

        .profile-info h2 {
            color: #1e293b;
            font-size: 1.4rem;
            margin-bottom: 5px;
        }

        .profile-info p {
            color: #64748b;
            font-size: 0.9rem;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            background: #dcfce7;
            color: #15803d;
            margin-top: 5px;
        }

        /* Indikator Bar Kuesioner */
        .indicator-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .bar-wrap {
            height: 8px;
            width: 120px;
            background: #cbd5e1;
            border-radius: 10px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            transition: width 0.5s ease;
        }

        /* Mood Summary */
        .mood-summary-container {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
            text-align: center;
        }

        .mood-summary-item {
            background: #f8fafc;
            padding: 10px 5px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        .mood-summary-item .emoji {
            font-size: 1.5rem;
            display: block;
            margin-bottom: 3px;
        }

        .mood-summary-item .label {
            font-size: 0.7rem;
            color: #64748b;
            display: block;
        }

        .mood-summary-item .count {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
        }

        /* Tabel History Umum */
        .table-history {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .table-history th,
        .table-history td {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        .table-history th {
            color: #475569;
            font-weight: 600;
            background: #f8fafc;
        }

        /* Timeline Riwayat Sesi */
        .timeline {
            position: relative;
            padding-left: 20px;
            margin-top: 10px;
            border-left: 2px solid #cbd5e1;
            margin-left: 10px;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 25px;
            transition: 0.3s;
        }

        .timeline-dot {
            position: absolute;
            left: -27px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #0ea5e9;
            border: 2px solid white;
            box-shadow: 0 0 0 2px #0ea5e9;
        }

        .timeline-content {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 15px;
            border-radius: 8px;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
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
            display: inline-block;
            text-decoration: none;
        }

        .btn-outline-small:hover {
            background: #f1f5f9;
            color: #1e293b;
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
        }

        .btn-primary-small:hover {
            background: #0284c7;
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
            max-width: 550px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
            animation: slideDown 0.3s ease-out forwards;
            display: flex;
            flex-direction: column;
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
        }

        .modal-footer {
            padding: 15px 25px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
            border-bottom-left-radius: 15px;
            border-bottom-right-radius: 15px;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            outline: none;
            font-size: 0.9rem;
            font-family: inherit;
        }

        /* =======================================================
           RESPONSIVE MOBILE CSS
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }
        
        /* Container khusus agar tabel bisa di-scroll secara horizontal di HP */
        .table-responsive { width: 100%; overflow-x: auto; }

        @media (max-width: 992px) {
            topbar { 
                display: flex !important;
                flex-direction: column !important; /* Menurunkan tombol kembali ke bawah */
                align-items: flex-start !important; 
                gap: 15px !important;
                margin-bottom: 20px !important;
            }
            .topbar > div:first-child { 
                display: flex !important; 
                align-items: flex-start !important; 
                flex: 1 !important; 
                gap: 12px !important;
                width: 100% !important;
            }
            .topbar h1 { 
                font-size: 1.3rem !important; /* Mengecilkan ukuran font judul di HP */
                line-height: 1.3 !important;
                margin-bottom: 4px !important;
                margin-top: 2px !important;
            }
            .topbar .text-muted {
                font-size: 0.85rem !important; /* Mengecilkan teks deskripsi */
                line-height: 1.4 !important;
            }
            .menu-btn {
                display: block !important;
                margin-top: 0px !important;
                padding-right: 5px !important;
                font-size: 1.8rem !important;
            }
            .btn-back { 
                width: 100% !important; /* Tombol kembali memenuhi lebar layar di HP */
                justify-content: center !important;
                margin-top: 5px !important;
            }
            .sidebar { left: -280px; transition: 0.3s ease; z-index: 1000; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            .topbar { flex-direction: column; align-items: flex-start; gap: 15px; margin-bottom: 20px; position: relative;}
            .topbar-left { display: flex; align-items: center; width: 100%; }
            .btn-back { margin-top: 5px; }
            
            .content-grid { grid-template-columns: 1fr; }
            
            /* Penyesuaian ukuran Grid Mood di layar kecil */
            .mood-summary-container { grid-template-columns: repeat(3, 1fr); }
            
            /* Penyesuaian Modal */
            .modal-content { width: 95%; max-height: 85vh; overflow-y: auto;}
        }

        @media (max-width: 480px) {
            .mood-summary-container { grid-template-columns: repeat(2, 1fr); }
            .profile-box { flex-direction: column; text-align: center; }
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
                <li class="active"><a href="daftarpasien_admin.php">🧑‍🤝‍🧑 Daftar Pasien</a></li>
                <li><a href="daftarkonsultan_admin.php">👨‍⚕️ Daftar Konsultan</a></li>
                <li><a href="pesanadmin.php">💬 Pesan & Chat</a></li>
                <li><a href="transaksiadmin.php">💰 Pendapatan & Transaksi</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <!-- BANNER PERINGATAN MODE DEMO -->
            <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
                ⚠️ Mode Demo (UI/UX Review): Data rekam medis dan transaksi pasien ini bersifat statis (simulasi).
            </div>

            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Detail Rekam Medis</h1>
                        <p class="text-muted">Analisis hasil kuesioner, mood tracker, histori sesi, dan transaksi pasien.</p>
                    </div>
                </div>
                <a href="daftarpasien_admin.php" class="btn-back">⬅ Kembali ke Daftar Pasien</a>
            </header>

            <div class="card">
                <div class="profile-box">
                    <img src="<?php echo htmlspecialchars($foto_pasien); ?>" alt="Avatar" class="avatar" style="<?php echo ($pasien['status_pasien'] == 'Tidak Aktif') ? 'filter: grayscale(100%); opacity: 0.7;' : ''; ?>" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($pasien['nama']); ?>&background=e0f2fe&color=0369a1';">
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($pasien['nama']); ?></h2>
                        <p>ID Pasien: P-<?php echo $pasien['id_pasien']; ?> | Email: <?php echo htmlspecialchars($pasien['email']); ?></p>
                        <span class="status-badge" style="<?php echo ($pasien['status_pasien'] == 'Tidak Aktif') ? 'background:#f1f5f9; color:#475569;' : ''; ?>"><?php echo $pasien['status_pasien']; ?></span>
                    </div>
                </div>
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; display:flex; flex-direction:column; gap:8px;">
                    <p style="font-size: 0.95rem; color: #334155; display: flex; align-items: center; gap: 10px;">
                        <strong>Fokus Terapi:</strong>
                        <span><?php echo htmlspecialchars($pasien['fokus_terapi'] ? $pasien['fokus_terapi'] : '-'); ?></span>
                        <button onclick="bukaModalFokus()" style="background:none; border:none; cursor:pointer; font-size:1rem;" title="Edit Fokus Terapi">✏️</button>
                    </p>
                    <p style="font-size: 0.95rem; color: #334155;"><strong>Keluhan Utama:</strong> <span style="font-style:italic; color:#64748b;"><?php echo htmlspecialchars($pasien['keluhan_utama'] ? $pasien['keluhan_utama'] : 'Belum diisi oleh pasien.'); ?></span></p>
                </div>
            </div>

            <div class="content-grid">
                <div>
                    <div class="card">
                        <div class="card-header">📊 Hasil Pre-Assessment (Kuesioner)</div>
                        <?php foreach ($hasil_kuis as $jenis => $data): ?>
                            <div class="indicator-box">
                                <div>
                                    <strong>Tingkat <?php echo $jenis; ?></strong><br>
                                    <span style="font-size:0.85rem; color:<?php echo $data['color']; ?>; font-weight:600;">
                                        <?php echo $data['kategori']; ?> <?php echo ($data['kategori'] != 'Belum Tes') ? "({$data['skor']}/30)" : ''; ?>
                                    </span>
                                </div>
                                <div class="bar-wrap">
                                    <div class="bar-fill" style="width: <?php echo $data['pct']; ?>%; background:<?php echo $data['bg']; ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="card">
                        <div class="card-header">📈 Akumulasi Jurnal Mood</div>
                        <div class="mood-summary-container">
                            <div class="mood-summary-item" style="border-top: 4px solid #ef4444;"><span class="emoji">😭</span><span class="label">Sangat Sedih</span><span class="count"><?php echo $counts['Sangat Sedih']; ?>x</span></div>
                            <div class="mood-summary-item" style="border-top: 4px solid #f59e0b;"><span class="emoji">😥</span><span class="label">Sedih</span><span class="count"><?php echo $counts['Sedih']; ?>x</span></div>
                            <div class="mood-summary-item" style="border-top: 4px solid #94a3b8;"><span class="emoji">😐</span><span class="label">Biasa Aja</span><span class="count"><?php echo $counts['Biasa Saja']; ?>x</span></div>
                            <div class="mood-summary-item" style="border-top: 4px solid #0ea5e9;"><span class="emoji">🙂</span><span class="label">Senang</span><span class="count"><?php echo $counts['Senang']; ?>x</span></div>
                            <div class="mood-summary-item" style="border-top: 4px solid #10b981;"><span class="emoji">😁</span><span class="label">Sangat Senang</span><span class="count"><?php echo $counts['Sangat Senang']; ?>x</span></div>
                        </div>

                        <div class="table-responsive" style="max-height: 250px; border: 1px solid #e2e8f0; border-radius: 8px; margin-top: 15px; overflow-y: auto;">
                            <table class="table-history">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Emosi</th>
                                        <th>Deskripsi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($dummy_hist_mood) > 0) {
                                        foreach ($dummy_hist_mood as $rm) { ?>
                                            <tr>
                                                <td style="white-space:nowrap;"><?php echo date('d M Y', strtotime($rm['tanggal'])); ?></td>
                                                <td style="font-weight:600;"><?php echo $rm['emosi']; ?></td>
                                                <td style="color:#64748b;"><?php echo !empty($rm['deskripsi']) ? htmlspecialchars($rm['deskripsi']) : '<i>Tidak ada deskripsi</i>'; ?></td>
                                            </tr>
                                    <?php }
                                    } else {
                                        echo "<tr><td colspan='3' style='text-align:center; padding:15px; color:#94a3b8;'>Belum ada catatan mood harian.</td></tr>";
                                    } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="card" style="height: 100%; display: flex; flex-direction: column;">

                        <div class="filter-tabs">
                            <button class="tab-btn active" onclick="switchTab('histori_sesi', this)">Riwayat Sesi</button>
                            <button class="tab-btn" onclick="switchTab('histori_transaksi', this)">Riwayat Transaksi</button>
                        </div>

                        <div id="histori_sesi" class="tab-content active" style="flex: 1;">
                            <div style="margin-bottom: 15px; text-align: right;">
                                <select id="filter_status_sesi" onchange="applyTimelineFilter()" style="padding: 6px; border-radius: 6px; font-size: 0.85rem; border: 1px solid #cbd5e1; outline: none; background: #f8fafc; color: #475569; font-weight: 600;">
                                    <option value="all">Semua Status Sesi</option>
                                    <option value="completed">Selesai</option>
                                    <option value="pending">Menunggu</option>
                                    <option value="approved">Dikonfirmasi</option>
                                    <option value="cancelled">Dibatalkan</option>
                                </select>
                            </div>

                            <div class="timeline" id="timeline_container">
                                <?php
                                if (count($dummy_riwayat_sesi) > 0) {
                                    $urutan = count($dummy_riwayat_sesi);
                                    foreach ($dummy_riwayat_sesi as $rs) {
                                        $badgeClass = 'neutral';
                                        if ($rs['status_sesi'] === 'Completed') $badgeClass = 'success';
                                        elseif ($rs['status_sesi'] === 'Cancelled') $badgeClass = 'danger';
                                        elseif ($rs['status_sesi'] === 'Pending') $badgeClass = 'warning';
                                        elseif ($rs['status_sesi'] === 'Approved') $badgeClass = 'success';

                                        $status_lower = strtolower($rs['status_sesi']);
                                ?>
                                        <div class="timeline-item" data-status="<?php echo $status_lower; ?>">
                                            <div class="timeline-dot"></div>
                                            <div class="timeline-content">
                                                <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                                                    <h4 style="color:#1e293b; margin:0;">Sesi Ke-<?php echo $urutan; ?></h4>
                                                    <span class="badge <?php echo $badgeClass; ?>"><?php echo $rs['status_sesi']; ?></span>
                                                </div>

                                                <p style="font-size: 0.85rem; color: #1e293b; margin-bottom: 3px; font-weight: 600;">
                                                    Konsultan: <?php echo !empty($rs['nama_konsultan']) ? htmlspecialchars($rs['nama_konsultan']) : '<span style="color:#ef4444; font-weight:normal;">Belum Diplot</span>'; ?>
                                                </p>

                                                <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 10px;">
                                                    📅 <?php echo date('d M Y', strtotime($rs['tanggal_waktu'])); ?> | ⏰ <?php echo date('H:i', strtotime($rs['tanggal_waktu'])); ?> WIB | 💻 <?php echo $rs['tipe_sesi']; ?>
                                                </p>

                                                <div style="background: white; border: 1px dashed #cbd5e1; padding: 10px; border-radius: 6px; margin-bottom: 10px;">
                                                    <strong style="font-size:0.85rem; color:#475569;">Catatan Persiapan Konsultan:</strong>
                                                    <p style="font-size:0.85rem; color:#334155; margin-top:4px; font-style:italic;">
                                                        <?php echo !empty($rs['catatan_konsultan']) ? '"' . htmlspecialchars($rs['catatan_konsultan']) . '"' : '<span style="color:#94a3b8;">Belum ada catatan klinis.</span>'; ?>
                                                    </p>
                                                </div>

                                                <?php if (!empty($rs['file_laporan'])): ?>
                                                    <div style="background: #f0fdfa; border: 1px solid #ccfbf1; padding: 12px; border-radius: 8px;">
                                                        <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 5px;">
                                                            <span style="font-size: 1.2rem;">📝</span>
                                                            <strong style="font-size:0.9rem; color:#0d9488;">Berkas Laporan Akhir Sesi</strong>
                                                        </div>
                                                        <a href="#" onclick="event.preventDefault(); alert('Demo: File laporan PDF akan terbuka.');" class="btn-outline-small" style="font-size: 0.8rem; background: white; color: #0ea5e9; border-color: #0ea5e9;">📄 Lihat / Unduh Berkas PDF</a>
                                                    </div>
                                                <?php endif; ?>

                                            </div>
                                        </div>
                                <?php
                                        $urutan--;
                                    }
                                } else {
                                    echo "<p id='empty_timeline' style='color:#94a3b8; text-align:center; padding:20px; border:1px dashed #cbd5e1; border-radius:8px;'>Belum ada riwayat sesi dengan pasien ini.</p>";
                                }
                                ?>
                            </div>

                            <button id="btnLoadMore" onclick="loadMoreTimeline()" class="btn-outline-small" style="width: 100%; margin-top: 10px; display: none;">Lihat Lebih Banyak ▼</button>
                            <p id="empty_filter_msg" style="display:none; color:#94a3b8; text-align:center; padding:20px; border:1px dashed #cbd5e1; border-radius:8px; margin-top:10px;">Tidak ada sesi dengan status tersebut.</p>
                        </div>

                        <div id="histori_transaksi" class="tab-content" style="flex: 1; max-height: 600px; overflow-y: auto;">
                            <div class="table-responsive">
                                <table class="table-history">
                                    <thead>
                                        <tr>
                                            <th>Waktu Transaksi</th>
                                            <th>Detail Sesi</th>
                                            <th>Nominal (Rp)</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        if (count($dummy_transaksi) > 0) {
                                            foreach ($dummy_transaksi as $t) {
                                                $trxBadge = 'warning';
                                                if ($t['status_pembayaran'] === 'Success') $trxBadge = 'success';
                                                elseif ($t['status_pembayaran'] === 'Failed') $trxBadge = 'danger';
                                                elseif ($t['status_pembayaran'] === 'Refund') $trxBadge = 'blue';

                                                $tgl_transaksi = !empty($t['tanggal_bayar']) ? date('d M Y, H:i', strtotime($t['tanggal_bayar'])) : '-';
                                                $tgl_sesi = date('d M Y', strtotime($t['tanggal_sesi']));
                                                $nama_k = !empty($t['nama_konsultan']) ? htmlspecialchars($t['nama_konsultan']) : 'Belum Ditentukan';
                                        ?>
                                                <tr>
                                                    <td style="white-space: nowrap;"><?php echo $tgl_transaksi; ?></td>
                                                    <td>
                                                        <b>#ID-<?php echo $t['id_sesi']; ?></b><br>
                                                        <span style="font-size: 0.75rem; color: #64748b;">Sesi: <?php echo $tgl_sesi; ?></span><br>
                                                        <span style="font-size: 0.75rem; color: #64748b;">Dengan: <?php echo $nama_k; ?></span>
                                                    </td>
                                                    <td style="font-weight: 600; color: #1e293b;"><?php echo number_format($t['nominal'], 0, ',', '.'); ?></td>
                                                    <td><span class="badge <?php echo $trxBadge; ?>"><?php echo $t['status_pembayaran']; ?></span></td>
                                                </tr>
                                        <?php
                                            }
                                        } else {
                                            echo "<tr><td colspan='4' style='text-align:center; padding:20px; color:#94a3b8;'>Belum ada histori transaksi / pembayaran.</td></tr>";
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

    <div id="modalFokus" class="modal-overlay">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2>Ubah Fokus Terapi</h2>
                <button class="close-btn" onclick="tutupModalFokus()">&times;</button>
            </div>
            <form action="" method="POST" onsubmit="event.preventDefault(); alert('Demo: Fokus terapi disimulasikan diperbarui.'); tutupModalFokus();">
                <div class="modal-body">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="font-size: 0.9rem; font-weight:600; color:#475569;">Fokus Pemulihan/Terapi Baru</label>
                        <input type="text" name="fokus_terapi" value="<?php echo htmlspecialchars($pasien['fokus_terapi'] ?? ''); ?>" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-small" onclick="tutupModalFokus()">Batal</button>
                    <button type="submit" name="submit_fokus" class="btn-primary-small">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // --- LOGIKA MENU SIDEBAR MOBILE ---
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // --- LOGIKA TAB NAVIGASI ---
        function switchTab(tabId, element) {
            // Ubah tombol aktif
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            element.classList.add('active');

            // Ubah konten tab aktif
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            document.getElementById(tabId).classList.add('active');
        }

        // --- LOGIKA MODAL FOKUS TERAPI ---
        function bukaModalFokus() {
            document.getElementById('modalFokus').style.display = 'flex';
        }

        function tutupModalFokus() {
            document.getElementById('modalFokus').style.display = 'none';
        }

        // Penutupan Modal Global
        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.style.display = "none";
            }
        }

        // --- LOGIKA FILTER & EXTEND TIMELINE HISTORI SESI ---
        let currentLimit = 3;

        function applyTimelineFilter() {
            let filter = document.getElementById('filter_status_sesi').value;
            let items = document.querySelectorAll('.timeline-item');

            items.forEach(item => {
                let status = item.getAttribute('data-status');
                if (filter === 'all' || status === filter) {
                    item.classList.remove('hidden-by-filter');
                } else {
                    item.classList.add('hidden-by-filter');
                }
            });

            currentLimit = 3;
            renderTimelinePagination();
        }

        function renderTimelinePagination() {
            let visibleItems = document.querySelectorAll('.timeline-item:not(.hidden-by-filter)');
            let btnLoadMore = document.getElementById('btnLoadMore');
            let emptyMsg = document.getElementById('empty_filter_msg');

            if (visibleItems.length === 0 && document.querySelectorAll('.timeline-item').length > 0) {
                emptyMsg.style.display = 'block';
            } else {
                emptyMsg.style.display = 'none';
            }

            visibleItems.forEach((item, index) => {
                if (index < currentLimit) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });

            if (visibleItems.length > currentLimit) {
                btnLoadMore.style.display = 'block';
            } else {
                btnLoadMore.style.display = 'none';
            }
        }

        function loadMoreTimeline() {
            currentLimit += 3;
            renderTimelinePagination();
        }

        document.addEventListener('DOMContentLoaded', () => {
            applyTimelineFilter();
        });
    </script>
</body>

</html>