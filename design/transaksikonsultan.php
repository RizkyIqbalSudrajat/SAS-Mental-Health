<?php
session_start();
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// ======================================================
// MODE DEMO / DESIGN ONLY
// Semua database & validasi dihapus
// ======================================================

// DATA DUMMY KONSULTAN
$nama_konsultan = "Charles Ganteng";
$foto_profil = "charles.png";

// DATA DUMMY SUMMARY
$total_kotor = 8500000;
$total_potongan_admin = 850000;
$total_pendapatan_bersih = 7650000;

// DATA DUMMY TRANSAKSI
$dummy_transaksi = [
    [
        'id_transaksi' => 1,
        'id_sesi' => 201,
        'nama_pasien' => 'Mas Kimi',
        'foto_pasien' => 'kimi.jpg',
        'tanggal_bayar' => '2026-06-01 10:00:00',
        'metode_pembayaran' => 'QRIS',
        'nominal' => 300000,
        'status_pembayaran' => 'Success'
    ],
    [
        'id_transaksi' => 2,
        'id_sesi' => 202,
        'nama_pasien' => 'Budi Santoso',
        'foto_pasien' => 'kimi.jpg',
        'tanggal_bayar' => '2026-06-02 13:30:00',
        'metode_pembayaran' => 'Bank Transfer',
        'nominal' => 450000,
        'status_pembayaran' => 'Refund'
    ],
    [
        'id_transaksi' => 3,
        'id_sesi' => 203,
        'nama_pasien' => 'Andi Wijaya',
        'foto_pasien' => 'kimi.jpg',
        'tanggal_bayar' => '2026-06-03 16:45:00',
        'metode_pembayaran' => 'E-Wallet',
        'nominal' => 500000,
        'status_pembayaran' => 'Success'
    ]
];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendapatan Konsultan - BAC MentalHealth</title>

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

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%);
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
        }

        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            object-fit: cover;
            border: 2px solid #0ea5e9;
            transition: 0.2s;
            background: white;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            margin-bottom: 25px;
            border: 1px solid #f1f5f9;
        }

        /* SUMMARY BOXES */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .summary-box {
            color: white;
            padding: 25px;
            border-radius: 12px;
            position: relative;
            overflow: hidden;
        }

        .summary-box h3 {
            font-size: 0.95rem;
            margin-bottom: 10px;
            color: #cbd5e1;
        }

        .summary-box h2 {
            font-size: 1.8rem;
        }

        .box-blue {
            background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);
        }

        .box-red {
            background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
        }

        .box-green {
            background: linear-gradient(135deg, #10b981 0%, #047857 100%);
        }

        .bg-icon {
            position: absolute;
            right: -10px;
            bottom: -20px;
            font-size: 6rem;
            opacity: 0.2;
        }

        /* FILTER SECTION */
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
            min-width: 200px;
        }

        .form-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
        }

        .form-group input,
        .form-group select {
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            outline: none;
        }

        .btn-filter {
            background: #0d9488;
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
            background: #0f766e;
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

        /* TRANSACTION LIST */
        .transaksi-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .transaksi-item {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
        }

        .transaksi-kiri {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .patient-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            background: #e0f2fe;
        }

        .transaksi-info h4 {
            font-size: 1.1rem;
            color: #1e293b;
            margin-bottom: 4px;
        }

        .transaksi-info p {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 2px;
        }

        .transaksi-kanan {
            text-align: right;
        }

        .nominal-net {
            font-size: 1.3rem;
            font-weight: 700;
            color: #10b981;
            margin-bottom: 5px;
        }

        .nominal-gross {
            font-size: 0.85rem;
            color: #94a3b8;
            text-decoration: line-through;
            margin-bottom: 5px;
        }

        .nominal-refund {
            font-size: 1.3rem;
            font-weight: 700;
            color: #f59e0b;
            margin-bottom: 5px;
            text-decoration: line-through;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-success {
            background: #dcfce7;
            color: #166534;
        }

        .badge-refund {
            background: #fef3c7;
            color: #b45309;
        }

        .badge-failed {
            background: #fee2e2;
            color: #991b1b;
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
            background: rgba(15, 23, 42, 0.5);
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
                z-index: 1000;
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
                position: relative !important;
            }

            .topbar-left,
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

            .summary-grid {
                grid-template-columns: 1fr;
            }

            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }

            .form-group input,
            .form-group select {
                width: 100%;
            }
        }

        @media (max-width: 768px) {

            .transaksi-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .transaksi-kanan {
                text-align: left;
                width: 100%;
                border-top: 1px dashed #e2e8f0;
                padding-top: 15px;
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
            <li class="active"><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
        </ul>

        <div class="sidebar-footer">
            <a href="../login.php" class="logout-btn">🚪 Keluar</a>
        </div>

    </aside>

    <main class="main-content">

        <!-- WARNING BANNER -->
        <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
            ⚠️ Mode Demo (UI/UX Review): Data transaksi, pendapatan, dan pembayaran di bawah ini merupakan data dummy statis.
        </div>

        <header class="topbar">

            <div class="topbar-left">

                <button class="menu-btn" onclick="toggleSidebar()">☰</button>

                <div>
                    <h1>Laporan Pendapatan</h1>

                    <p class="text-muted">
                        Pantau transparansi pembayaran dan pendapatan bersih dari sesi konsultasi Anda.
                    </p>
                </div>

            </div>

        </header>

        <div class="summary-grid">

            <div class="summary-box box-blue">

                <div class="bg-icon">💰</div>

                <h3>Total Transaksi Masuk (Kotor)</h3>

                <h2>
                    Rp <?php echo number_format($total_kotor, 0, ',', '.'); ?>
                </h2>

            </div>

            <div class="summary-box box-red">

                <div class="bg-icon">✂️</div>

                <h3>Potongan Platform (10%)</h3>

                <h2>
                    - Rp <?php echo number_format($total_potongan_admin, 0, ',', '.'); ?>
                </h2>

            </div>

            <div class="summary-box box-green">

                <div class="bg-icon">💼</div>

                <h3>Total Pendapatan Bersih</h3>

                <h2>
                    Rp <?php echo number_format($total_pendapatan_bersih, 0, ',', '.'); ?>
                </h2>

            </div>

        </div>

        <div class="card">

            <form class="filter-form">

                <div class="form-group">
                    <label>Nama Pasien</label>
                    <input type="text" placeholder="Cari nama pasien...">
                </div>

                <div class="form-group">
                    <label>Tanggal Transaksi</label>
                    <input type="date">
                </div>

                <div class="form-group">

                    <label>Status Transaksi</label>

                    <select>
                        <option>Semua Status</option>
                        <option>✅ Success (Berhasil)</option>
                        <option>↩️ Refund (Dibatalkan)</option>
                    </select>

                </div>

                <button type="button" class="btn-filter">
                    Cari
                </button>

                <a href="#" class="btn-reset">
                    Reset
                </a>

            </form>

        </div>

        <div class="transaksi-list">

            <?php foreach($dummy_transaksi as $trx): ?>

            <?php
            $nominal_kotor = $trx['nominal'];
            $potongan = $nominal_kotor * 0.10;
            $nominal_bersih = $nominal_kotor - $potongan;

            if ($trx['status_pembayaran'] == 'Success') {

                $badge_class = 'badge-success';

                $tampilan_harga = "
                    <div class='nominal-gross'>
                        Rp " . number_format($nominal_kotor, 0, ',', '.') . "
                    </div>

                    <div class='nominal-net'>
                        + Rp " . number_format($nominal_bersih, 0, ',', '.') . "
                    </div>
                ";

            } else {

                $badge_class = 'badge-refund';

                $tampilan_harga = "
                    <div class='nominal-refund'>
                        Rp " . number_format($nominal_kotor, 0, ',', '.') . "
                    </div>
                ";
            }
            ?>

            <div class="transaksi-item">

                <div class="transaksi-kiri">

                    <img src="<?php echo $trx['foto_pasien']; ?>" class="patient-icon">

                    <div class="transaksi-info">

                        <h4><?php echo $trx['nama_pasien']; ?></h4>

                        <p>
                            <strong>ID Trx:</strong>
                            #TRX-<?php echo str_pad($trx['id_transaksi'], 5, '0', STR_PAD_LEFT); ?>

                            |

                            <strong>ID Sesi:</strong>
                            #<?php echo $trx['id_sesi']; ?>
                        </p>

                        <p>
                            <strong>Tanggal:</strong>
                            <?php echo date('d M Y, H:i', strtotime($trx['tanggal_bayar'])); ?> WIB
                        </p>

                        <p style="color:#94a3b8; font-size:0.8rem; margin-top:4px;">
                            Metode: <?php echo $trx['metode_pembayaran']; ?>
                        </p>

                    </div>

                </div>

                <div class="transaksi-kanan">

                    <?php echo $tampilan_harga; ?>

                    <span class="status-badge <?php echo $badge_class; ?>">
                        <?php echo $trx['status_pembayaran']; ?>
                    </span>

                </div>

            </div>

            <?php endforeach; ?>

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