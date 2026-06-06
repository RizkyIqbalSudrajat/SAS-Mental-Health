<?php
session_start();
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// ======================================================
// MODE DEMO / DESIGN ONLY
// Semua query database & validasi dihapus
// ======================================================

// DATA DUMMY ADMIN
$nama_admin = "Mas Verstappen";
$foto_profil = "max.jpg";

// DATA DUMMY STATISTIK
$tot_pasien = 128;
$tot_konsultan = 16;
$tot_sesi = 543;
$tot_pendapatan_kotor = 18500000;
$tot_pendapatan_platform = 1850000;

// DATA DUMMY VALIDASI KONSULTAN
$dummy_konsultan = [
    [
        'nama' => 'Charles Ganteng',
        'id_konsultan' => 101,
        'dokumen_lisensi' => '#'
    ],
    [
        'nama' => 'Dr. Fernando',
        'id_konsultan' => 102,
        'dokumen_lisensi' => '#'
    ]
];

// DATA DUMMY SESI
$dummy_sesi = [
    [
        'id_sesi' => 301,
        'tanggal_waktu' => '2026-06-01 13:00:00',
        'status_sesi' => 'Approved',
        'tipe_sesi' => 'Online',
        'nama_pasien' => 'Mas Kimi',
        'nama_konsultan' => 'Charles Ganteng'
    ],
    [
        'id_sesi' => 302,
        'tanggal_waktu' => '2026-06-02 15:30:00',
        'status_sesi' => 'Pending',
        'tipe_sesi' => 'Offline',
        'nama_pasien' => 'Andi Wijaya',
        'nama_konsultan' => 'Charles Ganteng'
    ]
];

// DATA DUMMY TRANSAKSI
$dummy_transaksi = [
    [
        'id_transaksi' => 1,
        'nominal' => 350000,
        'status_pembayaran' => 'Success',
        'metode_pembayaran' => 'QRIS',
        'tanggal_bayar' => '2026-06-01 10:00:00',
        'nama_pasien' => 'Mas Kimi'
    ],
    [
        'id_transaksi' => 2,
        'nominal' => 250000,
        'status_pembayaran' => 'Refund',
        'metode_pembayaran' => 'Bank Transfer',
        'tanggal_bayar' => '2026-06-02 15:30:00',
        'nama_pasien' => 'Budi Santoso'
    ]
];

