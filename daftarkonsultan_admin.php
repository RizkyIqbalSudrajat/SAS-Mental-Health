<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Hanya Admin yang boleh mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$id_admin = $_SESSION['id_user'];
$nama_admin = $_SESSION['nama'];

// Mengambil Foto Profil Admin
$q_admin_data = mysqli_query($koneksi, "SELECT foto_profil FROM users WHERE id_user = '$id_admin'");
$admin_data = mysqli_fetch_assoc($q_admin_data);
$foto_profil_admin = !empty($admin_data['foto_profil']) ? 'uploads/profil/' . $admin_data['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($nama_admin) . '&background=1e293b&color=fff';

// =========================================================================
// LOGIKA 1: PROSES UPDATE STATUS AKUN (Aktif / Tidak Aktif)
// =========================================================================
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id_konsul = mysqli_real_escape_string($koneksi, $_GET['id']);
    $status_akun_baru = ($_GET['action'] === 'aktifkan') ? 'Aktif' : 'Tidak Aktif';

    mysqli_query($koneksi, "UPDATE konsultan SET status_konsultan = '$status_akun_baru' WHERE id_konsultan = '$id_konsul'");
    header("Location: daftarkonsultan_admin.php");
    exit;
}

// =========================================================================
// LOGIKA 2: PROSES UPDATE STATUS VALIDASI (Pending, Approved, Rejected)
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_validasi'])) {
    $id_konsul_val = mysqli_real_escape_string($koneksi, $_POST['id_konsultan']);
    $validasi_baru = mysqli_real_escape_string($koneksi, $_POST['status_validasi_baru']);

    if (mysqli_query($koneksi, "UPDATE konsultan SET status_validasi = '$validasi_baru' WHERE id_konsultan = '$id_konsul_val'")) {
        echo "<script>alert('Status validasi konsultan berhasil diperbarui!'); window.location.href='daftarkonsultan_admin.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal memperbarui status validasi.');</script>";
    }
}

// =========================================================================
// LOGIKA 3: FETCHING DAFTAR KONSULTAN (DENGAN FILTER)
// =========================================================================
$where_clause = "u.role = 'Konsultan'";

// Filter Pencarian Keyword (Nama)
$search_query = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : '';
if (!empty($search_query)) {
    $where_clause .= " AND u.nama LIKE '%$search_query%'";
}

// Filter Tipe Konsultan
$filter_tipe = isset($_GET['filter_tipe']) ? mysqli_real_escape_string($koneksi, $_GET['filter_tipe']) : 'Semua';
if ($filter_tipe !== 'Semua') {
    $where_clause .= " AND k.tipe_konsultan = '$filter_tipe'";
}

// Filter Status Akun
$filter_akun = isset($_GET['filter_akun']) ? mysqli_real_escape_string($koneksi, $_GET['filter_akun']) : 'Semua';
if ($filter_akun !== 'Semua') {
    $where_clause .= " AND k.status_konsultan = '$filter_akun'";
}

