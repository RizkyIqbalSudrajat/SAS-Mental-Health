<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Mencegah diakses tanpa login sebagai Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}

$id_admin = $_SESSION['id_user'];
$nama_admin = isset($_SESSION['nama']) ? explode(' ', trim($_SESSION['nama']))[0] : "Admin";

// Menentukan Tab Aktif (Kontak Langsung vs Log Chat)
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'kontak';
$active_anonim = isset($_GET['anonim']) && $_GET['anonim'] == '1' ? 1 : 0;

// =========================================================================
// LOGIKA 1: MENGIRIM PESAN BARU (Admin ke User)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kirim_pesan'])) {
    $id_penerima = mysqli_real_escape_string($koneksi, $_POST['id_penerima']);
    $isi_pesan = mysqli_real_escape_string($koneksi, $_POST['isi_pesan']);
    $is_anon = isset($_POST['is_anonim']) && $_POST['is_anonim'] == '1' ? 1 : 0;
    
    if (!empty(trim($isi_pesan))) {
        // Jika sedang membalas di mode anonim, tambahkan tag ANONIM agar masuk ke ruang anonim pasien
        if ($is_anon) {
            $isi_pesan = "[ANONIM]" . $isi_pesan;
        }
        $query_insert = "INSERT INTO chat (id_pengirim, id_penerima, isi_pesan) VALUES ('$id_admin', '$id_penerima', '$isi_pesan')";
        mysqli_query($koneksi, $query_insert);
    }
    
    header("Location: pesanadmin.php?tab=kontak&id_penerima=$id_penerima&anonim=$is_anon");
    exit;
}

// =========================================================================
// LOGIKA 2: FETCHING KONTAK DAN LOG PERCAKAPAN
// =========================================================================
$konsultan_contacts = [];
$pasien_contacts = [];
$anonim_contacts = [];
$log_pairs = [];