// DATA DUMMY CHAT
$dummy_chat = [
    [
        'isi_pesan' => 'Halo dok, saya ingin konsultasi mengenai anxiety.',
        'waktu_kirim' => '2026-06-01 12:00:00',
        'pengirim' => 'Mas Kimi',
        'penerima' => 'Charles Ganteng'
    ],
    [
        'isi_pesan' => 'Baik, mari kita jadwalkan sesi konsultasi.',
        'waktu_kirim' => '2026-06-01 12:10:00',
        'pengirim' => 'Charles Ganteng',
        'penerima' => 'Mas Kimi'
    ]
];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - BAC MentalHealth</title>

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

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            z-index: 1000;
            transition: left 0.3s ease;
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

        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #0ea5e9;
            transition: 0.2s;
            background: white;
        }

        .avatar:hover {
            transform: scale(1.05);
            border-color: #38bdf8;
        }

        /* WARNING */
        .warning-banner {
            background-color: #fef3c7;
            color: #b45309;
            padding: 10px;
            text-align: center;
            font-size: 0.9rem;
            font-weight: 600;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fde68a;
        }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            border: 1px solid #f8fafc;
        }

        .stat-card h3 {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .stat-card .value {
            font-size: 1.6rem;
            color: #0f172a;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stat-card.highlight {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: white;
            border: none;
        }

        .stat-card.highlight h3 {
            color: #bae6fd;
        }

        .stat-card.highlight .value {
            color: white;
        }

        .badge {
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 20px;
            background: #e0f2fe;
            color: #0369a1;
        }

        .badge.green {
            background: #dcfce7;
            color: #166534;
        }

        /* CONTENT GRID */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 15px;
        }

        .card-header h2 {
            font-size: 1.2rem;
            color: #1e293b;
        }

        .card-header a {
            font-size: 0.85rem;
            color: #0ea5e9;
            text-decoration: none;
            font-weight: 600;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th,
        .data-table td {
            padding: 15px 10px;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
        }

        .data-table th {
            color: #64748b;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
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
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #b45309;
        }

        .status-badge.approved {
            background: #dcfce7;
            color: #15803d;
        }

        .status-badge.success {
            background: #dcfce7;
            color: #15803d;
        }

        .status-badge.refund {
            background: #fef3c7;
            color: #b45309;
        }

        .btn-outline-small {
            background: transparent;
            border: 1px solid #cbd5e1;
            color: #475569;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .list-group {
            list-style: none;
        }

        .list-group li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .list-group li:last-child {
            border-bottom: none;
        }

        .list-info h4 {
            font-size: 0.95rem;
            color: #1e293b;
            margin-bottom: 4px;
        }

        .list-info p {
            font-size: 0.8rem;
            color: #64748b;
        }

        /* RESPONSIVE */
        .menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.8rem;
            color: #1e293b;
            cursor: pointer;
            padding-right: 15px;
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15,23,42,0.5);
            z-index: 999;
            display: none;
            opacity: 0;
            transition: 0.3s;
            backdrop-filter: blur(2px);
        }

        .sidebar-overlay.show {
            display: block;
            opacity: 1;
        }

        @media (max-width: 992px) {

            .sidebar {
                left: -280px;
                transition: 0.3s ease;
            }

            .sidebar.open {
                left: 0;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
                width: 100%;
            }

            .menu-btn {
                display: block;
                margin-top: 0px !important;
                padding-right: 5px !important;
                font-size: 1.8rem !important;
            }

            .topbar {
                display: flex !important;
                flex-direction: row !important;
                align-items: flex-start !important;
                justify-content: space-between !important;
                gap: 10px !important;
                margin-bottom: 20px !important;
            }

            .topbar-left {
                display: flex !important;
                align-items: flex-start !important;
                flex: 1 !important;
                gap: 12px !important;
            }

            .topbar h1 {
                font-size: 1.25rem !important;
                line-height: 1.3 !important;
                margin-bottom: 4px !important;
            }

            .topbar .text-muted {
                font-size: 0.8rem !important;
                line-height: 1.4 !important;
            }

            .avatar {
                width: 42px !important;
                height: 42px !important;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .stat-card.highlight {
                grid-column: span 2;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card.highlight {
                grid-column: span 1;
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
            <li class="active"><a href="dashboardadmin.php">📊 Dashboard Utama</a></li>
            <li><a href="pemesanansesi_admin.php">📅 Daftar Pemesanan Sesi</a></li>
            <li><a href="daftarpasien_admin.php">🧑‍🤝‍🧑 Daftar Pasien</a></li>
            <li><a href="daftarkonsultan.php">👨‍⚕️ Daftar Konsultan</a></li>
            <li><a href="pesanadmin.php">💬 Pesan & Chat</a></li>
            <li><a href="transaksiadmin.php">💰 Pendapatan & Transaksi</a></li>
        </ul>

        <div class="sidebar-footer">
            <a href="../login.php" class="logout-btn">🚪 Keluar</a>
        </div>

    </aside>

    <main class="main-content">

        <!-- WARNING BANNER -->
        <div class="warning-banner">
            ⚠️ Mode Demo (UI/UX Review): Semua data dashboard admin menggunakan data dummy statis.
        </div>

        <header class="topbar">

            <div class="topbar-left">

                <button class="menu-btn" onclick="toggleSidebar()">☰</button>

                <div>
                    <h1>Selamat datang, Admin <?php echo $nama_admin; ?></h1>

                    <p class="text-muted">
                        Pantau operasional dan aktivitas platform SAS MentalHealth secara real-time.
                    </p>
                </div>

            </div>

            <div class="user-profile">

                <a href="profiladmin.php">
                    <img src="<?php echo $foto_profil; ?>" class="avatar">
                </a>

            </div>

        </header>

        <!-- STATS -->
        <div class="stats-grid">

            <div class="stat-card">
                <h3>Total Pasien</h3>
                <div class="value">
                    <?php echo $tot_pasien; ?>
                    <span class="badge">Orang</span>
                </div>
            </div>

            <div class="stat-card">
                <h3>Total Konsultan</h3>
                <div class="value">
                    <?php echo $tot_konsultan; ?>
                    <span class="badge">Mitra</span>
                </div>
            </div>

            <div class="stat-card">
                <h3>Total Sesi Keseluruhan</h3>
                <div class="value">
                    <?php echo $tot_sesi; ?>
                    <span class="badge green">Sesi</span>
                </div>
            </div>

            <div class="stat-card">
                <h3>Total Trx Berhasil</h3>

                <div class="value" style="font-size:1.3rem;">
                    Rp <?php echo number_format($tot_pendapatan_kotor, 0, ',', '.'); ?>
                </div>
            </div>

            <div class="stat-card highlight">
                <h3>Pendapatan Platform (10%)</h3>

                <div class="value" style="font-size:1.4rem;">
                    Rp <?php echo number_format($tot_pendapatan_platform, 0, ',', '.'); ?>
                </div>
            </div>

        </div>

        <!-- CONTENT ROW 1 -->
        <div class="content-grid">

            <div class="card">

                <div class="card-header">
                    <h2>Riwayat Pemesanan Sesi Terbaru</h2>
                    <a href="#">Lihat Semua Sesi →</a>
                </div>

                <div class="table-responsive">

                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>ID Sesi</th>
                                <th>Pasien</th>
                                <th>Konsultan</th>
                                <th>Tipe</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach($dummy_sesi as $sesi): ?>

                            <tr>

                                <td>
                                    <b>#<?php echo $sesi['id_sesi']; ?></b>
                                </td>

                                <td>
                                    <?php echo $sesi['nama_pasien']; ?>
                                </td>

                                <td>
                                    <?php echo $sesi['nama_konsultan']; ?>
                                </td>

                                <td>
                                    <?php echo $sesi['tipe_sesi']; ?>
                                </td>

                                <td>
                                    <span class="status-badge <?php echo strtolower($sesi['status_sesi']); ?>">
                                        <?php echo $sesi['status_sesi']; ?>
                                    </span>
                                </td>

                            </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <div class="card">

                <div class="card-header">
                    <h2>Validasi Konsultan</h2>
                    <a href="daftarkonsultan.php">Kelola →</a>
                </div>

                <ul class="list-group">

                    <?php foreach($dummy_konsultan as $kons): ?>

                    <li>

                        <div class="list-info">

                            <h4><?php echo $kons['nama']; ?></h4>

                            <p>
                                ID: K-<?php echo $kons['id_konsultan']; ?> • Menunggu
                            </p>

                        </div>

                        <div style="display:flex; gap:5px;">

                            <button class="btn-outline-small">
                                📄 Cek
                            </button>

                        </div>

                    </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        </div>

        <!-- CONTENT ROW 2 -->
        <div class="content-grid">

            <div class="card">

                <div class="card-header">
                    <h2>Transaksi Masuk Terbaru</h2>
                    <a href="#">Lihat Transaksi →</a>
                </div>

                <div class="table-responsive">

                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Pasien</th>
                                <th>Nominal</th>
                                <th>Metode</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach($dummy_transaksi as $trx): ?>

                            <tr>

                                <td style="white-space:nowrap;">
                                    <?php echo date('d M, H:i', strtotime($trx['tanggal_bayar'])); ?>
                                </td>

                                <td>
                                    <?php echo $trx['nama_pasien']; ?>
                                </td>

                                <td>
                                    <b>
                                        Rp <?php echo number_format($trx['nominal'], 0, ',', '.'); ?>
                                    </b>
                                </td>

                                <td>
                                    <?php echo $trx['metode_pembayaran']; ?>
                                </td>

                                <td>

                                    <span class="status-badge <?php echo strtolower($trx['status_pembayaran']); ?>">
                                        <?php echo $trx['status_pembayaran']; ?>
                                    </span>

                                </td>

                            </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </div>

            <div class="card">

                <div class="card-header">
                    <h2>Log Chat Sistem (Overview)</h2>
                </div>

                <ul class="list-group">

                    <?php foreach($dummy_chat as $chat): ?>

                    <li>

                        <div class="list-info" style="width:100%;">

                            <div style="display:flex; justify-content:space-between; margin-bottom:5px;">

                                <h4 style="font-size:0.85rem; color:#0ea5e9;">

                                    <?php echo $chat['pengirim']; ?>
                                    →
                                    <?php echo $chat['penerima']; ?>

                                </h4>

                                <span style="font-size:0.75rem; color:#94a3b8;">

                                    <?php echo date('H:i', strtotime($chat['waktu_kirim'])); ?>

                                </span>

                            </div>

                            <p style="font-size:0.85rem; color:#475569; background:#f8fafc; padding:8px; border-radius:6px; border:1px solid #e2e8f0;">

                                "<?php echo $chat['isi_pesan']; ?>"

                            </p>

                        </div>

                    </li>

                    <?php endforeach; ?>

                </ul>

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