// Query mengambil data konsultan beserta rating rata-rata
$query_konsultan = mysqli_query($koneksi, "
    SELECT 
        u.id_user, u.nama, u.foto_profil, u.email, u.created_at,
        k.spesialisasi, k.tipe_konsultan, k.dokumen_lisensi, k.status_validasi, k.status_konsultan,
        IFNULL(AVG(r.nilai_rating), 0) as avg_rating,
        COUNT(r.id_rating) as total_ulasan
    FROM users u
    JOIN konsultan k ON u.id_user = k.id_konsultan
    LEFT JOIN rating r ON k.id_konsultan = r.id_konsultan
    WHERE $where_clause
    GROUP BY u.id_user
    ORDER BY u.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Konsultan (Admin) - BAC MentalHealth</title>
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
            display: block;
        }

        .dashboard-layout {
            display: flex;
            width: 100%;
            min-height: 100vh;
        }

        /* --- SIDEBAR ADMIN --- */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            z-index: 1000; /* Diubah agar tampil di atas overlay mobile */
        }

        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 5px;
            color: #f8fafc;
        }

        .sidebar-header p {
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
            flex: 1;
        }

        .sidebar-menu li a {
            display: block;
            padding: 15px 25px;
            color: #94a3b8;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .sidebar-menu li:hover a,
        .sidebar-menu li.active a {
            background: rgba(255, 255, 255, 0.05);
            color: white;
            border-left: 4px solid #38bdf8;
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        .logout-btn {
            color: #fca5a5;
            text-decoration: none;
            font-weight: 600;
            display: block;
        }

        /* --- MAIN CONTENT --- */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .topbar h1 {
            color: #1e293b;
            font-size: 1.8rem;
        }

        .text-muted {
            color: #64748b;
            margin-top: 5px;
            font-size: 0.95rem;
        }

        .avatar-admin {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #0ea5e9;
        }

        /* --- FILTER FORM --- */
        .filter-form-row {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 25px;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f1f5f9;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.9rem;
            outline: none;
            background: white;
        }

        .btn-filter {
            background: #0ea5e9;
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
            background: #0284c7;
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

        /* --- TABS --- */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .tab-btn {
            background: none;
            border: 1px solid #cbd5e1;
            font-size: 0.9rem;
            font-weight: 600;
            color: #475569;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .tab-btn:hover {
            color: #0ea5e9;
            background: #f0f9ff;
            border-color: #bae6fd;
        }

        .tab-btn.active {
            color: white;
            background: #1e293b;
            border-color: #1e293b;
        }

        /* --- CARD GRID --- */
        .konsultan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .k-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            border: 1px solid #f1f5f9;
            transition: 0.2s;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .k-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(14, 165, 233, 0.08);
            border-color: #e0f2fe;
        }

        /* Efek hitam putih jika akun tidak aktif */
        .k-card.inactive .k-avatar {
            filter: grayscale(100%);
            opacity: 0.6;
        }

        .k-card.inactive {
            background: #f8fafc;
        }

        .k-top {
            display: flex;
            gap: 15px;
            align-items: flex-start;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px dashed #e2e8f0;
        }

        .k-avatar {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #cbd5e1;
            flex-shrink: 0;
        }

        .k-info h3 {
            font-size: 1.1rem;
            color: #1e293b;
            margin-bottom: 3px;
        }

        .k-info p {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 5px;
        }

        .badge-tipe {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: bold;
            background: #e0f2fe;
            color: #0369a1;
            display: inline-block;
        }

        .badge-tipe.nonbinus {
            background: #f1f5f9;
            color: #475569;
        }

        .val-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .val-badge.pending {
            background: #fef3c7;
            color: #b45309;
        }

        .val-badge.approved {
            background: #dcfce7;
            color: #15803d;
        }

        .val-badge.rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .k-details {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 20px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
        }

        .status-akun-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        /* Form Update Validasi */
        .form-validasi {
            background: #f8fafc;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            margin-bottom: 15px;
        }

        .form-validasi label {
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 5px;
            display: block;
        }

        .val-select-group {
            display: flex;
            gap: 8px;
        }

        .val-select-group select {
            flex: 1;
            padding: 6px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            outline: none;
            font-size: 0.85rem;
        }

        .val-select-group button {
            background: #1e293b;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .k-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .btn-link {
            display: inline-block;
            width: 100%;
            text-align: center;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-link.primary {
            background: #0ea5e9;
            color: white;
        }

        .btn-link.primary:hover {
            background: #0284c7;
        }

        .btn-link.outline {
            background: transparent;
            border: 1px solid #cbd5e1;
            color: #475569;
        }

        .btn-link.outline:hover {
            background: #f1f5f9;
        }

        .btn-link.suspend {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-link.suspend:hover {
            background: #fecaca;
        }

        .btn-link.activate {
            background: #dcfce7;
            color: #166534;
        }

        /* Bintang Rating */
        .rating-star {
            color: #f59e0b;
            font-size: 1rem;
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
            .menu-btn { display: block; }
            
            .topbar { flex-direction: column; align-items: flex-start; gap: 15px; margin-bottom: 20px; position: relative;}
            .topbar-left { display: flex; align-items: center; width: 100%; }
            .topbar-left h1 { font-size: 1.4rem; }
            
            /* Mengatur foto profil agar tidak tertimpa/overlap */
            .avatar-admin { position: absolute; right: 0; top: 0; }
            
            .filter-form-row { flex-direction: column; align-items: stretch; padding: 15px;}
            .filter-group select, .filter-group input { width: 100%; }
            
            /* Mengubah grid agar jadi satu kolom di mobile */
            .konsultan-grid { grid-template-columns: 1fr; }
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
                <h2>🛡️ SAS Admin</h2>
                <p>Pusat Kendali Sistem</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardadmin.php">📊 Dashboard Utama</a></li>
                <li><a href="pemesanansesi_admin.php">📅 Daftar Pemesanan Sesi</a></li>
                <li><a href="daftarpasien_admin.php">🧑‍🤝‍🧑 Daftar Pasien</a></li>
                <li class="active"><a href="daftarkonsultan_admin.php">👨‍⚕️ Daftar Konsultan</a></li>
                <li><a href="pesanadmin.php">💬 Pesan & Chat</a></li>
                <li><a href="transaksiadmin.php">💰 Pendapatan & Transaksi</a></li>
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
                        <h1>Manajemen Data Konsultan</h1>
                        <p class="text-muted">Verifikasi berkas, kelola status, dan pantau kinerja seluruh konsultan platform.</p>
                    </div>
                </div>
            </header>

            <form action="" method="GET" class="filter-form-row">
                <div class="filter-group">
                    <label>Cari Nama Konsultan</label>
                    <input type="text" name="search" placeholder="Masukkan nama..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>

                <div class="filter-group">
                    <label>Tipe Konsultan</label>
                    <select name="filter_tipe">
                        <option value="Semua" <?php echo ($filter_tipe === 'Semua') ? 'selected' : ''; ?>>Semua Tipe</option>
                        <option value="Binus" <?php echo ($filter_tipe === 'Binus') ? 'selected' : ''; ?>>Internal Binus</option>
                        <option value="Non-Binus" <?php echo ($filter_tipe === 'Non-Binus') ? 'selected' : ''; ?>>Non-Binus (Eksternal)</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Status Akun</label>
                    <select name="filter_akun">
                        <option value="Semua" <?php echo ($filter_akun === 'Semua') ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="Aktif" <?php echo ($filter_akun === 'Aktif') ? 'selected' : ''; ?>>🟢 Hanya Aktif</option>
                        <option value="Tidak Aktif" <?php echo ($filter_akun === 'Tidak Aktif') ? 'selected' : ''; ?>>🔴 Tidak Aktif (Suspend)</option>
                    </select>
                </div>

                <button type="submit" class="btn-filter">Terapkan Filter</button>
                <?php if (!empty($search_query) || $filter_tipe !== 'Semua' || $filter_akun !== 'Semua'): ?>
                    <a href="daftarkonsultan_admin.php" class="btn-reset">Reset</a>
                <?php endif; ?>
            </form>

            <div class="filter-tabs">
                <button type="button" class="tab-btn active" onclick="filterData('all', this)">Semua Registrasi</button>
                <button type="button" class="tab-btn" onclick="filterData('pending', this)">⏳ Menunggu Validasi</button>
                <button type="button" class="tab-btn" onclick="filterData('approved', this)">✅ Diterima (Approved)</button>
                <button type="button" class="tab-btn" onclick="filterData('rejected', this)">❌ Ditolak (Rejected)</button>
            </div>

            <div class="konsultan-grid">
                <?php
                if (mysqli_num_rows($query_konsultan) > 0) {
                    while ($k = mysqli_fetch_assoc($query_konsultan)) {
                        $val_lower = strtolower($k['status_validasi']);
                        $is_aktif = ($k['status_konsultan'] === 'Aktif');
                        $card_class = $is_aktif ? '' : 'inactive';

                        $foto_k = !empty($k['foto_profil']) ? 'uploads/profil/' . $k['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($k['nama']) . '&background=e0f2fe&color=0369a1';
                        $tipe_class = ($k['tipe_konsultan'] === 'Binus') ? '' : 'nonbinus';

                        // Rating Format
                        $rating_text = number_format($k['avg_rating'], 1);
                        $ulasan = $k['total_ulasan'];
                ?>
                        <div class="k-card item-konsultan <?php echo $card_class; ?>" data-val="<?php echo $val_lower; ?>">

                            <span class="val-badge <?php echo $val_lower; ?>"><?php echo htmlspecialchars($k['status_validasi']); ?></span>

                            <div class="k-top">
                                <img src="<?php echo htmlspecialchars($foto_k); ?>" alt="Avatar" class="k-avatar" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($k['nama']); ?>&background=e0f2fe&color=0369a1';">
                                <div class="k-info">
                                    <h3><?php echo htmlspecialchars($k['nama']); ?></h3>
                                    <p><?php echo htmlspecialchars($k['spesialisasi'] ?? 'Psikologi Umum'); ?></p>
                                    <span class="badge-tipe <?php echo $tipe_class; ?>">
                                        <?php echo ($k['tipe_konsultan'] === 'Binus') ? '🏢 Internal Binus' : '🌐 Non-Binus'; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="k-details">
                                <?php if ($val_lower === 'approved'): ?>
                                    <div class="detail-row">
                                        <span style="color:#64748b;">Rating Kinerja:</span>
                                        <span><span class="rating-star">★</span> <b><?php echo $rating_text; ?></b> <small style="color:#94a3b8;">(<?php echo $ulasan; ?>)</small></span>
                                    </div>
                                <?php endif; ?>

                                <div class="detail-row">
                                    <span style="color:#64748b;">Lisensi/Sertifikat:</span>
                                    <?php if (!empty($k['dokumen_lisensi'])): ?>
                                        <a href="<?php echo htmlspecialchars($k['dokumen_lisensi']); ?>" target="_blank" style="color:#0ea5e9; font-weight:600; text-decoration:none;">📄 Lihat Dokumen</a>
                                    <?php else: ?>
                                        <span style="color:#ef4444; font-size:0.8rem;">Belum Diunggah</span>
                                    <?php endif; ?>
                                </div>

                                <div class="detail-row" style="margin-top: 5px;">
                                    <span style="color:#64748b;">Status Akun Operasional:</span>
                                    <span class="status-akun-badge" style="background: <?php echo $is_aktif ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo $is_aktif ? '#166534' : '#991b1b'; ?>;">
                                        <?php echo $k['status_konsultan']; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="form-validasi">
                                <label>Tinjau / Ubah Status Validasi Berkas:</label>
                                <form action="" method="POST" class="val-select-group">
                                    <input type="hidden" name="id_konsultan" value="<?php echo $k['id_user']; ?>">
                                    <select name="status_validasi_baru">
                                        <option value="Pending" <?php echo $val_lower === 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                        <option value="Approved" <?php echo $val_lower === 'approved' ? 'selected' : ''; ?>>✅ Approved</option>
                                        <option value="Rejected" <?php echo $val_lower === 'rejected' ? 'selected' : ''; ?>>❌ Rejected</option>
                                    </select>
                                    <button type="submit" name="submit_validasi">Update</button>
                                </form>
                            </div>

                            <div class="k-actions">
                                <a href="detailkonsultan_admin.php?id=<?php echo $k['id_user']; ?>" class="btn-link primary">🔍 Lihat Profil & Detail Lengkap</a>

                                <?php if ($is_aktif): ?>
                                    <a href="daftarkonsultan_admin.php?action=nonaktifkan&id=<?php echo $k['id_user']; ?>" class="btn-link suspend" onclick="return confirm('Apakah Anda yakin ingin menonaktifkan akun konsultan ini? Mereka tidak akan bisa menerima sesi baru.')">
                                        ⛔ Nonaktifkan (Suspend) Akun
                                    </a>
                                <?php else: ?>
                                    <a href="daftarkonsultan_admin.php?action=aktifkan&id=<?php echo $k['id_user']; ?>" class="btn-link activate" onclick="return confirm('Aktifkan kembali akun ini?')">
                                        ▶️ Aktifkan Kembali Akun
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                <?php
                    }
                } else {
                    echo "<p style='color: #64748b; grid-column: 1/-1; text-align: center; padding: 40px; background: white; border-radius: 12px; border: 1px dashed #cbd5e1;'>Data konsultan tidak ditemukan.</p>";
                }
                ?>
            </div>
        </main>
    </div>

    <script>
        // Logika Toggle Sidebar Mobile
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
            document.getElementById('sidebarOverlay').classList.toggle('show');
        }

        // Logika Filter Tab Konsultan
        function filterData(status, btnElement) {
            // Ubah class active di tombol
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            btnElement.classList.add('active');

            // Sembunyikan/Tampilkan Card berdasarkan attribute data-val
            const cards = document.querySelectorAll('.item-konsultan');
            cards.forEach(card => {
                if (status === 'all') {
                    card.style.display = 'flex';
                } else {
                    if (card.getAttribute('data-val') === status) {
                        card.style.display = 'flex';
                    } else {
                        card.style.display = 'none';
                    }
                }
            });
        }
    </script>
</body>

</html>