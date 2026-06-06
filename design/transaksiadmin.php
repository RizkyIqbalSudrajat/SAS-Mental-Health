<?php
session_start();
// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND (QUERY DB) DIHAPUS 
// UNTUK KEBUTUHAN PREVIEW DESAIN (MOCKUP)
// =========================================================================

$nama_admin = "Admin";
$foto_profil_admin = 'https://ui-avatars.com/api/?name=' . urlencode($nama_admin) . '&background=1e293b&color=fff';

// --- DATA DUMMY STATISTIK ---
$total_sukses = 145;
$total_refund = 12;
$nominal_sukses = 21750000;
$nominal_refund = 1800000;

// --- VARIABEL FILTER (MOCKUP) ---
$search_query = '';
$filter_metode = 'Semua';
$filter_tanggal = '';

// --- DATA DUMMY TRANSAKSI ---
$semua_transaksi = [
    [
        'id_transaksi' => '109283',
        'id_sesi' => '1024',
        'nama_pasien' => 'Mas Kimi',
        'nama_konsultan' => 'Charles Ganteng',
        'metode_pembayaran' => 'Transfer Bank',
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-1 hours')),
        'nominal' => 150000,
        'status_pembayaran' => 'Success'
    ],
    [
        'id_transaksi' => '109282',
        'id_sesi' => '1040',
        'nama_pasien' => 'Siti Nurbaya',
        'nama_konsultan' => 'Dr. Budi Santoso, M.Psi',
        'metode_pembayaran' => 'E-Wallet',
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-1 days')),
        'nominal' => 150000,
        'status_pembayaran' => 'Refund'
    ],
    [
        'id_transaksi' => '109281',
        'id_sesi' => '1035',
        'nama_pasien' => 'Andi Setiawan',
        'nama_konsultan' => 'Charles Ganteng',
        'metode_pembayaran' => 'Kartu Kredit',
        'tanggal_bayar' => date('Y-m-d H:i:s', strtotime('-2 days')),
        'nominal' => 150000,
        'status_pembayaran' => 'Success'
    ],
    [
        'id_transaksi' => '109280',
        'id_sesi' => '1012',
        'nama_pasien' => 'Budi Santoso',
        'nama_konsultan' => 'Siti Aminah, S.Psi',
        'metode_pembayaran' => '-',
        'tanggal_bayar' => null,
        'nominal' => 150000,
        'status_pembayaran' => 'Failed'
    ]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Manajemen Transaksi (Admin) - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* =========================================================
           BASE & LAYOUT STYLES
           ========================================================= */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #f1f5f9; color: #334155; -webkit-tap-highlight-color: transparent; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }

        /* --- SIDEBAR ADMIN (GELAP) --- */
        .sidebar { width: 260px; background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease;}
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center;}
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; color: #f8fafc; }
        .sidebar-header p { font-size: 0.85rem; color: #94a3b8; }
        .close-sidebar-btn { display: none; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; overflow-y: auto;}
        .sidebar-menu li a { display: flex; align-items: center; gap: 12px; padding: 15px 25px; color: #94a3b8; text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.05); color: white; border-left: 4px solid #38bdf8; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }

        /* --- MAIN CONTENT & TOPBAR --- */
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .topbar-left { display: flex; align-items: center; gap: 15px; }
        .menu-btn { display: none; background: none; border: none; font-size: 1.5rem; color: #1e293b; cursor: pointer; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; font-size: 0.95rem; }
        .avatar-admin { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid #0ea5e9; }

        /* --- STATS GRID --- */
        .stats-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #f8fafc; display: flex; justify-content: space-between; align-items: center;}
        .stat-card.success-card { border-left: 5px solid #10b981; }
        .stat-card.refund-card { border-left: 5px solid #0ea5e9; }
        .stat-info h3 { font-size: 0.9rem; color: #64748b; margin-bottom: 5px;}
        .stat-info h2 { font-size: 1.5rem; color: #1e293b; }
        .stat-icon { font-size: 2rem; opacity: 0.8;}

        /* --- FILTER FORM --- */
        .filter-form-row { display: flex; gap: 15px; align-items: flex-end; margin-bottom: 25px; background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; flex-wrap: wrap;}
        .filter-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px;}
        .filter-group label { font-size: 0.85rem; font-weight: 600; color: #475569; }
        .filter-group input, .filter-group select { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; outline: none; background: white; }
        .btn-filter { background: #0ea5e9; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; height: 42px;}
        .btn-filter:hover { background: #0284c7; }
        .btn-reset { background: #f1f5f9; color: #475569; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; transition: 0.2s; height: 42px; display: inline-flex; align-items: center;}

        /* --- SEGMENTED CONTROL (TABS) --- */
        .tabs-container { margin-bottom: 20px; }
        .segmented-control { display: flex; background: #e2e8f0; border-radius: 10px; padding: 5px; width: 100%; max-width: 500px;}
        .tab-btn { flex: 1; padding: 10px 0; text-align: center; border-radius: 8px; font-size: 0.9rem; font-weight: 600; color: #64748b; transition: 0.2s; cursor: pointer; border: none; outline: none; background: transparent;}
        .tab-btn.active { background: white; color: #1e293b; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }

        /* --- TRANSACTION LIST (RESPONSIVE CARDS) --- */
        .card-container { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; padding: 20px; }
        .transaksi-list { display: flex; flex-direction: column; gap: 15px; }
        .trx-item { display: flex; justify-content: space-between; align-items: center; padding: 15px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; flex-wrap: wrap; gap: 15px;}
        
        .trx-left { display: flex; gap: 15px; align-items: center; flex: 2; min-width: 250px;}
        .trx-icon { width: 45px; height: 45px; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 1.2rem; flex-shrink: 0;}
        .trx-icon.success { background: #dcfce7; color: #166534; }
        .trx-icon.refund { background: #e0f2fe; color: #0369a1; }
        .trx-icon.failed { background: #fee2e2; color: #991b1b; }
        .trx-icon.unpaid { background: #fef3c7; color: #b45309; }

        .trx-details h4 { font-size: 1rem; color: #1e293b; margin-bottom: 4px; }
        .trx-details p { font-size: 0.8rem; color: #64748b; margin-bottom: 2px;}
        
        .trx-right { text-align: right; flex: 1; min-width: 150px;}
        .trx-amount { font-size: 1.15rem; font-weight: 700; color: #1e293b; margin-bottom: 5px; }
        
        .badge { padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase;}
        .badge.success { background: #dcfce7; color: #166534; }
        .badge.refund { background: #e0f2fe; color: #0369a1; }
        .badge.failed { background: #fee2e2; color: #991b1b; }
        .badge.unpaid { background: #fef3c7; color: #b45309; }

        .hidden-item { display: none !important; }

        /* =========================================================
           RESPONSIVE MOBILE STYLES (UNIVERSAL KODE)
           ========================================================= */
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 999; display: none; opacity: 0; transition: opacity 0.3s ease; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }

        @media (max-width: 900px) {
            .sidebar { left: -280px; }
            .sidebar.open { left: 0; }
            .close-sidebar-btn { display: block; }
            .menu-btn { display: block; }
            
            .main-content { margin-left: 0; padding: 20px; }
            .topbar { flex-direction: row; flex-wrap: wrap; }
            .topbar h1 { font-size: 1.3rem; }
            .topbar-left { gap: 10px; }
            
            .stats-grid { grid-template-columns: 1fr; }
            .filter-form-row { flex-direction: column; align-items: stretch; padding: 15px;}
            
            .segmented-control { max-width: 100%; }
            .card-container { padding: 15px; }
            
            .trx-item { flex-direction: column; align-items: flex-start; }
            .trx-right { text-align: left; width: 100%; display: flex; justify-content: space-between; align-items: center; border-top: 1px dashed #cbd5e1; padding-top: 10px; margin-top: 5px;}
            .trx-amount { margin-bottom: 0; font-size: 1.1rem; }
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

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <aside class="sidebar" id="mobileSidebar">
            <div class="sidebar-header">
                <div>
                    <h2>🛡️ SAS Admin</h2>
                    <p>Pusat Kendali Sistem</p>
                </div>
                <button class="close-sidebar-btn" onclick="toggleSidebar()">&times;</button>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardadmin.php">📊 Dashboard Utama</a></li>
                <li><a href="pemesanansesi_admin.php">📅 Daftar Pemesanan Sesi</a></li>
                <li><a href="daftarpasien_admin.php">🧑‍🤝‍🧑 Daftar Pasien</a></li>
                <li><a href="daftarkonsultan_admin.php">👨‍⚕️ Daftar Konsultan</a></li>
                <li><a href="pesanadmin.php">💬 Pesan & Chat</a></li>
                <li class="active"><a href="transaksiadmin.php">💰 Pendapatan & Transaksi</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">

            <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
                ⚠️ Mode Demo (UI/UX Review): Data riwayat transaksi di bawah ini bersifat statis (simulasi).
            </div>

            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Manajemen Transaksi</h1>
                        <p class="text-muted">Pantau seluruh arus kas, pembayaran sukses, dan pengembalian dana (refund).</p>
                    </div>
                </div>
            </header>

            <div class="stats-grid">
                <div class="stat-card success-card">
                    <div class="stat-info">
                        <h3>Total Pembayaran Sukses (<?php echo $total_sukses; ?> Trx)</h3>
                        <h2>Rp <?php echo number_format($nominal_sukses, 0, ',', '.'); ?></h2>
                    </div>
                    <div class="stat-icon" style="color: #10b981;">💰</div>
                </div>
                <div class="stat-card refund-card">
                    <div class="stat-info">
                        <h3>Total Dana Dikembalikan (<?php echo $total_refund; ?> Trx)</h3>
                        <h2>Rp <?php echo number_format($nominal_refund, 0, ',', '.'); ?></h2>
                    </div>
                    <div class="stat-icon" style="color: #0ea5e9;">🔄</div>
                </div>
            </div>

            <form action="" method="GET" class="filter-form-row" onsubmit="event.preventDefault(); alert('Demo: Fitur pencarian disimulasikan.');">
                <div class="filter-group">
                    <label>Cari Transaksi</label>
                    <input type="text" name="search" placeholder="ID Trx, Nama Pasien, Konsultan..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                
                <div class="filter-group">
                    <label>Metode Pembayaran</label>
                    <select name="filter_metode">
                        <option value="Semua" <?php echo ($filter_metode === 'Semua') ? 'selected' : ''; ?>>Semua Metode</option>
                        <option value="Kartu Kredit" <?php echo ($filter_metode === 'Kartu Kredit') ? 'selected' : ''; ?>>Kartu Kredit</option>
                        <option value="Transfer Bank" <?php echo ($filter_metode === 'Transfer Bank') ? 'selected' : ''; ?>>Transfer Bank / VA</option>
                        <option value="E-Wallet" <?php echo ($filter_metode === 'E-Wallet') ? 'selected' : ''; ?>>E-Wallet (OVO/Dana/GoPay)</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Tanggal Transaksi</label>
                    <input type="date" name="filter_tanggal" value="<?php echo htmlspecialchars($filter_tanggal); ?>">
                </div>

                <button type="submit" class="btn-filter">Terapkan Filter</button>
                <a href="transaksiadmin.php" class="btn-reset">Reset</a>
            </form>

            <div class="tabs-container">
                <div class="segmented-control">
                    <button class="tab-btn active" onclick="filterTab('all', this)">Semua Transaksi</button>
                    <button class="tab-btn" onclick="filterTab('success', this)">✅ Sukses</button>
                    <button class="tab-btn" onclick="filterTab('refund', this)">🔄 Refund</button>
                    <button class="tab-btn" onclick="filterTab('other', this)">⏳ Lainnya</button>
                </div>
            </div>

            <div class="card-container">
                <div class="transaksi-list" id="trxContainer">
                    <?php
                    if (count($semua_transaksi) > 0) {
                        foreach ($semua_transaksi as $trx) {
                            $status_asli = $trx['status_pembayaran'];
                            $status_lower = strtolower($status_asli);
                            
                            // Menentukan Icon dan warna badge
                            $icon = '⏳'; $icon_class = 'unpaid';
                            if ($status_asli === 'Success') { $icon = '✅'; $icon_class = 'success'; }
                            elseif ($status_asli === 'Refund') { $icon = '🔄'; $icon_class = 'refund'; }
                            elseif ($status_asli === 'Failed') { $icon = '❌'; $icon_class = 'failed'; }

                            // Menentukan kategori tab (all, success, refund, other)
                            $tab_category = 'other';
                            if ($status_asli === 'Success') $tab_category = 'success';
                            if ($status_asli === 'Refund') $tab_category = 'refund';

                            $waktu_bayar = $trx['tanggal_bayar'] ? date('d M Y, H:i', strtotime($trx['tanggal_bayar'])) : 'Menunggu Pembayaran';
                            $nama_konsultan = $trx['nama_konsultan'] ? htmlspecialchars($trx['nama_konsultan']) : 'Belum Ditentukan';
                    ?>
                    <div class="trx-item" data-category="<?php echo $tab_category; ?>">
                        <div class="trx-left">
                            <div class="trx-icon <?php echo $icon_class; ?>"><?php echo $icon; ?></div>
                            <div class="trx-details">
                                <h4><?php echo htmlspecialchars($trx['nama_pasien']); ?> <span style="color:#94a3b8; font-weight:normal; font-size:0.85rem;">- ID: #<?php echo $trx['id_transaksi']; ?></span></h4>
                                <p>Sesi dengan: <b><?php echo $nama_konsultan; ?></b></p>
                                <p>Metode: <?php echo htmlspecialchars($trx['metode_pembayaran'] ?? '-'); ?> | <?php echo $waktu_bayar; ?></p>
                            </div>
                        </div>
                        <div class="trx-right">
                            <h3 class="trx-amount">Rp <?php echo number_format($trx['nominal'], 0, ',', '.'); ?></h3>
                            <span class="badge <?php echo $icon_class; ?>"><?php echo $status_asli; ?></span>
                        </div>
                    </div>
                    <?php 
                        }
                    } else {
                        echo "<p id='emptyMsg' style='color: #64748b; text-align: center; padding: 40px; border: 1px dashed #cbd5e1; border-radius: 12px;'>Tidak ada riwayat transaksi yang ditemukan.</p>";
                    }
                    ?>
                    <p id="emptyTabMsg" style="display:none; color: #64748b; text-align: center; padding: 40px; border: 1px dashed #cbd5e1; border-radius: 12px;">Tidak ada transaksi di kategori ini.</p>
                </div>
            </div>

        </main>
    </div>

    <script>
        // Logika Sidebar Mobile
        const sidebar = document.getElementById('mobileSidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            if (sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
            } else {
                sidebar.classList.add('open');
                overlay.classList.add('show');
            }
        }

        // Logika Filter Tabs
        function filterTab(category, btnElement) {
            // Ubah class active di tombol tab
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');

            let visibleCount = 0;
            const items = document.querySelectorAll('.trx-item');
            
            items.forEach(item => {
                if (category === 'all' || item.getAttribute('data-category') === category) {
                    item.classList.remove('hidden-item');
                    visibleCount++;
                } else {
                    item.classList.add('hidden-item');
                }
            });

            // Tampilkan pesan kosong jika tidak ada data di tab tersebut
            const emptyTabMsg = document.getElementById('emptyTabMsg');
            const mainEmptyMsg = document.getElementById('emptyMsg'); 
            
            if (visibleCount === 0 && !mainEmptyMsg) {
                emptyTabMsg.style.display = 'block';
            } else {
                emptyTabMsg.style.display = 'none';
            }
        }
    </script>
</body>
</html>