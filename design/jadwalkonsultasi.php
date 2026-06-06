<?php
session_start();
// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND (AJAX JADWAL & QUERY DB) DIHAPUS 
// UNTUK KEBUTUHAN PREVIEW DESAIN (MOCKUP)
// =========================================================================

// Dummy Konfigurasi Kalender Bulan Ini
$bulan_sekarang = date('m'); 
$tahun_sekarang = date('Y');
$nama_bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$teks_bulan_tahun = $nama_bulan[(int)$bulan_sekarang] . ' ' . $tahun_sekarang;
$hari_dalam_bulan = cal_days_in_month(CAL_GREGORIAN, $bulan_sekarang, $tahun_sekarang);
$tanggal_awal_bulan = $tahun_sekarang . '-' . $bulan_sekarang . '-01';
$hari_pertama = date('N', strtotime($tanggal_awal_bulan));

// Titik merah dummy di kalender (misalnya tanggal 10, 15, dan 25)
$tanggal_sesi_array = [10, 15, 25]; 

// =========================================================================
// DATA DUMMY DAFTAR SESI
// =========================================================================
$dummy_sesi = [
    [
        'id_sesi' => '1024',
        'nama_konsultan' => 'Dr. Budi Santoso, M.Psi',
        'status_sesi' => 'Approved',
        'tipe_sesi' => 'Online',
        'tanggal_waktu' => date('Y-m-d', strtotime('+2 days')) . ' 10:00:00', // 2 hari ke depan
        'catatan_admin' => 'Telah dikonfirmasi. Link zoom akan dikirim 30 menit sebelum acara.',
        'catatan_konsultan' => '',
        'isi_laporan' => '',
        'nilai_rating' => null
    ],
    [
        'id_sesi' => '1025',
        'nama_konsultan' => 'Siti Aminah, S.Psi',
        'status_sesi' => 'Pending',
        'tipe_sesi' => 'Onsite',
        'tanggal_waktu' => date('Y-m-d', strtotime('+4 days')) . ' 13:00:00', // 4 hari ke depan
        'catatan_admin' => 'Menunggu persetujuan konsultan.',
        'catatan_konsultan' => '',
        'isi_laporan' => '',
        'nilai_rating' => null
    ],
    [
        'id_sesi' => '980',
        'nama_konsultan' => 'Tito Kusuma, S.Psi',
        'status_sesi' => 'Completed',
        'tipe_sesi' => 'Online',
        'tanggal_waktu' => date('Y-m-d', strtotime('-5 days')) . ' 15:30:00', // 5 hari lalu
        'catatan_admin' => 'Sesi berjalan lancar.',
        'catatan_konsultan' => 'Pasien merespon dengan sangat baik terhadap pendekatan kognitif perilaku.',
        'isi_laporan' => 'Laporan Hasil Konseling: \n1. Tingkat kecemasan menurun. \n2. Disarankan untuk rutin melakukan jurnal harian.',
        'nilai_rating' => null // Belum diberi rating
    ],
    [
        'id_sesi' => '855',
        'nama_konsultan' => 'Dr. Budi Santoso, M.Psi',
        'status_sesi' => 'Completed',
        'tipe_sesi' => 'Onsite',
        'tanggal_waktu' => date('Y-m-d', strtotime('-15 days')) . ' 10:00:00', // 15 hari lalu
        'catatan_admin' => 'Selesai.',
        'catatan_konsultan' => 'Sesi pertama selesai, dijadwalkan sesi lanjutan bulan depan.',
        'isi_laporan' => 'Asesmen awal telah dilakukan.',
        'nilai_rating' => 5 // Sudah diberi rating
    ],
    [
        'id_sesi' => '1010',
        'nama_konsultan' => 'Siti Aminah, S.Psi',
        'status_sesi' => 'Cancelled',
        'tipe_sesi' => 'Online',
        'tanggal_waktu' => date('Y-m-d', strtotime('-2 days')) . ' 09:00:00', // 2 hari lalu dibatalkan
        'catatan_admin' => 'Dibatalkan oleh sistem atas permintaan pasien.',
        'catatan_konsultan' => '',
        'isi_laporan' => '',
        'nilai_rating' => null
    ]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Konsultasi - BAC MentalHealth (Demo)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        
        /* SIDEBAR */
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
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 25px; width: 100%;}
        
        /* KALENDER LEBAR */
        .calendar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 2px solid #f1f5f9; padding-bottom: 15px;}
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; gap: 8px; }
        .day-name { font-weight: 600; color: #64748b; font-size: 0.9rem; padding: 10px 0; background: #f8fafc; border-radius: 6px;}
        .day { padding: 15px 0; font-size: 1rem; color: #1e293b; border-radius: 8px; cursor: pointer; position: relative; border: 1px solid #f1f5f9; transition: 0.2s;}
        .day:hover { background: #f0fdfa; border-color: #5eead4; }
        .day.selected-date { background: #0d9488; color: white; font-weight: bold; border-color: #0d9488; }
        .p-day { color: transparent; border: none; cursor: default;}
        .day .dot { height: 6px; width: 6px; background-color: #ef4444; border-radius: 50%; position: absolute; bottom: 5px; left: 50%; transform: translateX(-50%); }

        /* FILTER & CARDS */
        .filter-container { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-btn { padding: 8px 16px; border-radius: 20px; border: 1px solid #cbd5e1; background: white; color: #475569; font-weight: 600; font-size: 0.85rem; cursor: pointer; transition: 0.2s; }
        .filter-btn.active { background: #1e293b; color: white; border-color: #1e293b; }

        .sessions-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        .session-card { background: #ffffff; border-radius: 12px; padding: 20px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; transition: 0.3s; }
        .session-card:hover { box-shadow: 0 10px 25px rgba(0,0,0,0.05); transform: translateY(-2px); }
        
        .status-badge { padding: 5px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;}
        .status-badge.pending { background: #fef3c7; color: #b45309; }
        .status-badge.approved { background: #dcfce7; color: #15803d; }
        .status-badge.completed { background: #e0f2fe; color: #0369a1; }
        .status-badge.cancelled { background: #fee2e2; color: #991b1b; }

        .card-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; padding-top: 15px; border-top: 1px dashed #e2e8f0; }
        .btn-small { flex: 1; text-align: center; padding: 10px; border-radius: 6px; font-size: 0.85rem; font-weight: 600; cursor: pointer; border: none; transition: 0.2s;}
        .btn-blue { background: #0ea5e9; color: white; } .btn-blue:hover{background: #0284c7;}
        .btn-green { background: #10b981; color: white; } .btn-green:hover{background: #059669;}
        .btn-outline { background: transparent; border: 1px solid #cbd5e1; color: #475569; } .btn-outline:hover{background:#f8fafc;}
        .btn-danger { background: transparent; border: 1px solid #fca5a5; color: #ef4444; } .btn-danger:hover{background:#fef2f2;}
        
        /* MODALS */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 2000; justify-content: center; align-items: center; }
        .modal-box { background: white; border-radius: 16px; width: 90%; max-width: 550px; padding: 30px; max-height: 90vh; overflow-y: auto;}
        
        .time-slots { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px;}
        .time-slot { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.85rem; cursor: pointer; }
        .time-slot.active { background: #0d9488; color: white; border-color: #0d9488; }
        .time-slot.disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; }

        /* BINTANG RATING CSS */
        .rating-stars { display: flex; flex-direction: row-reverse; justify-content: center; gap: 5px; }
        .rating-stars input { display: none; }
        .rating-stars label { font-size: 2.5rem; color: #cbd5e1; cursor: pointer; transition: 0.2s; }
        .rating-stars input:checked ~ label, .rating-stars label:hover, .rating-stars label:hover ~ label { color: #f59e0b; }
        
        .detail-box { background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 15px; }
        .detail-box h4 { font-size: 0.9rem; color: #1e293b; margin-bottom: 5px; }
        .detail-box p { font-size: 0.85rem; color: #475569; line-height: 1.5; }

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }
        .table-responsive { width: 100%; overflow-x: auto; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; z-index: 1000; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            .topbar { flex-direction: column; align-items: flex-start; gap: 15px; margin-bottom: 20px; position: relative;}
            .topbar-left { display: flex; align-items: center; width: 100%; }
            .topbar-left h1 { font-size: 1.4rem; }
            
            /* Mengubah grid list sesi ke 1 kolom jika di mobile */
            .sessions-grid { grid-template-columns: 1fr; }
            
            /* Penyesuaian font kalender agar muat di layar HP */
            .calendar-grid { font-size: 0.85rem; }
            .day-name { font-size: 0.75rem; padding: 5px 0; }
            .day { padding: 10px 0; font-size: 0.9rem; }
            
            /* Menyesuaikan tombol aksi agar tidak gepeng di layar kecil */
            .card-actions { flex-direction: column; }
            .card-actions button, .card-actions form { width: 100%; }
            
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
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>🌱 SAS Health</h2>
                <p>Portal Pasien</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardpasien.php">🏠 Beranda Saya</a></li>
                <li><a href="pesansesi.php">📅 Pesan Sesi Baru</a></li>
                <li class="active"><a href="#">🤝 Jadwal Konsultasi</a></li>
                <li><a href="selfmonitoring.php">📊 Self-Monitoring</a></li>
                <li><a href="pesanpasien.php">💬 Pesan (Bisa Anonim)</a></li>
                <li><a href="transaksipasien.php">💳 Tagihan & Riwayat</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            
            <!-- BANNER PERINGATAN MODE DEMO -->
            <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
                ⚠️ Mode Demo (UI/UX Review): Ini adalah data riwayat konsultasi statis. Tombol Simpan / Batal hanya sebatas simulasi desain.
            </div>

            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Jadwal Konsultasi</h1>
                        <p class="text-muted">Kelola sesi Anda, lakukan reschedule, atau lihat riwayat pertemuan.</p>
                    </div>
                </div>
            </header>

            <div class="card">
                <div class="calendar-header">
                    <h2>Kalender Bulan Ini</h2>
                    <span style="font-weight: 600; color:#0d9488;"><?php echo $teks_bulan_tahun; ?></span>
                </div>
                <div class="table-responsive">
                    <div class="calendar-grid" style="min-width: 300px;">
                        <div class="day-name">Senin</div><div class="day-name">Selasa</div><div class="day-name">Rabu</div><div class="day-name">Kamis</div><div class="day-name">Jumat</div><div class="day-name">Sabtu</div><div class="day-name">Minggu</div>
                        <?php
                        for ($i = 1; $i < $hari_pertama; $i++) { echo '<div class="day p-day"></div>'; }
                        for ($day = 1; $day <= $hari_dalam_bulan; $day++) {
                            $full_date = $tahun_sekarang . '-' . str_pad($bulan_sekarang, 2, '0', STR_PAD_LEFT) . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                            $has_session = in_array($day, $tanggal_sesi_array) ? '<span class="dot"></span>' : '';
                            echo "<div class='day calendar-day' data-date='$full_date' onclick=\"filterByDate('$full_date', this)\">$day $has_session</div>";
                        }
                        ?>
                    </div>
                </div>
                <button onclick="resetDateFilter()" class="btn-outline-small" style="margin-top: 15px; display:none;" id="btnResetDate">Tampilkan Semua Tanggal</button>
            </div>

            <div class="filter-container">
                <button class="filter-btn active" onclick="filterStatus('all', this)">Semua Sesi</button>
                <button class="filter-btn" onclick="filterStatus('Pending', this)">Menunggu (Pending)</button>
                <button class="filter-btn" onclick="filterStatus('Approved', this)">Dikonfirmasi</button>
                <button class="filter-btn" onclick="filterStatus('Completed', this)">Selesai</button>
                <button class="filter-btn" onclick="filterStatus('Cancelled', this)">Dibatalkan</button>
            </div>

            <div class="sessions-grid" id="sessionsGrid">
                <?php 
                // MENGGUNAKAN LOOPING ARRAY DUMMY
                foreach ($dummy_sesi as $sesi) {
                    $nama_dokter = $sesi['nama_konsultan'];
                    $status_class = strtolower($sesi['status_sesi']);
                    $tgl_only = date('Y-m-d', strtotime($sesi['tanggal_waktu']));
                    $waktu_only = date('H:i', strtotime($sesi['tanggal_waktu']));
                    $id_s = $sesi['id_sesi'];
                ?>
                    <div style="display:none;" id="data_admin_<?php echo $id_s; ?>"><?php echo empty($sesi['catatan_admin']) ? 'Tidak ada catatan dari admin.' : nl2br(htmlspecialchars($sesi['catatan_admin'])); ?></div>
                    <div style="display:none;" id="data_konsul_<?php echo $id_s; ?>"><?php echo empty($sesi['catatan_konsultan']) ? 'Tidak ada catatan dari konsultan.' : nl2br(htmlspecialchars($sesi['catatan_konsultan'])); ?></div>
                    <div style="display:none;" id="data_laporan_<?php echo $id_s; ?>"><?php echo empty($sesi['isi_laporan']) ? 'Laporan hasil sesi belum diunggah.' : nl2br(htmlspecialchars($sesi['isi_laporan'])); ?></div>

                    <div class="session-card session-item" data-status="<?php echo $sesi['status_sesi']; ?>" data-date="<?php echo $tgl_only; ?>">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                            <span class="status-badge <?php echo $status_class; ?>"><?php echo $sesi['status_sesi']; ?></span>
                            <span style="font-size: 0.8rem; color:#64748b; font-weight: bold;">ID: #<?php echo $id_s; ?></span>
                        </div>
                        <h3 style="font-size: 1.1rem; color: #1e293b; margin-bottom: 5px;"><?php echo $nama_dokter; ?></h3>
                        <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 15px;">💻 <?php echo htmlspecialchars($sesi['tipe_sesi']); ?></p>
                        
                        <div style="background: #f8fafc; padding: 10px; border-radius: 8px; margin-bottom: 5px;">
                            <p style="font-size: 0.9rem; color: #334155;"><strong>📅 <?php echo date('d M Y', strtotime($sesi['tanggal_waktu'])); ?></strong></p>
                            <p style="font-size: 0.9rem; color: #334155;"><strong>⏰ <?php echo $waktu_only; ?> WIB</strong></p>
                        </div>

                        <div class="card-actions">
                            <button class="btn-small btn-outline" style="min-width: 100%; margin-bottom: 5px;" onclick="bukaModalDetail('<?php echo $id_s; ?>')">Lihat Detail</button>

                            <?php if(in_array($sesi['status_sesi'], ['Pending', 'Approved'])): ?>
                                <button class="btn-small btn-blue" onclick="bukaModalReschedule('<?php echo $id_s; ?>', '101', '<?php echo $tgl_only; ?>', '<?php echo $sesi['tipe_sesi']; ?>')">Reschedule</button>
                                
                                <form action="" method="POST" style="flex: 1;" onsubmit="event.preventDefault(); alert('Demo: Sesi berhasil dibatalkan secara simulasi.');">
                                    <input type="hidden" name="id_sesi_hapus" value="<?php echo $id_s; ?>">
                                    <button type="submit" name="cancel_sesi" class="btn-small btn-danger" style="width: 100%;">Batalkan</button>
                                </form>
                            <?php elseif($sesi['status_sesi'] == 'Completed'): ?>
                                <?php if(empty($sesi['nilai_rating'])): ?>
                                    <button class="btn-small btn-green" style="width: 100%;" onclick="bukaModalRating('<?php echo $id_s; ?>', '101')">⭐ Beri Rating</button>
                                <?php else: ?>
                                    <button class="btn-small btn-outline" style="width: 100%; cursor: default; background: #f0fdfa; color: #0d9488; border-color: #0d9488;">⭐ Dinilai (<?php echo $sesi['nilai_rating']; ?>/5)</button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </main>
    </div>

    <!-- MODAL RESCHEDULE -->
    <div class="modal-overlay" id="rescheduleModal">
        <div class="modal-box">
            <h3 style="font-size: 1.3rem; margin-bottom: 10px;">Atur Ulang Jadwal Sesi</h3>
            <form action="" method="POST" onsubmit="event.preventDefault(); alert('Demo: Berhasil mensimulasikan permintaan Reschedule.'); document.getElementById('rescheduleModal').style.display='none';">
                <input type="hidden" name="id_sesi" id="modal_id_sesi">
                <input type="hidden" id="modal_id_konsultan">
                <input type="hidden" name="waktu_baru" id="input_waktu_baru">

                <div style="margin-bottom: 15px;">
                    <label style="font-size: 0.85rem; font-weight:bold; display:block; margin-bottom:5px;">Tanggal Baru</label>
                    <input type="date" name="tanggal_baru" id="modal_tanggal_baru" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;" required min="<?php echo date('Y-m-d'); ?>" onchange="fetchJamRescheduleDummy()">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="font-size: 0.85rem; font-weight:bold; display:block; margin-bottom:5px;">Pilih Jam</label>
                    <div id="container_jam_reschedule" class="time-slots"><p style="font-size:0.85rem; color:#64748b;">Pilih tanggal terlebih dahulu...</p></div>
                </div>
                <div style="margin-bottom: 20px;">
                    <label style="font-size: 0.85rem; font-weight:bold; display:block; margin-bottom:5px;">Tipe Sesi</label>
                    <select name="tipe_sesi_baru" id="modal_tipe_sesi_baru" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;" required>
                        <option value="Online">💻 Online</option><option value="Onsite">🏥 Onsite</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="button" class="btn-small btn-outline" onclick="document.getElementById('rescheduleModal').style.display='none'">Batal</button>
                    <button type="submit" name="submit_reschedule" class="btn-small btn-blue">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DETAIL -->
    <div class="modal-overlay" id="detailModal">
        <div class="modal-box">
            <h3 style="font-size: 1.3rem; margin-bottom: 15px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px;">Detail Histori Sesi</h3>
            
            <div class="detail-box">
                <h4>📝 Catatan Admin</h4>
                <p id="view_catatan_admin"></p>
            </div>
            
            <div class="detail-box">
                <h4>👨‍⚕️ Catatan Konsultan</h4>
                <p id="view_catatan_konsul"></p>
            </div>
            
            <div class="detail-box" style="background: #f0fdfa; border-color: #ccfbf1;">
                <h4>📂 Laporan Hasil Sesi</h4>
                <p id="view_laporan_sesi"></p>
            </div>

            <button type="button" class="btn-small btn-outline" style="width: 100%; margin-top: 10px;" onclick="document.getElementById('detailModal').style.display='none'">Tutup</button>
        </div>
    </div>

    <!-- MODAL RATING -->
    <div class="modal-overlay" id="ratingModal">
        <div class="modal-box" style="text-align: center;">
            <h3 style="font-size: 1.3rem; margin-bottom: 5px;">Beri Penilaian</h3>
            <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 20px;">Bagaimana pengalaman sesi Anda dengan konsultan?</p>
            
            <form action="" method="POST" onsubmit="event.preventDefault(); alert('Demo: Simulasi penilaian berhasil dikirim. Terima kasih.'); document.getElementById('ratingModal').style.display='none';">
                <input type="hidden" name="id_sesi_rating" id="modal_rating_id_sesi">
                <input type="hidden" name="id_konsultan_rating" id="modal_rating_id_konsultan">

                <div class="rating-stars">
                    <input type="radio" id="star5" name="rating_bintang" value="5" required /><label for="star5" title="5 Bintang">★</label>
                    <input type="radio" id="star4" name="rating_bintang" value="4" /><label for="star4" title="4 Bintang">★</label>
                    <input type="radio" id="star3" name="rating_bintang" value="3" /><label for="star3" title="3 Bintang">★</label>
                    <input type="radio" id="star2" name="rating_bintang" value="2" /><label for="star2" title="2 Bintang">★</label>
                    <input type="radio" id="star1" name="rating_bintang" value="1" /><label for="star1" title="1 Bintang">★</label>
                </div>

                <textarea name="ulasan_rating" placeholder="Tuliskan ulasan atau alasan Anda di sini (opsional)..." style="width:100%; height:80px; padding:10px; border-radius:8px; border:1px solid #cbd5e1; margin-top: 15px; font-family: inherit; resize: none;"></textarea>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="button" class="btn-small btn-outline" onclick="document.getElementById('ratingModal').style.display='none'">Batal</button>
                    <button type="submit" name="submit_rating" class="btn-small btn-green">Kirim Rating</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // --- JAVASCRIPT TOGGLE SIDEBAR MOBILE ---
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // --- JAVASCRIPT FILTERING ---
        function filterStatus(status, btnElement) {
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');
            document.querySelectorAll('.session-item').forEach(card => {
                if(status === 'all' || card.getAttribute('data-status') === status) { card.style.display = 'flex'; } 
                else { card.style.display = 'none'; }
            });
            resetDateFilter(false);
        }

        function filterByDate(dateStr, dayElement) {
            document.querySelectorAll('.calendar-day').forEach(el => el.classList.remove('selected-date'));
            dayElement.classList.add('selected-date');
            document.getElementById('btnResetDate').style.display = 'inline-block';
            document.querySelectorAll('.session-item').forEach(card => {
                if(card.getAttribute('data-date') === dateStr) { card.style.display = 'flex'; } 
                else { card.style.display = 'none'; }
            });
        }

        function resetDateFilter(resetUI = true) {
            document.querySelectorAll('.calendar-day').forEach(el => el.classList.remove('selected-date'));
            document.getElementById('btnResetDate').style.display = 'none';
            if(resetUI) { document.querySelectorAll('.filter-btn')[0].click(); }
        }

        // --- JAVASCRIPT MODAL RATING & DETAIL ---
        function bukaModalDetail(idSesi) {
            document.getElementById('view_catatan_admin').innerHTML = document.getElementById('data_admin_' + idSesi).innerHTML;
            document.getElementById('view_catatan_konsul').innerHTML = document.getElementById('data_konsul_' + idSesi).innerHTML;
            document.getElementById('view_laporan_sesi').innerHTML = document.getElementById('data_laporan_' + idSesi).innerHTML;
            document.getElementById('detailModal').style.display = 'flex';
        }

        function bukaModalRating(idSesi, idKonsultan) {
            document.getElementById('modal_rating_id_sesi').value = idSesi;
            document.getElementById('modal_rating_id_konsultan').value = idKonsultan;
            let radios = document.getElementsByName('rating_bintang');
            for(let i=0; i<radios.length; i++) { radios[i].checked = false; }
            document.getElementsByName('ulasan_rating')[0].value = '';
            document.getElementById('ratingModal').style.display = 'flex';
        }

        // --- JAVASCRIPT MODAL RESCHEDULE ---
        function bukaModalReschedule(idSesi, idKonsultan, tglLama, tipeLama) {
            document.getElementById('modal_id_sesi').value = idSesi;
            document.getElementById('modal_id_konsultan').value = idKonsultan;
            document.getElementById('modal_tanggal_baru').value = tglLama;
            document.getElementById('modal_tipe_sesi_baru').value = tipeLama;
            document.getElementById('input_waktu_baru').value = ''; 
            document.getElementById('rescheduleModal').style.display = 'flex';
            if(idKonsultan && tglLama) { fetchJamRescheduleDummy(); }
        }

        // FUNGSI FETCH JAM DUMMY (MOCKUP) TANPA KE DATABASE
        function fetchJamRescheduleDummy() {
            let container = document.getElementById('container_jam_reschedule');
            document.getElementById('input_waktu_baru').value = '';
            
            container.innerHTML = '<p style="font-size:0.85rem; color:#0ea5e9;">Mengecek jadwal database...</p>';
            
            // Simulasi delay jaringan ringan
            setTimeout(() => {
                let html = `
                    <div class="time-slot disabled">08:00 (Berlalu)</div>
                    <div class="time-slot slot-clickable" onclick="pilihJamReschedule(this, '10:00')">10:00</div>
                    <div class="time-slot disabled">13:00 (Penuh)</div>
                    <div class="time-slot slot-clickable" onclick="pilihJamReschedule(this, '15:30')">15:30</div>
                `;
                container.innerHTML = html;
            }, 500);
        }

        function pilihJamReschedule(element, waktu) {
            document.querySelectorAll('.slot-clickable').forEach(el => el.classList.remove('active'));
            element.classList.add('active');
            document.getElementById('input_waktu_baru').value = waktu;
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('rescheduleModal')) document.getElementById('rescheduleModal').style.display = 'none';
            if (event.target == document.getElementById('detailModal')) document.getElementById('detailModal').style.display = 'none';
            if (event.target == document.getElementById('ratingModal')) document.getElementById('ratingModal').style.display = 'none';
        }
    </script>
</body>
</html>