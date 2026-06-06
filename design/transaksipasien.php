<?php
session_start();
// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND (QUERY DB) DIHAPUS 
// UNTUK KEBUTUHAN PREVIEW DESAIN (MOCKUP)
// =========================================================================

// --- DATA DUMMY ---
$total_pengeluaran = 450000;

$dummy_transaksi = [
    [
        'id_transaksi' => '201',
        'id_sesi' => '1024',
        'nama_konsultan' => 'Dr. Budi Santoso, M.Psi',
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-1 days')),
        'metode_pembayaran' => 'QRIS',
        'status_pembayaran' => 'Success',
        'nominal' => 150000
    ],
    [
        'id_transaksi' => '189',
        'id_sesi' => '1010',
        'nama_konsultan' => 'Siti Aminah, S.Psi',
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-2 days')),
        'metode_pembayaran' => 'Transfer Bank',
        'status_pembayaran' => 'Refund',
        'nominal' => 150000
    ],
    [
        'id_transaksi' => '175',
        'id_sesi' => '980',
        'nama_konsultan' => 'Tito Kusuma, S.Psi',
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-5 days')),
        'metode_pembayaran' => 'Kartu Kredit',
        'status_pembayaran' => 'Success',
        'nominal' => 150000
    ],
    [
        'id_transaksi' => '160',
        'id_sesi' => '950',
        'nama_konsultan' => 'Siti Aminah, S.Psi (Internal Binus)',
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-10 days')),
        'metode_pembayaran' => 'Benefit Mahasiswa',
        'status_pembayaran' => 'Success',
        'nominal' => 0 // Demonstrasi harga gratis
    ],
    [
        'id_transaksi' => '142',
        'id_sesi' => '855',
        'nama_konsultan' => 'Dr. Budi Santoso, M.Psi',
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-15 days')),
        'metode_pembayaran' => 'Transfer Bank',
        'status_pembayaran' => 'Failed',
        'nominal' => 150000
    ]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - BAC MentalHealth (Demo)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        
        /* SIDEBAR PASIEN */
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000;} 
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; color: #bae6fd; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
        .sidebar-menu li a { display: block; padding: 15px 25px; color: rgba(255,255,255,0.8); text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #bae6fd; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }

        
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; }
        .avatar { width: 50px; height: 50px; border-radius: 50%; box-shadow: 0 4px 6px rgba(0,0,0,0.05); object-fit: cover; border: 2px solid #0ea5e9; transition: 0.2s; background: white; }

        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 25px; border: 1px solid #f1f5f9; }
        
        /* SUMMARY BOX */
        .summary-box { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: white; padding: 25px 30px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15); }
        .summary-box h3 { font-size: 1.1rem; margin-bottom: 5px; color: #cbd5e1; font-weight: 500;}
        .summary-box h2 { font-size: 2.2rem; color: #34d399; margin: 0; line-height: 1;}

        /* FILTER SECTION */
        .filter-form { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;}
        .form-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px;}
        .form-group label { font-size: 0.85rem; font-weight: 600; color: #475569; }
        .form-group input, .form-group select { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; }
        .form-group input:focus, .form-group select:focus { border-color: #0d9488; }
        
        .btn-filter { background: #0d9488; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; height: 42px;}
        .btn-filter:hover { background: #0f766e; }
        .btn-reset { background: #f1f5f9; color: #475569; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; transition: 0.2s; height: 42px; display: inline-flex; align-items: center;}
        .btn-reset:hover { background: #e2e8f0; }

        /* TRANSACTION LIST */
        .transaksi-list { display: flex; flex-direction: column; gap: 15px; }
        .transaksi-item { border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: center; background: #ffffff; transition: 0.2s; }
        .transaksi-item:hover { border-color: #99f6e4; box-shadow: 0 4px 15px rgba(13, 148, 136, 0.05); transform: translateY(-2px); }
        
        .transaksi-kiri { display: flex; gap: 15px; align-items: center; }
        .icon-box { width: 50px; height: 50px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 1.5rem; flex-shrink: 0;} 
        .icon-success { background: #dcfce7; color: #10b981; }
        .icon-refund { background: #fef3c7; color: #f59e0b; }
        .icon-failed { background: #fee2e2; color: #ef4444; }

        .transaksi-info h4 { font-size: 1.1rem; color: #1e293b; margin-bottom: 4px; }
        .transaksi-info p { font-size: 0.85rem; color: #64748b; margin-bottom: 2px;}
        
        .transaksi-kanan { text-align: right; flex-shrink: 0;} 
        .nominal-text { font-size: 1.2rem; font-weight: 700; margin-bottom: 5px; }
        .nominal-success { color: #1e293b; }
        .nominal-refund { color: #f59e0b; }
        
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; display: inline-block;}
        .badge-success { background: #10b981; color: white; }
        .badge-refund { background: #f59e0b; color: white; }
        .badge-failed { background: #ef4444; color: white; }

        /* =======================================================
           RESPONSIVE MOBILE CSS 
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
            .topbar-left h1 { font-size: 1.4rem; }
            
            /* Mengatur kotak Summary agar menurun */
            .summary-box { flex-direction: column; align-items: flex-start; gap: 15px; }
            
            /* Mengatur filter form agar fill width di mobile */
            .filter-form { flex-direction: column; align-items: stretch; }
            .form-group select, .form-group input { width: 100%; }
        }

        @media (max-width: 768px) {
            .transaksi-item { flex-direction: column; align-items: flex-start; gap: 15px; }
            .transaksi-kanan { text-align: left; width: 100%; border-top: 1px dashed #e2e8f0; padding-top: 15px; display: flex; justify-content: space-between; align-items: center;}
            .nominal-text { margin-bottom: 0; }
        }
        /* =======================================================
           PERBAIKAN RESPONSIVITAS KHUSUS HEADER / TOPBAR (MOBILE)
           ======================================================= */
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

    <!-- OVERLAY UNTUK MENUTUP SIDEBAR DI MOBILE -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>🌱 SAS Health</h2>
                <p>Portal Pasien</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardpasien.php">🏠 Beranda Saya</a></li>
                <li><a href="pesansesi.php">📅 Pesan Sesi Baru</a></li>
                <li><a href="jadwalkonsultasi.php">🤝 Jadwal Konsultasi</a></li>
                <li><a href="selfmonitoring.php">📊 Self-Monitoring</a></li>
                <li><a href="pesanpasien.php">💬 Pesan (Bisa Anonim)</a></li>
                <li class="active"><a href="transaksipasien.php">💳 Tagihan & Riwayat</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">

            <!-- BANNER PERINGATAN MODE DEMO -->
            <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
                ⚠️ Mode Demo (UI/UX Review): Data riwayat pembayaran di bawah ini bersifat statis.
            </div>

            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Riwayat Transaksi</h1>
                        <p class="text-muted">Lacak seluruh aktivitas pembayaran dan pengembalian dana (refund) Anda.</p>
                    </div>
                </div>
            </header>

            <div class="summary-box">
                <div>
                    <h3>Total Pembayaran Berhasil</h3>
                    <p style="color:#94a3b8; font-size:0.85rem;">Akumulasi dari seluruh transaksi berstatus Success.</p>
                </div>
                <div>
                    <h2>Rp <?php echo number_format($total_pengeluaran, 0, ',', '.'); ?></h2>
                </div>
            </div>

            <div class="card">
                <form action="" method="GET" class="filter-form" onsubmit="event.preventDefault(); alert('Demo: Tombol filter ini berfungsi sebagai peraga desain.');">
                    <div class="form-group">
                        <label>Nama Konsultan</label>
                        <input type="text" name="search_nama" placeholder="Cari nama...">
                    </div>
                    
                    <div class="form-group">
                        <label>Tanggal Transaksi</label>
                        <input type="date" name="filter_tanggal">
                    </div>

                    <div class="form-group">
                        <label>Status Pembayaran</label>
                        <select name="filter_status">
                            <option value="Semua">Semua Status</option>
                            <option value="Success">✅ Success (Berhasil)</option>
                            <option value="Refund">↩️ Refund (Dikembalikan)</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn-filter">Cari</button>
                    <a href="transaksipasien.php" class="btn-reset">Reset</a>
                </form>
            </div>

            <div class="transaksi-list">
                <?php
                foreach ($dummy_transaksi as $trx) {
                    $nama_konsultan = $trx['nama_konsultan'];
                    $tgl_bayar = date('d M Y, H:i', strtotime($trx['tanggal_bayar'])) . ' WIB';
                    
                    // Icon & Badge Logic
                    if ($trx['status_pembayaran'] === 'Success') {
                        $icon_class = 'icon-success'; $icon = '💸';
                        $badge_class = 'badge-success';
                        $nom_class = 'nominal-success';
                        $simbol_nom = '- Rp ';
                    } elseif ($trx['status_pembayaran'] === 'Refund') {
                        $icon_class = 'icon-refund'; $icon = '↩️';
                        $badge_class = 'badge-refund';
                        $nom_class = 'nominal-refund';
                        $simbol_nom = '+ Rp '; // Karena uang kembali
                    } else {
                        $icon_class = 'icon-failed'; $icon = '❌';
                        $badge_class = 'badge-failed';
                        $nom_class = 'nominal-success';
                        $simbol_nom = 'Rp ';
                    }

                    // JIKA HARGA 0 (Gratis Binus)
                    if ($trx['nominal'] == 0) {
                        $teks_nominal = "<span style='color:#10b981;'>GRATIS</span>";
                    } else {
                        $teks_nominal = $simbol_nom . number_format($trx['nominal'], 0, ',', '.');
                    }
                ?>
                    <div class="transaksi-item">
                        <div class="transaksi-kiri">
                            <div class="icon-box <?php echo $icon_class; ?>"><?php echo $icon; ?></div>
                            <div class="transaksi-info">
                                <h4><?php echo $nama_konsultan; ?></h4>
                                <p><strong>ID Trx:</strong> #TRX-<?php echo str_pad($trx['id_transaksi'], 5, '0', STR_PAD_LEFT); ?> | <strong>ID Sesi:</strong> #<?php echo $trx['id_sesi']; ?></p>
                                <p><strong>Tgl Transaksi:</strong> <?php echo $tgl_bayar; ?></p>
                                <p style="color: #94a3b8; font-size: 0.8rem; margin-top: 4px;">Metode: <?php echo htmlspecialchars($trx['metode_pembayaran']); ?></p>
                            </div>
                        </div>
                        <div class="transaksi-kanan">
                            <div class="nominal-text <?php echo $nom_class; ?>">
                                <?php echo $teks_nominal; ?>
                            </div>
                            <span class="status-badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($trx['status_pembayaran']); ?>
                            </span>
                        </div>
                    </div>
                <?php } ?>
            </div>

        </main>
    </div>

    <!-- SCRIPT UNTUK TOGGLE SIDEBAR MOBILE -->
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }
    </script>
</body>
</html>