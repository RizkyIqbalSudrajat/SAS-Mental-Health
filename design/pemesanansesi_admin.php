<?php
session_start();
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// ======================================================
// MODE DEMO / DESIGN ONLY
// Semua database & validasi dihapus
// ======================================================

// DATA DUMMY ADMIN
$nama_admin = "Mas Verstappen";
$foto_admin = "max.jpg";

// DATA DUMMY
$dummy_sesi = [
    [
        'id_sesi' => 101,
        'nama_pasien' => 'Mas Kimi',
        'foto_pasien' => 'kimi.jpg',
        'nama_konsultan' => 'Charles Ganteng',
        'status_sesi' => 'Approved',
        'tanggal' => '12 Juni 2026',
        'waktu' => '13:00 WIB',
        'tipe_sesi' => 'Online',
        'status_pembayaran' => 'Success',
        'keluhan_awal' => 'Saya merasa burnout karena tugas kuliah dan overthinking.',
        'catatan_konsultan' => 'Pasien membutuhkan sesi relaksasi dan pengaturan jadwal tidur.',
        'catatan_admin' => 'Pasien sudah dikonfirmasi via WhatsApp.',
        'laporan' => 'laporan_dummy.pdf'
    ],
    [
        'id_sesi' => 102,
        'nama_pasien' => 'Andi Saputra',
        'foto_pasien' => 'kimi.jpg',
        'nama_konsultan' => 'Charles Ganteng',
        'status_sesi' => 'Pending',
        'tanggal' => '15 Juni 2026',
        'waktu' => '15:30 WIB',
        'tipe_sesi' => 'Offline',
        'status_pembayaran' => 'Pending',
        'keluhan_awal' => 'Kesulitan fokus belajar dan mudah cemas.',
        'catatan_konsultan' => '',
        'catatan_admin' => '',
        'laporan' => ''
    ]
];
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
            display: block;
        }

        .dashboard-layout {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* =======================================================
   SIDEBAR
   ======================================================= */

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
            transition: 0.3s;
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

        /* =======================================================
   MAIN CONTENT
   ======================================================= */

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
            object-fit: cover;
            border: 2px solid #0ea5e9;
        }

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

        /* =======================================================
   FILTER
   ======================================================= */

        .filter-form-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 25px;
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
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
            outline: none;
        }

        .btn-filter {
            background: #0ea5e9;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            height: 42px;
        }

        .btn-reset {
            background: #f1f5f9;
            color: #475569;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            height: 42px;
            display: inline-flex;
            align-items: center;
        }

        /* =======================================================
   SESSION CARD
   ======================================================= */

        .session-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .session-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f1f5f9;
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            border-bottom: 1px dashed #e2e8f0;
            padding-bottom: 15px;
        }

        .user-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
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

        .card-details {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 20px;
        }

        .detail-item {
            font-size: 0.9rem;
            color: #475569;
        }

        .card-actions {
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
        }

        .btn-primary-small {
            background: #1e293b;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            flex: 1;
        }

        .btn-outline-small {
            background: transparent;
            border: 1px solid #cbd5e1;
            color: #475569;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            flex: 1;
        }

        /* =======================================================
   MODAL DETAIL POPUP
   ======================================================= */

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-content {
            background: #ffffff;
            border-radius: 20px;
            width: 100%;
            max-width: 720px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.18);
            animation: modalFade 0.25s ease;
        }

        @keyframes modalFade {

            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            padding: 22px 28px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
        }

        .modal-header h2 {
            font-size: 1.9rem;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 2rem;
            color: #64748b;
            cursor: pointer;
            transition: 0.2s;
        }

        .close-btn:hover {
            color: #0f172a;
        }

        .modal-body {
            padding: 28px;
            background: #ffffff;
            max-height: 75vh;
            overflow-y: auto;
        }

        .modal-footer {
            padding: 22px 28px;
            border-top: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .modal-user-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 18px;
            margin-bottom: 24px;
        }

        .modal-user-box p {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 3px;
        }

        .modal-user-box h4 {
            font-size: 1.15rem;
            color: #1e293b;
        }

        .modal-user-right {
            text-align: right;
        }

        .info-group {
            margin-bottom: 18px;
        }

        .info-group h4 {
            font-size: 1rem;
            color: #1e293b;
            margin-bottom: 10px;
            border-left: 4px solid #0ea5e9;
            padding-left: 10px;
            font-weight: 700;
        }

        .info-detail-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            padding-left: 12px;
        }

        .info-detail-list li {
            font-size: 0.95rem;
            color: #334155;
        }

        .info-box {
            background: #f8fafc;
            border: 1px solid #dbe4ee;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 0.92rem;
            color: #475569;
            line-height: 1.6;
            font-style: italic;
        }

        .info-box.orange {
            border-left: 4px solid #f59e0b;
        }

        .info-box.dark {
            border-left: 4px solid #0f172a;
        }

        .payment-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 0.82rem;
            font-weight: 700;
            margin-left: 5px;
        }

        .payment-badge.unpaid {
            background: #fee2e2;
            color: #b91c1c;
        }

        .payment-badge.paid {
            background: #dcfce7;
            color: #166534;
        }

        .btn-close-modal {
            width: 100%;
            border: 1px solid #cbd5e1;
            background: white;
            color: #334155;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-close-modal:hover {
            background: #f8fafc;
        }

        /* =======================================================
   RESPONSIVE
   ======================================================= */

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
            }

            .sidebar.open {
                left: 0;
            }

            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 20px;
            }

            .menu-btn {
                display: block;
            }

            .filter-form-row {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-group {
                width: 100%;
                min-width: 100%;
            }

            .btn-filter,
            .btn-reset {
                width: 100%;
                justify-content: center;
            }

            .session-grid {
                grid-template-columns: 1fr;
            }

            .card-top {
                flex-direction: column;
                gap: 15px;
            }

            .action-row {
                flex-direction: column;
            }

            .btn-primary-small,
            .btn-outline-small,
            .status-select {
                width: 100%;
            }

            .modal-content {
                max-width: 100%;
                border-radius: 18px;
            }

            .modal-user-box {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .modal-user-right {
                text-align: left;
            }
        }

        @media (max-width: 576px) {

            .main-content {
                padding: 15px;
            }

            .session-card {
                padding: 18px;
            }

            .topbar h1 {
                font-size: 1.1rem;
            }

            .modal-header {
                padding: 18px 20px;
            }

            .modal-header h2 {
                font-size: 1.2rem;
            }

            .modal-body {
                padding: 20px;
            }

            .modal-footer {
                padding: 18px 20px;
            }

            .info-detail-list li {
                font-size: 0.88rem;
            }

            .info-box {
                font-size: 0.85rem;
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
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>

        </aside>

        <main class="main-content">

            <div class="warning-banner">
                ⚠️ Mode Demo (UI/UX Review): Semua data sesi konsultasi menggunakan data dummy statis.
            </div>

            <header class="topbar">

                <div class="topbar-left">

                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>

                    <div>
                        <h1>Daftar Seluruh Pemesanan Sesi</h1>

                        <p class="text-muted">
                            Kelola status, jadwal, dan pencatatan operasional sesi konsultasi di platform.
                        </p>
                    </div>

                </div>


            </header>

            <form class="filter-form-row">

                <div class="filter-group">
                    <label>Cari Nama</label>
                    <input type="text" placeholder="Masukkan nama...">
                </div>

                <div class="filter-group">
                    <label>Status Sesi</label>
                    <select>
                        <option>Semua Status</option>
                        <option>Pending</option>
                        <option>Approved</option>
                        <option>Completed</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Tanggal Sesi</label>
                    <input type="date">
                </div>

                <button type="button" class="btn-filter">Terapkan Filter</button>

                <a href="#" class="btn-reset">Reset</a>

            </form>

            <div class="session-grid">

                <?php foreach ($dummy_sesi as $sesi): ?>

                    <div class="session-card">

                        <div class="card-top">

                            <div>

                                <div class="user-row">
                                    <img src="<?php echo $sesi['foto_pasien']; ?>" class="user-avatar">

                                    <div>
                                        <h4><?php echo $sesi['nama_pasien']; ?></h4>
                                        <span style="font-size:0.7rem;">Pasien</span>
                                    </div>
                                </div>

                                <div class="user-row">
                                    <img src="charles.png" class="user-avatar">

                                    <div>
                                        <h4><?php echo $sesi['nama_konsultan']; ?></h4>
                                        <span style="font-size:0.7rem;">Konsultan</span>
                                    </div>
                                </div>

                            </div>

                            <div style="text-align:right;">
                                <span class="status-badge <?php echo strtolower($sesi['status_sesi']); ?>">
                                    <?php echo $sesi['status_sesi']; ?>
                                </span>

                                <p style="font-size:0.7rem; margin-top:5px;">
                                    #ID-<?php echo $sesi['id_sesi']; ?>
                                </p>
                            </div>

                        </div>

                        <div class="card-details">

                            <div class="detail-item">
                                📅 <?php echo $sesi['tanggal']; ?> | <?php echo $sesi['waktu']; ?>
                            </div>

                            <div class="detail-item">
                                💻 Tipe Sesi: <b><?php echo $sesi['tipe_sesi']; ?></b>
                            </div>

                        </div>

                        <div class="card-actions">

                            <div class="action-row">

                                <select class="status-select">
                                    <option>Pending</option>
                                    <option selected>Approved</option>
                                    <option>Completed</option>
                                </select>

                            </div>

                            <div class="action-row">

                                <button type="button" class="btn-primary-small"
                                    onclick="bukaModalCatatanAdmin('<?php echo $sesi['catatan_admin']; ?>')">
                                    📝 Catatan Admin
                                </button>

                                <button type="button" class="btn-outline-small"
                                    onclick="bukaModalDetail(
                                '<?php echo $sesi['nama_pasien']; ?>',
                                '<?php echo $sesi['nama_konsultan']; ?>',
                                '<?php echo $sesi['id_sesi']; ?>',
                                '<?php echo $sesi['tanggal']; ?>',
                                '<?php echo $sesi['waktu']; ?>',
                                '<?php echo $sesi['tipe_sesi']; ?>',
                                '<?php echo $sesi['status_pembayaran']; ?>',
                                '<?php echo $sesi['keluhan_awal']; ?>',
                                '<?php echo $sesi['catatan_konsultan']; ?>',
                                '<?php echo $sesi['catatan_admin']; ?>',
                                '<?php echo $sesi['laporan']; ?>'
                            )">
                                    🔍 Lihat Detail
                                </button>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </main>

    </div>

    <!-- MODAL CATATAN -->
    <div id="modalCatatanAdmin" class="modal-overlay">

        <div class="modal-content" style="max-width:500px;">

            <div class="modal-header">
                <h2>📝 Catatan Operasional Admin</h2>

                <button class="close-btn"
                    onclick="document.getElementById('modalCatatanAdmin').style.display='none'">
                    &times;
                </button>
            </div>

            <div class="modal-body">

                <textarea class="form-control" id="isiCatatan"></textarea>

            </div>

            <div class="modal-footer">

                <button class="btn-outline-small"
                    onclick="document.getElementById('modalCatatanAdmin').style.display='none'">
                    Tutup
                </button>

                <button class="btn-primary-small">
                    Simpan Catatan
                </button>

            </div>

        </div>

    </div>

    <!-- MODAL DETAIL -->
    <div id="modalDetail" class="modal-overlay">

        <div class="modal-content">

            <div class="modal-header">

                <h2>🔍 Detail Pemesanan Sesi</h2>

                <button class="close-btn"
                    onclick="document.getElementById('modalDetail').style.display='none'">
                    ×
                </button>

            </div>

            <div class="modal-body">

                <!-- USER BOX -->
                <div class="modal-user-box">

                    <div>
                        <p>Pasien</p>
                        <h4 id="det_pasien">Nama Pasien</h4>
                    </div>

                    <div class="modal-user-right">
                        <p>Konsultan</p>
                        <h4 id="det_konsultan">Nama Konsultan</h4>
                    </div>

                </div>

                <!-- INFORMASI -->
                <div class="info-group">

                    <h4>Informasi Pemesanan</h4>

                    <ul class="info-detail-list">

                        <li>
                            <strong>ID Sesi:</strong>
                            #<span id="det_id"></span>
                        </li>

                        <li>
                            <strong>Jadwal:</strong>
                            <span id="det_tgl"></span> |
                            <span id="det_waktu"></span>
                        </li>

                        <li>
                            <strong>Tipe Sesi:</strong>
                            <span id="det_tipe"></span>
                        </li>

                        <li>
                            <strong>Status Pembayaran:</strong>

                            <span id="det_bayar" class="payment-badge unpaid">
                                BELUM LUNAS
                            </span>
                        </li>

                    </ul>

                </div>

                <!-- KELUHAN -->
                <div class="info-group">

                    <h4>Keluhan Awal Pasien</h4>

                    <div class="info-box" id="det_keluhan">
                        -
                    </div>

                </div>

                <!-- CATATAN KONSULTAN -->
                <div class="info-group">

                    <h4>Catatan Internal Konsultan</h4>

                    <div class="info-box orange" id="det_cat_konsultan">
                        -
                    </div>

                </div>

                <!-- CATATAN ADMIN -->
                <div class="info-group">

                    <h4>Catatan Operasional Admin</h4>

                    <div class="info-box dark" id="det_cat_admin">
                        -
                    </div>

                </div>

            </div>

            <div class="modal-footer">

                <button class="btn-close-modal"
                    onclick="document.getElementById('modalDetail').style.display='none'">

                    Tutup Jendela

                </button>

            </div>

        </div>

    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        function bukaModalCatatanAdmin(catatan) {
            document.getElementById('isiCatatan').value = catatan;
            document.getElementById('modalCatatanAdmin').style.display = 'flex';
        }

        function bukaModalDetail(
            pasien,
            konsultan,
            id,
            tgl,
            waktu,
            tipe,
            bayar,
            keluhan,
            catKonsultan,
            catAdmin
        ) {

            document.getElementById('det_pasien').innerText = pasien;
            document.getElementById('det_konsultan').innerText = konsultan;
            document.getElementById('det_id').innerText = id;
            document.getElementById('det_tgl').innerText = tgl;
            document.getElementById('det_waktu').innerText = waktu;
            document.getElementById('det_tipe').innerText = tipe;

            // PAYMENT STATUS
            let bayarEl = document.getElementById('det_bayar');

            if (bayar === 'Success') {

                bayarEl.innerText = 'LUNAS';
                bayarEl.classList.remove('unpaid');
                bayarEl.classList.add('paid');

            } else {

                bayarEl.innerText = 'BELUM LUNAS';
                bayarEl.classList.remove('paid');
                bayarEl.classList.add('unpaid');
            }

            // ISI BOX
            document.getElementById('det_keluhan').innerText =
                keluhan ? `"${keluhan}"` : '-';

            document.getElementById('det_cat_konsultan').innerText =
                catKonsultan ? catKonsultan :
                'Konsultan belum memberikan catatan pada sesi ini.';

            document.getElementById('det_cat_admin').innerText =
                catAdmin ? catAdmin :
                'Belum ada catatan admin.';

            document.getElementById('modalDetail').style.display = 'flex';
        }
    </script>

</body>

</html>