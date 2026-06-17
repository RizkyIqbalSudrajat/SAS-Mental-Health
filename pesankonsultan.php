<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Mencegah diakses tanpa login sebagai Konsultan
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Konsultan') {
    header("Location: login.php");
    exit;
}

$id_konsultan = $_SESSION['id_user'];
$nama_konsultan = isset($_SESSION['nama']) ? $_SESSION['nama'] : "Konsultan";

// =========================================================================
// LOGIKA 1: MENGIRIM PESAN BARU
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kirim_pesan'])) {
    $id_penerima = mysqli_real_escape_string($koneksi, $_POST['id_penerima']);
    $isi_pesan = mysqli_real_escape_string($koneksi, $_POST['isi_pesan']);
    // Mengecek apakah konsultan sedang membalas di room anonim
    $is_anonim = isset($_POST['is_anonim']) && $_POST['is_anonim'] == '1' ? 1 : 0;
    
    if (!empty(trim($isi_pesan))) {
        // Jika sedang di chat anonim, pastikan balasan konsultan juga mengandung tag anonim
        if ($is_anonim) {
            $isi_pesan = "[ANONIM]" . $isi_pesan;
        }
        
        $query_insert = "INSERT INTO chat (id_pengirim, id_penerima, isi_pesan) VALUES ('$id_konsultan', '$id_penerima', '$isi_pesan')";
        mysqli_query($koneksi, $query_insert);
    }
    
    header("Location: pesankonsultan.php?id_penerima=$id_penerima&anonim=$is_anonim");
    exit;
}

// =========================================================================
// LOGIKA 2: FETCHING DAFTAR KONTAK (ADMIN, PASIEN, DAN PASIEN ANONIM)
// =========================================================================
$admin_contacts = [];
$pasien_contacts = [];
$anonim_contacts = [];
// 2A. Ambil Data Semua Admin
$q_admin = mysqli_query($koneksi, "SELECT id_user, nama, foto_profil, role FROM users WHERE role = 'Admin'");
while ($row_admin = mysqli_fetch_assoc($q_admin)) {
    $row_admin['is_anonim'] = 0;
    $row_admin['display_name'] = $row_admin['nama']; // <-- Memanggil nama asli admin dari database
    $admin_contacts[] = $row_admin;
}

