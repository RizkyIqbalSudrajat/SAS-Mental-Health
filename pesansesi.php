<?php
session_start();
require 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// PROTEKSI HALAMAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pasien') {
    header("Location: login.php"); exit;
}
$id_pasien = $_SESSION['id_user'];

// --- FETCH DATA TIPE PASIEN (BINUS/NON-BINUS) ---
$q_pasien_data = mysqli_query($koneksi, "SELECT tipe_pasien FROM pasien WHERE id_pasien = '$id_pasien'");
$data_pasien = mysqli_fetch_assoc($q_pasien_data);
$tipe_pasien = $data_pasien['tipe_pasien'] ?? 'Non-Binus';

// =========================================================================
// API ENDPOINT: MENCARI SLOT WAKTU (AJAX) - REALTIME VALIDATION
// =========================================================================
if (isset($_GET['fetch_slots'])) {
    $id_k = mysqli_real_escape_string($koneksi, $_GET['id_konsultan']);
    $tgl = mysqli_real_escape_string($koneksi, $_GET['tanggal']);
    
    $hari_inggris = date('l', strtotime($tgl));
    $translate_hari = ['Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu', 'Sunday'=>'Minggu'];
    $hari_indo = $translate_hari[$hari_inggris];

    $response = ['slots' => []];

    if(empty($id_k) || empty($tgl)) { echo json_encode($response); exit; }

    $q_ket = mysqli_query($koneksi, "SELECT jam FROM ketersediaan_konsultan WHERE id_konsultan = '$id_k' AND hari = '$hari_indo'");
    $all_slots = [];
    while($r = mysqli_fetch_assoc($q_ket)) { $all_slots[] = date('H:i', strtotime($r['jam'])); }

    $q_libur_full = mysqli_query($koneksi, "SELECT * FROM libur_konsultan WHERE id_konsultan = '$id_k' AND tanggal = '$tgl' AND jam IS NULL");
    if (mysqli_num_rows($q_libur_full) > 0) { echo json_encode($response); exit; }

    $libur_partial = [];
    $q_libur_part = mysqli_query($koneksi, "SELECT jam FROM libur_konsultan WHERE id_konsultan = '$id_k' AND tanggal = '$tgl' AND jam IS NOT NULL");
    while($r = mysqli_fetch_assoc($q_libur_part)) { $libur_partial[] = date('H:i', strtotime($r['jam'])); }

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
// NORMAL PAGE LOGIC
// =========================================================================

// FETCHING DATA KONSULTAN BESERTA FOTO PROFIL DAN RATA-RATA RATING
$query_konsultan = mysqli_query($koneksi, "
    SELECT u.id_user, u.nama, u.foto_profil, k.spesialisasi, k.tipe_konsultan, 
           IFNULL(AVG(r.nilai_rating), 0) as avg_rating, 
           COUNT(r.id_rating) as total_ulasan
    FROM users u 
    JOIN konsultan k ON u.id_user = k.id_konsultan 
    LEFT JOIN rating r ON k.id_konsultan = r.id_konsultan
    WHERE u.role = 'Konsultan' AND k.status_validasi = 'Approved'
    GROUP BY u.id_user
");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $keluhan_awal = mysqli_real_escape_string($koneksi, $_POST['keluhan_awal']);
    $jenis_sesi = mysqli_real_escape_string($koneksi, $_POST['jenis_sesi']);
    $id_konsultan = mysqli_real_escape_string($koneksi, $_POST['id_konsultan']);
    $tanggal = mysqli_real_escape_string($koneksi, $_POST['tanggal_sesi']);
    $waktu = mysqli_real_escape_string($koneksi, $_POST['waktu_sesi']);
    $tipe_konsul_dipilih = mysqli_real_escape_string($koneksi, $_POST['tipe_konsul_selected']); // Hidden input untuk validasi PHP

    $tanggal_waktu = $tanggal . ' ' . $waktu . ':00';

    if(empty($id_konsultan) || empty($waktu) || empty($tanggal)) {
        echo "<script>alert('Harap pilih Konsultan, Tanggal, dan Waktu Sesi terlebih dahulu!');</script>";
    } else {
        if (strtotime($tanggal_waktu) < time()) {
            echo "<script>alert('Gagal: Waktu atau jam sesi yang Anda pilih sudah berlalu untuk hari ini!');</script>";
        } else {
            // Validasi PHP: Tentukan harga berdasarkan kecocokan status Binus
            $estimasi_biaya = 150000; // Harga default
            if ($tipe_pasien === 'Binus' && $tipe_konsul_dipilih === 'Binus') {
                $estimasi_biaya = 0; // Gratis jika Pasien Binus memilih Konsultan Binus
            }

            // SIMPAN DATA KE SESSION SEMENTARA UNTUK DILEMPAR KE HALAMAN CHECKOUT
            $_SESSION['checkout_data'] = [
                'id_konsultan' => $id_konsultan,
                'keluhan_awal' => $keluhan_awal,
                'jenis_sesi' => $jenis_sesi,
                'tanggal_waktu' => $tanggal_waktu,
                'estimasi_biaya' => $estimasi_biaya
            ];

            // REDIRECT KE CHECKOUT.PHP
            header("Location: checkout.php"); 
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Sesi Konsultasi - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; }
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
        
        .card { background: white; padding: 20px 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); }
        
        /* Modifikasi patient-avatar untuk menampung gambar (img) dengan baik */
        .patient-avatar { width: 45px; height: 45px; display: flex; justify-content: center; align-items: center; border-radius: 50%; object-fit: cover; }
        .bg-purple { background: #f3e8ff; color: #7e22ce; font-weight: 700; font-size: 1.1rem; }
        
        .journal-input { width: 100%; padding: 12px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; outline: none; resize: none; font-family: inherit; transition: border-color 0.3s; }
        .journal-input:focus { border-color: #0d9488; }
        .booking-container.wide-layout { max-width: 100%; }
        .booking-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .booking-section { margin-bottom: 0 !important; display: flex; flex-direction: column; }
        .booking-section h3 { color: #1e293b; font-size: 1.1rem; margin-bottom: 15px; border-left: 4px solid #0d9488; padding-left: 10px; }
        
        .selection-grid.compact-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 12px; }
        .select-card { border: 2px solid #e2e8f0; border-radius: 12px; padding: 15px; text-align: center; cursor: pointer; transition: all 0.2s; background: #f8fafc; position: relative;}
        .select-card:hover { border-color: #99f6e4; background: #f0fdfa; }
        .select-card.active { border-color: #0d9488; background: #ccfbf1; box-shadow: 0 4px 15px rgba(13, 148, 136, 0.1); }
        .compact-grid .select-card h4 { font-size: 0.95rem; color: #1e293b; margin-bottom: 3px; }
        .select-card p { font-size: 0.8rem; color: #64748b; line-height: 1.3;}
        
        /* Gaya Bintang di Card Konsultan */
        .card-rating { position: absolute; top: 10px; right: 10px; background: white; padding: 4px 8px; border-radius: 15px; font-size: 0.75rem; font-weight: bold; color: #1e293b; box-shadow: 0 2px 5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 4px;}
        .card-rating span { color: #f59e0b; font-size: 0.9rem;} /* Warna emas untuk ikon bintang */

        .time-slots { display: flex; flex-wrap: wrap; gap: 10px; }
        .time-slot { padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; font-weight: 500; color: #475569; cursor: pointer; background: white; transition: all 0.2s; }
        .time-slot:hover { border-color: #0d9488; color: #0d9488; }
        .time-slot.active { background: #0d9488; color: white; border-color: #0d9488; }
        .time-slot.disabled { background: #f1f5f9; color: #94a3b8; cursor: not-allowed; border-color: #e2e8f0; }
        
        .summary-box { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border-radius: 12px; padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; color: white; box-shadow: 0 10px 25px rgba(15, 23, 42, 0.2); }
        .summary-details h3 { font-size: 1.2rem; margin-bottom: 5px; border: none; padding: 0; color: white; }
        .summary-price { flex-grow: 1; text-align: center; }
        .summary-price h2 { font-size: 2rem; color: #34d399; }
        .price-strike { text-decoration: line-through; color: #94a3b8; font-size: 1.2rem; margin-right: 10px; font-weight: normal;}

        /* =======================================================
           RESPONSIVE MOBILE CSS (DITAMBAHKAN)
           ======================================================= */
        .menu-btn { display: none; background: none; border: none; font-size: 1.8rem; color: #1e293b; cursor: pointer; padding-right: 15px; }
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }
        .topbar-left { display: flex; align-items: center; width: 100%; }

        @media (max-width: 992px) {
            .sidebar { left: -280px; transition: 0.3s ease; z-index: 1000; }
            .sidebar.open { left: 0; }
            
            .main-content { margin-left: 0; padding: 20px; width: 100%; }
            .menu-btn { display: block; }
            
            .topbar { flex-direction: column; align-items: flex-start; gap: 10px; margin-bottom: 20px; }
            
            /* Mengubah grid form menjadi 1 kolom yang menumpuk ke bawah */
            .booking-grid { grid-template-columns: 1fr; }
            
            /* Mengubah kotak summary harga agar tersusun menurun */
            .summary-box { flex-direction: column; gap: 15px; text-align: center; padding: 20px; }
            .summary-price { margin: 5px 0; }
            .summary-box button { width: 100%; }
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

    <script>
        const TIPE_PASIEN_SAYA = "<?php echo $tipe_pasien; ?>";
    </script>

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>🌱 SAS Health</h2>
                <p>Portal Pasien</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardpasien.php">🏠 Beranda Saya</a></li>
                <li class="active"><a href="pesansesi.php">📅 Pesan Sesi Baru</a></li>
                <li><a href="jadwalkonsultasi.php">🤝 Jadwal Konsultasi</a></li>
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
                        <h1>Pesan Sesi Konsultasi</h1>
                        <p class="text-muted">Lengkapi formulir di bawah ini untuk menjadwalkan sesi dengan konsultan kami.</p>
                    </div>
                </div>
            </header>

            <div class="booking-container wide-layout">
                <form action="" method="POST" id="bookingForm">
                    <input type="hidden" name="jenis_sesi" id="input_jenis_sesi" value="Online">
                    <input type="hidden" name="id_konsultan" id="input_id_konsultan" value="">
                    <input type="hidden" name="waktu_sesi" id="input_waktu_sesi" value="">
                    <input type="hidden" name="tipe_konsul_selected" id="input_tipe_konsul" value="">

                    <div class="booking-grid">
                        <div class="card booking-section">
                            <h3>1. Apa yang sedang kamu rasakan?</h3>
                            <textarea name="keluhan_awal" class="journal-input" placeholder="Contoh: Saya merasa sangat cemas..." required style="height: 120px;"></textarea>
                        </div>

                        <div class="card booking-section">
                            <h3>2. Pilih Jenis Sesi</h3>
                            <div class="selection-grid compact-grid">
                                <div class="select-card active" onclick="pilihJenisSesi(this, 'Online')">
                                    <span style="font-size: 1.8rem; display: block; margin-bottom: 5px;">💻</span>
                                    <h4>Online</h4>
                                </div>
                                <div class="select-card" onclick="pilihJenisSesi(this, 'Onsite')">
                                    <span style="font-size: 1.8rem; display: block; margin-bottom: 5px;">🏥</span>
                                    <h4>Onsite</h4>
                                </div>
                            </div>
                        </div>

                        <div class="card booking-section">
                            <h3>3. Pilih Konsultan</h3>
                            <div class="selection-grid compact-grid">
                                <?php
                                if (mysqli_num_rows($query_konsultan) > 0) {
                                    while($row_k = mysqli_fetch_assoc($query_konsultan)) {
                                        $spesialisasi = !empty($row_k['spesialisasi']) ? htmlspecialchars($row_k['spesialisasi']) : 'Psikologi Umum';
                                        
                                        // Pembeda Label/Badge Binus dan Non-Binus
                                        if ($row_k['tipe_konsultan'] == 'Binus') {
                                            $badge_tipe = "<span style='display:inline-block; margin-top:8px; padding:4px 10px; background:#e0f2fe; color:#0284c7; border-radius:15px; font-size:0.7rem; font-weight:bold;'>🏢 Internal Binus</span>";
                                        } else {
                                            $badge_tipe = "<span style='display:inline-block; margin-top:8px; padding:4px 10px; background:#f1f5f9; color:#475569; border-radius:15px; font-size:0.7rem; font-weight:bold;'>🌐 Non-Binus</span>";
                                        }

                                        // Format Rating
                                        $rating_teks = number_format($row_k['avg_rating'], 1);
                                        $total_ulasan = $row_k['total_ulasan'];

                                        // Menyiapkan Foto Profil / Avatar Konsultan
                                        $foto_konsultan = !empty($row_k['foto_profil']) ? 'uploads/profil/' . $row_k['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($row_k['nama']) . '&background=e0f2fe&color=0369a1';
                                ?>
                                    <div class="select-card" onclick="pilihKonsultan(this, '<?php echo $row_k['id_user']; ?>', '<?php echo $row_k['tipe_konsultan']; ?>')">
                                        
                                        <div class="card-rating">
                                            <span>★</span> <?php echo $rating_teks; ?> <small style="color:#94a3b8; margin-left:3px;">(<?php echo $total_ulasan; ?>)</small>
                                        </div>

                                        <img src="<?php echo htmlspecialchars($foto_konsultan); ?>" alt="Avatar" class="patient-avatar" style="margin: 0 auto 10px auto;" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($row_k['nama']); ?>&background=e0f2fe&color=0369a1';">
                                        
                                        <h4><?php echo htmlspecialchars($row_k['nama']); ?></h4>
                                        <p><?php echo $spesialisasi; ?></p>
                                        <?php echo $badge_tipe; ?>
                                    </div>
                                <?php } } else { echo "<p style='color:#ef4444; font-size:0.9rem;'>Belum ada konsultan yang tersedia.</p>"; } ?>
                            </div>
                        </div>

                        <div class="card booking-section">
                            <h3>4. Tentukan Jadwal Dinamis</h3>
                            <div style="margin-bottom: 15px;">
                                <input type="date" name="tanggal_sesi" id="tanggal_sesi" required min="<?php echo date('Y-m-d'); ?>" style="padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; width: 100%; outline: none;" onchange="fetchJadwalLive()">
                            </div>
                            
                            <div>
                                <div class="time-slots" id="time_slots_container">
                                    <p style="color:#94a3b8; font-size:0.9rem;">Pilih Konsultan dan Tanggal terlebih dahulu.</p>
                                </div>
                            </div>
                        </div>
                    </div> 
                    
                    <div class="summary-box">
                        <div class="summary-details">
                            <h3>Estimasi Biaya</h3>
                            <p id="label_keterangan_biaya" style="color: #64748b; font-size: 0.9rem;">Biaya disamaratakan untuk tahap awal.</p>
                        </div>
                        <div class="summary-price" id="tampilan_harga">
                            <h2>Rp 150.000</h2>
                        </div>
                        <button type="submit" class="btn-primary" style="background: #10b981; font-size: 1.1rem; padding: 12px 40px; border-radius: 8px; border: none; font-weight: bold; cursor: pointer;">Lanjut ke Pembayaran</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        function pilihJenisSesi(elemen, nilai) {
            bersihkanActive(elemen.parentElement);
            elemen.classList.add('active');
            document.getElementById('input_jenis_sesi').value = nilai;
        }

        // FUNGSI PILIH KONSULTAN DIPERBARUI UNTUK MENANGANI LOGIKA DISKON
        function pilihKonsultan(elemen, id_konsul, tipe_konsul) {
            bersihkanActive(elemen.parentElement);
            elemen.classList.add('active');
            
            // Set Hidden Inputs
            document.getElementById('input_id_konsultan').value = id_konsul;
            document.getElementById('input_tipe_konsul').value = tipe_konsul;

            // Logika Evaluasi Diskon
            evaluasiDiskonBinus(tipe_konsul);

            fetchJadwalLive(); // Memanggil trigger jadwal otomatis
        }

        // FUNGSI JAVASCRIPT UNTUK MENGUBAH TAMPILAN HARGA JIKA PASIEN BINUS MEMILIH KONSULTAN BINUS
        function evaluasiDiskonBinus(tipeKonsultan) {
            let containerHarga = document.getElementById('tampilan_harga');
            let labelKet = document.getElementById('label_keterangan_biaya');

            if (TIPE_PASIEN_SAYA === 'Binus' && tipeKonsultan === 'Binus') {
                containerHarga.innerHTML = `
                    <span class="price-strike">Rp 150.000</span>
                    <h2 style="display:inline-block; color:#fde047;">GRATIS (Rp 0)</h2>
                `;
                labelKet.innerHTML = "<span style='color:#34d399; font-weight:bold;'>✓ Benefit Mahasiswa Binus Diterapkan!</span>";
            } else {
                containerHarga.innerHTML = `<h2>Rp 150.000</h2>`;
                labelKet.innerHTML = "Biaya disamaratakan untuk tahap awal.";
            }
        }

        function pilihWaktuSesi(elemen, nilai) {
            if (elemen.classList.contains('disabled')) return;
            bersihkanActive(elemen.parentElement);
            elemen.classList.add('active');
            document.getElementById('input_waktu_sesi').value = nilai;
        }

        function bersihkanActive(container) {
            let opsi = container.children;
            for (let i = 0; i < opsi.length; i++) {
                if (!opsi[i].classList.contains('disabled')) opsi[i].classList.remove('active');
            }
        }

        function fetchJadwalLive() {
            let idKonsultan = document.getElementById('input_id_konsultan').value;
            let tanggal = document.getElementById('tanggal_sesi').value;
            let container = document.getElementById('time_slots_container');
            
            // Reset hidden input waktu
            document.getElementById('input_waktu_sesi').value = '';

            if(!idKonsultan || !tanggal) {
                container.innerHTML = '<p style="color:#94a3b8; font-size:0.9rem;">Pilih Konsultan dan Tanggal terlebih dahulu.</p>';
                return;
            }

            container.innerHTML = '<p style="color:#0f766e; font-size:0.9rem; font-weight:bold;">Memuat jadwal dari database...</p>';

            fetch(`pesansesi.php?fetch_slots=1&id_konsultan=${idKonsultan}&tanggal=${tanggal}`)
            .then(res => res.json())
            .then(data => {
                if(data.slots.length === 0) {
                    container.innerHTML = '<p style="color:#ef4444; font-size:0.9rem; font-weight:600;">❌ Konsultan tidak memiliki jadwal di hari ini.</p>';
                    return;
                }

                let html = '';
                data.slots.forEach(slot => {
                    if(slot.disabled) {
                        html += `<div class="time-slot disabled">${slot.time} (${slot.reason})</div>`;
                    } else {
                        html += `<div class="time-slot" onclick="pilihWaktuSesi(this, '${slot.time}')">${slot.time}</div>`;
                    }
                });
                container.innerHTML = html;
            })
            .catch(err => {
                container.innerHTML = '<p style="color:#ef4444; font-size:0.9rem;">Terjadi kesalahan saat memuat jadwal.</p>';
            });
        }
        
        document.getElementById('bookingForm').onsubmit = function() {
            if(document.getElementById('input_waktu_sesi').value === '') {
                alert('Anda harus memilih Jam Sesi Terlebih dahulu!');
                return false;
            }
            return true;
        }
    </script>
</body>
</html>