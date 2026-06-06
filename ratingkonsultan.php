<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Konsultan') {
    header("Location: login.php");
    exit;
}

$id_konsultan = $_SESSION['id_user'];
$nama_konsultan = $_SESSION['nama'];

// --- 1. MENGAMBIL FOTO PROFIL KONSULTAN ---
$q_user = mysqli_query($koneksi, "SELECT foto_profil FROM users WHERE id_user = '$id_konsultan'");
$user_data = mysqli_fetch_assoc($q_user);
$foto_profil = !empty($user_data['foto_profil']) ? $user_data['foto_profil'] : 'default_avatar.png';

// --- 2. AKUMULASI TOTAL RATING ---
// Menghitung rata-rata nilai dan total orang yang memberikan rating
$q_agg = mysqli_query($koneksi, "
    SELECT AVG(nilai_rating) as rata_rata, COUNT(id_rating) as total_ulasan 
    FROM rating 
    WHERE id_konsultan = '$id_konsultan'
");
$agg_data = mysqli_fetch_assoc($q_agg);
$rata_rata = $agg_data['rata_rata'] ? number_format($agg_data['rata_rata'], 1) : "0.0";
$total_ulasan = $agg_data['total_ulasan'] ? $agg_data['total_ulasan'] : 0;

// --- 3. FILTERING DAFTAR RATING ---
$where_clause = "r.id_konsultan = '$id_konsultan'";

$search_nama = isset($_GET['search_nama']) ? mysqli_real_escape_string($koneksi, $_GET['search_nama']) : '';
$filter_tanggal = isset($_GET['filter_tanggal']) ? mysqli_real_escape_string($koneksi, $_GET['filter_tanggal']) : '';
$filter_jam = isset($_GET['filter_jam']) ? mysqli_real_escape_string($koneksi, $_GET['filter_jam']) : '';

if (!empty($search_nama)) {
    $where_clause .= " AND u.nama LIKE '%$search_nama%'";
}
if (!empty($filter_tanggal)) {
    $where_clause .= " AND DATE(s.tanggal_waktu) = '$filter_tanggal'";
}
if (!empty($filter_jam)) {
    // Menggunakan LIKE pada jam (contoh filter "10:00")
    $where_clause .= " AND TIME(s.tanggal_waktu) LIKE '%$filter_jam%'";
}

$q_ratings = mysqli_query($koneksi, "
    SELECT r.nilai_rating, r.ulasan, r.tanggal_rating, 
           u.nama as nama_pasien, u.foto_profil as foto_pasien, 
           s.tanggal_waktu
    FROM rating r
    JOIN users u ON r.id_pasien = u.id_user
    JOIN sesi_konsultasi s ON r.id_sesi = s.id_sesi
    WHERE $where_clause
    ORDER BY r.tanggal_rating DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rating & Ulasan - BAC MentalHealth</title>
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
            z-index: 1000; /* Ditambah z-index */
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

        /* CARDS */
        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            margin-bottom: 25px;
            border: 1px solid #f1f5f9;
        }

        /* AGGREGATE SUMMARY */
        .summary-box {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .score-big {
            font-size: 4.5rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1;
        }

        .stars-big {
            font-size: 1.8rem;
            color: #f59e0b;
            margin-bottom: 5px;
            letter-spacing: 2px;
        }

        .total-text {
            color: #64748b;
            font-size: 1rem;
            font-weight: 500;
        }

        /* FILTER BAR */
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
            flex: 1;
            min-width: 200px;
        }

        .form-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
        }

        .form-group input {
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            outline: none;
        }

        .form-group input:focus {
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

        /* REVIEWS LIST */
        .review-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .review-item {
            padding-bottom: 20px;
            border-bottom: 1px dashed #e2e8f0;
        }

        .review-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .reviewer-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .reviewer-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            background: #e0f2fe;
            color: #0369a1;
            font-weight: bold;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 1.1rem;
        }

        .reviewer-info h3 {
            font-size: 1.05rem;
            color: #1e293b;
            margin-bottom: 3px;
        }

        .reviewer-info p {
            font-size: 0.8rem;
            color: #64748b;
        }

        .review-stars {
            font-size: 1rem;
            color: #f59e0b;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }

        .review-text {
            font-size: 0.95rem;
            color: #334155;
            line-height: 1.6;
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #f1f5f9;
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
            
            /* Summary Box Responsive */
            .summary-box { flex-direction: column; align-items: flex-start; gap: 15px; }
            .score-big { font-size: 3.5rem; }
            
            /* Filter Form Responsive */
            .filter-form { flex-direction: column; align-items: stretch; }
            .form-group input { width: 100%; }
            
            /* Review Item Responsive */
            .review-header { flex-direction: column; gap: 10px; }
            .review-header > div:last-child { text-align: left !important; }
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
                <li class="active"><a href="ratingkonsultan.php">⭐ Rating & Ulasan</a></li>
                <li><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
            </ul>
            <div class="sidebar-footer"><a href="index.php" class="logout-btn">🚪 Keluar</a></div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Rating & Ulasan</h1>
                        <p class="text-muted">Pantau tingkat kepuasan pasien berdasarkan sesi yang telah diselesaikan.</p>
                    </div>
                </div>
            </header>

            <div class="card summary-box">
                <div class="score-big"><?php echo $rata_rata; ?></div>
                <div>
                    <div class="stars-big">
                        <?php
                        // Mencetak bintang secara visual (pembulatan rata-rata)
                        $bintang_penuh = round($rata_rata);
                        for ($i = 1; $i <= 5; $i++) {
                            echo ($i <= $bintang_penuh) ? '★' : '☆';
                        }
                        ?>
                    </div>
                    <div class="total-text">Berdasarkan dari <b><?php echo $total_ulasan; ?></b> orang pasien.</div>
                </div>
            </div>

            <div class="card">
                <form action="" method="GET" class="filter-form">
                    <div class="form-group">
                        <label>Cari Nama Pasien</label>
                        <input type="text" name="search_nama" placeholder="Masukkan nama..." value="<?php echo htmlspecialchars($search_nama); ?>">
                    </div>
                    <div class="form-group">
                        <label>Filter Tanggal Sesi</label>
                        <input type="date" name="filter_tanggal" value="<?php echo htmlspecialchars($filter_tanggal); ?>">
                    </div>
                    <div class="form-group">
                        <label>Filter Jam Sesi</label>
                        <input type="time" name="filter_jam" value="<?php echo htmlspecialchars($filter_jam); ?>">
                    </div>

                    <button type="submit" class="btn-filter">Terapkan Filter</button>
                    <?php if (!empty($search_nama) || !empty($filter_tanggal) || !empty($filter_jam)): ?>
                        <a href="ratingkonsultan.php" class="btn-reset">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="card">
                <h2 style="font-size: 1.2rem; color: #1e293b; margin-bottom: 20px; border-bottom: 2px solid #f1f5f9; padding-bottom: 15px;">Riwayat Ulasan Terbaru</h2>

                <div class="review-list">
                    <?php
                    if (mysqli_num_rows($q_ratings) > 0) {
                        while ($row = mysqli_fetch_assoc($q_ratings)) {
                            $tgl_sesi = date('d M Y', strtotime($row['tanggal_waktu']));
                            $jam_sesi = date('H:i', strtotime($row['tanggal_waktu'])) . ' WIB';
                            $tgl_rating = date('d M Y, H:i', strtotime($row['tanggal_rating']));

                            // Handling avatar fallback
                            $foto_pasien = !empty($row['foto_pasien']) ? 'uploads/profil/' . $row['foto_pasien'] : 'https://ui-avatars.com/api/?name=' . urlencode($row['nama_pasien']) . '&background=e0f2fe&color=0369a1';
                    ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <div class="reviewer-info">
                                        <img src="<?php echo htmlspecialchars($foto_pasien); ?>" alt="Avatar" class="reviewer-avatar" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($row['nama_pasien']); ?>&background=e0f2fe&color=0369a1';">
                                        <div>
                                            <h3><?php echo htmlspecialchars($row['nama_pasien']); ?></h3>
                                            <p>Waktu Sesi: <?php echo $tgl_sesi; ?> | <?php echo $jam_sesi; ?></p>
                                        </div>
                                    </div>
                                    <div style="text-align: right; color: #94a3b8; font-size: 0.8rem;">
                                        Dinilai pada: <br> <?php echo $tgl_rating; ?>
                                    </div>
                                </div>

                                <div class="review-stars">
                                    <?php
                                    // Cetak bintang sesuai nilai rating
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo ($i <= $row['nilai_rating']) ? '★' : '☆';
                                    }
                                    ?>
                                </div>

                                <div class="review-text">
                                    <?php
                                    if (!empty($row['ulasan'])) {
                                        echo nl2br(htmlspecialchars($row['ulasan']));
                                    } else {
                                        echo "<i style='color:#94a3b8;'>Pasien memberikan rating tanpa ulasan tertulis.</i>";
                                    }
                                    ?>
                                </div>
                            </div>
                    <?php
                        }
                    } else {
                        echo "<p style='text-align:center; color:#94a3b8; padding:30px 0;'>Tidak ada data rating/ulasan yang sesuai dengan filter Anda.</p>";
                    }
                    ?>
                </div>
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