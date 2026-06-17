<?php
session_start();
require 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// PROTEKSI HALAMAN: Hanya Konsultan yang boleh mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Konsultan') {
    header("Location: login.php");
    exit;
}

$id_konsultan = $_SESSION['id_user'];

// =========================================================================
// LOGIKA 1: PROSES UPDATE STATUS SESI KONSULTASI
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_update_status'])) {
    $id_sesi_update = mysqli_real_escape_string($koneksi, $_POST['id_sesi']);
    $status_sesi_baru = mysqli_real_escape_string($koneksi, $_POST['status_sesi_baru']);

    $query_update_status = "UPDATE sesi_konsultasi SET status_sesi = '$status_sesi_baru' WHERE id_sesi = '$id_sesi_update' AND id_konsultan = '$id_konsultan'";
    
    // Logika Refund Otomatis jika Konsultan membatalkan
    if ($status_sesi_baru === 'Cancelled') {
        mysqli_query($koneksi, "UPDATE transaksi SET status_pembayaran = 'Refund' WHERE id_sesi = '$id_sesi_update'");
    }
        
    if (mysqli_query($koneksi, $query_update_status)) {
        echo "<script>alert('Status sesi berhasil diperbarui!'); window.location.href='daftarsesi.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui status sesi.');</script>";
    }
}

// =========================================================================
// LOGIKA 2: PROSES TAMBAH CATATAN KONSULTAN
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_catatan'])) {
    $id_sesi_catatan = mysqli_real_escape_string($koneksi, $_POST['id_sesi_catatan']);
    $catatan_konsultan = mysqli_real_escape_string($koneksi, $_POST['catatan_konsultan']);

    $query_catatan = "UPDATE sesi_konsultasi SET catatan_konsultan = '$catatan_konsultan' WHERE id_sesi = '$id_sesi_catatan' AND id_konsultan = '$id_konsultan'";
    if (mysqli_query($koneksi, $query_catatan)) {
        echo "<script>alert('Catatan berhasil disimpan!'); window.location.href='daftarsesi.php';</script>";
        exit;
    }
}

// =========================================================================
// LOGIKA 3: PROSES TAMBAH LAPORAN (HANYA UPLOAD PDF)
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_laporan'])) {
    $id_sesi_laporan = mysqli_real_escape_string($koneksi, $_POST['id_sesi_laporan']);
    $file_name = '';

    // Proses Upload File PDF
    if (isset($_FILES['file_pdf']) && $_FILES['file_pdf']['error'] === 0) {
        $target_dir = "uploads/laporan/";
        if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $file_ext = strtolower(pathinfo($_FILES["file_pdf"]["name"], PATHINFO_EXTENSION));
        
        if ($file_ext !== 'pdf') {
            echo "<script>alert('Gagal: File laporan harus berformat PDF!'); window.history.back();</script>";
            exit;
        } else {
            $file_name = "laporan_" . $id_sesi_laporan . "_" . time() . ".pdf";
            $target_file = $target_dir . $file_name;
            move_uploaded_file($_FILES["file_pdf"]["tmp_name"], $target_file);
        }

        // Cek laporan
        $cek_laporan = mysqli_query($koneksi, "SELECT id_laporan FROM laporan_sesi WHERE id_sesi = '$id_sesi_laporan'");
        if (mysqli_num_rows($cek_laporan) > 0) {
            $q_laporan = "UPDATE laporan_sesi SET file_laporan = '$file_name' WHERE id_sesi = '$id_sesi_laporan'";
        } else {
            $q_laporan = "INSERT INTO laporan_sesi (id_sesi, isi_laporan, file_laporan) VALUES ('$id_sesi_laporan', '', '$file_name')";
        }

        if (mysqli_query($koneksi, $q_laporan)) {
            echo "<script>alert('Laporan PDF berhasil diunggah!'); window.location.href='daftarsesi.php';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Harap pilih file PDF terlebih dahulu!'); window.history.back();</script>";
        exit;
    }
}

// =========================================================================
// LOGIKA 4: FETCHING DATA SEMUA SESI KONSULTASI (DENGAN FILTER & FOTO PROFIL)
// =========================================================================
$where_clause = "s.id_konsultan = '$id_konsultan'";

