<?php
session_start();
require 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// PROTEKSI HALAMAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Konsultan') {
    header("Location: login.php");
    exit;
}

$id_konsultan = $_SESSION['id_user'];

// --- MENGAMBIL FOTO PROFIL KONSULTAN ---
$q_user = mysqli_query($koneksi, "SELECT foto_profil FROM users WHERE id_user = '$id_konsultan'");
$user_data = mysqli_fetch_assoc($q_user);
$foto_profil = !empty($user_data['foto_profil']) ? $user_data['foto_profil'] : 'default_avatar.png';

// --- LOGIKA FILTERING ---
$where_clause = "t.id_konsultan = '$id_konsultan'";

$search_nama = isset($_GET['search_nama']) ? mysqli_real_escape_string($koneksi, $_GET['search_nama']) : '';
$filter_tanggal = isset($_GET['filter_tanggal']) ? mysqli_real_escape_string($koneksi, $_GET['filter_tanggal']) : '';
$filter_status = isset($_GET['filter_status']) ? mysqli_real_escape_string($koneksi, $_GET['filter_status']) : '';

if (!empty($search_nama)) {
    $where_clause .= " AND u.nama LIKE '%$search_nama%'";
}
if (!empty($filter_tanggal)) {
    $where_clause .= " AND DATE(t.tanggal_bayar) = '$filter_tanggal'";
}
if (!empty($filter_status) && $filter_status !== 'Semua') {
    $where_clause .= " AND t.status_pembayaran = '$filter_status'";
} else {
    // Sembunyikan Unpaid secara default agar lebih rapi (hanya menampilkan yang sudah berproses)
    $where_clause .= " AND t.status_pembayaran IN ('Success', 'Refund', 'Failed')";
}

