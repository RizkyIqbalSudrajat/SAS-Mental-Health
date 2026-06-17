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
    $jam_rutin = [];
    while($r = mysqli_fetch_assoc($q_ket)) { $jam_rutin[] = substr($r['jam'], 0, 5); }

    // Ambil jadwal libur
    $q_libur = mysqli_query($koneksi, "SELECT 1 FROM libur_konsultan WHERE id_konsultan = '$id_k' AND tanggal_libur = '$tgl'");
    $is_libur = mysqli_num_rows($q_libur) > 0;

    // Ambil sesi yang sudah ter-booking
    $q_booked = mysqli_query($koneksi, "SELECT TIME(tanggal_waktu) as waktu FROM sesi_konsultasi WHERE id_konsultan = '$id_k' AND DATE(tanggal_waktu) = '$tgl' AND status_sesi IN ('Pending', 'Approved')");
    $booked_slots = [];
    while($r = mysqli_fetch_assoc($q_booked)) { $booked_slots[] = substr($r['waktu'], 0, 5); }

    $response['is_libur'] = $is_libur;
    
    if (!$is_libur) {
        foreach ($jam_rutin as $waktu) {
            $is_booked = in_array($waktu, $booked_slots);
            $response['slots'][] = [
                'time' => $waktu,
                'disabled' => $is_booked,
                'reason' => $is_booked ? 'Penuh' : ''
            ];
        }
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// =========================================================================
// LOGIKA 1: PROSES PEMBATALAN SESI
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['batalkan_sesi'])) {
    $id_sesi_batal = mysqli_real_escape_string($koneksi, $_POST['id_sesi_batal']);
    
    // Cek tanggal sesi untuk aturan refund
    $q_cek = mysqli_query($koneksi, "SELECT tanggal_waktu FROM sesi_konsultasi WHERE id_sesi = '$id_sesi_batal' AND id_pasien = '$id_pasien'");
    if(mysqli_num_rows($q_cek) > 0) {
        $cek_data = mysqli_fetch_assoc($q_cek);
        $tgl_sesi = date('Y-m-d', strtotime($cek_data['tanggal_waktu']));
        $hari_ini = date('Y-m-d');

        // Batalkan di tabel sesi
        mysqli_query($koneksi, "UPDATE sesi_konsultasi SET status_sesi = 'Cancelled' WHERE id_sesi = '$id_sesi_batal'");

        // Jika batal di hari H, TIDAK DAPAT REFUND. Jika selain hari H, dapat Refund.
        if ($tgl_sesi !== $hari_ini) {
            mysqli_query($koneksi, "UPDATE transaksi SET status_pembayaran = 'Refund' WHERE id_sesi = '$id_sesi_batal'");
            echo "<script>alert('Sesi berhasil dibatalkan. Dana akan diproses untuk refund.'); window.location.href='jadwalkonsultasi.php';</script>";
        } else {
            echo "<script>alert('Sesi berhasil dibatalkan. Karena dibatalkan pada hari H, tidak ada refund dana.'); window.location.href='jadwalkonsultasi.php';</script>";
        }
        exit;
    }
}

// =========================================================================
// LOGIKA 2: PROSES RESCHEDULE SESI
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_reschedule'])) {
    $id_sesi_res = mysqli_real_escape_string($koneksi, $_POST['id_sesi_reschedule']);
    $tgl_baru = mysqli_real_escape_string($koneksi, $_POST['tanggal_baru']);
    $jam_baru = mysqli_real_escape_string($koneksi, $_POST['waktu_baru']);
    
    if(!empty($tgl_baru) && !empty($jam_baru)) {
        $datetime_baru = $tgl_baru . ' ' . $jam_baru . ':00';
        $query_res = "UPDATE sesi_konsultasi SET tanggal_waktu = '$datetime_baru' WHERE id_sesi = '$id_sesi_res' AND id_pasien = '$id_pasien'";
        if (mysqli_query($koneksi, $query_res)) {
            echo "<script>alert('Jadwal berhasil di-reschedule!'); window.location.href='jadwalkonsultasi.php';</script>";
            exit;
        } else {
            echo "<script>alert('Gagal reschedule jadwal.');</script>";
        }
    } else {
        echo "<script>alert('Silakan pilih tanggal dan jam yang tersedia!');</script>";
    }
}

