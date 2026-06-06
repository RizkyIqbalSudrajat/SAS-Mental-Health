<?php
session_start();
require 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// PROTEKSI HALAMAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pasien') {
    header("Location: login.php");
    exit;
}

$id_pasien = $_SESSION['id_user'];

// =========================================================================
// API ENDPOINT: MENCARI SLOT WAKTU UNTUK RESCHEDULE (AJAX)
// =========================================================================
if (isset($_GET['fetch_slots'])) {
    $id_k = mysqli_real_escape_string($koneksi, $_GET['id_konsultan']);
    $tgl = mysqli_real_escape_string($koneksi, $_GET['tanggal']);
    
    $hari_inggris = date('l', strtotime($tgl));
    $translate_hari = ['Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu', 'Sunday'=>'Minggu'];
    $hari_indo = $translate_hari[$hari_inggris];

    $response = ['slots' => []];

    if(empty($id_k) || empty($tgl)) { echo json_encode($response); exit; }

    // Ambil jam ketersediaan rutin
    $q_ket = mysqli_query($koneksi, "SELECT jam FROM ketersediaan_konsultan WHERE id_konsultan = '$id_k' AND hari = '$hari_indo'");
    $all_slots = [];
    while($r = mysqli_fetch_assoc($q_ket)) { $all_slots[] = date('H:i', strtotime($r['jam'])); }

    // Cek libur seharian
    $q_libur_full = mysqli_query($koneksi, "SELECT * FROM libur_konsultan WHERE id_konsultan = '$id_k' AND tanggal = '$tgl' AND jam IS NULL");
    if (mysqli_num_rows($q_libur_full) > 0) { echo json_encode($response); exit; }

    // Cek libur parsial
    $libur_partial = [];
    $q_libur_part = mysqli_query($koneksi, "SELECT jam FROM libur_konsultan WHERE id_konsultan = '$id_k' AND tanggal = '$tgl' AND jam IS NOT NULL");
    while($r = mysqli_fetch_assoc($q_libur_part)) { $libur_partial[] = date('H:i', strtotime($r['jam'])); }

    // Cek booking orang lain
    $booked = [];
    $q_booked = mysqli_query($koneksi, "SELECT DATE_FORMAT(tanggal_waktu, '%H:%i') as jam_booking FROM sesi_konsultasi WHERE id_konsultan = '$id_k' AND DATE(tanggal_waktu) = '$tgl' AND status_sesi IN ('Pending', 'Approved', 'Ongoing')");
    while($r = mysqli_fetch_assoc($q_booked)) { $booked[] = $r['jam_booking']; }

    $current_time = time();
    $prefix_tgl = $tgl . ' ';

    foreach($all_slots as $slot) {
        $is_disabled = false; $reason = "";
        $slot_time = strtotime($prefix_tgl . $slot . ':00');
        
        if ($slot_time < $current_time) { $is_disabled = true; $reason = "Berlalu"; }
        elseif (in_array($slot, $libur_partial)) { $is_disabled = true; $reason = "Libur"; }
        elseif (in_array($slot, $booked)) { $is_disabled = true; $reason = "Penuh"; }

        $response['slots'][] = ['time' => $slot, 'disabled' => $is_disabled, 'reason' => $reason];
    }
    
    header('Content-Type: application/json');
    echo json_encode($response); exit;
}

// =========================================================================
// PROSES FORM BATALKAN SESI (UPDATE STATUS KE CANCELLED & REFUND)
// =========================================================================
if (isset($_POST['cancel_sesi'])) {
    $id_sesi_batal = mysqli_real_escape_string($koneksi, $_POST['id_sesi_hapus']);
    
    // Mulai transaksi database agar kedua tabel ter-update bersamaan
    mysqli_begin_transaction($koneksi);
    
    try {
        // 1. Ubah status sesi menjadi Cancelled
        mysqli_query($koneksi, "UPDATE sesi_konsultasi SET status_sesi = 'Cancelled' WHERE id_sesi = '$id_sesi_batal' AND id_pasien = '$id_pasien'");
        
        // 2. Ubah status transaksi menjadi Refund
        mysqli_query($koneksi, "UPDATE transaksi SET status_pembayaran = 'Refund' WHERE id_sesi = '$id_sesi_batal'");
        
        // Komit perubahan
        mysqli_commit($koneksi);
        
        echo "<script>alert('Sesi berhasil dibatalkan. Status transaksi Anda telah berubah menjadi Refund.'); window.location.href = 'jadwalkonsultasi.php';</script>"; 
        exit;
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        echo "<script>alert('Terjadi kesalahan saat membatalkan sesi.');</script>";
    }
}

