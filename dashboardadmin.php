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
// FETCHING DATA STATISTIK UNTUK DASHBOARD ADMIN
// =========================================================================

// Mengambil Foto Profil Admin
$q_admin_data = mysqli_query($koneksi, "SELECT foto_profil FROM users WHERE id_user = '$id_admin'");
$admin_data = mysqli_fetch_assoc($q_admin_data);
$foto_profil = !empty($admin_data['foto_profil']) ? 'uploads/profil/' . $admin_data['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($nama_admin) . '&background=1e293b&color=fff';

// 1. Total Pasien Terdaftar
$q_pasien = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role = 'Pasien'");
$tot_pasien = mysqli_fetch_assoc($q_pasien)['total'];

// 2. Total Konsultan Terdaftar
$q_konsultan = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role = 'Konsultan'");
$tot_konsultan = mysqli_fetch_assoc($q_konsultan)['total'];

// 3. Total Sesi Konsultasi Keseluruhan
$q_sesi = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM sesi_konsultasi");
$tot_sesi = mysqli_fetch_assoc($q_sesi)['total'];

// 4. Total Pendapatan Kotor & Pendapatan Bersih Platform (10%)
$q_pendapatan = mysqli_query($koneksi, "SELECT SUM(nominal) as total FROM transaksi WHERE status_pembayaran = 'Success'");
$pendapatan_row = mysqli_fetch_assoc($q_pendapatan);
$tot_pendapatan_kotor = $pendapatan_row['total'] ? $pendapatan_row['total'] : 0;
$tot_pendapatan_platform = $tot_pendapatan_kotor * 0.10; // Admin mendapat 10%

// 5. Fetching Konsultan yang Menunggu Validasi (Pending)
$q_pending_konsultan = mysqli_query($koneksi, "
    SELECT u.nama, k.id_konsultan, k.dokumen_lisensi 
    FROM users u 
    JOIN konsultan k ON u.id_user = k.id_konsultan 
    WHERE k.status_validasi = 'Pending' 
    ORDER BY u.created_at ASC LIMIT 5
");

// 6. Fetching Pemesanan Sesi Terbaru
$q_sesi_terbaru = mysqli_query($koneksi, "
    SELECT s.id_sesi, s.tanggal_waktu, s.status_sesi, s.tipe_sesi, up.nama as nama_pasien, uk.nama as nama_konsultan
    FROM sesi_konsultasi s
    JOIN users up ON s.id_pasien = up.id_user
    LEFT JOIN users uk ON s.id_konsultan = uk.id_user
    ORDER BY s.tanggal_waktu DESC LIMIT 5
");

// 7. Fetching Transaksi Terbaru
$q_transaksi_terbaru = mysqli_query($koneksi, "
    SELECT t.id_transaksi, t.nominal, t.status_pembayaran, t.metode_pembayaran, t.tanggal_bayar, u.nama as nama_pasien
    FROM transaksi t
    JOIN users u ON t.id_pasien = u.id_user
    ORDER BY t.tanggal_bayar DESC LIMIT 4
");

// 8. Fetching Chat Terakhir di Sistem (Overview)
$q_chat_terbaru = mysqli_query($koneksi, "
    SELECT c.isi_pesan, c.waktu_kirim, up.nama as pengirim, ur.nama as penerima
    FROM chat c
    JOIN users up ON c.id_pengirim = up.id_user
    JOIN users ur ON c.id_penerima = ur.id_user
    ORDER BY c.waktu_kirim DESC LIMIT 4
");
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

        /* --- SIDEBAR ADMIN (TEMA GELAP) --- */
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

        /* --- MAIN CONTENT --- */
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

        /* --- STATS GRID --- */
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
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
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

        /* --- CONTENT GRID & TABLES --- */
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
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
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
            letter-spacing: 0.5px;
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

        .status-badge.completed {
            background: #e0f2fe;
            color: #0369a1;
        }

        .status-badge.cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-badge.success {
            background: #dcfce7;
            color: #15803d;
        }

        .status-badge.refund {
            background: #fef3c7;
            color: #b45309;
        }

        .status-badge.failed {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-primary-small {
            background: #0ea5e9;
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
            background: #0284c7;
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
            transition: 0.2s;
            text-decoration: none;
        }

        .btn-outline-small:hover {
            background: #f1f5f9;
            color: #1e293b;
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

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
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
            .topbar-left { display: flex; align-items: center; width: 100%; }
            .user-profile { position: absolute; right: 0; top: 0; }
            
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .stat-card.highlight { grid-column: span 2; }
            .content-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 576px) {
            .stats-grid { grid-template-columns: 1fr; }
            .stat-card.highlight { grid-column: span 1; }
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

    <!-- OVERLAY UNTUK MENUTUP SIDEBAR DI MOBILE -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <!-- SIDEBAR DENGAN ID UNTUK JAVASCRIPT -->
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
                <a href="index.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Selamat datang, Admin <?php echo htmlspecialchars($nama_admin); ?></h1>
                        <p class="text-muted">Pantau operasional dan aktivitas platform SAS MentalHealth secara real-time.</p>
                    </div>
                </div>
                <div class="user-profile">
                    <!-- Foto Profil Mengarah ke profiladmin.php -->
                    <a href="profiladmin.php" title="Lihat / Edit Profil">
                        <img src="<?php echo htmlspecialchars($foto_profil); ?>" alt="Profil Admin" class="avatar">
                    </a>
                </div>
            </header>

            <!-- STATISTIK KARTU -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Pasien</h3>
                    <div class="value"><?php echo $tot_pasien; ?> <span class="badge">Orang</span></div>
                </div>
                <div class="stat-card">
                    <h3>Total Konsultan</h3>
                    <div class="value"><?php echo $tot_konsultan; ?> <span class="badge">Mitra</span></div>
                </div>
                <div class="stat-card">
                    <h3>Total Sesi Keseluruhan</h3>
                    <div class="value"><?php echo $tot_sesi; ?> <span class="badge green">Sesi</span></div>
                </div>
                <div class="stat-card">
                    <h3>Total Trx Berhasil</h3>
                    <div class="value" style="font-size: 1.3rem;">Rp <?php echo number_format($tot_pendapatan_kotor, 0, ',', '.'); ?></div>
                </div>
                <div class="stat-card highlight">
                    <h3>Pendapatan Platform (10%)</h3>
                    <div class="value" style="font-size: 1.4rem;">Rp <?php echo number_format($tot_pendapatan_platform, 0, ',', '.'); ?></div>
                </div>
            </div>

            <!-- BARIS KONTEN 1 (Sesi & Validasi) -->
            <div class="content-grid">
                <div class="card">
                    <div class="card-header">
                        <h2>Riwayat Pemesanan Sesi Terbaru</h2>
                        <a href="#">Lihat Semua Sesi &rarr;</a>
                    </div>
                    <!-- DIBUNGKUS AGAR BISA SCROLL SAMPING DI MOBILE -->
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
                                <?php if (mysqli_num_rows($q_sesi_terbaru) > 0) {
                                    while ($sesi = mysqli_fetch_assoc($q_sesi_terbaru)) {
                                        $status_lower = strtolower($sesi['status_sesi']);
                                ?>
                                        <tr>
                                            <td><b>#<?php echo $sesi['id_sesi']; ?></b></td>
                                            <td><?php echo htmlspecialchars($sesi['nama_pasien']); ?></td>
                                            <td><?php echo !empty($sesi['nama_konsultan']) ? htmlspecialchars($sesi['nama_konsultan']) : '<i style="color:#94a3b8;">Menunggu Plotting</i>'; ?></td>
                                            <td><?php echo htmlspecialchars($sesi['tipe_sesi']); ?></td>
                                            <td><span class="status-badge <?php echo $status_lower; ?>"><?php echo htmlspecialchars($sesi['status_sesi']); ?></span></td>
                                        </tr>
                                <?php }
                                } else {
                                    echo "<tr><td colspan='5' style='text-align:center; color:#64748b;'>Belum ada data sesi konsultasi.</td></tr>";
                                } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>Validasi Konsultan</h2>
                        <a href="daftarkonsultan.php">Kelola &rarr;</a>
                    </div>
                    <ul class="list-group">
                        <?php if (mysqli_num_rows($q_pending_konsultan) > 0) {
                            while ($kons = mysqli_fetch_assoc($q_pending_konsultan)) {
                        ?>
                                <li>
                                    <div class="list-info">
                                        <h4><?php echo htmlspecialchars($kons['nama']); ?></h4>
                                        <p>ID: K-<?php echo $kons['id_konsultan']; ?> • Menunggu</p>
                                    </div>
                                    <div style="display: flex; gap: 5px;">
                                        <button class="btn-outline-small" onclick="window.open('<?php echo htmlspecialchars($kons['dokumen_lisensi']); ?>', '_blank')">📄 Cek</button>
                                    </div>
                                </li>
                            <?php }
                        } else { ?>
                            <li>
                                <p style="color: #64748b; font-size: 0.9rem; text-align: center; width: 100%;">Tidak ada antrean validasi konsultan baru.</p>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>

            <!-- BARIS KONTEN 2 (Transaksi & Log Chat) -->
            <div class="content-grid">
                <div class="card">
                    <div class="card-header">
                        <h2>Transaksi Masuk Terbaru</h2>
                        <a href="#">Lihat Transaksi &rarr;</a>
                    </div>
                    <!-- DIBUNGKUS AGAR BISA SCROLL SAMPING DI MOBILE -->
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
                                <?php if (mysqli_num_rows($q_transaksi_terbaru) > 0) {
                                    while ($trx = mysqli_fetch_assoc($q_transaksi_terbaru)) {
                                        $status_trx_lower = strtolower($trx['status_pembayaran']);
                                ?>
                                        <tr>
                                            <td style="white-space: nowrap;"><?php echo $trx['tanggal_bayar'] ? date('d M, H:i', strtotime($trx['tanggal_bayar'])) : '-'; ?></td>
                                            <td><?php echo htmlspecialchars($trx['nama_pasien']); ?></td>
                                            <td><b>Rp <?php echo number_format($trx['nominal'], 0, ',', '.'); ?></b></td>
                                            <td><?php echo htmlspecialchars($trx['metode_pembayaran']); ?></td>
                                            <td><span class="status-badge <?php echo $status_trx_lower; ?>"><?php echo htmlspecialchars($trx['status_pembayaran']); ?></span></td>
                                        </tr>
                                <?php }
                                } else {
                                    echo "<tr><td colspan='5' style='text-align:center; color:#64748b;'>Belum ada transaksi tercatat.</td></tr>";
                                } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>Log Chat Sistem (Overview)</h2>
                    </div>
                    <ul class="list-group">
                        <?php if (mysqli_num_rows($q_chat_terbaru) > 0) {
                            while ($chat = mysqli_fetch_assoc($q_chat_terbaru)) {
                        ?>
                                <li>
                                    <div class="list-info" style="width: 100%;">
                                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                            <h4 style="font-size: 0.85rem; color: #0ea5e9;"><?php echo htmlspecialchars($chat['pengirim']); ?> &rarr; <?php echo htmlspecialchars($chat['penerima']); ?></h4>
                                            <span style="font-size: 0.75rem; color: #94a3b8;"><?php echo date('H:i', strtotime($chat['waktu_kirim'])); ?></span>
                                        </div>
                                        <p style="font-size: 0.85rem; color: #475569; background: #f8fafc; padding: 8px; border-radius: 6px; border: 1px solid #e2e8f0;">
                                            "<?php echo htmlspecialchars(substr($chat['isi_pesan'], 0, 50)); ?><?php echo strlen($chat['isi_pesan']) > 50 ? '...' : ''; ?>"
                                        </p>
                                    </div>
                                </li>
                            <?php }
                        } else { ?>
                            <li>
                                <p style="color: #64748b; font-size: 0.9rem; text-align: center; width: 100%; padding: 20px;">Belum ada aktivitas obrolan di sistem.</p>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>

        </main>
    </div>

    <!-- JAVASCRIPT UNTUK INTERAKSI MENU MOBILE -->
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }
    </script>
</body>

</html>