// =========================================================================
// LOGIKA 3: SUBMIT RATING DAN ULASAN
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_rating'])) {
    $id_sesi_rate = mysqli_real_escape_string($koneksi, $_POST['id_sesi_rating']);
    $id_konsul_rate = mysqli_real_escape_string($koneksi, $_POST['id_konsultan_rating']);
    $nilai = mysqli_real_escape_string($koneksi, $_POST['rating_nilai']);
    $ulasan = mysqli_real_escape_string($koneksi, $_POST['ulasan']);

    $q_rate = "INSERT INTO rating (id_sesi, id_pasien, id_konsultan, nilai_rating, ulasan) 
               VALUES ('$id_sesi_rate', '$id_pasien', '$id_konsul_rate', '$nilai', '$ulasan')";
    
    if (mysqli_query($koneksi, $q_rate)) {
        echo "<script>alert('Terima kasih atas ulasan Anda!'); window.location.href='jadwalkonsultasi.php';</script>";
        exit;
    }
}

// =========================================================================
// FETCHING DATA UNTUK KALENDER (DOTS) BULAN INI
// =========================================================================
$bulan_sekarang = date('m'); $tahun_sekarang = date('Y');
$nama_bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$teks_bulan_tahun = $nama_bulan[(int)$bulan_sekarang] . ' ' . $tahun_sekarang;

$hari_dalam_bulan = cal_days_in_month(CAL_GREGORIAN, $bulan_sekarang, $tahun_sekarang);
$tanggal_awal_bulan = $tahun_sekarang . '-' . $bulan_sekarang . '-01';
$hari_pertama = date('N', strtotime($tanggal_awal_bulan));

