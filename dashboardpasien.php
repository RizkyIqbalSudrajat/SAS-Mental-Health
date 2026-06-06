<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Mencegah diakses sembarangan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pasien') {
    header("Location: login.php");
    exit;
}

$id_pasien = $_SESSION['id_user'];
$hari_ini = date('Y-m-d');

// --- 1. LOGIKA MOOD TRACKER ---
$cek_mood = mysqli_query($koneksi, "SELECT * FROM mood WHERE id_pasien = '$id_pasien' AND tanggal = '$hari_ini'");
$sudah_isi = (mysqli_num_rows($cek_mood) > 0);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_mood'])) {
    if (!$sudah_isi) {
        $emosi = mysqli_real_escape_string($koneksi, $_POST['emosi']);
        $deskripsi = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);

        $query_insert_mood = "INSERT INTO mood (id_pasien, emosi, tanggal, deskripsi) VALUES ('$id_pasien', '$emosi', '$hari_ini', '$deskripsi')";
        
        if(mysqli_query($koneksi, $query_insert_mood)) {
            header("Location: dashboardpasien.php");
            exit;
        } else {
            echo "<script>alert('Gagal menyimpan mood harian!');</script>";
        }
    }
}

// --- 2. LOGIKA UPDATE KELUHAN UTAMA PASIEN ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_keluhan'])) {
    $keluhan_utama = mysqli_real_escape_string($koneksi, $_POST['keluhan_utama']);
    
    $query_update_keluhan = "UPDATE pasien SET keluhan_utama = '$keluhan_utama' WHERE id_pasien = '$id_pasien'";
    
    if (mysqli_query($koneksi, $query_update_keluhan)) { 
        echo "<script>alert('Keluhan utama berhasil diperbarui!'); window.location.href='dashboardpasien.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui keluhan utama.');</script>";
    }
}