// =========================================================================
// PROSES FORM RESCHEDULE
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_reschedule'])) {
    $id_sesi_edit = mysqli_real_escape_string($koneksi, $_POST['id_sesi']);
    $tanggal_baru = mysqli_real_escape_string($koneksi, $_POST['tanggal_baru']);
    $waktu_baru = mysqli_real_escape_string($koneksi, $_POST['waktu_baru']);
    $tipe_baru = mysqli_real_escape_string($koneksi, $_POST['tipe_sesi_baru']);

    if(empty($waktu_baru)) {
        echo "<script>alert('Gagal: Jam Sesi Baru kosong!'); window.history.back();</script>"; exit;
    }

    $tanggal_waktu_baru = $tanggal_baru . ' ' . $waktu_baru . ':00';

    if (strtotime($tanggal_waktu_baru) < time()) {
        echo "<script>alert('Gagal: Waktu sudah berlalu!');</script>";
    } else {
        $query_update = "UPDATE sesi_konsultasi SET tanggal_waktu = '$tanggal_waktu_baru', tipe_sesi = '$tipe_baru', status_sesi = 'Pending' WHERE id_sesi = '$id_sesi_edit' AND id_pasien = '$id_pasien'";
        if (mysqli_query($koneksi, $query_update)) {
            echo "<script>alert('Berhasil Reschedule! Menunggu konfirmasi admin.'); window.location.href = 'jadwalkonsultasi.php';</script>"; exit;
        }
    }
}

// =========================================================================
// PROSES FORM RATING
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_rating'])) {
    $id_sesi_rating = mysqli_real_escape_string($koneksi, $_POST['id_sesi_rating']);
    $id_konsultan_rating = mysqli_real_escape_string($koneksi, $_POST['id_konsultan_rating']);
    $nilai_rating = mysqli_real_escape_string($koneksi, $_POST['rating_bintang']);
    $ulasan = mysqli_real_escape_string($koneksi, $_POST['ulasan_rating']);

    $q_insert_rating = "INSERT INTO rating (id_sesi, id_pasien, id_konsultan, nilai_rating, ulasan) VALUES ('$id_sesi_rating', '$id_pasien', '$id_konsultan_rating', '$nilai_rating', '$ulasan')";
    if (mysqli_query($koneksi, $q_insert_rating)) {
        echo "<script>alert('Terima kasih! Penilaian Anda berhasil dikirim.'); window.location.href = 'jadwalkonsultasi.php';</script>"; exit;
    }
}

