<?php
session_start();
// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';

// =========================================================================
// PROTEKSI HALAMAN DAN SELURUH PROSES BACKEND (AJAX & QUERY DB) DIHAPUS 
// UNTUK KEBUTUHAN PREVIEW DESAIN (MOCKUP)
// =========================================================================

$error_msg   = '';
$success_msg = '';

// --- DATA DUMMY KETERSEDIAAN RUTIN ---
// Array ini juga digunakan oleh JavaScript di bawah untuk simulasi AJAX
$existing_slots = [
    'Senin'  => ['09:00', '13:00'],
    'Selasa' => ['10:00'],
    'Rabu'   => ['10:00', '14:00', '19:00'],
    'Jumat'  => ['08:00', '10:00', '13:00', '15:30'] // Contoh Maksimal 4 Slot
];

// Konversi data dummy rutin ke format baris tabel
$dummy_ketersediaan = [];
foreach ($existing_slots as $hari => $jams) {
    foreach ($jams as $jam) {
        $dummy_ketersediaan[] = ['hari' => $hari, 'jam' => $jam];
    }
}

// --- DATA DUMMY HARI LIBUR ---
$dummy_libur = [
    [
        'tanggal' => date('Y-m-d', strtotime('+3 days')),
        'jam' => null, // Libur seharian
        'keterangan' => 'Cuti tahunan'
    ],
    [
        'tanggal' => date('Y-m-d', strtotime('+6 days')),
        'jam' => '10:00', // Libur sebagian
        'keterangan' => 'Keperluan keluarga mendadak'
    ]
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Jadwal - SAS Health (Demo)</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: #f1f5f9; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: 260px; background: linear-gradient(180deg,#0369a1 0%,#0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease; }
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,.1); }
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: .85rem; color: #bae6fd; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
        .sidebar-menu li a { display: block; padding: 15px 25px; color: rgba(255,255,255,.8); text-decoration: none; font-weight: 500; transition: all .3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,.1); color: white; border-left: 4px solid #bae6fd; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,.1); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }

        /* MAIN */
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; font-size: .95rem; }

        /* GRID */
        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,.05); }
        .card h2 { font-size: 1.2rem; color: #1e293b; margin-bottom: 15px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; }

        /* FORM */
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: .9rem; font-weight: 600; color: #475569; margin-bottom: 5px; }
        .form-control { width: 100%; padding: 10px 15px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: .95rem; outline: none; transition: border-color .2s; background: white; }
        .form-control:focus { border-color: #0d9488; }
        .form-control:disabled { background: #f1f5f9; cursor: not-allowed; opacity: .7; }

        /* BUTTONS */
        .btn-primary { background: #0d9488; color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; font-weight: 600; transition: .2s; width: 100%; font-size: .95rem; }
        .btn-primary:hover:not(:disabled) { background: #0f766e; }
        .btn-primary:disabled { background: #94a3b8; cursor: not-allowed; }
        .btn-warning { background: #f59e0b; color: white; border: none; padding: 10px 15px; border-radius: 8px; cursor: pointer; font-weight: 600; transition: .2s; width: 100%; font-size: .95rem; }
        .btn-warning:hover { background: #d97706; }
        .btn-danger-small { background: #fee2e2; color: #b91c1c; border: none; padding: 5px 10px; border-radius: 6px; cursor: pointer; font-size: .8rem; font-weight: 600; text-decoration: none; display: inline-block; }
        .btn-danger-small:hover { background: #fca5a5; }

        /* ALERTS */
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 15px; font-size: .9rem; font-weight: 500; display: flex; align-items: flex-start; gap: 8px; }
        .alert-error   { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }

        /* QUOTA */
        .quota-info { display: flex; align-items: center; gap: 8px; padding: 10px 14px; border-radius: 8px; font-size: .85rem; font-weight: 600; margin-top: 8px; }
        .quota-ok   { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
        .quota-warn { background: #fef3c7; color: #b45309; border: 1px solid #fde68a; }
        .quota-full { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }

        /* RULE BOX */
        .rule-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px 15px; margin-bottom: 15px; font-size: .83rem; color: #166534; line-height: 1.6; }

        /* TABLE */
        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: .9rem; }
        .data-table th, .data-table td { padding: 12px 10px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        .data-table th { color: #64748b; font-weight: 600; background: #f8fafc; }

        /* BADGES */
        .badge-hari  { padding: 4px 10px; border-radius: 20px; font-weight: 600; font-size: .8rem; background: #e0f2fe; color: #0369a1; }
        .badge-libur { padding: 4px 10px; border-radius: 20px; font-weight: 600; font-size: .8rem; background: #fef3c7; color: #b45309; }

        .inline-error { color: #b91c1c; font-size: .82rem; font-weight: 600; margin-top: 5px; display: none; }

        /* MODE TOGGLE */
        .mode-toggle { display: flex; gap: 0; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; margin-bottom: 18px; }
        .mode-toggle-btn { flex: 1; padding: 10px; text-align: center; font-size: .88rem; font-weight: 600; cursor: pointer; border: none; background: #f8fafc; color: #64748b; transition: all .2s; }
        .mode-toggle-btn.active { background: #0d9488; color: white; }
        .mode-toggle-btn:first-child { border-right: 1px solid #cbd5e1; }

        /* PREVIEW RENTANG */
        .preview-box { margin-top: 12px; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; }
        .preview-header { background: #f0fdf4; padding: 10px 15px; font-size: .85rem; font-weight: 700; color: #166534; border-bottom: 1px solid #bbf7d0; display: flex; justify-content: space-between; align-items: center; }
        .preview-scroll { max-height: 220px; overflow-y: auto; }
        .preview-row { display: flex; align-items: flex-start; gap: 10px; padding: 10px 15px; border-bottom: 1px solid #f1f5f9; font-size: .85rem; }
        .preview-row:last-child { border-bottom: none; }
        .preview-date { min-width: 110px; font-weight: 700; color: #1e293b; }
        .preview-hari { min-width: 60px; }
        .preview-slots { display: flex; flex-wrap: wrap; gap: 5px; flex: 1; }
        .slot-chip { background: #e0f2fe; color: #0369a1; padding: 3px 9px; border-radius: 12px; font-size: .78rem; font-weight: 700; }
        .slot-none { color: #94a3b8; font-style: italic; font-size: .82rem; }
        .preview-total { background: #f0fdf4; padding: 10px 15px; font-size: .83rem; color: #065f46; font-weight: 600; border-top: 1px solid #bbf7d0; }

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
            .menu-btn { display: block; margin-top: 0px !important; padding-right: 5px !important; font-size: 1.8rem !important; }
            .content-grid { grid-template-columns: 1fr !important; }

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
            
            #section_rentang > div { grid-template-columns: 1fr !important; } 
        }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<div class="dashboard-layout">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2>🌱 SAS Health</h2>
            <p>Portal Konsultan</p>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboardkonsultan.php">📊 Dashboard Utama</a></li>
            <li class="active"><a href="manajemen_jadwal.php">📅 Manajemen Jadwal</a></li>
            <li><a href="daftarsesi.php">🤝 Daftar Sesi</a></li>
            <li><a href="rekammedis.php">📂 Rekam Medis Pasien</a></li>
            <li><a href="pesankonsultan.php">💬 Pesan & Chat</a></li>
            <li><a href="ratingkonsultan.php">⭐ Rating & Ulasan</a></li>
            <li><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
        </ul>
        <div class="sidebar-footer">
            <a href="../login.php" class="logout-btn">🚪 Keluar</a>
        </div>
    </aside>

    <main class="main-content">
        <!-- BANNER PERINGATAN MODE DEMO -->
        <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-radius: 8px; margin-bottom: 20px; border: 1px solid #fde68a;">
            ⚠️ Mode Demo (UI/UX Review): Data kalender dan form penjadwalan di bawah ini merupakan data dummy statis dan berfungsi secara simulasi.
        </div>

        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                <div>
                    <h1>Manajemen Ketersediaan Jadwal</h1>
                    <p class="text-muted">Atur jam kerja rutin Anda dan ajukan cuti/libur agar pasien tidak memesan di jam tersebut.</p>
                </div>
            </div>
        </header>

        <div class="content-grid">

            <div class="card">
                <h2>🕒 Atur Jam Ketersediaan Rutin</h2>
                <div class="rule-box">
                    📋 <b>Aturan input slot jam:</b><br>
                    • Maksimal <b>4 slot</b> jam per hari<br>
                    • Jarak antar slot <b>minimal 2 jam</b>
                </div>

                <form action="" method="POST" id="form_ketersediaan" novalidate>
                    <div class="form-group">
                        <label>Pilih Hari</label>
                        <select name="hari" id="select_hari" class="form-control" required>
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                            <option value="Minggu">Minggu</option>
                        </select>
                        <div id="quota_info" class="quota-info quota-ok">
                            📊 Slot terpakai: <span id="quota_used">0</span> / 4
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Pilih Jam Mulai Sesi</label>
                        <input type="time" name="jam" id="input_jam" class="form-control" required>
                        <div class="inline-error" id="error_jam"></div>
                        <small style="color:#94a3b8;margin-top:4px;display:block;">Jarak minimal 2 jam dari slot lain di hari yang sama.</small>
                    </div>
                    <button type="submit" name="tambah_ketersediaan" id="btn_tambah" class="btn-primary">+ Tambah Jam Tersedia</button>
                </form>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th>Hari</th><th>Jam Tersedia</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            if (count($dummy_ketersediaan) > 0):
                                foreach ($dummy_ketersediaan as $row_k): ?>
                                <tr>
                                    <td><span class="badge-hari"><?php echo $row_k['hari']; ?></span></td>
                                    <td><b><?php echo $row_k['jam']; ?> WIB</b></td>
                                    <td><a href="#" class="btn-danger-small" onclick="event.preventDefault(); alert('Demo: Simulasi penghapusan slot jadwal.')">Hapus</a></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="3" style="text-align:center;color:#94a3b8;">Belum ada ketersediaan rutin.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h2>🏖️ Atur Hari Libur / Tutup Slot</h2>

                <div class="mode-toggle">
                    <button type="button" class="mode-toggle-btn active" id="btn_mode_single" onclick="setMode('single')">
                        📅 Satu Tanggal
                    </button>
                    <button type="button" class="mode-toggle-btn" id="btn_mode_rentang" onclick="setMode('rentang')">
                        📆 Rentang Tanggal
                    </button>
                </div>

                <form action="" method="POST" id="form_libur">
                    <input type="hidden" name="mode_libur" id="hidden_mode" value="single">

                    <div id="section_single">
                        <div class="form-group">
                            <label>Tanggal Libur</label>
                            <input type="date" name="tanggal" id="input_tanggal_libur" class="form-control"
                                   min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Pilih Jam Libur <small style="color:#94a3b8;font-weight:400;">(opsional — kosongkan untuk libur seharian)</small></label>
                            <div id="jam_libur_container" style="padding:15px;background:#f8fafc;border:1px dashed #cbd5e1;border-radius:8px;color:#64748b;font-size:.85rem;">
                                Silakan pilih tanggal terlebih dahulu.
                            </div>
                        </div>
                    </div>

                    <div id="section_rentang" style="display:none;">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                            <div class="form-group">
                                <label>Tanggal Mulai</label>
                                <input type="date" name="tgl_mulai" id="input_tgl_mulai" class="form-control"
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group">
                                <label>Tanggal Selesai</label>
                                <input type="date" name="tgl_selesai" id="input_tgl_selesai" class="form-control"
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>

                        <div class="rule-box" style="margin-bottom:12px;">
                            ℹ️ Sistem akan otomatis membuat libur untuk <b>semua slot jam</b> yang tersedia pada setiap hari dalam rentang tersebut. Hari tanpa slot jadwal akan dilewati.
                        </div>

                        <div id="preview_rentang_wrapper" style="display:none;">
                            <div class="preview-box">
                                <div class="preview-header">
                                    <span>📋 Preview Libur yang Akan Dibuat</span>
                                    <span id="preview_loading" style="font-size:.78rem;color:#64748b;display:none;">Memuat...</span>
                                </div>
                                <div class="preview-scroll" id="preview_rows"></div>
                                <div class="preview-total" id="preview_total"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:15px;">
                        <label>Keterangan / Alasan</label>
                        <input type="text" name="keterangan" class="form-control"
                               placeholder="Contoh: Cuti tahunan, urusan keluarga..." required>
                    </div>

                    <button type="submit" name="tambah_libur" class="btn-warning">+ Simpan Hari Libur</button>
                </form>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th>Tanggal & Jam</th><th>Keterangan</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php 
                            if (count($dummy_libur) > 0):
                                foreach ($dummy_libur as $row_l):
                                    $tgl_fmt = date('d M Y', strtotime($row_l['tanggal']));
                                    $jam_fmt = !empty($row_l['jam']) ? $row_l['jam'] .' WIB' : 'LIBUR SEHARIAN';
                            ?>
                                <tr>
                                    <td style="white-space:nowrap;">
                                        <b><?php echo $tgl_fmt; ?></b><br>
                                        <span class="badge-libur" style="display:inline-block; margin-top:4px;"><?php echo $jam_fmt; ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row_l['keterangan']); ?></td>
                                    <td><a href="#" class="btn-danger-small" onclick="event.preventDefault(); alert('Demo: Simulasi pembatalan jadwal libur.')">Hapus</a></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="3" style="text-align:center;color:#94a3b8;">Belum ada jadwal libur mendatang.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

<script>
// ── JAVASCRIPT UNTUK TOGGLE SIDEBAR MOBILE ─────────────────────────
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}

// ── Data slot existing dummy direplika ke JavaScript ────────────────
const existingSlots = <?php echo json_encode($existing_slots); ?>;

// ── DOM refs ─────────────────────────────────────────────────────
const selectHari  = document.getElementById('select_hari');
const inputJam    = document.getElementById('input_jam');
const quotaInfo   = document.getElementById('quota_info');
const quotaUsed   = document.getElementById('quota_used');
const errorJam    = document.getElementById('error_jam');
const btnTambah   = document.getElementById('btn_tambah');
const formKet     = document.getElementById('form_ketersediaan');

function toMenit(hhmm) {
    const [h, m] = hhmm.split(':').map(Number);
    return h * 60 + m;
}

// ── Validasi ketersediaan ─────────────────────────────────────────
function updateValidasi() {
    const hari   = selectHari.value;
    const slots  = existingSlots[hari] || [];
    const total  = slots.length;
    const jamVal = inputJam.value;

    quotaUsed.textContent = total;
    quotaInfo.className   = 'quota-info ' + (total >= 4 ? 'quota-full' : total >= 3 ? 'quota-warn' : 'quota-ok');

    if (total >= 4) {
        inputJam.disabled      = true;
        btnTambah.disabled     = true;
        errorJam.style.display = 'none';
        return;
    }
    inputJam.disabled  = false;
    btnTambah.disabled = false;

    if (!jamVal) { errorJam.style.display = 'none'; return; }

    const menitBaru = toMenit(jamVal);
    let konflik = null;
    slots.forEach(s => { if (Math.abs(menitBaru - toMenit(s)) < 120) konflik = s; });

    if (konflik) {
        errorJam.textContent   = `⚠️ Jam ${jamVal} terlalu dekat dengan slot ${konflik}. Jarak minimal 2 jam!`;
        errorJam.style.display = 'block';
        btnTambah.disabled     = true;
    } else {
        errorJam.style.display = 'none';
        btnTambah.disabled     = false;
    }
}

selectHari.addEventListener('change', updateValidasi);
inputJam.addEventListener('input', updateValidasi);
updateValidasi();

formKet.addEventListener('submit', function(e) {
    e.preventDefault(); // Mencegah form reload pada mode mock-up
    const hari   = selectHari.value;
    const slots  = existingSlots[hari] || [];
    const jamVal = inputJam.value;

    if (slots.length >= 4) { alert('Maksimal 4 slot per hari!'); return; }
    if (jamVal) {
        let konflik = null;
        slots.forEach(s => { if (Math.abs(toMenit(jamVal) - toMenit(s)) < 120) konflik = s; });
        if (konflik) { alert(`Jam ${jamVal} terlalu dekat dengan slot ${konflik}. Jarak minimal 2 jam!`); return; }
    }
    
    alert('Demo: Penambahan jam ketersediaan berhasil disimulasikan.');
});

// ── Mode Toggle Libur ─────────────────────────────────────────────
function setMode(mode) {
    document.getElementById('hidden_mode').value = mode;
    const isSingle = mode === 'single';

    document.getElementById('section_single').style.display  = isSingle ? 'block' : 'none';
    document.getElementById('section_rentang').style.display = isSingle ? 'none'  : 'block';

    document.getElementById('btn_mode_single').classList.toggle('active', isSingle);
    document.getElementById('btn_mode_rentang').classList.toggle('active', !isSingle);

    // Required attributes
    document.getElementById('input_tanggal_libur').required = isSingle;
    document.getElementById('input_tgl_mulai').required     = !isSingle;
    document.getElementById('input_tgl_selesai').required   = !isSingle;
}

// ── Single: fetch jam MOCKUP (Tanpa API DB) ───────────────────────
document.getElementById('input_tanggal_libur').addEventListener('change', function() {
    const tgl       = this.value;
    const container = document.getElementById('jam_libur_container');
    container.innerHTML = 'Memuat jadwal...';

    setTimeout(() => {
        const hariList = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        const dateObj = new Date(tgl);
        const hariIndo = hariList[dateObj.getDay()];
        const dataJams = existingSlots[hariIndo] || [];

        if (dataJams.length === 0) {
            container.innerHTML = `<p style="color:#ef4444;font-weight:600;">Tidak ada ketersediaan rutin pada hari ${hariIndo}. (Dianggap libur otomatis)</p>`;
        } else {
            let html = `<p style="color:#0f766e;font-weight:600;margin-bottom:10px;">Jadwal tersedia hari ${hariIndo}:</p><div style="display:flex;flex-wrap:wrap;gap:10px;">`;
            dataJams.forEach(j => {
                html += `<label style="display:flex;align-items:center;gap:5px;background:#e0f2fe;padding:8px 12px;border-radius:6px;cursor:pointer;color:#0369a1;font-weight:600;">
                            <input type="checkbox" name="jam_libur[]" value="${j}"> ${j}
                            </label>`;
            });
            html += `</div><small style="color:#ef4444;display:block;margin-top:10px;line-height:1.4;">*Centang jam yang ingin diliburkan.<br><b>*JANGAN CENTANG APAPUN</b> untuk libur SEHARIAN PENUH.</small>`;
            container.innerHTML = html;
        }
    }, 400); // Simulasi delay jaringan
});

// ── Rentang: preview MOCKUP (Tanpa API DB) ────────────────────────
let previewTimeout = null;

function fetchPreview() {
    const mulai   = document.getElementById('input_tgl_mulai').value;
    const selesai = document.getElementById('input_tgl_selesai').value;
    if (!mulai || !selesai || mulai > selesai) {
        document.getElementById('preview_rentang_wrapper').style.display = 'none';
        return;
    }

    document.getElementById('preview_rentang_wrapper').style.display = 'block';
    document.getElementById('preview_loading').style.display = 'inline';
    document.getElementById('preview_rows').innerHTML = '';
    document.getElementById('preview_total').innerHTML = '';

    clearTimeout(previewTimeout);
    previewTimeout = setTimeout(() => {
        document.getElementById('preview_loading').style.display = 'none';

        let html = '';
        let totalSlot = 0;
        let hariAktif = 0;

        const hariList = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        let curr = new Date(mulai);
        const endD = new Date(selesai);
        let lengthDays = 0;

        while(curr <= endD) {
            lengthDays++;
            let tglFmt = curr.toLocaleDateString('id-ID', {day:'2-digit', month:'short', year:'numeric'});
            let hIndo = hariList[curr.getDay()];
            let jams = existingSlots[hIndo] || [];
            
            html += `<div class="preview-row">
                <div class="preview-date">${tglFmt}</div>
                <div class="preview-hari"><span class="badge-hari" style="font-size:.75rem;">${hIndo}</span></div>
                <div class="preview-slots">`;

            if (jams.length > 0) {
                jams.forEach(j => { html += `<span class="slot-chip">${j}</span>`; });
                totalSlot += jams.length;
                hariAktif++;
            } else {
                html += `<span class="slot-none">Tidak ada slot (dilewati)</span>`;
            }
            html += `</div></div>`;
            
            curr.setDate(curr.getDate() + 1);
        }

        document.getElementById('preview_rows').innerHTML = html;
        document.getElementById('preview_total').innerHTML =
            `✅ Total: <b>${hariAktif} hari aktif</b> · <b>${totalSlot} slot</b> yang akan diliburkan dari ${lengthDays} hari dalam rentang.`;
            
    }, 500); // Simulasi delay jaringan
}

document.getElementById('input_tgl_mulai').addEventListener('change', function() {
    const selesaiEl = document.getElementById('input_tgl_selesai');
    selesaiEl.min = this.value;
    if (selesaiEl.value && selesaiEl.value < this.value) selesaiEl.value = this.value;
    fetchPreview();
});
document.getElementById('input_tgl_selesai').addEventListener('change', fetchPreview);

// ── Validasi submit form libur ────────────────────────────────────
document.getElementById('form_libur').addEventListener('submit', function(e) {
    e.preventDefault(); // Mencegah refresh karena ini mockup
    const mode = document.getElementById('hidden_mode').value;
    if (mode === 'rentang') {
        const mulai   = document.getElementById('input_tgl_mulai').value;
        const selesai = document.getElementById('input_tgl_selesai').value;
        if (!mulai || !selesai) { alert('Harap isi tanggal mulai dan tanggal selesai!'); return; }
        if (mulai > selesai)   { alert('Tanggal selesai harus sama atau setelah tanggal mulai!'); return; }
    }
    alert('Demo: Data hari libur berhasil disimulasikan penyimpanannya.');
});
</script>
</body>
</html>