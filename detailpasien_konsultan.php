<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Konsultan') {
    header("Location: login.php");
    exit;
}

$id_konsultan = $_SESSION['id_user'];

// Validasi Parameter ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "<script>alert('ID Pasien tidak ditemukan!'); window.location.href='rekammedis.php';</script>";
    exit;
}
$id_pasien = mysqli_real_escape_string($koneksi, $_GET['id']);

// Validasi Keamanan: Pastikan Konsultan ini memiliki akses ke Pasien tersebut
$cek_akses = mysqli_query($koneksi, "SELECT 1 FROM sesi_konsultasi WHERE id_pasien = '$id_pasien' AND id_konsultan = '$id_konsultan'");
if (mysqli_num_rows($cek_akses) == 0) {
    echo "<script>alert('Akses Ditolak: Pasien ini tidak memiliki riwayat sesi dengan Anda.'); window.location.href='rekammedis.php';</script>";
    exit;
}

// =========================================================================
// LOGIKA 1: UPDATE FOKUS TERAPI
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_fokus'])) {
    $fokus_baru = mysqli_real_escape_string($koneksi, $_POST['fokus_terapi']);
    $query_fokus = "UPDATE pasien SET fokus_terapi = '$fokus_baru' WHERE id_pasien = '$id_pasien'";
    if (mysqli_query($koneksi, $query_fokus)) {
        echo "<script>alert('Fokus terapi berhasil diperbarui!'); window.location.href='detailpasien_konsultan.php?id=$id_pasien';</script>";
        exit;
    }
}

// =========================================================================
// LOGIKA 2: TAMBAH CATATAN KONSULTAN
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_catatan'])) {
    $id_sesi_catatan = mysqli_real_escape_string($koneksi, $_POST['id_sesi_catatan']);
    $catatan_konsultan = mysqli_real_escape_string($koneksi, $_POST['catatan_konsultan']);

    $query_catatan = "UPDATE sesi_konsultasi SET catatan_konsultan = '$catatan_konsultan' WHERE id_sesi = '$id_sesi_catatan' AND id_konsultan = '$id_konsultan'";
    if (mysqli_query($koneksi, $query_catatan)) {
        echo "<script>alert('Catatan berhasil disimpan!'); window.location.href='detailpasien_konsultan.php?id=$id_pasien';</script>";
        exit;
    }
}

// =========================================================================
// LOGIKA 3: TAMBAH LAPORAN (HANYA UPLOAD FILE PDF)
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
        
        // Simpan ke database hanya jika file berhasil diproses
        $cek_laporan = mysqli_query($koneksi, "SELECT id_laporan FROM laporan_sesi WHERE id_sesi = '$id_sesi_laporan'");
        if (mysqli_num_rows($cek_laporan) > 0) {
            $q_laporan = "UPDATE laporan_sesi SET file_laporan = '$file_name' WHERE id_sesi = '$id_sesi_laporan'";
        } else {
            // Karena teks dihapus, kita simpan string kosong untuk isi_laporan
            $q_laporan = "INSERT INTO laporan_sesi (id_sesi, isi_laporan, file_laporan) VALUES ('$id_sesi_laporan', '', '$file_name')";
        }

        if (mysqli_query($koneksi, $q_laporan)) {
            echo "<script>alert('File Laporan berhasil diunggah!'); window.location.href='detailpasien_konsultan.php?id=$id_pasien';</script>";
            exit;
        }
    } else {
        echo "<script>alert('Harap pilih file PDF terlebih dahulu!'); window.history.back();</script>";
        exit;
    }
}

// 1. Fetching Data Profil Pasien (Menambahkan u.foto_profil)
$q_pasien = mysqli_query($koneksi, "SELECT p.*, u.nama, u.email, u.foto_profil FROM pasien p JOIN users u ON p.id_pasien = u.id_user WHERE p.id_pasien = '$id_pasien'");
$pasien = mysqli_fetch_assoc($q_pasien);