if ($tab === 'kontak') {
    // Ambil Data Konsultan
    $q_k = mysqli_query($koneksi, "SELECT id_user, nama, foto_profil, role FROM users WHERE role = 'Konsultan' ORDER BY nama");
    while ($row = mysqli_fetch_assoc($q_k)) {
        $row['is_anonim'] = 0;
        $konsultan_contacts[] = $row;
    }
    
    // Ambil Data Pasien (Publik)
    $q_p = mysqli_query($koneksi, "SELECT id_user, nama, foto_profil, role FROM users WHERE role = 'Pasien' ORDER BY nama");
    while ($row = mysqli_fetch_assoc($q_p)) {
        $row['is_anonim'] = 0;
        $pasien_contacts[] = $row;
    }
    
    // Ambil Kontak Anonim (Pasien yang kirim pesan [ANONIM] ke Admin)
    $q_anon = mysqli_query($koneksi, "SELECT DISTINCT id_pengirim FROM chat WHERE id_penerima = '$id_admin' AND isi_pesan LIKE '[ANONIM]%'");
    while ($r = mysqli_fetch_assoc($q_anon)) {
        $anon_id = $r['id_pengirim'];
        // Hash ID agar identitas pasien anonim tersamar menjadi kombinasi angka/huruf
        $hash_id = strtoupper(substr(md5($anon_id . "SAS_SALT"), 0, 5));
        
        $anonim_contacts[] = [
            'id_user' => $anon_id,
            'nama' => 'Pasien Anonim #' . $hash_id,
            'foto_profil' => '',
            'role' => 'Anonim',
            'is_anonim' => 1
        ];
    }
    
} elseif ($tab === 'log') {
    // Ambil pasangan percakapan eksklusif antara Pasien dan Konsultan
    // Filter `isi_pesan NOT LIKE '[ANONIM]%'` memastikan log chat anonim tidak muncul di daftar pantauan
    $q_pairs = mysqli_query($koneksi, "
        SELECT DISTINCT 
            LEAST(id_pengirim, id_penerima) as u1, 
            GREATEST(id_pengirim, id_penerima) as u2 
        FROM chat 
        WHERE id_pengirim != '$id_admin' AND id_penerima != '$id_admin'
        AND isi_pesan NOT LIKE '[ANONIM]%'
    ");
    
    while ($p = mysqli_fetch_assoc($q_pairs)) {
        $u1 = $p['u1'];
        $u2 = $p['u2'];
        
        $q_u1 = mysqli_query($koneksi, "SELECT nama, role FROM users WHERE id_user='$u1'");
        $q_u2 = mysqli_query($koneksi, "SELECT nama, role FROM users WHERE id_user='$u2'");
        $r_u1 = mysqli_fetch_assoc($q_u1);
        $r_u2 = mysqli_fetch_assoc($q_u2);
        
        $log_pairs[] = [
            'u1' => $u1,
            'u2' => $u2,
            'nama_u1' => $r_u1['nama'] ?? 'Unknown',
            'nama_u2' => $r_u2['nama'] ?? 'Unknown'
        ];
    }
}

// =========================================================================
// LOGIKA 3: FETCHING PESAN BERDASARKAN TAB & KONTAK AKTIF
// =========================================================================
$messages = [];
$active_id = null;
$active_contact = null;
$active_u1 = null;
$active_u2 = null;
$active_pair = null;

if ($tab === 'kontak') {
    $active_id = isset($_GET['id_penerima']) ? $_GET['id_penerima'] : null;
    
    // Cari data kontak yang sedang aktif dipilih
    $all_contacts = array_merge($konsultan_contacts, $pasien_contacts, $anonim_contacts);
    foreach ($all_contacts as $c) {
        if ($c['id_user'] == $active_id && $c['is_anonim'] == $active_anonim) {
            $active_contact = $c;
            break;
        }
    }
    
    if ($active_id) {
        $q_msg = mysqli_query($koneksi, "
            SELECT * FROM chat 
            WHERE (id_pengirim = '$id_admin' AND id_penerima = '$active_id') 
               OR (id_pengirim = '$active_id' AND id_penerima = '$id_admin')
            ORDER BY waktu_kirim ASC
        ");
        
        while ($m = mysqli_fetch_assoc($q_msg)) {
            $is_msg_anonim = (strpos($m['isi_pesan'], '[ANONIM]') === 0);
            
            if ($active_anonim && $is_msg_anonim) {
                $m['isi_pesan'] = substr($m['isi_pesan'], 8); // Hapus tag
                $messages[] = $m;
            } elseif (!$active_anonim && !$is_msg_anonim) {
                $messages[] = $m;
            }
        }
    }
} elseif ($tab === 'log') {
    $active_u1 = isset($_GET['u1']) ? $_GET['u1'] : (count($log_pairs) > 0 ? $log_pairs[0]['u1'] : null);
    $active_u2 = isset($_GET['u2']) ? $_GET['u2'] : (count($log_pairs) > 0 ? $log_pairs[0]['u2'] : null);
    
    foreach ($log_pairs as $p) {
        if ($p['u1'] == $active_u1 && $p['u2'] == $active_u2) {
            $active_pair = $p;
            break;
        }
    }
    
    if ($active_u1 && $active_u2) {
        // Hanya tarik pesan publik, kecualikan pesan [ANONIM]
        $q_msg = mysqli_query($koneksi, "
            SELECT * FROM chat 
            WHERE ((id_pengirim = '$active_u1' AND id_penerima = '$active_u2') 
               OR (id_pengirim = '$active_u2' AND id_penerima = '$active_u1'))
            AND isi_pesan NOT LIKE '[ANONIM]%'
            ORDER BY waktu_kirim ASC
        ");
        while ($m = mysqli_fetch_assoc($q_msg)) {
            $messages[] = $m;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pusat Pesan (Admin) - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* =========================================================
           BASE & LAYOUT STYLES
           ========================================================= */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #f1f5f9; color: #334155; -webkit-tap-highlight-color: transparent; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }

        /* --- SIDEBAR ADMIN (GELAP) --- */
        .sidebar { width: 260px; background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease;}
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center;}
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; color: #f8fafc; }
        .sidebar-header p { font-size: 0.85rem; color: #94a3b8; }
        .close-sidebar-btn { display: none; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; overflow-y: auto;}
        .sidebar-menu li a { display: flex; align-items: center; gap: 12px; padding: 15px 25px; color: #94a3b8; text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.05); color: white; border-left: 4px solid #38bdf8; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.05); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }

        /* --- MAIN CONTENT & TOPBAR --- */
        .main-content { flex: 1; margin-left: 260px; padding: 25px 35px; height: 100vh; display: flex; flex-direction: column; overflow: hidden; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-shrink: 0;}
        .topbar-left { display: flex; align-items: center; gap: 15px; }
        .menu-btn { display: none; background: none; border: none; font-size: 1.5rem; color: #1e293b; cursor: pointer; }
        .topbar h1 { color: #1e293b; font-size: 1.6rem; }
        .text-muted { color: #64748b; margin-top: 4px; font-size: 0.9rem; }

        /* =========================================================
           CHAT UI STYLES
           ========================================================= */
        .chat-app-container { display: flex; flex: 1; background: white; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); border: 1px solid #e2e8f0; overflow: hidden; min-height: 0; }
        
        /* --- SIDEBAR CHAT (CONTACT LIST) --- */
        .chat-sidebar { width: 340px; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; background: #ffffff; flex-shrink: 0;}
        
        .chat-mode-tabs { display: flex; border-bottom: 1px solid #e2e8f0; background: #f8fafc; flex-shrink: 0; }
        .mode-tab { flex: 1; padding: 15px 5px; text-align: center; font-size: 0.85rem; font-weight: 600; color: #64748b; background: none; border: none; cursor: pointer; transition: 0.2s; border-bottom: 3px solid transparent; outline:none; }
        .mode-tab:hover { color: #0ea5e9; background: #ffffff; }
        .mode-tab.active { color: #0ea5e9; border-bottom-color: #0ea5e9; background: #ffffff; }

        .chat-search { padding: 15px 20px; border-bottom: 1px solid #e2e8f0; }
        .chat-search input { width: 100%; padding: 12px 18px; border-radius: 25px; border: 1px solid #cbd5e1; outline: none; font-size: 0.9rem; background: #f8fafc; transition: 0.2s;}
        .chat-search input:focus { border-color: #0ea5e9; background: white; box-shadow: 0 0 0 3px #e0f2fe; }
        
        .contact-list { flex: 1; overflow-y: auto; list-style: none; }
        .contact-category { font-size: 0.8rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; padding: 15px 20px 5px 20px; }
        .contact-item { display: flex; gap: 15px; padding: 15px 20px; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: 0.2s; align-items: center; text-decoration: none;}
        .contact-item:hover { background: #f8fafc; }
        .contact-item.active { background: #f0f9ff; border-left: 4px solid #0ea5e9; }
        .contact-item.anonim.active { background: #ede9fe; border-left: 4px solid #8b5cf6; }
        
        .user-avatar { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 1px solid #cbd5e1; flex-shrink: 0; display:flex; justify-content:center; align-items:center; font-weight:bold; font-size:1.1rem; color:#fff;}
        .contact-info { flex: 1; overflow: hidden; }
        .contact-info h4 { font-size: 0.95rem; color: #1e293b; font-weight: 600; margin-bottom: 3px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;}
        .contact-info p { font-size: 0.8rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* --- CHAT AREA (MAIN MESSAGES) --- */
        .chat-room-area { flex: 1; display: flex; flex-direction: column; background: #f8fafc; }
        
        .chat-room-header { padding: 15px 25px; background: white; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;}
        .chat-header-info { display: flex; align-items: center; gap: 15px; }
        .btn-back-chat { display: none; background: none; border: none; font-size: 1.5rem; color: #475569; cursor: pointer; padding-right: 10px;}
        .chat-room-header h3 { font-size: 1.1rem; color: #1e293b; margin-bottom: 2px;}
        .chat-status { font-size: 0.8rem; color: #10b981; font-weight: 500; display: flex; align-items: center; gap: 5px;}
        .dot-online { width: 8px; height: 8px; background: #10b981; border-radius: 50%; display: inline-block; }

        .chat-messages { flex: 1; padding: 25px; overflow-y: auto; display: flex; flex-direction: column; gap: 18px; }
        .message { display: flex; flex-direction: column; max-width: 75%; }
        .message.received { align-self: flex-start; }
        .message.sent { align-self: flex-end; align-items: flex-end; }
        
        .bubble { padding: 12px 18px; border-radius: 15px; font-size: 0.95rem; line-height: 1.5; position: relative; word-wrap: break-word;}
        .message.received .bubble { background: white; color: #334155; border: 1px solid #e2e8f0; border-bottom-left-radius: 4px; box-shadow: 0 2px 5px rgba(0,0,0,0.02);}
        .message.sent .bubble { background: #0ea5e9; color: white; border-bottom-right-radius: 4px; box-shadow: 0 2px 10px rgba(14,165,233,0.15); }
        .message.sent.anon-bg .bubble { background: #8b5cf6; }
        
        .timestamp { font-size: 0.7rem; margin-top: 5px; opacity: 0.8;}
        .message.received .timestamp { color: #94a3b8; }
        .message.sent .timestamp { color: #64748b; }

        .anon-banner { background: #ede9fe; color: #6d28d9; padding: 10px 20px; text-align: center; font-size: 0.85rem; border-bottom: 1px solid #ddd6fe; flex-shrink: 0;}

        /* --- CHAT INPUT AREA --- */
        .chat-input-area { padding: 15px 25px; background: white; border-top: 1px solid #e2e8f0; display: flex; gap: 15px; align-items: center; flex-shrink: 0;}
        .btn-attachment { background: none; border: none; font-size: 1.4rem; color: #64748b; cursor: pointer; transition: 0.2s; }
        .btn-attachment:hover { color: #0ea5e9; }
        .chat-input-area input { flex: 1; padding: 14px 20px; border-radius: 25px; border: 1px solid #cbd5e1; outline: none; font-size: 0.95rem; background: #f8fafc; transition: 0.2s;}
        .chat-input-area input:focus { border-color: #0ea5e9; background: white; box-shadow: 0 0 0 3px #e0f2fe;}
        .btn-send { background: #0ea5e9; color: white; border: none; width: 45px; height: 45px; border-radius: 50%; display: flex; justify-content: center; align-items: center; cursor: pointer; transition: 0.2s; font-size: 1.2rem;}
        .btn-send:hover { background: #0284c7; transform: scale(1.05); }

        /* =========================================================
           RESPONSIVE MOBILE STYLES
           ========================================================= */
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 999; display: none; opacity: 0; transition: opacity 0.3s ease; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }

        @media (max-width: 900px) {
            .sidebar { left: -280px; }
            .sidebar.open { left: 0; }
            .close-sidebar-btn { display: block; }
            .menu-btn { display: block; }
            
            .main-content { margin-left: 0; padding: 15px; height: 100vh; }
            .topbar h1 { font-size: 1.3rem; }
            .topbar-left { gap: 10px; }
            
            .chat-app-container { flex-direction: column; border-radius: 10px; }
            .chat-sidebar { width: 100%; display: flex; border-right: none; }
            .chat-room-area { display: none; width: 100%; }
            
            .chat-app-container.show-chat .chat-sidebar { display: none; }
            .chat-app-container.show-chat .chat-room-area { display: flex; }
            .btn-back-chat { display: block; }
            
            .chat-messages { padding: 15px; }
            .chat-input-area { padding: 12px 15px; gap: 10px; }
            .chat-room-header { padding: 12px 15px; }
            .message { max-width: 85%; }
        }
    </style>
</head>
<body class="dashboard-body">

    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <aside class="sidebar" id="mobileSidebar">
            <div class="sidebar-header">
                <div>
                    <h2>🛡️ SAS Admin</h2>
                    <p>Pusat Kendali Sistem</p>
                </div>
                <button class="close-sidebar-btn" onclick="toggleSidebar()">&times;</button>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardadmin.php">📊 Dashboard Utama</a></li>
                <li><a href="pemesanansesi_admin.php">📅 Daftar Pemesanan Sesi</a></li>
                <li><a href="daftarpasien_admin.php">🧑‍🤝‍🧑 Daftar Pasien</a></li>
                <li><a href="daftarkonsultan_admin.php">👨‍⚕️ Daftar Konsultan</a></li>
                <li class="active"><a href="pesanadmin.php">💬 Pesan & Chat</a></li>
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
                        <h1>Pusat Pesan & Bantuan</h1>
                        <p class="text-muted">Kelola pertanyaan serta pantau log ruang obrolan Publik Pasien & Konsultan.</p>
                    </div>
                </div>
            </header>

            <div class="chat-app-container <?php echo (isset($_GET['id_penerima']) || isset($_GET['u1'])) ? 'show-chat' : ''; ?>" id="chatWrapper">
                
                <div class="chat-sidebar">

                    <div class="chat-mode-tabs">
                        <button onclick="window.location.href='pesanadmin.php?tab=kontak'" class="mode-tab <?php echo $tab === 'kontak' ? 'active' : ''; ?>">Kontak Langsung</button>
                        <button onclick="window.location.href='pesanadmin.php?tab=log'" class="mode-tab <?php echo $tab === 'log' ? 'active' : ''; ?>">Log Chat (Pantauan)</button>
                    </div>

                    <div class="chat-search">
                        <input type="text" placeholder="Cari nama pengguna...">
                    </div>
                    
                    <div class="contact-list">
                        <?php
                        if ($tab === 'kontak') {
                            if (count($konsultan_contacts) > 0) {
                                echo '<div class="contact-category">Konsultan Terdaftar</div>';
                                foreach ($konsultan_contacts as $c) {
                                    $is_active = ($c['id_user'] == $active_id && $c['is_anonim'] == $active_anonim) ? 'active' : '';
                                    $foto_c = !empty($c['foto_profil']) ? 'uploads/profil/' . $c['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($c['nama']) . '&background=fef3c7&color=b45309';
                                    echo "
                                    <a href='pesanadmin.php?tab=kontak&id_penerima={$c['id_user']}&anonim=0' class='contact-item {$is_active}' onclick='openChatMobile()'>
                                        <img src='{$foto_c}' class='user-avatar' alt='Avatar'>
                                        <div class='contact-info'>
                                            <h4>" . htmlspecialchars($c['nama']) . "</h4>
                                            <p>Konsultan</p>
                                        </div>
                                    </a>";
                                }
                            }

                            if (count($pasien_contacts) > 0) {
                                echo '<div class="contact-category">Pasien Terdaftar</div>';
                                foreach ($pasien_contacts as $c) {
                                    $is_active = ($c['id_user'] == $active_id && $c['is_anonim'] == $active_anonim) ? 'active' : '';
                                    $foto_c = !empty($c['foto_profil']) ? 'uploads/profil/' . $c['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($c['nama']) . '&background=e0f2fe&color=0369a1';
                                    echo "
                                    <a href='pesanadmin.php?tab=kontak&id_penerima={$c['id_user']}&anonim=0' class='contact-item {$is_active}' onclick='openChatMobile()'>
                                        <img src='{$foto_c}' class='user-avatar' alt='Avatar'>
                                        <div class='contact-info'>
                                            <h4>" . htmlspecialchars($c['nama']) . "</h4>
                                            <p>Pasien</p>
                                        </div>
                                    </a>";
                                }
                            }

                            if (count($anonim_contacts) > 0) {
                                echo '<div class="contact-category">Pesan Anonim Masuk</div>';
                                foreach ($anonim_contacts as $c) {
                                    $is_active = ($c['id_user'] == $active_id && $c['is_anonim'] == $active_anonim) ? 'active anonim' : '';
                                    $foto_c = 'https://ui-avatars.com/api/?name=🕵️&background=f3e8ff&color=7e22ce';
                                    echo "
                                    <a href='pesanadmin.php?tab=kontak&id_penerima={$c['id_user']}&anonim=1' class='contact-item {$is_active}' onclick='openChatMobile()'>
                                        <img src='{$foto_c}' class='user-avatar' alt='Avatar'>
                                        <div class='contact-info'>
                                            <h4 style='color: #6d28d9;'>" . htmlspecialchars($c['nama']) . "</h4>
                                            <p>Identitas Dirahasiakan</p>
                                        </div>
                                    </a>";
                                }
                            }
                        } elseif ($tab === 'log') {
                            if (count($log_pairs) > 0) {
                                echo '<div class="contact-category">Histori Percakapan Publik Aktif</div>';
                                foreach ($log_pairs as $p) {
                                    $is_active = ($p['u1'] == $active_u1 && $p['u2'] == $active_u2) ? 'active' : '';
                                    echo "
                                    <a href='pesanadmin.php?tab=log&u1={$p['u1']}&u2={$p['u2']}' class='contact-item {$is_active}' onclick='openChatMobile()'>
                                        <div class='user-avatar' style='background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;'>📋</div>
                                        <div class='contact-info'>
                                            <h4 style='font-size:0.85rem;'>" . htmlspecialchars($p['nama_u1']) . "</h4>
                                            <p style='color:#0ea5e9; font-size:0.8rem; font-weight:600;'>& " . htmlspecialchars($p['nama_u2']) . "</p>
                                        </div>
                                    </a>";
                                }
                            } else {
                                echo "<div style='padding:20px; color:#94a3b8; font-size:0.85rem; text-align:center;'>Belum ada log percakapan publik antara Pasien dan Konsultan.</div>";
                            }
                        }
                        ?>
                    </div>
                </div>

                <div class="chat-room-area">
                    <?php if ($tab === 'kontak' && $active_contact): 
                        if ($active_contact['is_anonim']) {
                            $foto_active = 'https://ui-avatars.com/api/?name=🕵️&background=f3e8ff&color=7e22ce';
                        } else {
                            $foto_active = !empty($active_contact['foto_profil']) ? 'uploads/profil/' . $active_contact['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($active_contact['nama']) . '&background=e2e8f0&color=475569';
                        }
                    ?>
                        <div class="chat-room-header">
                            <div class="chat-header-info">
                                <button class="btn-back-chat" onclick="closeChatMobile(event)">⬅</button>
                                <img src="<?php echo htmlspecialchars($foto_active); ?>" class="user-avatar" alt="User">
                                <div>
                                    <h3><?php echo htmlspecialchars($active_contact['nama']); ?></h3>
                                </div>
                            </div>
                        </div>

                        <?php if ($active_anonim): ?>
                            <div class="anon-banner">
                                🎭 Anda membalas pasien dalam mode Anonim. Identitas asli pasien disamarkan dari pengamatan.
                            </div>
                        <?php endif; ?>

                        <div class="chat-messages" id="chatMessages">
                            <?php 
                            if (count($messages) > 0) {
                                foreach ($messages as $m) {
                                    $is_sent_by_me = ($m['id_pengirim'] == $id_admin);
                                    $class_msg = $is_sent_by_me ? 'sent' : 'received';
                                    
                                    if ($is_sent_by_me && $active_anonim) {
                                        $class_msg .= ' anon-bg';
                                    }

                                    $waktu = date('H:i', strtotime($m['waktu_kirim']));
                                    
                                    $isi_teks = htmlspecialchars($m['isi_pesan']);
                                    if (strpos($isi_teks, '[ANONIM]') === 0) {
                                        $isi_teks = substr($isi_teks, 8);
                                    }
                            ?>
                                <div class="message <?php echo $class_msg; ?>">
                                    <div class="bubble"><?php echo nl2br($isi_teks); ?></div>
                                    <div class="timestamp"><?php echo $waktu; ?></div>
                                </div>
                            <?php 
                                }
                            } else {
                                echo "<div style='text-align:center; color:#94a3b8; margin-top:20px; font-size:0.9rem;'>Belum ada riwayat pesan di ruangan ini.</div>";
                            }
                            ?>
                        </div>

                        <form action="" method="POST" class="chat-input-area">
                            <input type="hidden" name="id_penerima" value="<?php echo $active_id; ?>">
                            <input type="hidden" name="is_anonim" value="<?php echo $active_anonim; ?>">
                            <button type="button" class="btn-attachment" onclick="alert('Fitur lampiran belum tersedia.')">📎</button>
                            <input type="text" name="isi_pesan" placeholder="Ketik pesan balasan Anda di sini..." required autocomplete="off">
                            <button type="submit" name="kirim_pesan" class="btn-send" style="<?php echo $active_anonim ? 'background:#8b5cf6;' : ''; ?>">➤</button>
                        </form>

                    <?php elseif ($tab === 'log' && $active_pair): ?>
                        <div class="chat-room-header">
                            <div class="chat-header-info">
                                <button class="btn-back-chat" onclick="closeChatMobile(event)">⬅</button>
                                <div class="user-avatar" style="background:#f1f5f9; color:#475569; border:none;">📋</div>
                                <div>
                                    <h3 style="font-size: 1.1rem; color: #1e293b;">Log Percakapan Terpadu</h3>
                                    <p style="font-size: 0.85rem; color: #0ea5e9; font-weight:600;"><?php echo htmlspecialchars($active_pair['nama_u1']); ?> & <?php echo htmlspecialchars($active_pair['nama_u2']); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="chat-messages" id="chatMessages">
                            <?php 
                            if (count($messages) > 0) {
                                foreach ($messages as $m) {
                                    $is_u1 = ($m['id_pengirim'] == $active_u1);
                                    // U1 di kiri (received), U2 di kanan (sent)
                                    $class_msg = $is_u1 ? 'received' : 'sent';
                                    $sender_name = $is_u1 ? $active_pair['nama_u1'] : $active_pair['nama_u2'];
                                    $waktu = date('H:i', strtotime($m['waktu_kirim']));
                            ?>
                                <div class="message <?php echo $class_msg; ?>">
                                    <div style="font-size:0.75rem; color:#64748b; margin-bottom:4px; padding:0 5px;"><?php echo htmlspecialchars($sender_name); ?></div>
                                    <div class="bubble">
                                        <?php echo nl2br(htmlspecialchars($m['isi_pesan'])); ?>
                                    </div>
                                    <div class="timestamp"><?php echo $waktu; ?></div>
                                </div>
                            <?php 
                                }
                            } else {
                                echo "<div style='text-align:center; color:#94a3b8; margin-top:20px; font-size:0.9rem;'>Tidak ada data log publik yang dapat ditampilkan.</div>";
                            }
                            ?>
                        </div>

                        <div class="chat-input-area" style="background:#f8fafc; justify-content:center; padding: 18px;">
                            <p style="color:#64748b; font-size:0.9rem; font-style:italic;">🔒 Mode Pantau (Read-Only). Percakapan Anonim dikecualikan dari log pantauan ini demi privasi.</p>
                        </div>

                    <?php else: ?>
                        <div style="flex:1; display:flex; justify-content:center; align-items:center; color:#94a3b8; flex-direction:column;">
                            <h2 style="font-size:3rem; margin-bottom:10px;">💬</h2>
                            <p>Pilih obrolan di sebelah kiri untuk melihat pesan.</p>
                            <button class="btn-back-chat" style="display:block; margin-top:20px; background:#e2e8f0; padding:10px 20px; border-radius:8px;" onclick="closeChatMobile(event)">Lihat Daftar Kontak</button>
                        </div>
                    <?php endif; ?>
                </div>
                
            </div>
        </main>
    </div>

    <script>
        // Logika Buka/Tutup Sidebar Utama (Mobile)
        const sidebar = document.getElementById('mobileSidebar');
        const overlay = document.getElementById('sidebarOverlay');

        function toggleSidebar() {
            if (sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
                overlay.classList.remove('show');
            } else {
                sidebar.classList.add('open');
                overlay.classList.add('show');
            }
        }

        // Logika Toggle Tampilan Chat di Mobile
        const chatWrapper = document.getElementById('chatWrapper');

        function openChatMobile() {
            if(window.innerWidth <= 900) {
                chatWrapper.classList.add('show-chat');
            }
        }

        function closeChatMobile(e) {
            if(e) e.preventDefault();
            chatWrapper.classList.remove('show-chat');
            window.history.pushState({}, document.title, "pesanadmin.php?tab=<?php echo htmlspecialchars($tab); ?>");
        }
        
        // Auto scroll to bottom pada awal load
        window.onload = function() {
            const chatMessages = document.querySelector('.chat-messages');
            if(chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
        };
    </script>
</body>
</html>