// --- FETCHING DATA TRANSAKSI ---
$query_transaksi = mysqli_query($koneksi, "
    SELECT t.*, u.nama as nama_pasien, u.foto_profil as foto_pasien
    FROM transaksi t
    JOIN users u ON t.id_pasien = u.id_user
    WHERE $where_clause
    ORDER BY t.tanggal_bayar DESC
");

// --- MENGHITUNG TOTAL PENDAPATAN (HANYA STATUS SUCCESS) ---
$q_total = mysqli_query($koneksi, "SELECT SUM(nominal) as total_kotor FROM transaksi WHERE id_konsultan = '$id_konsultan' AND status_pembayaran = 'Success'");
$total_kotor = mysqli_fetch_assoc($q_total)['total_kotor'];
$total_kotor = $total_kotor ? $total_kotor : 0;

// Menghitung potongan 10% dan Pendapatan Bersih
$total_potongan_admin = $total_kotor * 0.10;
$total_pendapatan_bersih = $total_kotor - $total_potongan_admin;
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
            z-index: 1000; /* Disesuaikan untuk mobile overlay */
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

        /* SUMMARY BOXES (3 COLUMNS) */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .summary-box {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15);
            position: relative;
            overflow: hidden;
        }

        .summary-box h3 {
            font-size: 0.95rem;
            margin-bottom: 10px;
            color: #cbd5e1;
            font-weight: 500;
        }

        .summary-box h2 {
            font-size: 1.8rem;
            margin: 0;
            line-height: 1;
            z-index: 2;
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
            z-index: 1;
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

        .form-group input:focus,
        .form-group select:focus {
            border-color: #0d9488;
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
            transition: 0.2s;
        }

        .transaksi-item:hover {
            border-color: #99f6e4;
            box-shadow: 0 4px 15px rgba(13, 148, 136, 0.05);
            transform: translateY(-2px);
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
            color: #0369a1;
            font-weight: bold;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 1.2rem;
            flex-shrink: 0;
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
            flex-shrink: 0;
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
            .user-profile, .topbar > a { 
                position: static !important;
                flex-shrink: 0 !important;
                margin-top: 2px !important;
            }
            .avatar { width: 42px !important; height: 42px !important; }
            
            /* Summary Grid Responsive */
            .summary-grid { grid-template-columns: 1fr; }
            
            /* Filter Form Responsive */
            .filter-form { flex-direction: column; align-items: stretch; }
            .form-group input, .form-group select { width: 100%; min-width: auto; }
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
                display: flex;
                justify-content: space-between;
                align-items: center;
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
                <a href="index.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Laporan Pendapatan</h1>
                        <p class="text-muted">Pantau transparansi pembayaran dan pendapatan bersih dari sesi konsultasi Anda.</p>
                    </div>
                </div>
            </header>

            <div class="summary-grid">
                <div class="summary-box box-blue">
                    <div class="bg-icon">💰</div>
                    <h3>Total Transaksi Masuk (Kotor)</h3>
                    <h2>Rp <?php echo number_format($total_kotor, 0, ',', '.'); ?></h2>
                </div>
                <div class="summary-box box-red">
                    <div class="bg-icon">✂️</div>
                    <h3>Potongan Platform (10%)</h3>
                    <h2>- Rp <?php echo number_format($total_potongan_admin, 0, ',', '.'); ?></h2>
                </div>
                <div class="summary-box box-green">
                    <div class="bg-icon">💼</div>
                    <h3>Total Pendapatan Bersih</h3>
                    <h2>Rp <?php echo number_format($total_pendapatan_bersih, 0, ',', '.'); ?></h2>
                </div>
            </div>

            <div class="card">
                <form action="" method="GET" class="filter-form">
                    <div class="form-group">
                        <label>Nama Pasien</label>
                        <input type="text" name="search_nama" placeholder="Cari nama pasien..." value="<?php echo htmlspecialchars($search_nama); ?>">
                    </div>

                    <div class="form-group">
                        <label>Tanggal Transaksi</label>
                        <input type="date" name="filter_tanggal" value="<?php echo htmlspecialchars($filter_tanggal); ?>">
                    </div>

                    <div class="form-group">
                        <label>Status Transaksi</label>
                        <select name="filter_status">
                            <option value="Semua" <?php echo ($filter_status == 'Semua') ? 'selected' : ''; ?>>Semua Status</option>
                            <option value="Success" <?php echo ($filter_status == 'Success') ? 'selected' : ''; ?>>✅ Success (Berhasil)</option>
                            <option value="Refund" <?php echo ($filter_status == 'Refund') ? 'selected' : ''; ?>>↩️ Refund (Dibatalkan)</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-filter">Cari</button>
                    <?php if (!empty($search_nama) || !empty($filter_tanggal) || !empty($filter_status)): ?>
                        <a href="transaksikonsultan.php" class="btn-reset">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="transaksi-list">
                <?php
                if (mysqli_num_rows($query_transaksi) > 0) {
                    while ($trx = mysqli_fetch_assoc($query_transaksi)) {
                        $nama_pasien = !empty($trx['nama_pasien']) ? htmlspecialchars($trx['nama_pasien']) : 'Pasien Tidak Diketahui';
                        $tgl_bayar = !empty($trx['tanggal_bayar']) ? date('d M Y, H:i', strtotime($trx['tanggal_bayar'])) . ' WIB' : '-';
                        $foto_pasien = !empty($trx['foto_pasien']) ? 'uploads/profil/' . $trx['foto_pasien'] : 'https://ui-avatars.com/api/?name=' . urlencode($nama_pasien) . '&background=e0f2fe&color=0369a1';

                        // Perhitungan per baris
                        $nominal_kotor = $trx['nominal'];
                        $potongan = $nominal_kotor * 0.10;
                        $nominal_bersih = $nominal_kotor - $potongan;

                        // Badge Logic
                        if ($trx['status_pembayaran'] === 'Success') {
                            $badge_class = 'badge-success';
                            $tampilan_harga = "
                                <div class='nominal-gross'>Rp " . number_format($nominal_kotor, 0, ',', '.') . "</div>
                                <div class='nominal-net'>+ Rp " . number_format($nominal_bersih, 0, ',', '.') . "</div>
                            ";
                        } elseif ($trx['status_pembayaran'] === 'Refund') {
                            $badge_class = 'badge-refund';
                            $tampilan_harga = "<div class='nominal-refund'>Rp " . number_format($nominal_kotor, 0, ',', '.') . "</div>";
                        } else {
                            $badge_class = 'badge-failed';
                            $tampilan_harga = "<div class='nominal-gross'>Rp " . number_format($nominal_kotor, 0, ',', '.') . "</div>";
                        }
                ?>
                        <div class="transaksi-item">
                            <div class="transaksi-kiri">
                                <img src="<?php echo htmlspecialchars($foto_pasien); ?>" alt="Avatar" class="patient-icon" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($nama_pasien); ?>&background=e0f2fe&color=0369a1';">
                                <div class="transaksi-info">
                                    <h4><?php echo $nama_pasien; ?></h4>
                                    <p><strong>ID Trx:</strong> #TRX-<?php echo str_pad($trx['id_transaksi'], 5, '0', STR_PAD_LEFT); ?> | <strong>ID Sesi:</strong> #<?php echo $trx['id_sesi']; ?></p>
                                    <p><strong>Tanggal:</strong> <?php echo $tgl_bayar; ?></p>
                                    <p style="color: #94a3b8; font-size: 0.8rem; margin-top: 4px;">Metode: <?php echo htmlspecialchars($trx['metode_pembayaran']); ?></p>
                                </div>
                            </div>
                            <div class="transaksi-kanan">
                                <?php echo $tampilan_harga; ?>
                                <span class="status-badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($trx['status_pembayaran']); ?>
                                </span>
                            </div>
                        </div>
                <?php
                    }
                } else {
                    echo "<div class='card' style='text-align:center; padding:40px; color:#94a3b8;'>";
                    echo "<div style='font-size:3rem; margin-bottom:10px;'>💸</div>";
                    echo "<p>Tidak ada riwayat transaksi masuk yang ditemukan.</p>";
                    echo "</div>";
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