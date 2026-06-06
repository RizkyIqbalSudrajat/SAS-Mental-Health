<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Mencegah diakses tanpa login sebagai Pasien
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pasien') {
    header("Location: login.php");
    exit;
}

$id_pasien = $_SESSION['id_user'];

// =========================================================================
// 1. FETCHING DATA MOOD TRACKER UNTUK CHART
// =========================================================================
$mood_counts = [
    'Sangat Sedih' => 0,
    'Sedih'        => 0,
    'Biasa Saja'   => 0,
    'Senang'       => 0,
    'Sangat Senang'=> 0
];

$query_chart = mysqli_query($koneksi, "SELECT emosi, COUNT(*) as jumlah FROM mood WHERE id_pasien = '$id_pasien' GROUP BY emosi");
$total_seluruh_input = 0;

while ($row = mysqli_fetch_assoc($query_chart)) {
    $mood_counts[$row['emosi']] = (int)$row['jumlah'];
    $total_seluruh_input += (int)$row['jumlah'];
}

$mood_percentages = [];
foreach ($mood_counts as $key => $value) {
    $mood_percentages[$key] = $total_seluruh_input > 0 ? round(($value / $total_seluruh_input) * 100, 1) : 0;
}

// =========================================================================
// 2. FETCHING DATA KUISONER PRE-ASSESSMENT
// =========================================================================
$q_kuisoner = mysqli_query($koneksi, "SELECT jenis_kuisoner, skor, kategori_hasil FROM kuisoner WHERE id_pasien = '$id_pasien'");
$hasil_kuisoner = [
    'Kecemasan' => ['skor' => 0, 'kategori' => 'Belum Tes'],
    'Stres'     => ['skor' => 0, 'kategori' => 'Belum Tes'],
    'Depresi'   => ['skor' => 0, 'kategori' => 'Belum Tes']
];

while($r = mysqli_fetch_assoc($q_kuisoner)){
    $hasil_kuisoner[$r['jenis_kuisoner']] = [
        'skor' => $r['skor'],
        'kategori' => $r['kategori_hasil']
    ];
}

// Helper function untuk menentukan warna bar dan persentase (Max 30 Poin)
function getKuisonerStyle($kategori, $skor) {
    $pct = ($skor / 30) * 100;
    if ($pct > 100) $pct = 100; // Mencegah overflow
    
    if($kategori == 'Belum Tes') return ['color' => '#94a3b8', 'bg' => '#cbd5e1', 'pct' => 0];
    
    $kategori = strtolower($kategori);
    if ($kategori == 'normal') return ['color' => '#10b981', 'bg' => '#10b981', 'pct' => $pct]; 
    if ($kategori == 'ringan') return ['color' => '#f59e0b', 'bg' => '#f59e0b', 'pct' => $pct]; 
    if ($kategori == 'sedang') return ['color' => '#f97316', 'bg' => '#f97316', 'pct' => $pct]; 
    if ($kategori == 'berat') return ['color' => '#ef4444', 'bg' => '#ef4444', 'pct' => $pct]; 
    
    return ['color' => '#94a3b8', 'bg' => '#cbd5e1', 'pct' => 0];
}

$style_c = getKuisonerStyle($hasil_kuisoner['Kecemasan']['kategori'], $hasil_kuisoner['Kecemasan']['skor']);
$style_s = getKuisonerStyle($hasil_kuisoner['Stres']['kategori'], $hasil_kuisoner['Stres']['skor']);
$style_d = getKuisonerStyle($hasil_kuisoner['Depresi']['kategori'], $hasil_kuisoner['Depresi']['skor']);


// =========================================================================
// 3. FILTERING TABEL RIWAYAT MOOD
// =========================================================================
$where_clause = "WHERE id_pasien = '$id_pasien'";

$filter_mood = isset($_GET['filter_mood']) ? mysqli_real_escape_string($koneksi, $_GET['filter_mood']) : '';
$filter_tanggal = isset($_GET['filter_tanggal']) ? mysqli_real_escape_string($koneksi, $_GET['filter_tanggal']) : '';

if (!empty($filter_mood)) {
    $where_clause .= " AND emosi = '$filter_mood'";
}
if (!empty($filter_tanggal)) {
    $where_clause .= " AND tanggal = '$filter_tanggal'";
}