// --- 3. FETCH DATA KELUHAN UTAMA DAN FOTO PROFIL SAAT INI ---
// Menggabungkan tabel pasien dan users untuk mengambil foto_profil sekaligus
$q_pasien = mysqli_query($koneksi, "
    SELECT p.keluhan_utama, u.foto_profil 
    FROM pasien p 
    JOIN users u ON p.id_pasien = u.id_user 
    WHERE p.id_pasien = '$id_pasien'
");
$data_pasien = mysqli_fetch_assoc($q_pasien);
$keluhan_saat_ini = isset($data_pasien['keluhan_utama']) ? $data_pasien['keluhan_utama'] : '';

// Jika foto_profil kosong di database, gunakan gambar default
$foto_profil = !empty($data_pasien['foto_profil']) ? $data_pasien['foto_profil'] : 'default_avatar.png';

// --- 4. FETCHING SESI TERDEKAT ---
$q_sesi_terdekat = mysqli_query($koneksi, "
    SELECT s.*, u.nama as nama_konsultan 
    FROM sesi_konsultasi s 
    LEFT JOIN users u ON s.id_konsultan = u.id_user 
    WHERE s.id_pasien = '$id_pasien' AND s.tanggal_waktu >= NOW() AND s.status_sesi IN ('Pending', 'Approved') 
    ORDER BY s.tanggal_waktu ASC LIMIT 1
");
$sesi_terdekat = mysqli_fetch_assoc($q_sesi_terdekat);

// --- 5. FETCHING TAGIHAN BELUM DIBAYAR TERAKHIR ---
$q_tagihan = mysqli_query($koneksi, "
    SELECT t.*, s.tanggal_waktu 
    FROM transaksi t 
    JOIN sesi_konsultasi s ON t.id_sesi = s.id_sesi 
    WHERE s.id_pasien = '$id_pasien' AND t.status_pembayaran = 'Unpaid' 
    ORDER BY s.tanggal_waktu ASC LIMIT 1
");
$tagihan = mysqli_fetch_assoc($q_tagihan);

// --- 6. FETCHING RIWAYAT SESI SELESAI TERAKHIR ---
$q_riwayat = mysqli_query($koneksi, "
    SELECT s.*, u.nama as nama_konsultan 
    FROM sesi_konsultasi s 
    LEFT JOIN users u ON s.id_konsultan = u.id_user 
    WHERE s.id_pasien = '$id_pasien' AND s.status_sesi = 'Completed' 
    ORDER BY s.tanggal_waktu DESC LIMIT 1
");
$riwayat = mysqli_fetch_assoc($q_riwayat);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pasien - SAS MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000;} /* Ditambah z-index */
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
        
        /* Penyesuaian class avatar untuk foto profil */
        .avatar { width: 50px; height: 50px; border-radius: 50%; box-shadow: 0 4px 6px rgba(0,0,0,0.05); object-fit: cover; border: 2px solid #0ea5e9; transition: transform 0.2s; background: white;}
        .avatar:hover { transform: scale(1.05); }

        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #f1f5f9;}
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .card-header h2 { font-size: 1.2rem; color: #1e293b; }
        .content-grid { display: grid; gap: 20px; }
        
        .btn-primary-small { background: #0d9488; color: white; border: none; padding: 10px; border-radius: 6px; cursor: pointer; transition: 0.2s; font-size: 0.85rem; font-weight: 600; text-align: center; text-decoration: none;}
        .btn-primary-small:hover { background: #0f766e; }
        .btn-outline-small { background: transparent; border: 1px solid #cbd5e1; color: #475569; padding: 10px; border-radius: 6px; cursor: pointer; transition: 0.2s; font-size: 0.85rem; font-weight: 600; text-align: center; text-decoration: none;}
        .btn-outline-small:hover { background: #f8fafc; }
        .btn-secondary { background: #f1f5f9; color: #0f766e; border: none; border-radius: 8px; cursor: pointer; padding: 10px; font-size: 0.95rem; font-weight: 600; transition: 0.2s; text-align: center; text-decoration: none;}
        .btn-secondary:hover { background: #e2e8f0; }
        
        .welcome-banner { background: linear-gradient(135deg, #ccfbf1 0%, #e0f2fe 100%); border-radius: 12px; padding: 25px 30px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; border: 1px solid #bae6fd; }
        .banner-content h2 { color: #0f766e; font-size: 1.3rem; margin-bottom: 5px; }
        .banner-content p { color: #334155; font-size: 0.95rem; }
        .banner-illustration { font-size: 3rem; line-height: 1; }
        
        .mood-tracker { display: flex; justify-content: space-between; margin-bottom: 15px; background: #f8fafc; padding: 10px; border-radius: 10px; border: 1px solid #e2e8f0;}
        .mood-btn { background: none; border: none; font-size: 2.2rem; cursor: pointer; transition: transform 0.2s, filter 0.2s; filter: grayscale(100%); opacity: 0.6; }
        .mood-btn:hover { transform: scale(1.1); filter: grayscale(0%); opacity: 1; }
        .mood-btn.active-mood { transform: scale(1.2); filter: grayscale(0%); opacity: 1; text-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .journal-input { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; outline: none; resize: none; height: 80px; font-family: inherit; transition: border-color 0.3s; }
        .journal-input:focus { border-color: #0d9488; }
        .action-box { padding: 30px 25px; border: none; }
        
        /* GAYA SESSION CARD SAMA SEPERTI JADWALKONSULTASI.PHP */
        .session-card { background: #ffffff; border-radius: 12px; padding: 20px; border: 1px solid #e2e8f0; display: flex; flex-direction: column; transition: 0.3s; }
        .session-card:hover { box-shadow: 0 10px 25px rgba(0,0,0,0.05); transform: translateY(-2px); }
        .status-badge { padding: 5px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px;}
        .status-badge.pending { background: #fef3c7; color: #b45309; }
        .status-badge.approved { background: #dcfce7; color: #15803d; }
        .card-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 15px; padding-top: 15px; border-top: 1px dashed #e2e8f0; }
        
        .report-list { list-style: none; padding: 0; }
        .report-list li { display: flex; justify-content: space-between; align-items: center; padding: 15px; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 10px; transition: background 0.2s; background: #f8fafc;}
        .report-list li:hover { background: #f0fdfa; border-color: #ccfbf1; }
        .report-info { display: flex; align-items: center; gap: 15px; }
        .report-info h4 { font-size: 0.95rem; color: #1e293b; margin-bottom: 3px; }
        .report-info p { font-size: 0.8rem; color: #64748b; }
        
        .floating-kuesioner-btn { position: fixed; bottom: 35px; right: 35px; background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%); color: white; padding: 15px 25px; border-radius: 50px; font-size: 1rem; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 10px; box-shadow: 0 10px 25px rgba(14, 165, 233, 0.4); transition: all 0.3s ease; z-index: 1000; }
        .floating-kuesioner-btn .icon { font-size: 1.2rem; }
        .floating-kuesioner-btn:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(14, 165, 233, 0.6); background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); }

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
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
            
            /* Mengatur foto profil agar tidak tertimpa */
            .user-profile { position: absolute; right: 0; top: 0; }
            
            /* Menumpuk grid yang awalnya 2 kolom menjadi 1 kolom */
            .content-grid { grid-template-columns: 1fr !important; }
            
            /* Penyesuaian layout banner */
            .welcome-banner { flex-direction: column; text-align: center; gap: 15px; }
            
            /* Penyesuaian tombol mood tracker agar tidak berdesakan */
            .mood-tracker { flex-wrap: wrap; justify-content: center; gap: 10px; }
            
            /* Menyesuaikan ukuran floating button */
            .floating-kuesioner-btn { bottom: 20px; right: 20px; padding: 12px 20px; font-size: 0.9rem; }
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
                <li class="active"><a href="#">🏠 Beranda Saya</a></li>
                <li><a href="pesansesi.php">📅 Pesan Sesi Baru</a></li>
                <li><a href="jadwalkonsultasi.php">🤝 Jadwal Konsultasi</a></li>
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
                        <h1>Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>! 👋</h1>
                        <p class="text-muted">Bagaimana perasaanmu hari ini? Ingat, kamu tidak sendirian.</p>
                    </div>
                </div>
                <div class="user-profile" style="display: flex; gap: 15px; align-items: center;">
                    <a href="profilpasien.php" title="Lihat / Edit Profil Anda">
                        <img src="uploads/profil/<?php echo htmlspecialchars($foto_profil); ?>" alt="Profil Pengguna" class="avatar" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['nama']); ?>&background=0D8ABC&color=fff';">
                    </a>
                </div>
            </header>

            <div class="welcome-banner">
                <div class="banner-content">
                    <h2>"Setiap langkah kecil adalah sebuah kemajuan."</h2>
                    <p>Jangan lupa untuk mengisi jurnal suasana hati (mood tracker) kamu hari ini ya.</p>
                </div>
                <div class="banner-illustration">✨</div>
            </div>

            <div class="content-grid" style="grid-template-columns: 1fr 1fr;">
                
                <div class="left-column" style="display: flex; flex-direction: column; gap: 20px;">
                    
                    <div class="card">
                        <div class="card-header">
                            <h2 style="margin: 0;">Keluhan Utama Kamu</h2>
                        </div>
                        <p class="text-muted" style="margin-bottom: 12px; font-size: 0.85rem;">Tuliskan keluhan psikologis utama yang ingin kamu selesaikan selama program konseling ini berjalan.</p>
                        <form action="" method="POST">
                            <textarea class="journal-input" name="keluhan_utama" placeholder="Contoh: Saya mengalami trauma pasca bullying di lingkungan sekolah terdahulu..." required style="height: 100px;"><?php echo htmlspecialchars($keluhan_saat_ini); ?></textarea>
                            <button type="submit" name="submit_keluhan" class="btn-primary-small" style="width: 100%; margin-top: 10px; background: #0369a1;">Simpan Keluhan Utama</button>
                        </form>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h2 style="margin: 0;">Bagaimana Mood Kamu Hari Ini?</h2>
                        </div>
                        <?php if ($sudah_isi): ?>
                            <div style="text-align: center; padding: 30px 10px; color: #0d9488; font-weight: 600; font-size: 1.1rem; background-color: #f0fdfa; border-radius: 10px; border: 1px dashed #2dd4bf;">
                                🎉 Terimakasih sudah mengisi mood harian mu
                            </div>
                        <?php else: ?>
                            <form action="" method="POST">
                                <div class="mood-tracker">
                                    <button type="button" class="mood-btn" onclick="pilihMood(this, 'Sangat Sedih')">😭</button>
                                    <button type="button" class="mood-btn" onclick="pilihMood(this, 'Sedih')">😥</button>
                                    <button type="button" class="mood-btn" onclick="pilihMood(this, 'Biasa Saja')">😐</button>
                                    <button type="button" class="mood-btn" onclick="pilihMood(this, 'Senang')">🙂</button>
                                    <button type="button" class="mood-btn" onclick="pilihMood(this, 'Sangat Senang')">😁</button>
                                </div>
                                <input type="hidden" name="emosi" id="inputEmosi" required>
                                <textarea class="journal-input" name="deskripsi" placeholder="Ada yang ingin diceritakan hari ini? (Opsional)"></textarea>
                                <button type="submit" name="submit_mood" class="btn-primary-small" style="width: 100%; margin-top: 10px;">Simpan Catatan Hari Ini</button>
                            </form>
                        <?php endif; ?>
                    </div>

                </div>

                <div class="right-column" style="display: flex; flex-direction: column; gap: 20px;">
                    
                    <div class="card action-box" style="background: linear-gradient(135deg, #0d9488 0%, #0369a1 100%); color: white;">
                        <h2 style="color: white; margin-bottom: 10px; font-size: 1.2rem;">Butuh Teman Cerita Sekarang?</h2>
                        <p style="font-size: 0.9rem; margin-bottom: 20px; opacity: 0.9;">Pesan sesi baru atau gunakan fitur chat anonim untuk terhubung dengan konselor siaga kami.</p>
                        <div style="display: flex; gap: 10px;">
                            <a href="pesansesi.php" class="btn-secondary" style="flex: 1; color: #0f766e; background: white;">📅 Pesan Sesi Baru</a>
                            <a href="pesanpasien.php" class="btn-outline-small" style="flex: 1; border-color: rgba(255,255,255,0.5); color: white;">🎭 Chat Anonim</a>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h2 style="margin: 0;">Sesi Terdekat Kamu</h2>
                            <a href="jadwalkonsultasi.php" style="font-size: 0.85rem; color: #0ea5e9; font-weight: 600; text-decoration: none;">Lihat Semua</a>
                        </div>
                        
                        <?php if ($sesi_terdekat): 
                            $nama_dokter = !empty($sesi_terdekat['nama_konsultan']) ? htmlspecialchars($sesi_terdekat['nama_konsultan']) : 'Menunggu Admin..';
                            $status_class = strtolower($sesi_terdekat['status_sesi']);
                            $waktu_only = date('H:i', strtotime($sesi_terdekat['tanggal_waktu']));
                        ?>
                        
                        <div class="session-card session-item">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 15px;">
                                <span class="status-badge <?php echo $status_class; ?>"><?php echo $sesi_terdekat['status_sesi']; ?></span>
                                <span style="font-size: 0.8rem; color:#64748b; font-weight: bold;">ID: #<?php echo $sesi_terdekat['id_sesi']; ?></span>
                            </div>
                            <h3 style="font-size: 1.1rem; color: #1e293b; margin-bottom: 5px;"><?php echo $nama_dokter; ?></h3>
                            <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 15px;">💻 <?php echo htmlspecialchars($sesi_terdekat['tipe_sesi']); ?></p>
                            
                            <div style="background: #f8fafc; padding: 10px; border-radius: 8px; margin-bottom: 5px; border: 1px solid #f1f5f9;">
                                <p style="font-size: 0.9rem; color: #334155;"><strong>📅 <?php echo date('d M Y', strtotime($sesi_terdekat['tanggal_waktu'])); ?></strong></p>
                                <p style="font-size: 0.9rem; color: #334155;"><strong>⏰ <?php echo $waktu_only; ?> WIB</strong></p>
                            </div>

                            <div class="card-actions">
                                <a href="jadwalkonsultasi.php" class="btn-outline-small" style="flex: 1; text-align: center;">Lihat Detail / Reschedule</a>
                            </div>
                        </div>

                        <?php else: ?>
                            <div style="text-align: center; padding: 30px; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1;">
                                <p style="color: #64748b; font-size: 0.9rem;">Kamu belum memiliki jadwal sesi mendatang.</p>
                                <a href="pesansesi.php" class="btn-primary-small" style="display: inline-block; margin-top: 15px; text-decoration: none; background: #0ea5e9;">+ Pesan Sesi Baru</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h2 style="margin: 0;">Riwayat & Tagihan Terakhir</h2>
                        </div>
                        <ul class="report-list">
                            <?php if($tagihan): ?>
                            <li>
                                <div class="report-info">
                                    <span style="font-size: 1.2rem;">💳</span>
                                    <div>
                                        <h4>Tagihan Sesi (<?php echo date('d M', strtotime($tagihan['tanggal_waktu'])); ?>)</h4>
                                        <p style="color: #ef4444;">Belum Dibayar - Rp <?php echo number_format($tagihan['nominal'], 0, ',', '.'); ?></p>
                                    </div>
                                </div>
                                <a href="transaksipasien.php" class="btn-primary-small" style="background: #10b981; padding: 8px 12px; font-size: 0.8rem; text-decoration: none;">Bayar</a>
                            </li>
                            <?php endif; ?>

                            <?php if($riwayat): 
                                $nama_riwayat = !empty($riwayat['nama_konsultan']) ? htmlspecialchars($riwayat['nama_konsultan']) : 'Konsultan BAC';
                            ?>
                            <li>
                                <div class="report-info">
                                    <span style="font-size: 1.2rem;">⭐</span>
                                    <div>
                                        <h4>Sesi Selesai (<?php echo date('d M', strtotime($riwayat['tanggal_waktu'])); ?>)</h4>
                                        <p><?php echo $nama_riwayat; ?></p>
                                    </div>
                                </div>
                                <a href="jadwalkonsultasi.php" class="btn-outline-small" style="padding: 8px 12px; font-size: 0.8rem; text-decoration:none;">Beri Rating</a>
                            </li>
                            <?php endif; ?>

                            <?php if(!$tagihan && !$riwayat): ?>
                                <li>
                                    <p style="color:#94a3b8; font-size:0.85rem; width:100%; text-align:center; padding:10px 0;">Belum ada riwayat aktivitas.</p>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                </div>
            </div>
        </main>
    </div>
    
    <a href="kuisoner.php" class="floating-kuesioner-btn">
        <span class="icon">📝</span> Mulai Kuesioner
    </a>
    
    <script>
        // --- LOGIKA TOGGLE SIDEBAR MOBILE ---
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // --- LOGIKA MOOD TRACKER ---
        function pilihMood(elemen, jenisMood) {
            let buttons = document.querySelectorAll('.mood-btn');
            buttons.forEach(btn => btn.classList.remove('active-mood'));
            elemen.classList.add('active-mood');
            document.getElementById('inputEmosi').value = jenisMood;
        }
    </script>
</body>
</html>