$sesi_per_tanggal = [];
$q_cal = mysqli_query($koneksi, "
    SELECT tanggal_waktu, status_sesi 
    FROM sesi_konsultasi 
    WHERE id_pasien = '$id_pasien' 
    AND MONTH(tanggal_waktu) = '$bulan_sekarang' 
    AND YEAR(tanggal_waktu) = '$tahun_sekarang'
");
while($row_cal = mysqli_fetch_assoc($q_cal)) {
    $date_only = date('Y-m-d', strtotime($row_cal['tanggal_waktu']));
    $status = $row_cal['status_sesi'];
    if(!isset($sesi_per_tanggal[$date_only])) {
        $sesi_per_tanggal[$date_only] = [];
    }
    // Hindari duplikasi dot warna yang sama di tanggal yang sama
    if(!in_array($status, $sesi_per_tanggal[$date_only])) {
        $sesi_per_tanggal[$date_only][] = $status;
    }
}

// =========================================================================
// FETCHING DATA SESI KONSULTASI (DENGAN FILTER BACKEND)
// =========================================================================
$where_clause = "s.id_pasien = '$id_pasien'";

$search = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
$filter_status = isset($_GET['filter_status']) ? mysqli_real_escape_string($koneksi, $_GET['filter_status']) : '';
$filter_tipe = isset($_GET['filter_tipe']) ? mysqli_real_escape_string($koneksi, $_GET['filter_tipe']) : '';

if (!empty($search)) {
    $where_clause .= " AND (u.nama LIKE '%$search%' OR s.keluhan_awal LIKE '%$search%')";
}
if (!empty($filter_status) && $filter_status !== 'Semua') {
    $where_clause .= " AND s.status_sesi = '$filter_status'";
}
if (!empty($filter_tipe) && $filter_tipe !== 'Semua') {
    $where_clause .= " AND s.tipe_sesi = '$filter_tipe'";
}

$query_sesi = "
    SELECT s.*, u.nama as nama_konsultan, u.foto_profil, l.file_laporan, r.id_rating
    FROM sesi_konsultasi s
    JOIN users u ON s.id_konsultan = u.id_user
    LEFT JOIN laporan_sesi l ON s.id_sesi = l.id_sesi
    LEFT JOIN rating r ON s.id_sesi = r.id_sesi
    WHERE $where_clause
    ORDER BY s.tanggal_waktu DESC
";
$result_sesi = mysqli_query($koneksi, $query_sesi);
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
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; display: block; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        
        /* SIDEBAR */
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease;}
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
        .text-muted { color: #64748b; margin-top: 5px; font-size: 0.95rem; }

        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 25px; width: 100%; border: 1px solid #f1f5f9;}
        
        /* KALENDER */
        .calendar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 2px solid #f1f5f9; padding-bottom: 15px;}
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; gap: 8px; }
        .day-name { font-weight: 600; color: #64748b; font-size: 0.9rem; padding: 10px 0; background: #f8fafc; border-radius: 6px;}
        .day { padding: 10px 0 20px 0; font-size: 1rem; color: #1e293b; border-radius: 8px; cursor: pointer; position: relative; border: 1px solid #f1f5f9; transition: 0.2s;}
        .day:hover { background: #f0fdfa; border-color: #5eead4; }
        .day.selected-date { background: #0d9488; color: white; font-weight: bold; border-color: #0d9488; }
        .p-day { color: transparent; border: none; cursor: default;}
        
        /* Multi-Dot untuk Kalender */
        .dots-container { position: absolute; bottom: 6px; left: 0; right: 0; display: flex; justify-content: center; gap: 3px; }
        .dot { height: 6px; width: 6px; border-radius: 50%; }
        .day.selected-date .dot { border: 1px solid white; } /* Agar dot terlihat di background hijau tua */
        .dot-pending { background-color: #f59e0b; } /* Kuning */
        .dot-approved { background-color: #10b981; } /* Hijau */
        .dot-completed { background-color: #0ea5e9; } /* Biru */
        .dot-cancelled { background-color: #ef4444; } /* Merah */

        /* FILTER FORM */
        .filter-form-row { display: flex; gap: 15px; align-items: flex-end; margin-bottom: 25px; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px;}
        .filter-group label { font-size: 0.85rem; font-weight: 600; color: #475569; }
        .filter-group input, .filter-group select { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; background: white; }
        .filter-group input:focus, .filter-group select:focus { border-color: #0d9488; }
        .btn-filter { background: #0d9488; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; height: 42px;}
        .btn-filter:hover { background: #0f766e; }
        .btn-reset { background: #f1f5f9; color: #475569; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; transition: 0.2s; height: 42px; display: inline-flex; align-items: center;}
        
        /* SESSION LIST (PENGGANTI GRID/CARD) */
        .session-list { display: flex; flex-direction: column; gap: 15px; }
        .list-item { background: #ffffff; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 20px; transition: 0.2s; }
        .list-item:hover { border-color: #cbd5e1; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .list-item.completed { opacity: 0.85; background: #f8fafc; }
        
        .list-item-left { display: flex; align-items: center; gap: 15px; width: 250px; flex-shrink: 0; border-right: 1px dashed #cbd5e1; padding-right: 15px;}
        .consultant-avatar { width: 50px; height: 50px; background: #e0f2fe; color: #0369a1; font-weight: 700; font-size: 1.2rem; display: flex; justify-content: center; align-items: center; border-radius: 50%; object-fit: cover; border: 2px solid #cbd5e1; }
        .date-time { display: flex; flex-direction: column; gap: 3px; }
        .date-time strong { color: #1e293b; font-size: 0.95rem; }
        .date-time span { color: #64748b; font-size: 0.85rem; }
        
        .list-item-center { flex-grow: 1; display: flex; flex-direction: column; gap: 5px; }
        .list-item-center h3 { font-size: 1.1rem; color: #1e293b; }
        .list-item-center p { font-size: 0.85rem; color: #64748b; }
        .session-id-tipe { display: flex; gap: 10px; align-items: center; font-size: 0.8rem; font-weight: 600; color: #475569; margin-top: 5px;}
        .session-id-tipe span { background: #f1f5f9; padding: 4px 8px; border-radius: 6px; }

        .list-item-right { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; min-width: 150px; flex-shrink: 0;}
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; width: 100%;}

        /* BADGES & BUTTONS */
        .status-badge { padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; text-align: center; }
        .status-badge.pending { background: #fef3c7; color: #b45309; }
        .status-badge.approved { background: #dcfce7; color: #15803d; }
        .status-badge.completed { background: #e0f2fe; color: #0369a1; }
        .status-badge.cancelled { background: #fee2e2; color: #991b1b; }
        
        .btn-outline-small { background: transparent; border: 1px solid #cbd5e1; color: #475569; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; transition: 0.2s; text-decoration: none; display: inline-block;}
        .btn-outline-small:hover { background: #f1f5f9; color: #1e293b;}
        .btn-primary-small { background: #0d9488; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; transition: 0.2s; }
        .btn-primary-small:hover { background: #0f766e; }
        .btn-danger-small { background: white; color: #ef4444; border: 1px solid #fca5a5; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; transition: 0.2s; }
        .btn-danger-small:hover { background: #fef2f2; border-color: #ef4444; }
        .btn-warning-small { background: white; color: #d97706; border: 1px solid #fcd34d; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; transition: 0.2s; }
        .btn-warning-small:hover { background: #fffbeb; border-color: #f59e0b; }

        /* MODALS */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); z-index: 2000; justify-content: center; align-items: center; }
        .modal-content { background: #ffffff; border-radius: 15px; width: 90%; max-width: 500px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15); display: flex; flex-direction: column; max-height: 90vh;}
        .modal-header { padding: 20px 25px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h2 { font-size: 1.25rem; color: #1e293b; }
        .close-btn { background: none; border: none; font-size: 1.8rem; color: #64748b; cursor: pointer; line-height: 1; }
        .modal-body { padding: 25px; overflow-y: auto; }
        .modal-footer { padding: 15px 25px; border-top: 1px solid #e2e8f0; background: #f8fafc; border-bottom-left-radius: 15px; border-bottom-right-radius: 15px; display: flex; justify-content: flex-end; gap: 10px; }

        .time-slots { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .time-slot { padding: 8px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; cursor: pointer; color: #475569; background: white; transition: 0.2s; }
        .time-slot:hover { border-color: #0d9488; color: #0d9488; }
        .time-slot.active { background: #0d9488; color: white; border-color: #0d9488; }
        .time-slot.disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; border-color: #e2e8f0; }

        .rating-stars { display: flex; gap: 10px; font-size: 2rem; color: #cbd5e1; cursor: pointer; flex-direction: row-reverse; justify-content: flex-end; margin-bottom: 15px;}
        .rating-stars input { display: none; }
        .rating-stars label { cursor: pointer; transition: 0.2s; }
        .rating-stars label:hover, .rating-stars label:hover ~ label, .rating-stars input:checked ~ label { color: #f59e0b; }
        textarea.form-control { width: 100%; height: 100px; padding: 12px; border-radius: 8px; border: 1px solid #cbd5e1; outline: none; font-family: inherit; resize: none; font-size: 0.9rem;}

        /* RESPONSIVE MOBILE */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .table-responsive { width: 100%; overflow-x: auto; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; z-index: 1000; }
            .sidebar.open { left: 0; }
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            .topbar { flex-direction: row; align-items: flex-start; margin-bottom: 20px;}
            .topbar-left { width: 100%; }
            
            .calendar-grid { min-width: 400px; }
            
            /* Responsive List Item */
            .list-item { flex-direction: column; align-items: flex-start; gap: 15px; }
            .list-item-left { border-right: none; border-bottom: 1px dashed #cbd5e1; width: 100%; padding-bottom: 15px; padding-right: 0;}
            .list-item-right { width: 100%; align-items: stretch; }
            .action-buttons { justify-content: stretch; }
            .action-buttons button, .action-buttons a { flex: 1; text-align: center; }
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
                <li class="active"><a href="jadwalkonsultasi.php">🤝 Jadwal Konsultasi</a></li>
                <li><a href="selfmonitoring.php">📊 Self-Monitoring</a></li>
                <li><a href="pesanpasien.php">💬 Pesan (Bisa Anonim)</a></li>
                <li><a href="transaksipasien.php">💳 Tagihan & Riwayat</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Jadwal & Riwayat Konsultasi</h1>
                        <p class="text-muted">Pantau jadwal aktif, reschedule, dan berikan ulasan pada sesi Anda.</p>
                    </div>
                </div>
            </header>

            <div class="card">
                <div class="calendar-header">
                    <h2>Kalender Sesi Bulan Ini</h2>
                    <span style="font-weight: 600; color:#0d9488;"><?php echo $teks_bulan_tahun; ?></span>
                </div>
                <div class="table-responsive">
                    <div class="calendar-grid">
                        <div class="day-name">Senin</div><div class="day-name">Selasa</div><div class="day-name">Rabu</div><div class="day-name">Kamis</div><div class="day-name">Jumat</div><div class="day-name">Sabtu</div><div class="day-name">Minggu</div>
                        <?php
                        for ($i = 1; $i < $hari_pertama; $i++) { echo '<div class="day p-day"></div>'; }
                        for ($day = 1; $day <= $hari_dalam_bulan; $day++) {
                            $full_date = $tahun_sekarang . '-' . str_pad($bulan_sekarang, 2, '0', STR_PAD_LEFT) . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                            
                            $dots_html = '';
                            if(isset($sesi_per_tanggal[$full_date])) {
                                $dots_html .= '<div class="dots-container">';
                                foreach($sesi_per_tanggal[$full_date] as $st) {
                                    $class_dot = 'dot-' . strtolower($st);
                                    $dots_html .= "<span class='dot $class_dot' title='$st'></span>";
                                }
                                $dots_html .= '</div>';
                            }

                            echo "<div class='day calendar-day' data-date='$full_date' onclick=\"filterByDate('$full_date', this)\">$day $dots_html</div>";
                        }
                        ?>
                    </div>
                </div>
                <button onclick="resetDateFilter()" class="btn-outline-small" style="margin-top: 15px; display:none;" id="btnResetDate">Tampilkan Semua Tanggal</button>
            </div>

            <form action="" method="GET" class="filter-form-row">
                <div class="filter-group">
                    <label>Cari Konsultan / Keluhan</label>
                    <input type="text" name="search" placeholder="Ketik kata kunci..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="filter-group">
                    <label>Filter Status</label>
                    <select name="filter_status">
                        <option value="Semua" <?php echo $filter_status === 'Semua' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                        <option value="Approved" <?php echo $filter_status === 'Approved' ? 'selected' : ''; ?>>✅ Approved</option>
                        <option value="Completed" <?php echo $filter_status === 'Completed' ? 'selected' : ''; ?>>🎯 Completed</option>
                        <option value="Cancelled" <?php echo $filter_status === 'Cancelled' ? 'selected' : ''; ?>>❌ Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Filter Tipe Sesi</label>
                    <select name="filter_tipe">
                        <option value="Semua" <?php echo $filter_tipe === 'Semua' ? 'selected' : ''; ?>>Semua Tipe</option>
                        <option value="Online" <?php echo $filter_tipe === 'Online' ? 'selected' : ''; ?>>💻 Online</option>
                        <option value="Onsite" <?php echo $filter_tipe === 'Onsite' ? 'selected' : ''; ?>>🏥 Onsite</option>
                    </select>
                </div>
                <button type="submit" class="btn-filter">Cari & Terapkan</button>
                <a href="jadwalkonsultasi.php" class="btn-reset">Reset</a>
            </form>

            <div class="session-list" id="sessionsList">
                <?php
                if (mysqli_num_rows($result_sesi) > 0) {
                    while ($sesi = mysqli_fetch_assoc($result_sesi)) {
                        $status_lower = strtolower($sesi['status_sesi']);
                        $is_completed = ($status_lower === 'completed' || $status_lower === 'cancelled');
                        
                        $tanggal_saja = date('Y-m-d', strtotime($sesi['tanggal_waktu']));
                        $tanggal_format = date('d M Y', strtotime($sesi['tanggal_waktu']));
                        $waktu_format = date('H:i', strtotime($sesi['tanggal_waktu'])) . ' WIB';
                        
                        $foto_konsultan = !empty($sesi['foto_profil']) ? 'uploads/profil/'.$sesi['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($sesi['nama_konsultan']) . '&background=e0f2fe&color=0369a1';
                        
                        // Menentukan badge HTML berdasarkan status
                        $badge_html = "<span class='status-badge $status_lower'>{$sesi['status_sesi']}</span>";
                ?>
                <div class="list-item session-item <?php echo $is_completed ? 'completed' : ''; ?>" data-date="<?php echo $tanggal_saja; ?>">
                    
                    <div class="list-item-left">
                        <div class="date-time">
                            <strong><?php echo $tanggal_format; ?></strong>
                            <span><?php echo $waktu_format; ?></span>
                        </div>
                        <img src="<?php echo htmlspecialchars($foto_konsultan); ?>" alt="Avatar" class="consultant-avatar" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($sesi['nama_konsultan']); ?>&background=e0f2fe&color=0369a1';">
                    </div>

                    <div class="list-item-center">
                        <h3><?php echo htmlspecialchars($sesi['nama_konsultan']); ?></h3>
                        <p><?php echo htmlspecialchars(mb_strimwidth($sesi['keluhan_awal'], 0, 80, "...")); ?></p>
                        <div class="session-id-tipe">
                            <span>#ID-<?php echo $sesi['id_sesi']; ?></span>
                            <span><?php echo $sesi['tipe_sesi'] == 'Online' ? '💻 Online' : '🏥 Onsite'; ?></span>
                        </div>
                    </div>
                    
                    <div class="list-item-right">
                        <?php echo $badge_html; ?>
                        
                        <div class="action-buttons">
                            <div style="display:none;" id="det_keluhan_<?php echo $sesi['id_sesi']; ?>"><?php echo htmlspecialchars($sesi['keluhan_awal']); ?></div>
                            <div style="display:none;" id="det_catatan_<?php echo $sesi['id_sesi']; ?>"><?php echo htmlspecialchars($sesi['catatan_konsultan'] ?? ''); ?></div>
                            
                            <button class="btn-outline-small" onclick="bukaDetail('<?php echo htmlspecialchars($sesi['nama_konsultan']); ?>', '<?php echo $tanggal_format; ?>', '<?php echo $waktu_format; ?>', '<?php echo $sesi['tipe_sesi']; ?>', '<?php echo $sesi['id_sesi']; ?>', '<?php echo $sesi['file_laporan'] ?? ''; ?>')">Detail</button>
                            
                            <?php if ($status_lower === 'pending' || $status_lower === 'approved'): ?>
                                <button class="btn-warning-small" onclick="bukaReschedule('<?php echo $sesi['id_sesi']; ?>', '<?php echo $sesi['id_konsultan']; ?>')">Reschedule</button>
                                
                                <form action="" method="POST" id="form_batal_<?php echo $sesi['id_sesi']; ?>" style="display:inline;">
                                    <input type="hidden" name="id_sesi_batal" value="<?php echo $sesi['id_sesi']; ?>">
                                    <input type="hidden" name="batalkan_sesi" value="1">
                                    <button type="button" class="btn-danger-small" onclick="konfirmasiBatal('<?php echo $sesi['id_sesi']; ?>', '<?php echo $tanggal_saja; ?>')">Batalkan</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($status_lower === 'completed' && empty($sesi['id_rating'])): ?>
                                <button class="btn-primary-small" onclick="bukaRating('<?php echo $sesi['id_sesi']; ?>', '<?php echo $sesi['id_konsultan']; ?>', '<?php echo htmlspecialchars($sesi['nama_konsultan']); ?>')">Beri Ulasan</button>
                            <?php elseif ($status_lower === 'completed' && !empty($sesi['id_rating'])): ?>
                                <span style="font-size:0.8rem; color:#10b981; font-weight:bold;">✓ Telah Diulas</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php
                    }
                } else {
                    echo "<p style='color: #64748b; text-align: center; padding: 40px; background:white; border-radius:12px; border:1px dashed #cbd5e1;'>Tidak ada jadwal konsultasi yang sesuai filter.</p>";
                }
                ?>
            </div>
        </main>
    </div>

    <div id="detailModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detail Sesi Konsultasi</h2>
                <button class="close-btn" onclick="document.getElementById('detailModal').style.display='none'">&times;</button>
            </div>
            <div class="modal-body">
                <p style="margin-bottom: 5px;"><strong>Konsultan:</strong> <span id="mdl_nama"></span></p>
                <p style="margin-bottom: 5px;"><strong>Jadwal:</strong> <span id="mdl_waktu"></span></p>
                <p style="margin-bottom: 15px;"><strong>Tipe Sesi:</strong> <span id="mdl_tipe"></span></p>
                
                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 15px;">
                    <strong style="color: #475569; font-size: 0.9rem;">Keluhan Awal:</strong>
                    <p id="mdl_keluhan" style="font-size: 0.9rem; margin-top: 5px; color: #334155; font-style: italic;"></p>
                </div>

                <div style="background: #f0fdfa; padding: 15px; border-radius: 8px; border: 1px solid #ccfbf1; margin-bottom: 15px;">
                    <strong style="color: #0d9488; font-size: 0.9rem;">Catatan dari Konsultan:</strong>
                    <p id="mdl_catatan" style="font-size: 0.9rem; margin-top: 5px; color: #115e59;"></p>
                </div>

                <div id="mdl_laporan_container" style="display:none; text-align:center; padding:15px; background:#e0f2fe; border-radius:8px; border:1px dashed #bae6fd;">
                    <strong style="color: #0369a1; display:block; margin-bottom:10px;">Laporan Hasil Sesi (PDF)</strong>
                    <a href="#" id="mdl_link_laporan" target="_blank" class="btn-primary-small" style="text-decoration: none;">Unduh / Lihat Berkas</a>
                </div>
            </div>
        </div>
    </div>

    <div id="rescheduleModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header">
                <h2>Reschedule Jadwal</h2>
                <button class="close-btn" onclick="document.getElementById('rescheduleModal').style.display='none'">&times;</button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <p style="font-size:0.85rem; color:#64748b; margin-bottom:15px;">Pilih tanggal baru untuk melihat slot waktu yang tersedia dari konsultan ini.</p>
                    <input type="hidden" name="id_sesi_reschedule" id="res_id_sesi">
                    <input type="hidden" id="res_id_konsultan">
                    
                    <div style="margin-bottom: 15px;">
                        <label style="font-size: 0.9rem; font-weight: 600; display: block; margin-bottom: 5px;">Tanggal Baru</label>
                        <input type="date" name="tanggal_baru" id="input_tgl_baru" class="form-control" style="width:100%; padding:10px; border-radius:8px; border:1px solid #cbd5e1;" required onchange="cekSlotWaktu()">
                    </div>
                    
                    <div>
                        <label style="font-size: 0.9rem; font-weight: 600; display: block; margin-bottom: 5px;">Pilih Waktu</label>
                        <input type="hidden" name="waktu_baru" id="input_waktu_baru" required>
                        <div class="time-slots" id="slot_container">
                            <p style="font-size: 0.85rem; color: #94a3b8;">Pilih tanggal terlebih dahulu.</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-small" onclick="document.getElementById('rescheduleModal').style.display='none'">Batal</button>
                    <button type="submit" name="submit_reschedule" class="btn-primary-small">Simpan Jadwal Baru</button>
                </div>
            </form>
        </div>
    </div>

    <div id="ratingModal" class="modal-overlay">
        <div class="modal-content" style="max-width: 450px;">
            <div class="modal-header">
                <h2>Beri Ulasan</h2>
                <button class="close-btn" onclick="document.getElementById('ratingModal').style.display='none'">&times;</button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <p style="font-size: 0.9rem; color: #475569; margin-bottom: 10px;">Bagaimana pengalaman sesi Anda dengan <strong id="rate_nama_k"></strong>?</p>
                    
                    <input type="hidden" name="id_sesi_rating" id="rate_id_sesi">
                    <input type="hidden" name="id_konsultan_rating" id="rate_id_konsultan">
                    
                    <div class="rating-stars">
                        <input type="radio" name="rating_nilai" id="star5" value="5" required><label for="star5">★</label>
                        <input type="radio" name="rating_nilai" id="star4" value="4"><label for="star4">★</label>
                        <input type="radio" name="rating_nilai" id="star3" value="3"><label for="star3">★</label>
                        <input type="radio" name="rating_nilai" id="star2" value="2"><label for="star2">★</label>
                        <input type="radio" name="rating_nilai" id="star1" value="1"><label for="star1">★</label>
                    </div>

                    <div>
                        <label style="font-size: 0.9rem; font-weight: 600; display: block; margin-bottom: 5px;">Ulasan Anda (Opsional)</label>
                        <textarea name="ulasan" class="form-control" placeholder="Ceritakan pengalaman Anda di sini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="submit_rating" class="btn-primary-small">Kirim Ulasan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // Peringatan Batal & Refund Rule (Requirement No. 4)
        function konfirmasiBatal(idSesi, tglSesi) {
            // Dapatkan tanggal hari ini format YYYY-MM-DD sesuai zona waktu lokal browser
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            const hariIni = `${yyyy}-${mm}-${dd}`;
            
            let msg = '';
            if (tglSesi === hariIni) {
                msg = 'PERINGATAN: Anda membatalkan sesi pada HARI H (hari yang sama dengan jadwal). Sesuai kebijakan, dana pembayaran TIDAK AKAN DI-REFUND.\n\nApakah Anda yakin tetap ingin membatalkan sesi ini?';
            } else {
                msg = 'Apakah Anda yakin ingin membatalkan sesi ini? Dana akan diproses untuk refund.';
            }

            if (confirm(msg)) {
                document.getElementById('form_batal_' + idSesi).submit();
            }
        }

        // Filter UI Kalender JS
        function filterByDate(dateStr, dayElement) {
            document.querySelectorAll('.calendar-day').forEach(el => el.classList.remove('selected-date'));
            dayElement.classList.add('selected-date');
            document.getElementById('btnResetDate').style.display = 'inline-block';
            
            document.querySelectorAll('.session-item').forEach(card => {
                if(card.getAttribute('data-date') === dateStr) { card.style.display = 'flex'; } 
                else { card.style.display = 'none'; }
            });
        }

        function resetDateFilter() {
            document.querySelectorAll('.calendar-day').forEach(el => el.classList.remove('selected-date'));
            document.getElementById('btnResetDate').style.display = 'none';
            document.querySelectorAll('.session-item').forEach(card => {
                card.style.display = 'flex';
            });
        }

        // JS Detail Modal
        function bukaDetail(nama, tgl, waktu, tipe, idSesi, fileLaporan) {
            document.getElementById('mdl_nama').innerText = nama;
            document.getElementById('mdl_waktu').innerText = tgl + ' | ' + waktu;
            document.getElementById('mdl_tipe').innerText = tipe;
            
            let keluhan = document.getElementById('det_keluhan_' + idSesi).innerText;
            let catatan = document.getElementById('det_catatan_' + idSesi).innerText;
            
            document.getElementById('mdl_keluhan').innerText = keluhan ? `"${keluhan}"` : 'Tidak ada catatan keluhan awal.';
            document.getElementById('mdl_catatan').innerText = catatan ? catatan : 'Konsultan belum memberikan catatan persiapan.';
            
            let contLaporan = document.getElementById('mdl_laporan_container');
            let linkLaporan = document.getElementById('mdl_link_laporan');
            if (fileLaporan !== '') {
                contLaporan.style.display = 'block';
                linkLaporan.href = 'uploads/laporan/' + fileLaporan;
            } else {
                contLaporan.style.display = 'none';
            }

            document.getElementById('detailModal').style.display = 'flex';
        }

        // JS Rating Modal
        function bukaRating(idSesi, idKonsul, namaKonsul) {
            document.getElementById('rate_id_sesi').value = idSesi;
            document.getElementById('rate_id_konsultan').value = idKonsul;
            document.getElementById('rate_nama_k').innerText = namaKonsul;
            document.getElementById('ratingModal').style.display = 'flex';
        }

        // JS Reschedule Modal
        function bukaReschedule(idSesi, idKonsul) {
            document.getElementById('res_id_sesi').value = idSesi;
            document.getElementById('res_id_konsultan').value = idKonsul;
            
            // Set min date ke hari ini
            let today = new Date().toISOString().split('T')[0];
            document.getElementById('input_tgl_baru').setAttribute('min', today);
            
            document.getElementById('rescheduleModal').style.display = 'flex';
        }

        function cekSlotWaktu() {
            let tgl = document.getElementById('input_tgl_baru').value;
            let idK = document.getElementById('res_id_konsultan').value;
            let container = document.getElementById('slot_container');
            
            if(!tgl) return;
            container.innerHTML = '<p style="font-size:0.85rem; color:#64748b;">Mencari slot waktu...</p>';
            
            fetch(`jadwalkonsultasi.php?fetch_slots=1&tanggal=${tgl}&id_konsultan=${idK}`)
            .then(res => res.json())
            .then(data => {
                if(data.is_libur || data.slots.length === 0) {
                    container.innerHTML = '<p style="color:red; font-size:0.85rem; font-weight:bold;">Tutup / Tidak ada jadwal di tanggal ini.</p>'; return;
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