<?php
session_start();
require '../koneksi.php';

// DATA DUMMY
$nama_konsultan = "Dr. Amanda Putri";
$foto_profil = "https://ui-avatars.com/api/?name=Amanda+Putri&background=0ea5e9&color=ffffff";

$rata_rata = "4.8";
$total_ulasan = 128;

$ratings = [
    [
        "nama_pasien" => "Budi Santoso",
        "foto_pasien" => "https://ui-avatars.com/api/?name=Budi+Santoso&background=e0f2fe&color=0369a1",
        "tanggal_sesi" => "20 Mei 2026",
        "jam_sesi" => "10:00 WIB",
        "tanggal_rating" => "21 Mei 2026, 09:00",
        "nilai_rating" => 5,
        "ulasan" => "Konsultasinya sangat membantu dan membuat saya lebih tenang."
    ],
    [
        "nama_pasien" => "Citra Lestari",
        "foto_pasien" => "https://ui-avatars.com/api/?name=Citra+Lestari&background=e0f2fe&color=0369a1",
        "tanggal_sesi" => "18 Mei 2026",
        "jam_sesi" => "14:00 WIB",
        "tanggal_rating" => "18 Mei 2026, 17:20",
        "nilai_rating" => 4,
        "ulasan" => "Penjelasan sangat jelas dan mudah dipahami."
    ],
    [
        "nama_pasien" => "Rizky Pratama",
        "foto_pasien" => "https://ui-avatars.com/api/?name=Rizky+Pratama&background=e0f2fe&color=0369a1",
        "tanggal_sesi" => "15 Mei 2026",
        "jam_sesi" => "09:30 WIB",
        "tanggal_rating" => "15 Mei 2026, 12:45",
        "nilai_rating" => 5,
        "ulasan" => "Sangat ramah dan profesional."
    ]
];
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
            z-index: 1000;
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
                transition: 0.3s ease;
                z-index: 1000;
            }

            .sidebar.open {
                left: 0;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
                width: 100%;
            }

            .menu-btn {
                display: block;
                margin-top: 0px !important;
                padding-right: 5px !important;
                font-size: 1.8rem !important;
            }

            .topbar {
                display: flex !important;
                flex-direction: row !important;
                align-items: flex-start !important;
                justify-content: space-between !important;
                gap: 10px !important;
                margin-bottom: 20px !important;
                position: relative !important;
            }

            .topbar-left,
            .topbar>div:first-child {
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

            .summary-box {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .score-big {
                font-size: 3.5rem;
            }

            .filter-form {
                flex-direction: column;
                align-items: stretch;
            }

            .form-group input {
                width: 100%;
            }

            .review-header {
                flex-direction: column;
                gap: 10px;
            }

            .review-header>div:last-child {
                text-align: left !important;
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
                <li class="active"><a href="ratingkonsultan.php">⭐ Rating & Ulasan</a></li>
                <li><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
            </ul>

            <div class="sidebar-footer">
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
                ⚠️ Mode Demo (UI/UX Review): Data rating, ulasan, dan statistik di bawah ini merupakan data dummy statis.
            </div>
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>

                    <div>
                        <h1>Rating & Ulasan</h1>
                        <p class="text-muted">
                            Pantau tingkat kepuasan pasien berdasarkan sesi yang telah diselesaikan.
                        </p>
                    </div>
                </div>
            </header>

            <div class="card summary-box">
                <div class="score-big"><?php echo $rata_rata; ?></div>

                <div>
                    <div class="stars-big">
                        ★★★★★
                    </div>

                    <div class="total-text">
                        Berdasarkan dari <b><?php echo $total_ulasan; ?></b> orang pasien.
                    </div>
                </div>
            </div>

            <div class="card">
                <form class="filter-form">

                    <div class="form-group">
                        <label>Cari Nama Pasien</label>
                        <input type="text" placeholder="Masukkan nama...">
                    </div>

                    <div class="form-group">
                        <label>Filter Tanggal Sesi</label>
                        <input type="date">
                    </div>

                    <div class="form-group">
                        <label>Filter Jam Sesi</label>
                        <input type="time">
                    </div>

                    <button type="button" class="btn-filter">
                        Terapkan Filter
                    </button>

                    <a href="#" class="btn-reset">
                        Reset
                    </a>

                </form>
            </div>

            <div class="card">

                <h2 style="font-size: 1.2rem; color: #1e293b; margin-bottom: 20px; border-bottom: 2px solid #f1f5f9; padding-bottom: 15px;">
                    Riwayat Ulasan Terbaru
                </h2>

                <div class="review-list">

                    <?php foreach ($ratings as $row) : ?>

                        <div class="review-item">

                            <div class="review-header">

                                <div class="reviewer-info">

                                    <img src="<?php echo $row['foto_pasien']; ?>" alt="Avatar" class="reviewer-avatar">

                                    <div>
                                        <h3><?php echo $row['nama_pasien']; ?></h3>

                                        <p>
                                            Waktu Sesi:
                                            <?php echo $row['tanggal_sesi']; ?>
                                            |
                                            <?php echo $row['jam_sesi']; ?>
                                        </p>
                                    </div>

                                </div>

                                <div style="text-align: right; color: #94a3b8; font-size: 0.8rem;">
                                    Dinilai pada:
                                    <br>
                                    <?php echo $row['tanggal_rating']; ?>
                                </div>

                            </div>

                            <div class="review-stars">
                                <?php
                                for ($i = 1; $i <= 5; $i++) {
                                    echo ($i <= $row['nilai_rating']) ? '★' : '☆';
                                }
                                ?>
                            </div>

                            <div class="review-text">
                                <?php echo $row['ulasan']; ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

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