// Menyiapkan Foto Profil Pasien
$foto_pasien = !empty($pasien['foto_profil']) ? 'uploads/profil/' . $pasien['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($pasien['nama']) . '&background=e0f2fe&color=0369a1';

// 2. Fetching Data Kuesioner (Pre-Assessment)
$q_kuisoner = mysqli_query($koneksi, "SELECT jenis_kuisoner, skor, kategori_hasil FROM kuisoner WHERE id_pasien = '$id_pasien'");
$hasil_kuis = [
    'Kecemasan' => ['skor' => 0, 'kategori' => 'Belum Tes', 'pct' => 0, 'color' => '#94a3b8', 'bg' => '#cbd5e1'],
    'Stres'     => ['skor' => 0, 'kategori' => 'Belum Tes', 'pct' => 0, 'color' => '#94a3b8', 'bg' => '#cbd5e1'],
    'Depresi'   => ['skor' => 0, 'kategori' => 'Belum Tes', 'pct' => 0, 'color' => '#94a3b8', 'bg' => '#cbd5e1']
];
while($rk = mysqli_fetch_assoc($q_kuisoner)) {
    $jenis = $rk['jenis_kuisoner'];
    $kategori = strtolower($rk['kategori_hasil']);
    $pct = ($rk['skor'] / 30) * 100;
    if($pct > 100) $pct = 100;
    
    $color = '#94a3b8'; $bg = '#cbd5e1';
    if ($kategori == 'normal') { $color = '#10b981'; $bg = '#10b981'; } 
    elseif ($kategori == 'ringan') { $color = '#f59e0b'; $bg = '#f59e0b'; } 
    elseif ($kategori == 'sedang') { $color = '#f97316'; $bg = '#f97316'; } 
    elseif ($kategori == 'berat') { $color = '#ef4444'; $bg = '#ef4444'; } 
    
    $hasil_kuis[$jenis] = ['skor' => $rk['skor'], 'kategori' => $rk['kategori_hasil'], 'pct' => $pct, 'color' => $color, 'bg' => $bg];
}

// 3. Fetching Data Mood Tracker
$counts = ['Sangat Sedih' => 0, 'Sedih' => 0, 'Biasa Saja' => 0, 'Senang' => 0, 'Sangat Senang' => 0];
$q_count = mysqli_query($koneksi, "SELECT emosi, COUNT(*) as jml FROM mood WHERE id_pasien = '$id_pasien' GROUP BY emosi");
while($rc = mysqli_fetch_assoc($q_count)) { $counts[$rc['emosi']] = (int)$rc['jml']; }

$q_hist_mood = mysqli_query($koneksi, "SELECT tanggal, emosi, deskripsi FROM mood WHERE id_pasien = '$id_pasien' ORDER BY tanggal DESC");

// 4. Fetching Data Riwayat Sesi (Khusus untuk Konsultan ini)
$q_riwayat_sesi = mysqli_query($koneksi, "
    SELECT s.*, l.file_laporan
    FROM sesi_konsultasi s 
    LEFT JOIN laporan_sesi l ON s.id_sesi = l.id_sesi
    WHERE s.id_pasien = '$id_pasien' AND s.id_konsultan = '$id_konsultan'
    ORDER BY s.tanggal_waktu DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pasien - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #f1f5f9; padding: 0; }
        .container { max-width: 1100px; margin: 0 auto; padding: 40px 20px; }
        
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .btn-back { display: inline-flex; align-items: center; background: white; color: #0f766e; font-weight: 600; text-decoration: none; padding: 10px 20px; border-radius: 8px; border: 1px solid #cbd5e1; transition: 0.2s; box-shadow: 0 2px 5px rgba(0,0,0,0.02);}
        .btn-back:hover { background: #f0fdfa; border-color: #0d9488; transform: translateX(-2px); }

        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; margin-bottom: 25px; }
        .card-header { font-size: 1.1rem; color: #1e293b; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 20px; font-weight: 600; display: flex; justify-content: space-between; align-items: center;}
        
        /* Grid Layout Utama */
        .content-grid { display: grid; grid-template-columns: 1.2fr 1fr; gap: 25px; }
        @media (max-width: 768px) { .content-grid { grid-template-columns: 1fr; } }

        /* Profile Box */
        .profile-box { display: flex; gap: 20px; align-items: center; margin-bottom: 15px; }
        
        /* Modifikasi Avatar Pasien */
        .avatar { width: 70px; height: 70px; background: #e0f2fe; color: #0369a1; font-weight: bold; font-size: 1.8rem; display: flex; justify-content: center; align-items: center; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0;}
        
        .profile-info h2 { color: #1e293b; font-size: 1.4rem; margin-bottom: 5px; }
        .profile-info p { color: #64748b; font-size: 0.9rem; }
        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; background: #dcfce7; color: #15803d; margin-top: 5px;}

        /* Indikator Bar Kuesioner */
        .indicator-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
        .bar-wrap { height: 8px; width: 120px; background: #cbd5e1; border-radius: 10px; overflow: hidden; }
        .bar-fill { height: 100%; transition: width 0.5s ease; }

        /* Mood Summary */
        .mood-summary-container { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; text-align: center; }
        .mood-summary-item { background: #f8fafc; padding: 10px 5px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .mood-summary-item .emoji { font-size: 1.5rem; display: block; margin-bottom: 3px; }
        .mood-summary-item .label { font-size: 0.7rem; color: #64748b; display: block; }
        .mood-summary-item .count { font-size: 1.1rem; font-weight: 700; color: #0f766e; }

        /* Tabel History Mood */
        .table-history { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        .table-history th, .table-history td { padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        .table-history th { color: #475569; font-weight: 600; background: #f8fafc; }

        /* Timeline Riwayat Sesi */
        .timeline { position: relative; padding-left: 20px; margin-top: 10px; border-left: 2px solid #cbd5e1; margin-left: 10px;}
        .timeline-item { position: relative; margin-bottom: 25px; transition: 0.3s; }
        .timeline-dot { position: absolute; left: -27px; top: 5px; width: 12px; height: 12px; border-radius: 50%; background: #0d9488; border: 2px solid white; box-shadow: 0 0 0 2px #0d9488;}
        .timeline-content { background: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; border-radius: 8px; }
        .badge { padding: 4px 8px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase;}
        .badge.success { background: #dcfce7; color: #166534; }
        .badge.danger { background: #fee2e2; color: #991b1b; }
        .badge.warning { background: #fef3c7; color: #b45309; }
        .badge.neutral { background: #f1f5f9; color: #475569; }
        
        .btn-outline-small { background: transparent; border: 1px solid #cbd5e1; color: #475569; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 600; transition: 0.2s; text-align: center; display: inline-block; text-decoration: none;}
        .btn-outline-small:hover { background: #f1f5f9; color: #1e293b; }
        .btn-primary-small { background: #0d9488; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 600; transition: 0.2s; text-align: center; }
        .btn-primary-small:hover { background: #0f766e; }

        /* MODAL */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); z-index: 1000; justify-content: center; align-items: center; }
        .modal-content { background: #ffffff; border-radius: 15px; width: 90%; max-width: 550px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15); animation: slideDown 0.3s ease-out forwards; display: flex; flex-direction: column; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-30px); } to { opacity: 1; transform: translateY(0); } }
        .modal-header { padding: 20px 25px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h2 { font-size: 1.25rem; color: #1e293b; }
        .close-btn { background: none; border: none; font-size: 1.8rem; color: #64748b; cursor: pointer; line-height: 1; }
        .modal-body { padding: 25px; }
        .modal-footer { padding: 15px 25px; border-top: 1px solid #e2e8f0; background: #f8fafc; border-bottom-left-radius: 15px; border-bottom-right-radius: 15px; display: flex; justify-content: flex-end; gap: 10px; }

        .hidden-by-filter { display: none !important; }
        .form-control { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; outline: none; font-size: 0.9rem; font-family: inherit; }
        textarea.form-control { height: 100px; resize: none; }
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
<body>

    <div class="container">
        <header class="topbar">
            <div>
                <h1>Detail Rekam Medis</h1>
                <p class="text-muted">Analisis hasil kuesioner, mood tracker, dan histori sesi pasien secara lengkap.</p>
            </div>
            <a href="rekammedis.php" class="btn-back">⬅ Kembali ke Rekam Medis</a>
        </header>

        <!-- HEADER PROFIL -->
        <div class="card">
            <div class="profile-box">
                <!-- Mengganti Inisial dengan Tag Image untuk Foto Profil -->
                <img src="<?php echo htmlspecialchars($foto_pasien); ?>" alt="Avatar Pasien" class="avatar" style="<?php echo ($pasien['status_pasien'] == 'Tidak Aktif') ? 'filter: grayscale(100%); opacity: 0.7;' : ''; ?>" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($pasien['nama']); ?>&background=e0f2fe&color=0369a1';">
                
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($pasien['nama']); ?></h2>
                    <p>ID Pasien: P-<?php echo $pasien['id_pasien']; ?> | Email: <?php echo htmlspecialchars($pasien['email']); ?></p>
                    <span class="status-badge" style="<?php echo ($pasien['status_pasien'] == 'Tidak Aktif') ? 'background:#f1f5f9; color:#475569;' : ''; ?>"><?php echo $pasien['status_pasien']; ?></span>
                </div>
            </div>
            <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; display:flex; flex-direction:column; gap:8px;">
                <p style="font-size: 0.95rem; color: #334155; display: flex; align-items: center; gap: 10px;">
                    <strong>Fokus Terapi:</strong> 
                    <span><?php echo htmlspecialchars($pasien['fokus_terapi']); ?></span>
                    <button onclick="bukaModalFokus()" style="background:none; border:none; cursor:pointer; font-size:1rem;" title="Edit Fokus Terapi">✏️</button>
                </p>
                <p style="font-size: 0.95rem; color: #334155;"><strong>Keluhan Utama:</strong> <span style="font-style:italic; color:#64748b;"><?php echo htmlspecialchars($pasien['keluhan_utama'] ? $pasien['keluhan_utama'] : 'Belum diisi oleh pasien.'); ?></span></p>
            </div>
        </div>

        <div class="content-grid">
            <!-- KOLOM KIRI (Kuesioner & Mood Tracker) -->
            <div>
                <div class="card">
                    <div class="card-header">📊 Hasil Pre-Assessment (Kuesioner)</div>
                    <?php foreach($hasil_kuis as $jenis => $data): ?>
                        <div class="indicator-box">
                            <div>
                                <strong>Tingkat <?php echo $jenis; ?></strong><br>
                                <span style="font-size:0.85rem; color:<?php echo $data['color']; ?>; font-weight:600;">
                                    <?php echo $data['kategori']; ?> <?php echo ($data['kategori'] != 'Belum Tes') ? "({$data['skor']}/30)" : ''; ?>
                                </span>
                            </div>
                            <div class="bar-wrap">
                                <div class="bar-fill" style="width: <?php echo $data['pct']; ?>%; background:<?php echo $data['bg']; ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card">
                    <div class="card-header">📈 Akumulasi Jurnal Mood</div>
                    <div class="mood-summary-container">
                        <div class="mood-summary-item" style="border-top: 4px solid #ef4444;"><span class="emoji">😭</span><span class="label">Sangat Sedih</span><span class="count"><?php echo $counts['Sangat Sedih']; ?>x</span></div>
                        <div class="mood-summary-item" style="border-top: 4px solid #f59e0b;"><span class="emoji">😥</span><span class="label">Sedih</span><span class="count"><?php echo $counts['Sedih']; ?>x</span></div>
                        <div class="mood-summary-item" style="border-top: 4px solid #94a3b8;"><span class="emoji">😐</span><span class="label">Biasa Aja</span><span class="count"><?php echo $counts['Biasa Saja']; ?>x</span></div>
                        <div class="mood-summary-item" style="border-top: 4px solid #0ea5e9;"><span class="emoji">🙂</span><span class="label">Senang</span><span class="count"><?php echo $counts['Senang']; ?>x</span></div>
                        <div class="mood-summary-item" style="border-top: 4px solid #10b981;"><span class="emoji">😁</span><span class="label">Sangat Senang</span><span class="count"><?php echo $counts['Sangat Senang']; ?>x</span></div>
                    </div>
                    
                    <div style="max-height: 250px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 8px; margin-top: 15px;">
                        <table class="table-history">
                            <thead><tr><th>Tanggal</th><th>Emosi</th><th>Deskripsi</th></tr></thead>
                            <tbody>
                                <?php if(mysqli_num_rows($q_hist_mood) > 0) { 
                                    while($rm = mysqli_fetch_assoc($q_hist_mood)) { ?>
                                    <tr>
                                        <td style="white-space:nowrap;"><?php echo date('d M Y', strtotime($rm['tanggal'])); ?></td>
                                        <td style="font-weight:600;"><?php echo $rm['emosi']; ?></td>
                                        <td style="color:#64748b;"><?php echo $rm['deskripsi'] ? htmlspecialchars($rm['deskripsi']) : '<i>Tidak ada deskripsi</i>'; ?></td>
                                    </tr>
                                <?php } } else { echo "<tr><td colspan='3' style='text-align:center; padding:15px; color:#94a3b8;'>Belum ada catatan mood harian.</td></tr>"; } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN (Riwayat Sesi Timeline dengan Filter & Ekstensi) -->
            <div>
                <div class="card" style="height: 100%;">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #f1f5f9;">
                        <span>📂 Histori Sesi Anda</span>
                        <select id="filter_status_sesi" onchange="applyTimelineFilter()" style="padding: 6px; border-radius: 6px; font-size: 0.85rem; border: 1px solid #cbd5e1; outline: none; background: #f8fafc; color: #475569; font-weight: 600;">
                            <option value="all">Semua Status</option>
                            <option value="completed">Selesai</option>
                            <option value="pending">Menunggu</option>
                            <option value="approved">Dikonfirmasi</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                    
                    <div class="timeline" id="timeline_container">
                        <?php 
                        if(mysqli_num_rows($q_riwayat_sesi) > 0) {
                            $urutan = mysqli_num_rows($q_riwayat_sesi);
                            while($rs = mysqli_fetch_assoc($q_riwayat_sesi)) {
                                $badgeClass = 'neutral';
                                if($rs['status_sesi'] === 'Completed') $badgeClass = 'success';
                                elseif($rs['status_sesi'] === 'Cancelled') $badgeClass = 'danger';
                                elseif($rs['status_sesi'] === 'Pending') $badgeClass = 'warning';
                                elseif($rs['status_sesi'] === 'Approved') $badgeClass = 'success';
                                
                                $status_lower = strtolower($rs['status_sesi']);
                                $safe_catatan = htmlspecialchars($rs['catatan_konsultan'] ?? '', ENT_QUOTES, 'UTF-8');
                        ?>
                            <div class="timeline-item" data-status="<?php echo $status_lower; ?>">
                                <div class="timeline-dot"></div>
                                <div class="timeline-content">
                                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                                        <h4 style="color:#1e293b; margin:0;">Sesi Ke-<?php echo $urutan; ?></h4>
                                        <span class="badge <?php echo $badgeClass; ?>"><?php echo $rs['status_sesi']; ?></span>
                                    </div>
                                    <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 10px;">
                                        📅 <?php echo date('d M Y', strtotime($rs['tanggal_waktu'])); ?> | ⏰ <?php echo date('H:i', strtotime($rs['tanggal_waktu'])); ?> WIB | 💻 <?php echo $rs['tipe_sesi']; ?>
                                    </p>
                                    
                                    <div style="background: white; border: 1px dashed #cbd5e1; padding: 10px; border-radius: 6px; margin-bottom: 10px;">
                                        <strong style="font-size:0.85rem; color:#475569;">Catatan Persiapan (Internal):</strong>
                                        <p style="font-size:0.85rem; color:#334155; margin-top:4px; font-style:italic;">
                                            <?php echo $rs['catatan_konsultan'] ? '"'.htmlspecialchars($rs['catatan_konsultan']).'"' : '<span style="color:#94a3b8;">Belum ada catatan klinis.</span>'; ?>
                                        </p>
                                    </div>

                                    <!-- Tampilkan File Laporan Jika Ada -->
                                    <?php if ($rs['file_laporan']): ?>
                                        <div style="background: #f0fdfa; border: 1px solid #ccfbf1; padding: 12px; border-radius: 8px; margin-bottom:10px;">
                                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 5px;">
                                                <span style="font-size: 1.2rem;">📝</span>
                                                <strong style="font-size:0.9rem; color:#0d9488;">Berkas Laporan Akhir Sesi</strong>
                                            </div>
                                            <a href="uploads/laporan/<?php echo htmlspecialchars($rs['file_laporan']); ?>" target="_blank" class="btn-outline-small" style="font-size: 0.8rem; background: white;">📄 Lihat / Unduh Berkas PDF</a>
                                        </div>
                                    <?php endif; ?>

                                    <!-- TOMBOL TAMBAH CATATAN / LAPORAN -->
                                    <?php if ($status_lower === 'approved'): ?>
                                        <button class="btn-primary-small" style="background: #f59e0b; width: 100%;" onclick="bukaPopupCatatan('<?php echo $rs['id_sesi']; ?>', '<?php echo $safe_catatan; ?>')">✏️ Tambah/Edit Catatan Sesi</button>
                                    <?php elseif ($status_lower === 'completed'): ?>
                                        <div style="display: flex; gap: 10px;">
                                            <button class="btn-primary-small" style="background: #f59e0b; flex: 1;" onclick="bukaPopupCatatan('<?php echo $rs['id_sesi']; ?>', '<?php echo $safe_catatan; ?>')">✏️ Tambah/Edit Catatan</button>
                                            <button class="btn-primary-small" style="background: #0ea5e9; flex: 1;" onclick="bukaPopupLaporan('<?php echo htmlspecialchars($pasien['nama']); ?>', '<?php echo $rs['id_sesi']; ?>')">📝 Tambah/Edit Laporan (PDF)</button>
                                        </div>
                                    <?php endif; ?>

                                </div>
                            </div>
                        <?php 
                                $urutan--;
                            } 
                        } else {
                            echo "<p id='empty_timeline' style='color:#94a3b8; text-align:center; padding:20px; border:1px dashed #cbd5e1; border-radius:8px;'>Belum ada riwayat sesi dengan pasien ini.</p>";
                        }
                        ?>
                    </div>
                    
                    <!-- Tombol Load More untuk Memperpanjang Histori -->
                    <button id="btnLoadMore" onclick="loadMoreTimeline()" class="btn-outline-small" style="width: 100%; margin-top: 10px; display: none;">Lihat Lebih Banyak ▼</button>
                    <p id="empty_filter_msg" style="display:none; color:#94a3b8; text-align:center; padding:20px; border:1px dashed #cbd5e1; border-radius:8px; margin-top:10px;">Tidak ada sesi dengan status tersebut.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL UBAH FOKUS TERAPI -->
    <div id="modalFokus" class="modal-overlay">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2>Ubah Fokus Terapi</h2>
                <button class="close-btn" onclick="tutupModalFokus()">&times;</button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="font-size: 0.9rem; font-weight:600; color:#475569;">Fokus Pemulihan/Terapi Baru</label>
                        <input type="text" name="fokus_terapi" value="<?php echo htmlspecialchars($pasien['fokus_terapi']); ?>" required class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-small" onclick="tutupModalFokus()">Batal</button>
                    <button type="submit" name="submit_fokus" class="btn-primary-small">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL TAMBAH CATATAN -->
    <div id="popupCatatan" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>Catatan Persiapan Sesi</h2>
                <button class="close-btn" onclick="tutupPopupCatatan()">&times;</button>
            </div>
            <form action="" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id_sesi_catatan" id="id_sesi_catatan">
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="font-size:0.9rem; font-weight:600; color:#475569;">Catatan Pribadi Konsultan</label>
                        <textarea name="catatan_konsultan" id="catatan_konsultan_text" class="form-control" placeholder="Ketik catatan persiapan sesi di sini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-outline-small" onclick="tutupPopupCatatan()">Batal</button>
                    <button type="submit" name="submit_catatan" class="btn-primary-small" style="background:#f59e0b;">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL TAMBAH LAPORAN PDF -->
    <div id="popupLaporan" class="modal-overlay">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>Unggah Laporan Sesi</h2>
                <button class="close-btn" onclick="tutupPopupLaporan()">&times;</button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div style="margin-bottom: 15px; background: #f0fdfa; padding: 15px; border-radius: 8px; border: 1px solid #ccfbf1;">
                        <p><strong>Pasien:</strong> <span id="lbl_laporan_nama"></span></p>
                        <p><strong>ID Sesi:</strong> #<span id="lbl_laporan_idsesi"></span></p>
                    </div>
                    <input type="hidden" name="id_sesi_laporan" id="id_sesi_laporan_input">
                    
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label style="font-size:0.9rem; font-weight:600; color:#475569;">Unggah File Laporan (.PDF)</label>
                        <input type="file" name="file_pdf" class="form-control" accept=".pdf" required>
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
        // --- LOGIKA MODAL FOKUS TERAPI ---
        function bukaModalFokus() { document.getElementById('modalFokus').style.display = 'flex'; }
        function tutupModalFokus() { document.getElementById('modalFokus').style.display = 'none'; }
        
        // --- LOGIKA MODAL CATATAN ---
        function bukaPopupCatatan(idSesi, isiCatatan) {
            document.getElementById("id_sesi_catatan").value = idSesi;
            document.getElementById("catatan_konsultan_text").value = isiCatatan;
            document.getElementById("popupCatatan").style.display = "flex";
        }
        function tutupPopupCatatan() { document.getElementById("popupCatatan").style.display = "none"; }

        // --- LOGIKA MODAL LAPORAN ---
        function bukaPopupLaporan(nama, idSesi) {
            document.getElementById("lbl_laporan_nama").innerText = nama;
            document.getElementById("lbl_laporan_idsesi").innerText = idSesi;
            document.getElementById("id_sesi_laporan_input").value = idSesi;
            document.getElementById("popupLaporan").style.display = "flex";
        }
        function tutupPopupLaporan() { document.getElementById("popupLaporan").style.display = "none"; }

        // Penutupan Modal Global
        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) { event.target.style.display = "none"; }
        }

        // --- LOGIKA FILTER & EXTEND TIMELINE HISTORI SESI ---
        let currentLimit = 3; 

        function applyTimelineFilter() {
            let filter = document.getElementById('filter_status_sesi').value;
            let items = document.querySelectorAll('.timeline-item');
            
            items.forEach(item => {
                let status = item.getAttribute('data-status');
                if (filter === 'all' || status === filter) {
                    item.classList.remove('hidden-by-filter');
                } else {
                    item.classList.add('hidden-by-filter');
                }
            });
            
            currentLimit = 3; 
            renderTimelinePagination();
        }

        function renderTimelinePagination() {
            let visibleItems = document.querySelectorAll('.timeline-item:not(.hidden-by-filter)');
            let btnLoadMore = document.getElementById('btnLoadMore');
            let emptyMsg = document.getElementById('empty_filter_msg');
            
            if(visibleItems.length === 0 && document.querySelectorAll('.timeline-item').length > 0) {
                emptyMsg.style.display = 'block';
            } else {
                emptyMsg.style.display = 'none';
            }

            visibleItems.forEach((item, index) => {
                if (index < currentLimit) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
            
            if (visibleItems.length > currentLimit) {
                btnLoadMore.style.display = 'block';
            } else {
                btnLoadMore.style.display = 'none';
            }
        }

        function loadMoreTimeline() {
            currentLimit += 3; 
            renderTimelinePagination();
        }

        document.addEventListener('DOMContentLoaded', () => {
            applyTimelineFilter();
        });
    </script>
</body>
</html>