// 2B. Ambil Data Pasien (Hanya yang memiliki riwayat sesi dengan konsultan ini)
$q_pasien = mysqli_query($koneksi, "
    SELECT DISTINCT u.id_user, u.nama, u.foto_profil, u.role
    FROM users u
    JOIN sesi_konsultasi s ON u.id_user = s.id_pasien
    WHERE s.id_konsultan = '$id_konsultan' AND u.role = 'Pasien'
");
while ($row_pasien = mysqli_fetch_assoc($q_pasien)) {
    $row_pasien['is_anonim'] = 0;
    $row_pasien['display_name'] = $row_pasien['nama'];
    $pasien_contacts[] = $row_pasien;
}

// 2C. Ambil Kontak Anonim (Pasien yang pernah kirim pesan [ANONIM] ke konsultan ini)
$q_anon = mysqli_query($koneksi, "
    SELECT DISTINCT id_pengirim 
    FROM chat 
    WHERE id_penerima = '$id_konsultan' AND isi_pesan LIKE '[ANONIM]%'
");
while ($row_anon = mysqli_fetch_assoc($q_anon)) {
    $anon_id = $row_anon['id_pengirim'];
    // Membuat hash acak untuk menyamarkan ID asli pasien secara visual
    $hash_id = strtoupper(substr(md5($anon_id . "SAS_SALT"), 0, 5));
    
    $anonim_contacts[] = [
        'id_user' => $anon_id,
        'nama' => 'Pasien Anonim #' . $hash_id,
        'foto_profil' => '',
        'role' => 'Anonim',
        'is_anonim' => 1,
        'display_name' => 'Pasien Anonim #' . $hash_id
    ];
}

// Gabungkan semua kontak
$contacts = array_merge($admin_contacts, $pasien_contacts, $anonim_contacts);

// =========================================================================
// LOGIKA 3: MENENTUKAN KONTAK AKTIF & FETCHING PESAN
// =========================================================================
$active_id = isset($_GET['id_penerima']) ? $_GET['id_penerima'] : (count($contacts) > 0 ? $contacts[0]['id_user'] : null);
$active_anonim = isset($_GET['anonim']) && $_GET['anonim'] == '1' ? 1 : 0;
$active_contact = null;

foreach ($contacts as $c) {
    if ($c['id_user'] == $active_id && $c['is_anonim'] == $active_anonim) {
        $active_contact = $c;
        break;
    }
}

// Fetching riwayat pesan
$messages = [];
if ($active_id) {
    $q_msg = mysqli_query($koneksi, "
        SELECT * FROM chat 
        WHERE (id_pengirim = '$id_konsultan' AND id_penerima = '$active_id') 
           OR (id_pengirim = '$active_id' AND id_penerima = '$id_konsultan')
        ORDER BY waktu_kirim ASC
    ");
    
    while ($m = mysqli_fetch_assoc($q_msg)) {
        $is_msg_anonim = (strpos($m['isi_pesan'], '[ANONIM]') === 0);
        
        // Memisahkan pesan publik dan pesan anonim
        if ($active_anonim && $is_msg_anonim) {
            $m['isi_pesan'] = substr($m['isi_pesan'], 8); // Hapus tulisan [ANONIM]
            $messages[] = $m;
        } elseif (!$active_anonim && !$is_msg_anonim) {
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
    <title>Pesan & Chat - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        
        /* SIDEBAR KONSULTAN */
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease;}
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center;}
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; color: #bae6fd; }
        .close-sidebar-btn { display: none; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; overflow-y: auto;}
        .sidebar-menu li a { display: block; padding: 15px 25px; color: rgba(255,255,255,0.8); text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #bae6fd; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }

        .main-content { flex: 1; margin-left: 260px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; }
        .topbar-left { display: flex; align-items: center; gap: 15px; }
        .menu-btn { display: none; background: none; border: none; font-size: 1.5rem; color: #1e293b; cursor: pointer; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; }

        /* CHAT LAYOUT */
        .chat-app-container { display: flex; background: #ffffff; border-radius: 15px; box-shadow: 0 5px 25px rgba(0,0,0,0.05); flex-grow: 1; overflow: hidden; border: 1px solid #e2e8f0; }
        
        .chat-sidebar { width: 320px; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; background: #f8fafc; flex-shrink: 0;}
        .chat-search { padding: 15px; border-bottom: 1px solid #e2e8f0; }
        .chat-search input { width: 100%; padding: 10px 15px; border-radius: 20px; border: 1px solid #cbd5e1; outline: none; background: #ffffff; }
        .contact-list { overflow-y: auto; flex-grow: 1; }
        .contact-category { font-size: 0.8rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; padding: 15px 15px 5px 15px; }
        .contact-item { display: flex; align-items: center; padding: 15px; gap: 12px; cursor: pointer; transition: background 0.2s; border-bottom: 1px solid #f1f5f9; text-decoration: none;}
        .contact-item:hover { background: #f1f5f9; }
        .contact-item.active { background: #ccfbf1; border-left: 4px solid #0d9488; }
        .contact-item.anonim.active { background: #ede9fe; border-left: 4px solid #8b5cf6; }
        
        .contact-info { flex-grow: 1; overflow: hidden; }
        .contact-info h4 { font-size: 0.95rem; color: #1e293b; margin-bottom: 3px; }
        .contact-info p { font-size: 0.85rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .user-avatar { width: 45px; height: 45px; background: #e0f2fe; color: #0369a1; font-weight: 700; font-size: 1.1rem; display: flex; justify-content: center; align-items: center; border-radius: 50%; flex-shrink: 0; object-fit: cover;}
        
        /* CHAT ROOM */
        .chat-room-area { flex-grow: 1; display: flex; flex-direction: column; background: #ffffff; }
        .chat-room-header { display: flex; align-items: center; gap: 15px; padding: 20px; border-bottom: 1px solid #e2e8f0; background: #ffffff; flex-shrink: 0;}
        .btn-back-chat { display: none; background: none; border: none; font-size: 1.5rem; color: #475569; cursor: pointer; padding-right: 10px; }
        
        .chat-messages { flex-grow: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 15px; background: #f8fafc; }
        .message { display: flex; flex-direction: column; max-width: 70%; }
        .message.received { align-self: flex-start; }
        .message.sent { align-self: flex-end; align-items: flex-end; }
        .bubble { padding: 12px 18px; border-radius: 15px; font-size: 0.95rem; line-height: 1.5; word-wrap: break-word;}
        .message.received .bubble { background: #ffffff; color: #334155; border: 1px solid #e2e8f0; border-bottom-left-radius: 2px; }
        .message.sent .bubble { background: #0d9488; color: #ffffff; border-bottom-right-radius: 2px; }
        .message.sent.anon-bg .bubble { background: #8b5cf6; } /* Warna ungu saat membalas ke room anonim */
        .timestamp { font-size: 0.75rem; color: #94a3b8; margin-top: 5px; }

        .chat-input-area { display: flex; padding: 15px 20px; background: #ffffff; border-top: 1px solid #e2e8f0; gap: 10px; align-items: center; flex-shrink: 0;}
        .attach-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b; }
        .chat-input-area input { flex-grow: 1; padding: 12px 20px; border: 1px solid #cbd5e1; border-radius: 25px; outline: none; font-size: 0.95rem; }
        .chat-input-area input:focus { border-color: #0d9488; }
        .send-btn { background: #0d9488; color: white; border: none; padding: 12px 20px; border-radius: 25px; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        .send-btn:hover { background: #0f766e; }

        .anon-banner { background: #ede9fe; color: #6d28d9; padding: 10px 20px; text-align: center; font-size: 0.85rem; border-bottom: 1px solid #ddd6fe; flex-shrink: 0;}

        /* =======================================================
           RESPONSIVE MOBILE CSS
           ======================================================= */
        .sidebar-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 999; display: none; opacity: 0; transition: 0.3s; backdrop-filter: blur(2px); }
        .sidebar-overlay.show { display: block; opacity: 1; }

        @media (max-width: 900px) {
            .sidebar { left: -280px; transition: 0.3s ease; z-index: 1000; }
            .sidebar.open { left: 0; }
            .close-sidebar-btn { display: block; }
            .menu-btn { display: block; }
            
            .main-content { margin-left: 0 !important; padding: 15px !important; }
            .topbar { flex-direction: column; align-items: flex-start; gap: 15px; margin-bottom: 20px !important; }
            .topbar-left { display: flex; align-items: center; width: 100%; }
            .topbar-left h1 { font-size: 1.4rem; }
            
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
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div>
                    <h2>🌱 SAS Health</h2>
                    <p>Portal Konsultan</p>
                </div>
                <button class="close-sidebar-btn" onclick="toggleSidebar()">&times;</button>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardkonsultan.php">📊 Dashboard Utama</a></li>
                <li><a href="manajemen_jadwal.php">📅 Manajemen Jadwal</a></li>
                <li><a href="daftarsesi.php">🤝 Daftar Sesi</a></li>
                <li><a href="rekammedis.php">📂 Rekam Medis Pasien</a></li>
                <li class="active"><a href="pesankonsultan.php">💬 Pesan & Chat</a></li>
                <li><a href="ratingkonsultan.php">⭐ Rating & Ulasan</a></li>
                <li><a href="transaksikonsultan.php">💰 Pendapatan</a></li>
            </ul>
            <div class="sidebar-footer">
                <a href="login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content" style="display: flex; flex-direction: column; height: 100vh; padding: 20px 30px;">
            <header class="topbar" style="margin-top: 15px; margin-bottom: 20px;">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Pesan & Ruang Obrolan</h1>
                        <p class="text-muted">Balas pesan pasien Anda, baik dari sesi aktif maupun anonim.</p>
                    </div>
                </div>
            </header>

            <div class="chat-app-container <?php echo isset($_GET['id_penerima']) ? 'show-chat' : ''; ?>" id="chatWrapper">
                
                <div class="chat-sidebar">
                    <div class="chat-search">
                        <input type="text" placeholder="Cari nama atau pesan...">
                    </div>
                    
                    <div class="contact-list">
                        <?php
                        // Merender Admin
                        if (count($admin_contacts) > 0) {
                            echo '<div class="contact-category">Bantuan Sistem</div>';
                            foreach ($admin_contacts as $c) {
                                $is_active = ($c['id_user'] == $active_id && $c['is_anonim'] == $active_anonim) ? 'active' : '';
                                $foto_c = !empty($c['foto_profil']) ? 'uploads/profil/' . $c['foto_profil'] : 'https://ui-avatars.com/api/?name=Admin&background=1e293b&color=fff';
                                echo "
                                <a href='pesankonsultan.php?id_penerima={$c['id_user']}&anonim=0' class='contact-item {$is_active}' onclick='openChatMobile()'>
                                    <img src='{$foto_c}' class='user-avatar' alt='Avatar'>
                                    <div class='contact-info'>
                                        <h4>{$c['display_name']}</h4>
                                        <p>Admin SAS Mental Health</p>
                                    </div>
                                </a>";
                            }
                        }

                        // Merender Pasien Biasa
                        if (count($pasien_contacts) > 0) {
                            echo '<div class="contact-category">Pasien Anda</div>';
                            foreach ($pasien_contacts as $c) {
                                $is_active = ($c['id_user'] == $active_id && $c['is_anonim'] == $active_anonim) ? 'active' : '';
                                $foto_c = !empty($c['foto_profil']) ? 'uploads/profil/' . $c['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($c['display_name']) . '&background=e0f2fe&color=0369a1';
                                echo "
                                <a href='pesankonsultan.php?id_penerima={$c['id_user']}&anonim=0' class='contact-item {$is_active}' onclick='openChatMobile()'>
                                    <img src='{$foto_c}' class='user-avatar' alt='Avatar'>
                                    <div class='contact-info'>
                                        <h4>{$c['display_name']}</h4>
                                        <p>Pasien</p>
                                    </div>
                                </a>";
                            }
                        }

                        // Merender Kontak Anonim (Kontak Baru Terpisah)
                        if (count($anonim_contacts) > 0) {
                            echo '<div class="contact-category">Pesan Anonim Masuk</div>';
                            foreach ($anonim_contacts as $c) {
                                $is_active = ($c['id_user'] == $active_id && $c['is_anonim'] == $active_anonim) ? 'active anonim' : '';
                                // Gunakan avatar samaran
                                $foto_c = 'https://ui-avatars.com/api/?name=🕵️&background=f3e8ff&color=7e22ce';
                                echo "
                                <a href='pesankonsultan.php?id_penerima={$c['id_user']}&anonim=1' class='contact-item {$is_active}' onclick='openChatMobile()'>
                                    <img src='{$foto_c}' class='user-avatar' alt='Avatar'>
                                    <div class='contact-info'>
                                        <h4 style='color: #6d28d9;'>{$c['display_name']}</h4>
                                        <p>Identitas Dirahasiakan</p>
                                    </div>
                                </a>";
                            }
                        }
                        ?>
                    </div>
                </div>

                <div class="chat-room-area">
                    <?php if ($active_contact): 
                        if ($active_contact['is_anonim']) {
                            $foto_active = 'https://ui-avatars.com/api/?name=🕵️&background=f3e8ff&color=7e22ce';
                        } else {
                            $foto_active = !empty($active_contact['foto_profil']) ? 'uploads/profil/' . $active_contact['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($active_contact['display_name']) . '&background=e0f2fe&color=0369a1';
                        }
                    ?>
                        <div class="chat-room-header">
                            <button class="btn-back-chat" onclick="closeChatMobile(event)">⬅</button>
                            <img src="<?php echo htmlspecialchars($foto_active); ?>" class="user-avatar" alt="Avatar">
                            <div>
                                <h3 style="font-size: 1.1rem; color: #1e293b;"><?php echo htmlspecialchars($active_contact['display_name']); ?></h3>
                            </div>
                        </div>

                        <?php if ($active_anonim): ?>
                            <div class="anon-banner">
                                🎭 Anda membalas pasien dalam mode Anonim. Identitas asli pasien telah disamarkan.
                            </div>
                        <?php endif; ?>

                        <div class="chat-messages" id="chatMessages">
                            <?php 
                            if (count($messages) > 0) {
                                foreach ($messages as $m) {
                                    $is_sent_by_me = ($m['id_pengirim'] == $id_konsultan);
                                    $class_msg = $is_sent_by_me ? 'sent' : 'received';
                                    
                                    // Jika di mode anonim, tambahkan class 'anon-bg' agar balon chat warnanya berbeda
                                    if ($is_sent_by_me && $active_anonim) {
                                        $class_msg .= ' anon-bg';
                                    }

                                    $waktu = date('H:i', strtotime($m['waktu_kirim']));
                            ?>
                                <div class="message <?php echo $class_msg; ?>">
                                    <div class="bubble"><?php echo nl2br(htmlspecialchars($m['isi_pesan'])); ?></div>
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
                            
                            <button type="button" class="attach-btn" onclick="alert('Fitur lampiran belum tersedia.')">📎</button>
                            <input type="text" name="isi_pesan" placeholder="Ketik balasan Anda di sini..." required autocomplete="off">
                            <button type="submit" name="kirim_pesan" class="send-btn" style="<?php echo $active_anonim ? 'background:#8b5cf6;' : ''; ?>">Kirim 🚀</button>
                        </form>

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
        // Logika Buka/Tutup Sidebar Mobile
        const sidebar = document.getElementById('sidebar');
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

        // Logika Tampilan Chat di Mobile
        const chatWrapper = document.getElementById('chatWrapper');

        function openChatMobile() {
            if(window.innerWidth <= 900) {
                chatWrapper.classList.add('show-chat');
            }
        }

        function closeChatMobile(e) {
            if(e) e.preventDefault();
            chatWrapper.classList.remove('show-chat');
            window.history.pushState({}, document.title, "pesankonsultan.php");
        }

        // Auto scroll ke pesan terbawah
        window.onload = function() {
            const chatMessages = document.getElementById('chatMessages');
            if(chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        };
    </script>
</body>
</html>