$query_history = mysqli_query($koneksi, "SELECT * FROM mood $where_clause ORDER BY tanggal DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Self-Monitoring - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* --- BASE STYLES --- */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }

        /* --- SIDEBAR --- */
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000;} /* Ditambahkan z-index */
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; color: #bae6fd; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
        .sidebar-menu li a { display: block; padding: 15px 25px; color: rgba(255,255,255,0.8); text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #bae6fd; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }

        /* --- MAIN CONTENT & TOPBAR --- */
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; font-size: 0.95rem; }

        /* --- ALERT INFO BOX --- */
        .alert-info { background: #e0f2fe; border: 1px solid #bae6fd; color: #0369a1; padding: 15px 20px; border-radius: 8px; margin-bottom: 25px; font-size: 0.95rem; display: flex; align-items: flex-start; gap: 12px; }
        .alert-info .icon { font-size: 1.2rem; line-height: 1; }

        /* --- CARDS LAYOUT --- */
        .card { background: white; padding: 20px 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); margin-bottom: 25px; border: 1px solid #f1f5f9;}
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card-header h2 { font-size: 1.2rem; color: #1e293b; border-left: 4px solid #0d9488; padding-left: 10px; }
        
        .grid-two-columns { display: grid; grid-template-columns: 1.2fr 1fr; gap: 25px; margin-bottom: 25px; }

        /* --- VISUAL KUESIONER LAYOUT --- */
        .kuesioner-score-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 15px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
        .indicator-bar { height: 8px; width: 120px; background: #e2e8f0; border-radius: 10px; overflow: hidden; position: relative; }
        .indicator-fill { height: 100%; border-radius: 10px; transition: width 0.5s ease-in-out; }

        /* --- CHART STYLING --- */
        .chart-box-container { display: flex; align-items: center; justify-content: center; gap: 20px; min-height: 220px; }
        .chart-canvas-wrapper { width: 180px; height: 180px; }
        .chart-custom-legend { list-style: none; font-size: 0.85rem; color: #475569; display: flex; flex-direction: column; gap: 6px; }
        .legend-marker { inline-size: 12px; block-size: 12px; display: inline-block; border-radius: 3px; margin-right: 8px; vertical-align: middle; }

        /* --- FILTER STYLING --- */
        .filter-form-row { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; margin-bottom: 20px; background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .filter-group { display: flex; flex-direction: column; gap: 6px; }
        .filter-group label { font-size: 0.85rem; font-weight: 600; color: #475569; }
        .filter-group select, .filter-group input { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; outline: none; font-size: 0.9rem; background: white; min-width: 160px; }
        .btn-filter { background: #0d9488; color: white; border: none; padding: 9px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; transition: 0.2s; font-size: 0.9rem; }
        .btn-filter:hover { background: #0f766e; }
        .btn-reset { background: #e2e8f0; color: #475569; text-decoration: none; padding: 9px 15px; border-radius: 6px; font-size: 0.9rem; font-weight: 600; text-align: center; transition: 0.2s; }
        .btn-reset:hover { background: #cbd5e1; }

        /* --- TABLE STYLING --- */
        .history-table { width: 100%; border-collapse: collapse; text-align: left; }
        .history-table th, .history-table td { padding: 12px 15px; border-bottom: 1px solid #e2e8f0; font-size: 0.95rem; }
        .history-table th { background: #f8fafc; color: #475569; font-weight: 600; }
        .history-table td { color: #334155; }
        
        /* Mood Row Tags */
        .mood-tag { padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: inline-block; }
        .tag-sangat-senang { background: #dcfce7; color: #15803d; }
        .tag-senang { background: #e0f2fe; color: #0369a1; }
        .tag-biasa { background: #f1f5f9; color: #475569; }
        .tag-sedih { background: #fef3c7; color: #b45309; }
        .tag-sangat-sedih { background: #fee2e2; color: #991b1b; }

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }
        .table-responsive { width: 100%; overflow-x: auto; }

        @media (max-width: 1024px) {
            .grid-two-columns { grid-template-columns: 1fr; }
        }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            .topbar { flex-direction: column; align-items: flex-start; gap: 15px; position: relative; margin-bottom: 20px;}
            .topbar-left { display: flex; align-items: center; width: 100%; }
            .topbar-left h1 { font-size: 1.4rem; }
            
            .filter-form-row { flex-direction: column; align-items: stretch; padding: 15px;}
            .filter-group select, .filter-group input { width: 100%; }
            
            .chart-box-container { flex-direction: column; text-align: center; }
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
                <li><a href="jadwalkonsultasi.php">🤝 Jadwal Konsultasi</a></li>
                <li class="active"><a href="selfmonitoring.php">📊 Self-Monitoring</a></li>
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
                        <h1>Analisis & Self-Monitoring</h1>
                        <p class="text-muted">Pantau grafik kesehatan mental serta rekam jejak emosional harianmu.</p>
                    </div>
                </div>
            </header>

            <div class="alert-info">
                <div class="icon">ℹ️</div>
                <div>
                    <strong>Pemberitahuan Transparansi Medis:</strong>
                    <br>
                    Data hasil kuesioner dan jurnal suasana hati (mood tracker) yang Anda isi di halaman ini dapat diakses oleh Admin Sistem dan Konsultan Psikolog yang menangani Anda. Data ini sangat penting dan akan dijadikan bahan referensi utama untuk membantu proses pemulihan Anda selama sesi konsultasi.
                </div>
            </div>

            <div class="grid-two-columns">
                <div class="card">
                    <div class="card-header">
                        <h2>Hasil Kuesioner Terakhir</h2>
                    </div>
                    <p class="text-muted" style="margin-bottom: 20px; font-size: 0.9rem;">Indikator kondisi psikologis Anda berdasarkan tes mandiri.</p>
                    
                    <div class="kuesioner-score-box">
                        <div>
                            <strong style="display:block; color:#1e293b;">Tingkat Kecemasan (Anxiety)</strong>
                            <span style="font-size:0.85rem; color:<?php echo $style_c['color']; ?>; font-weight:600;">
                                <?php echo $hasil_kuisoner['Kecemasan']['kategori']; ?> (Skor: <?php echo $hasil_kuisoner['Kecemasan']['skor']; ?>/30)
                            </span>
                        </div>
                        <div class="indicator-bar"><div class="indicator-fill" style="background: <?php echo $style_c['bg']; ?>; width: <?php echo $style_c['pct']; ?>%;"></div></div>
                    </div>

                    <div class="kuesioner-score-box">
                        <div>
                            <strong style="display:block; color:#1e293b;">Tingkat Stres (Stress)</strong>
                            <span style="font-size:0.85rem; color:<?php echo $style_s['color']; ?>; font-weight:600;">
                                <?php echo $hasil_kuisoner['Stres']['kategori']; ?> (Skor: <?php echo $hasil_kuisoner['Stres']['skor']; ?>/30)
                            </span>
                        </div>
                        <div class="indicator-bar"><div class="indicator-fill" style="background: <?php echo $style_s['bg']; ?>; width: <?php echo $style_s['pct']; ?>%;"></div></div>
                    </div>

                    <div class="kuesioner-score-box">
                        <div>
                            <strong style="display:block; color:#1e293b;">Tingkat Depresi (Depression)</strong>
                            <span style="font-size:0.85rem; color:<?php echo $style_d['color']; ?>; font-weight:600;">
                                <?php echo $hasil_kuisoner['Depresi']['kategori']; ?> (Skor: <?php echo $hasil_kuisoner['Depresi']['skor']; ?>/30)
                            </span>
                        </div>
                        <div class="indicator-bar"><div class="indicator-fill" style="background: <?php echo $style_d['bg']; ?>; width: <?php echo $style_d['pct']; ?>%;"></div></div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2>Distribusi Suasana Hati</h2>
                    </div>
                    
                    <div class="chart-box-container">
                        <div class="chart-canvas-wrapper">
                            <canvas id="moodPieChart"></canvas>
                        </div>
                        
                        <ul class="chart-custom-legend">
                            <li><span class="legend-marker" style="background:#10b981;"></span>😁 Sangat Senang (<?php echo $mood_counts['Sangat Senang']; ?>x | <?php echo $mood_percentages['Sangat Senang']; ?>%)</li>
                            <li><span class="legend-marker" style="background:#0ea5e9;"></span>🙂 Senang (<?php echo $mood_counts['Senang']; ?>x | <?php echo $mood_percentages['Senang']; ?>%)</li>
                            <li><span class="legend-marker" style="background:#94a3b8;"></span>😐 Biasa Saja (<?php echo $mood_counts['Biasa Saja']; ?>x | <?php echo $mood_percentages['Biasa Saja']; ?>%)</li>
                            <li><span class="legend-marker" style="background:#f59e0b;"></span>😥 Sedih (<?php echo $mood_counts['Sedih']; ?>x | <?php echo $mood_percentages['Sedih']; ?>%)</li>
                            <li><span class="legend-marker" style="background:#ef4444;"></span>😭 Sangat Sedih (<?php echo $mood_counts['Sangat Sedih']; ?>x | <?php echo $mood_percentages['Sangat Sedih']; ?>%)</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Riwayat Pencatatan Jurnal Mood</h2>
                </div>
                
                <form action="" method="GET" class="filter-form-row">
                    <div class="filter-group">
                        <label for="filter_mood">Filter Emosi</label>
                        <select name="filter_mood" id="filter_mood">
                            <option value="">-- Semua Emosi --</option>
                            <option value="Sangat Senang" <?php echo $filter_mood == 'Sangat Senang' ? 'selected' : ''; ?>>😁 Sangat Senang</option>
                            <option value="Senang" <?php echo $filter_mood == 'Senang' ? 'selected' : ''; ?>>🙂 Senang</option>
                            <option value="Biasa Saja" <?php echo $filter_mood == 'Biasa Saja' ? 'selected' : ''; ?>>😐 Biasa Saja</option>
                            <option value="Sedih" <?php echo $filter_mood == 'Sedih' ? 'selected' : ''; ?>>😥 Sedih</option>
                            <option value="Sangat Sedih" <?php echo $filter_mood == 'Sangat Sedih' ? 'selected' : ''; ?>>😭 Sangat Sedih</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="filter_tanggal">Filter Tanggal</label>
                        <input type="date" name="filter_tanggal" id="filter_tanggal" value="<?php echo htmlspecialchars($filter_tanggal); ?>">
                    </div>

                    <button type="submit" class="btn-filter">Terapkan Filter 🔍</button>
                    <a href="selfmonitoring.php" class="btn-reset">Reset</a>
                </form>

                <div class="table-responsive">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th style="width: 20%; min-width: 120px;">Tanggal</th>
                                <th style="width: 25%; min-width: 150px;">Kondisi Emosi</th>
                                <th style="width: 55%; min-width: 300px;">Deskripsi Cerita Harian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (mysqli_num_rows($query_history) > 0) {
                                while ($row_mood = mysqli_fetch_assoc($query_history)) {
                                    $tag_class = 'tag-biasa';
                                    $emoji = '😐';
                                    if ($row_mood['emosi'] === 'Sangat Senang') { $tag_class = 'tag-sangat-senang'; $emoji = '😁'; }
                                    elseif ($row_mood['emosi'] === 'Senang') { $tag_class = 'tag-senang'; $emoji = '🙂'; }
                                    elseif ($row_mood['emosi'] === 'Sedih') { $tag_class = 'tag-sedih'; $emoji = '😥'; }
                                    elseif ($row_mood['emosi'] === 'Sangat Sedih') { $tag_class = 'tag-sangat-sedih'; $emoji = '😭'; }
                                    
                                    $tanggal_tampil = date('d F Y', strtotime($row_mood['tanggal']));
                            ?>
                                <tr>
                                    <td><b><?php echo $tanggal_tampil; ?></b></td>
                                    <td><span class="mood-tag <?php echo $tag_class; ?>"><?php echo $emoji . ' ' . $row_mood['emosi']; ?></span></td>
                                    <td><?php echo !empty($row_mood['deskripsi']) ? htmlspecialchars($row_mood['deskripsi']) : '<i style="color:#94a3b8;">Tidak menulis catatan harian.</i>'; ?></td>
                                </tr>
                            <?php
                                }
                            } else {
                                echo "<tr><td colspan='3' style='text-align: center; color: #94a3b8; padding: 30px;'>Tidak ada data riwayat mood yang cocok dengan filter pencarian.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        const ctx = document.getElementById('moodPieChart').getContext('2d');
        const moodPieChart = new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Sangat Sedih', 'Sedih', 'Biasa Saja', 'Senang', 'Sangat Senang'],
                datasets: [{
                    // Mengambil nilai aktual dari array PHP
                    data: [
                        <?php echo $mood_counts['Sangat Sedih']; ?>,
                        <?php echo $mood_counts['Sedih']; ?>,
                        <?php echo $mood_counts['Biasa Saja']; ?>,
                        <?php echo $mood_counts['Senang']; ?>,
                        <?php echo $mood_counts['Sangat Senang']; ?>
                    ],
                    backgroundColor: [
                        '#ef4444', 
                        '#f59e0b', 
                        '#94a3b8', 
                        '#0ea5e9', 
                        '#10b981'  
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: false 
                    }
                },
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>