$search_nama = isset($_GET['search_nama']) ? mysqli_real_escape_string($koneksi, $_GET['search_nama']) : '';
$filter_tipe = isset($_GET['filter_tipe']) ? mysqli_real_escape_string($koneksi, $_GET['filter_tipe']) : '';
$filter_status = isset($_GET['filter_status']) ? mysqli_real_escape_string($koneksi, $_GET['filter_status']) : '';

if (!empty($search_nama)) {
    $where_clause .= " AND (u.nama LIKE '%$search_nama%' OR s.keluhan_awal LIKE '%$search_nama%')";
}
if (!empty($filter_tipe) && $filter_tipe !== 'Semua') {
    $where_clause .= " AND s.tipe_sesi = '$filter_tipe'";
}
if (!empty($filter_status) && $filter_status !== 'Semua') {
    $where_clause .= " AND s.status_sesi = '$filter_status'";
}

$query_sesi = mysqli_query($koneksi, "
    SELECT s.*, u.nama as nama_pasien, u.email as email_pasien, u.foto_profil as foto_pasien, t.status_pembayaran 
    FROM sesi_konsultasi s
    JOIN users u ON s.id_pasien = u.id_user
    LEFT JOIN transaksi t ON s.id_sesi = t.id_sesi
    WHERE $where_clause
    ORDER BY s.tanggal_waktu ASC
");

// =========================================================================
// LOGIKA 5: PERSIAPAN DATA KALENDER BULAN INI (MULTI DOT)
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
    WHERE id_konsultan = '$id_konsultan' 
    AND MONTH(tanggal_waktu) = '$bulan_sekarang' 
    AND YEAR(tanggal_waktu) = '$tahun_sekarang'
");

while($row_cal = mysqli_fetch_assoc($q_cal)) {
    $date_only = date('Y-m-d', strtotime($row_cal['tanggal_waktu']));
    $status = $row_cal['status_sesi'];
    if(!isset($sesi_per_tanggal[$date_only])) {
        $sesi_per_tanggal[$date_only] = [];
    }
    // Mencegah warna dot ganda pada status yang sama di hari yang sama
    if(!in_array($status, $sesi_per_tanggal[$date_only])) {
        $sesi_per_tanggal[$date_only][] = $status;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Sesi - BAC MentalHealth</title>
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

        /* --- FILTER FORM --- */
        .filter-form-row { display: flex; gap: 15px; align-items: flex-end; margin-bottom: 25px; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; gap: 6px; flex: 1; min-width: 200px;}
        .filter-group label { font-size: 0.85rem; font-weight: 600; color: #475569; }
        .filter-group input, .filter-group select { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; background: white; }
        .filter-group input:focus, .filter-group select:focus { border-color: #0d9488; }
        .btn-filter { background: #0d9488; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.2s; height: 42px;}
        .btn-filter:hover { background: #0f766e; }
        .btn-reset { background: #f1f5f9; color: #475569; text-decoration: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; transition: 0.2s; height: 42px; display: inline-flex; align-items: center;}
        
        /* --- KALENDER (MULTI-DOT) --- */
        .calendar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 2px solid #f1f5f9; padding-bottom: 15px;}
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); text-align: center; gap: 8px; }
        .day-name { font-weight: 600; color: #64748b; font-size: 0.9rem; padding: 10px 0; background: #f8fafc; border-radius: 6px;}
        .day { padding: 10px 0 20px 0; font-size: 1rem; color: #1e293b; border-radius: 8px; cursor: pointer; position: relative; border: 1px solid #f1f5f9; transition: 0.2s;}
        .day:hover { background: #f0fdfa; border-color: #5eead4; }
        .day.selected-date { background: #0d9488; color: white; font-weight: bold; border-color: #0d9488; }
        .p-day { color: transparent; border: none; cursor: default;}
        
        .dots-container { position: absolute; bottom: 6px; left: 0; right: 0; display: flex; justify-content: center; gap: 3px; }
        .dot { height: 6px; width: 6px; border-radius: 50%; }
        .day.selected-date .dot { border: 1px solid white; }
        .dot-pending { background-color: #f59e0b; }
        .dot-approved { background-color: #10b981; }
        .dot-completed { background-color: #0ea5e9; }
        .dot-cancelled { background-color: #ef4444; }

        /* --- FILTER TABS JS --- */
        .filter-container { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-btn { padding: 8px 16px; border-radius: 20px; border: 1px solid #cbd5e1; background: white; color: #475569; font-weight: 600; font-size: 0.85rem; cursor: pointer; transition: 0.2s; }
        .filter-btn.active { background: #1e293b; color: white; border-color: #1e293b; }

        /* --- SESSION LIST (PENGGANTI GRID) --- */
        .session-list { display: flex; flex-direction: column; gap: 15px; }
        .list-item { background: #ffffff; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 20px; transition: 0.2s; }
        .list-item:hover { border-color: #cbd5e1; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .list-item.completed { opacity: 0.85; background: #f8fafc; }
        
        .list-item-left { display: flex; align-items: center; gap: 15px; width: 250px; flex-shrink: 0; border-right: 1px dashed #cbd5e1; padding-right: 15px;}
        .patient-avatar { width: 50px; height: 50px; background: #e0f2fe; color: #0369a1; font-weight: 700; font-size: 1.2rem; display: flex; justify-content: center; align-items: center; border-radius: 50%; object-fit: cover; border: 2px solid #cbd5e1; }
        .date-time { display: flex; flex-direction: column; gap: 3px; }
        .date-time strong { color: #1e293b; font-size: 0.95rem; }
        .date-time span { color: #64748b; font-size: 0.85rem; }
        
        .list-item-center { flex-grow: 1; display: flex; flex-direction: column; gap: 5px; }
        .list-item-center h3 { font-size: 1.1rem; color: #1e293b; }
        .list-item-center p { font-size: 0.85rem; color: #64748b; }
        .session-id-tipe { display: flex; gap: 10px; align-items: center; font-size: 0.8rem; font-weight: 600; color: #475569; margin-top: 5px;}
        .session-id-tipe span { background: #f1f5f9; padding: 4px 8px; border-radius: 6px; }

        .list-item-right { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; min-width: 250px; flex-shrink: 0;}
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; width: 100%;}

        /* --- BUTTONS & BADGES --- */
        .btn-outline-small { background: transparent; border: 1px solid #cbd5e1; color: #475569; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; transition: 0.2s; text-decoration: none; display: inline-block;}
        .btn-outline-small:hover { background: #f1f5f9; color: #1e293b;}
        .btn-primary-small { background: #0d9488; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; transition: 0.2s; }
        .btn-primary-small:hover { background: #0f766e; }
        .btn-warning-small { background: white; color: #d97706; border: 1px solid #fcd34d; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 600; transition: 0.2s; }
        .btn-warning-small:hover { background: #fffbeb; border-color: #f59e0b; }

        /* --- MODAL / POPUP --- */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); z-index: 2000; justify-content: center; align-items: center; }
        .modal-content { background: #ffffff; border-radius: 15px; width: 90%; max-width: 550px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15); animation: slideDown 0.3s ease-out forwards; display: flex; flex-direction: column; max-height: 90vh; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
        .modal-header { padding: 20px 25px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h2 { font-size: 1.25rem; color: #1e293b; }
        .close-btn { background: none; border: none; font-size: 1.8rem; color: #64748b; cursor: pointer; line-height: 1; }
        .close-btn:hover { color: #ef4444; }
        .modal-body { padding: 25px; overflow-y: auto; }
        .profile-summary { display: flex; align-items: center; gap: 15px; margin-bottom: 25px; }
        .info-group { margin-bottom: 20px; }
        .info-group h4 { font-size: 0.95rem; color: #0f766e; margin-bottom: 8px; border-left: 3px solid #0d9488; padding-left: 10px; }
        .info-group p { font-size: 0.9rem; color: #334155; line-height: 1.6; }
        .keluhan-box { background: #f8fafc; border: 1px solid #e2e8f0; padding: 12px 15px; border-radius: 8px; font-style: italic; color: #475569 !important; }
        .modal-footer { padding: 20px 25px; border-top: 1px solid #e2e8f0; background: #f8fafc; border-bottom-left-radius: 15px; border-bottom-right-radius: 15px; display: flex; justify-content: flex-end; gap: 15px; }
        
        textarea.form-control { width: 100%; height: 120px; padding: 12px; border-radius: 8px; border: 1px solid #cbd5e1; outline: none; font-size: 0.9rem; resize: none; font-family: inherit;}
        input[type="file"].form-control { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.9rem; background: white;}

        /* =======================================================
           RESPONSIVE MOBILE CSS
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }
        .table-responsive { width: 100%; overflow-x: auto; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; z-index: 1000; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; margin-top: 0px !important; padding-right: 5px !important; font-size: 1.8rem !important; }
            
            .topbar { flex-direction: row !important; align-items: flex-start !important; justify-content: space-between !important; margin-bottom: 20px !important; position: relative !important; }
            .topbar-left { width: 100%; }
            
            .filter-form-row { flex-direction: column; align-items: stretch; padding: 15px;}
            .filter-group select, .filter-group input { width: 100%; }
            
            .calendar-grid { min-width: 400px; }
            .calendar-grid { font-size: 0.85rem; }
            .day-name { font-size: 0.75rem; padding: 5px 0; }
            .day { padding: 10px 0 20px 0; font-size: 0.9rem; }
            
            /* Responsive List Item */
            .list-item { flex-direction: column; align-items: flex-start; gap: 15px; }
            .list-item-left { border-right: none; border-bottom: 1px dashed #cbd5e1; width: 100%; padding-bottom: 15px; padding-right: 0;}
            .list-item-right { width: 100%; align-items: stretch; }
            .action-buttons { justify-content: stretch; }
            .action-buttons button { flex: 1; text-align: center; }
            
            .modal-content { width: 95%; padding-bottom: 20px; }
            .modal-footer { flex-direction: column; }
            .modal-footer button { width: 100% !important; margin-bottom: 10px; }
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
                <li class="active"><a href="daftarsesi.php">🤝 Daftar Sesi</a></li>
                <li><a href="rekammedis.php">📂 Rekam Medis Pasien</a></li>
                <li><a href="pesankonsultan.php">💬 Pesan & Chat</a></li>
                <li><a href="ratingkonsultan.php">⭐ Rating & Ulasan</a></li>
                <li><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left" style="display: flex; align-items: flex-start; gap: 10px; width: 100%;">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Daftar Sesi Konsultasi</h1>
                        <p class="text-muted">Kelola dan pantau semua jadwal sesi dengan pasien Anda.</p>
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
                    <label>Cari Pasien / Keluhan</label>
                    <input type="text" name="search_nama" placeholder="Masukkan nama atau kata kunci..." value="<?php echo htmlspecialchars($search_nama); ?>">
                </div>
                
                <div class="filter-group">
                    <label>Filter Status</label>
                    <select name="filter_status">
                        <option value="Semua" <?php echo ($filter_status === 'Semua') ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="Pending" <?php echo ($filter_status === 'Pending') ? 'selected' : ''; ?>>⏳ Pending</option>
                        <option value="Approved" <?php echo ($filter_status === 'Approved') ? 'selected' : ''; ?>>✅ Approved</option>
                        <option value="Completed" <?php echo ($filter_status === 'Completed') ? 'selected' : ''; ?>>🎯 Completed</option>
                        <option value="Cancelled" <?php echo ($filter_status === 'Cancelled') ? 'selected' : ''; ?>>❌ Cancelled</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Filter Tipe Sesi</label>
                    <select name="filter_tipe">
                        <option value="Semua" <?php echo ($filter_tipe === 'Semua') ? 'selected' : ''; ?>>Semua Tipe</option>
                        <option value="Online" <?php echo ($filter_tipe === 'Online') ? 'selected' : ''; ?>>💻 Online</option>
                        <option value="Onsite" <?php echo ($filter_tipe === 'Onsite') ? 'selected' : ''; ?>>🏥 Onsite</option>
                    </select>
                </div>

                <button type="submit" class="btn-filter">Cari & Terapkan</button>
                <?php if(!empty($search_nama) || ($filter_tipe !== '' && $filter_tipe !== 'Semua') || ($filter_status !== '' && $filter_status !== 'Semua')): ?>
                    <a href="daftarsesi.php" class="btn-reset">Reset</a>
                <?php endif; ?>
            </form>

            <div class="filter-container">
                <button class="filter-btn active" onclick="filterStatusJs('all', this)">Semua Sesi</button>
                <button class="filter-btn" onclick="filterStatusJs('pending', this)">Menunggu (Pending)</button>
                <button class="filter-btn" onclick="filterStatusJs('approved', this)">Dikonfirmasi</button>
                <button class="filter-btn" onclick="filterStatusJs('completed', this)">Selesai</button>
                <button class="filter-btn" onclick="filterStatusJs('cancelled', this)">Dibatalkan</button>
            </div>

            <div class="session-list">
                <?php
                if (mysqli_num_rows($query_sesi) > 0) {
                    while ($sesi = mysqli_fetch_assoc($query_sesi)) {
                        $status_lower = strtolower($sesi['status_sesi']);
                        $is_completed = ($status_lower === 'completed' || $status_lower === 'cancelled');
                        
                        $tanggal_format = date('d M Y', strtotime($sesi['tanggal_waktu']));
                        $waktu_format = date('H:i', strtotime($sesi['tanggal_waktu'])) . ' WIB';
                        $tanggal_saja = date('Y-m-d', strtotime($sesi['tanggal_waktu']));
                        
                        $foto_pasien = !empty($sesi['foto_pasien']) ? 'uploads/profil/' . $sesi['foto_pasien'] : 'https://ui-avatars.com/api/?name=' . urlencode($sesi['nama_pasien']) . '&background=e0f2fe&color=0369a1';
                        
                        $safe_keluhan = htmlspecialchars($sesi['keluhan_awal'] ?? '', ENT_QUOTES, 'UTF-8');
                        $safe_catatan = htmlspecialchars($sesi['catatan_konsultan'] ?? '', ENT_QUOTES, 'UTF-8');
                ?>
                <div class="list-item session-item <?php echo $is_completed ? 'completed' : ''; ?>" data-status="<?php echo $status_lower; ?>" data-date="<?php echo $tanggal_saja; ?>">
                    
                    <div class="list-item-left">
                        <div class="date-time">
                            <strong><?php echo $tanggal_format; ?></strong>
                            <span><?php echo $waktu_format; ?></span>
                        </div>
                        <img src="<?php echo htmlspecialchars($foto_pasien); ?>" alt="Avatar" class="patient-avatar" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($sesi['nama_pasien']); ?>&background=e0f2fe&color=0369a1';">
                    </div>

                    <div class="list-item-center">
                        <h3><?php echo htmlspecialchars($sesi['nama_pasien']); ?></h3>
                        <p>Keluhan: <?php echo htmlspecialchars(mb_strimwidth($sesi['keluhan_awal'] ?? '-', 0, 70, "...")); ?></p>
                        <div class="session-id-tipe">
                            <span>#ID-<?php echo $sesi['id_sesi']; ?></span>
                            <span><?php echo $sesi['tipe_sesi'] == 'Online' ? '💻 Online' : '🏥 Onsite'; ?></span>
                        </div>
                    </div>
                    
                    <div class="list-item-right">
                        <form action="" method="POST" style="width: 100%; margin-bottom: 10px;">
                            <input type="hidden" name="id_sesi" value="<?php echo $sesi['id_sesi']; ?>">
                            <select name="status_sesi_baru" class="status-select" onchange="this.form.submit()" style="width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-weight: 600; font-size: 0.8rem; background: #f8fafc; color: #475569; outline:none;">
                                <option value="Pending" <?php echo $status_lower === 'pending' ? 'selected' : ''; ?>>⏳ Menunggu (Pending)</option>
                                <option value="Approved" <?php echo $status_lower === 'approved' ? 'selected' : ''; ?>>✅ Dikonfirmasi (Approved)</option>
                                <option value="Completed" <?php echo $status_lower === 'completed' ? 'selected' : ''; ?>>🎯 Selesai (Completed)</option>
                                <option value="Cancelled" <?php echo $status_lower === 'cancelled' ? 'selected' : ''; ?>>❌ Dibatalkan (Cancelled)</option>
                            </select>
                            <input type="hidden" name="submit_update_status" value="1">
                        </form>

                        <div class="action-buttons">
                            <button class="btn-outline-small" onclick="bukaPopupDetail('<?php echo addslashes(htmlspecialchars($sesi['nama_pasien'])); ?>', 'P-<?php echo $sesi['id_pasien']; ?>', '<?php echo $tanggal_format; ?>', '<?php echo $waktu_format; ?>', '<?php echo htmlspecialchars($sesi['tipe_sesi']); ?>', '<?php echo htmlspecialchars($sesi['status_pembayaran'] ? $sesi['status_pembayaran'] : 'Unpaid'); ?>', '<?php echo $safe_keluhan; ?>', '<?php echo $foto_pasien; ?>')">
                                Lihat Detail
                            </button>
                            
                            <?php if ($status_lower === 'approved' || $status_lower === 'completed'): ?>
                                <button class="btn-warning-small" onclick="bukaPopupCatatan('<?php echo $sesi['id_sesi']; ?>', '<?php echo $safe_catatan; ?>')">
                                    Catatan
                                </button>
                            <?php endif; ?>
                            
                            <?php if ($status_lower === 'completed'): ?>
                                <button class="btn-primary-small" onclick="bukaPopupLaporan('<?php echo htmlspecialchars($sesi['nama_pasien']); ?>', '<?php echo $sesi['id_sesi']; ?>')">
                                    Laporan PDF
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php
                    }
                } else {
                    echo "<p style='color: #64748b; text-align: center; padding: 40px; background:white; border-radius:12px; border:1px dashed #cbd5e1;'>Tidak ada jadwal sesi yang ditemukan.</p>";
                }
                ?>
            </div>
        </main>
    </div>

    <!-- MODAL DETAIL -->
    <div id="popupDetail" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detail Sesi Pasien</h2>
                <button class="close-btn" onclick="tutupPopupDetail()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="profile-summary">
                    <div class="patient-avatar" id="lbl_detail_avatar" style="width: 60px; height: 60px; padding: 0; border: none; background: none;"></div>
                    <div>
                        <h3 style="font-size: 1.2rem; color:#1e293b;" id="lbl_detail_nama">Nama Pasien</h3>
                        <p style="color: #64748b; font-size: 0.9rem;" id="lbl_detail_id">ID Pasien</p>
                    </div>
                </div>

                <div class="info-group">
                    <h4>Informasi Pemesanan</h4>
                    <p><strong>Tanggal Sesi:</strong> <span id="lbl_detail_tgl"></span></p>
                    <p><strong>Waktu Sesi:</strong> <span id="lbl_detail_waktu"></span></p>
                    <p><strong>Tipe Sesi:</strong> <span id="lbl_detail_tipe"></span></p>
                    <p><strong>Status Pembayaran:</strong> <span id="lbl_detail_bayar" style="font-weight:bold;"></span></p>
                </div>

                <div class="info-group">
                    <h4>Keluhan Awal Pasien (Pre-Assessment)</h4>
                    <p class="keluhan-box" id="lbl_detail_keluhan">"Keluhan"</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-outline-small" onclick="tutupPopupDetail()">Tutup</button>
            </div>
        </div>
    </div>

    <!-- MODAL CATATAN -->
    <div id="popupCatatan" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>Catatan Persiapan Sesi</h2>
                <button class="close-btn" onclick="document.getElementById('popupCatatan').style.display='none'">&times;</button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id_sesi_catatan" id="id_sesi_catatan">
                    <div class="info-group">
                        <label style="font-size:0.9rem; font-weight:600; color:#475569; margin-bottom:5px; display:block;">Catatan Pribadi Konsultan (Terkait Pasien Ini)</label>
                        <textarea name="catatan_konsultan" id="catatan_konsultan_text" class="form-control" placeholder="Ketik catatan persiapan atau diagnosa awal di sini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-small" onclick="document.getElementById('popupCatatan').style.display='none'">Batal</button>
                    <button type="submit" name="submit_catatan" class="btn-warning-small" style="background:#f59e0b; color:white; border:none;">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL LAPORAN -->
    <div id="popupLaporan" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>Unggah File Laporan Sesi</h2>
                <button class="close-btn" onclick="tutupPopupLaporan()">&times;</button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div style="margin-bottom: 15px; background: #f0fdfa; padding: 15px; border-radius: 8px; border: 1px solid #ccfbf1;">
                        <p><strong>Pasien:</strong> <span id="lbl_laporan_nama"></span></p>
                        <p><strong>ID Sesi:</strong> #<span id="lbl_laporan_idsesi"></span></p>
                    </div>
                    
                    <input type="hidden" name="id_sesi_laporan" id="id_sesi_laporan_input">
                    
                    <div class="info-group" style="margin-bottom: 0;">
                        <label style="font-size:0.9rem; font-weight:600; color:#475569; display:block; margin-bottom:5px;">Unggah File Laporan (.PDF)</label>
                        <input type="file" name="file_pdf" class="form-control" accept=".pdf" required>
                        <small style="color: #94a3b8; font-size: 0.8rem; margin-top:5px; display:block;">File ini akan disimpan di database dan akan muncul di detail histori pasien.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-small" onclick="tutupPopupLaporan()">Batal</button>
                    <button type="submit" name="submit_laporan" class="btn-primary-small" style="background:#0ea5e9;">Simpan & Unggah</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Logika Sidebar Mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // Fitur Filter Status via JS Tab
        function filterStatusJs(status, btnElement) {
            document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');
            
            document.querySelectorAll('.session-item').forEach(card => {
                if(status === 'all' || card.getAttribute('data-status') === status) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
            resetDateFilter(false); 
        }

        // Fitur Klik Tanggal Kalender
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

        // Fungsi Buka Modal
        function bukaPopupDetail(nama, id, tgl, waktu, tipe, bayar, keluhanRaw, foto) {
            document.getElementById("lbl_detail_avatar").innerHTML = `<img src="${foto}" alt="Avatar" style="width:100%; height:100%; object-fit:cover; border-radius:50%; border: 2px solid #0ea5e9;">`;
            document.getElementById("lbl_detail_nama").innerText = nama;
            document.getElementById("lbl_detail_id").innerText = id;
            document.getElementById("lbl_detail_tgl").innerText = tgl;
            document.getElementById("lbl_detail_waktu").innerText = waktu;
            document.getElementById("lbl_detail_tipe").innerText = tipe;
            
            let statusBayar = document.getElementById("lbl_detail_bayar");
            statusBayar.innerText = bayar === 'Success' ? 'Lunas' : 'Belum Lunas';
            statusBayar.style.color = bayar === 'Success' ? '#15803d' : '#991b1b';

            document.getElementById("lbl_detail_keluhan").innerText = keluhanRaw ? `"${keluhanRaw}"` : '"Tidak ada catatan keluhan."';
            document.getElementById("popupDetail").style.display = "flex";
        }

        function tutupPopupDetail() { document.getElementById("popupDetail").style.display = "none"; }

        function bukaPopupCatatan(idSesi, isiCatatan) {
            document.getElementById("id_sesi_catatan").value = idSesi;
            document.getElementById("catatan_konsultan_text").value = isiCatatan;
            document.getElementById("popupCatatan").style.display = "flex";
        }
        function tutupPopupCatatan() { document.getElementById("popupCatatan").style.display = "none"; }

        function bukaPopupLaporan(nama, idSesi) {
            document.getElementById("lbl_laporan_nama").innerText = nama;
            document.getElementById("lbl_laporan_idsesi").innerText = idSesi;
            document.getElementById("id_sesi_laporan_input").value = idSesi;
            document.getElementById("popupLaporan").style.display = "flex";
        }
        function tutupPopupLaporan() { document.getElementById("popupLaporan").style.display = "none"; }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.style.display = "none";
            }
        }
    </script>
</body>
</html>