// =========================================================================
// FETCHING SEMUA SESI PASIEN (Join Laporan & Rating)
// =========================================================================
$q_semua_sesi = mysqli_query($koneksi, "
    SELECT s.*, u.nama as nama_konsultan, t.status_pembayaran, 
           l.isi_laporan, r.nilai_rating 
    FROM sesi_konsultasi s 
    LEFT JOIN users u ON s.id_konsultan = u.id_user 
    LEFT JOIN transaksi t ON s.id_sesi = t.id_sesi
    LEFT JOIN laporan_sesi l ON s.id_sesi = l.id_sesi
    LEFT JOIN rating r ON s.id_sesi = r.id_sesi
    WHERE s.id_pasien = '$id_pasien'
    ORDER BY s.tanggal_waktu ASC
");

// Logika Kalender
$bulan_sekarang = date('m'); $tahun_sekarang = date('Y');
$nama_bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$teks_bulan_tahun = $nama_bulan[(int)$bulan_sekarang] . ' ' . $tahun_sekarang;
$hari_dalam_bulan = cal_days_in_month(CAL_GREGORIAN, $bulan_sekarang, $tahun_sekarang);
$tanggal_awal_bulan = $tahun_sekarang . '-' . $bulan_sekarang . '-01';
$hari_pertama = date('N', strtotime($tanggal_awal_bulan));

$tanggal_sesi_array = [];
$q_kalender = mysqli_query($koneksi, "SELECT DATE(tanggal_waktu) as tgl FROM sesi_konsultasi WHERE id_pasien = '$id_pasien' AND MONTH(tanggal_waktu) = '$bulan_sekarang' AND YEAR(tanggal_waktu) = '$tahun_sekarang'");
while($row = mysqli_fetch_assoc($q_kalender)){ $tanggal_sesi_array[] = (int)date('j', strtotime($row['tgl'])); }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Konsultasi - BAC MentalHealth</title>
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
                <a href="index.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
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
                if (mysqli_num_rows($q_semua_sesi) > 0) {
                    while($sesi = mysqli_fetch_assoc($q_semua_sesi)) {
                        $nama_dokter = !empty($sesi['nama_konsultan']) ? htmlspecialchars($sesi['nama_konsultan']) : 'Menunggu Admin..';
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
                                <button class="btn-small btn-blue" onclick="bukaModalReschedule('<?php echo $id_s; ?>', '<?php echo $sesi['id_konsultan']; ?>', '<?php echo $tgl_only; ?>', '<?php echo $sesi['tipe_sesi']; ?>')">Reschedule</button>
                                
                                <form action="" method="POST" style="flex: 1;" onsubmit="return confirm('Yakin ingin membatalkan sesi ini? Status transaksi akan berubah menjadi Refund.');">
                                    <input type="hidden" name="id_sesi_hapus" value="<?php echo $id_s; ?>">
                                    <button type="submit" name="cancel_sesi" class="btn-small btn-danger" style="width: 100%;">Batalkan</button>
                                </form>
                            <?php elseif($sesi['status_sesi'] == 'Completed'): ?>
                                <?php if(empty($sesi['nilai_rating'])): ?>
                                    <button class="btn-small btn-green" style="width: 100%;" onclick="bukaModalRating('<?php echo $id_s; ?>', '<?php echo $sesi['id_konsultan']; ?>')">⭐ Beri Rating</button>
                                <?php else: ?>
                                    <button class="btn-small btn-outline" style="width: 100%; cursor: default; background: #f0fdfa; color: #0d9488; border-color: #0d9488;">⭐ Dinilai (<?php echo $sesi['nilai_rating']; ?>/5)</button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php } } else { echo "<p style='grid-column: 1 / -1; text-align: center; padding: 40px; color: #64748b;'>Belum ada riwayat atau jadwal sesi.</p>"; } ?>
            </div>
        </main>
    </div>

    <div class="modal-overlay" id="rescheduleModal">
        <div class="modal-box">
            <h3 style="font-size: 1.3rem; margin-bottom: 10px;">Atur Ulang Jadwal Sesi</h3>
            <form action="" method="POST">
                <input type="hidden" name="id_sesi" id="modal_id_sesi">
                <input type="hidden" id="modal_id_konsultan">
                <input type="hidden" name="waktu_baru" id="input_waktu_baru">

                <div style="margin-bottom: 15px;">
                    <label style="font-size: 0.85rem; font-weight:bold; display:block; margin-bottom:5px;">Tanggal Baru</label>
                    <input type="date" name="tanggal_baru" id="modal_tanggal_baru" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;" required min="<?php echo date('Y-m-d'); ?>" onchange="fetchJamReschedule()">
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

    <div class="modal-overlay" id="ratingModal">
        <div class="modal-box" style="text-align: center;">
            <h3 style="font-size: 1.3rem; margin-bottom: 5px;">Beri Penilaian</h3>
            <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 20px;">Bagaimana pengalaman sesi Anda dengan konsultan?</p>
            
            <form action="" method="POST">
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
            if(idKonsultan && tglLama) { fetchJamReschedule(); }
        }

        function fetchJamReschedule() {
            let idK = document.getElementById('modal_id_konsultan').value;
            let tgl = document.getElementById('modal_tanggal_baru').value;
            let container = document.getElementById('container_jam_reschedule');
            document.getElementById('input_waktu_baru').value = '';
            
            if(!idK) { container.innerHTML = '<p style="color:red; font-size:0.85rem;">Error: Konsultan belum diplot.</p>'; return; }
            if(!tgl) return;

            container.innerHTML = '<p style="font-size:0.85rem; color:#0ea5e9;">Mengecek jadwal database...</p>';
            fetch(`jadwalkonsultasi.php?fetch_slots=1&id_konsultan=${idK}&tanggal=${tgl}`)
            .then(res => res.json())
            .then(data => {
                if(data.slots.length === 0) {
                    container.innerHTML = '<p style="color:red; font-size:0.85rem; font-weight:bold;">Tutup / Libur Penuh di tanggal ini.</p>'; return;
                }
                let html = '';
                data.slots.forEach(slot => {
                    if(slot.disabled) { html += `<div class="time-slot disabled">${slot.time} (${slot.reason})</div>`; } 
                    else { html += `<div class="time-slot slot-clickable" onclick="pilihJamReschedule(this, '${slot.time}')">${slot.time}</div>`; }
                });
                container.innerHTML = html;
            }).catch(err => container.innerHTML = '<p style="color:red; font-size:0.85rem;">Gagal memuat waktu.</p>');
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