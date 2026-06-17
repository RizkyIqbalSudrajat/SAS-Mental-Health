<?php
session_start();
require 'koneksi.php';

// PROTEKSI HALAMAN: Mencegah diakses tanpa login sebagai Pasien
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pasien') {
    header("Location: login.php");
    exit;
}

$id_pasien = $_SESSION['id_user'];
$nama_pasien = isset($_SESSION['nama']) ? explode(' ', trim($_SESSION['nama']))[0] : "Pasien";

// =========================================================================
// LOGIKA 1: MENGIRIM PESAN BARU
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['kirim_pesan'])) {
    $id_penerima = mysqli_real_escape_string($koneksi, $_POST['id_penerima']);
    $isi_pesan = mysqli_real_escape_string($koneksi, $_POST['isi_pesan']);
    $is_anonim = isset($_POST['is_anonim']) && $_POST['is_anonim'] == '1' ? true : false;
    
    if (!empty(trim($isi_pesan))) {
        // Jika tab Anonim aktif, sisipkan tag [ANONIM] di awal pesan
        if ($is_anonim) {
            $isi_pesan = "[ANONIM]" . $isi_pesan;
        }
        
        $query_insert = "INSERT INTO chat (id_pengirim, id_penerima, isi_pesan) VALUES ('$id_pasien', '$id_penerima', '$isi_pesan')";
        mysqli_query($koneksi, $query_insert);
    }
    
    // Redirect ke tab yang sedang aktif agar chat tidak kembali ke publik jika sedang anonim
    $mode = $is_anonim ? 'anonim' : 'publik';
    header("Location: pesanpasien.php?id_penerima=$id_penerima&mode=$mode");
    exit;
}

// =========================================================================
// LOGIKA 2: FETCHING DAFTAR KONTAK (ADMIN + KONSULTAN YANG DIPESAN)
// =========================================================================
$contacts = [];

// 2A. Ambil Data Admin (Selalu tersedia)
$q_admin = mysqli_query($koneksi, "SELECT id_user, nama, foto_profil, role FROM users WHERE role = 'Admin' LIMIT 1");
if ($row_admin = mysqli_fetch_assoc($q_admin)) {
    $contacts[] = $row_admin;
}

// 2B. Ambil Data Konsultan (Hanya yang memiliki riwayat sesi dengan pasien ini)
$q_konsultan = mysqli_query($koneksi, "
    SELECT DISTINCT u.id_user, u.nama, u.foto_profil, u.role
    FROM users u
    JOIN sesi_konsultasi s ON u.id_user = s.id_konsultan
    WHERE s.id_pasien = '$id_pasien' AND u.role = 'Konsultan'
");
while ($row_konsul = mysqli_fetch_assoc($q_konsultan)) {
    $contacts[] = $row_konsul;
}

// =========================================================================
// LOGIKA 3: MENENTUKAN KONTAK & TAB AKTIF LALU FETCHING PESAN
// =========================================================================
$active_id = isset($_GET['id_penerima']) ? $_GET['id_penerima'] : (count($contacts) > 0 ? $contacts[0]['id_user'] : null);
$active_mode = isset($_GET['mode']) ? $_GET['mode'] : 'publik'; // Default tab publik
$active_contact = null;

foreach ($contacts as $c) {
    if ($c['id_user'] == $active_id) {
        $active_contact = $c;
        break;
    }
}

// Ambil riwayat chat dan pisahkan berdasarkan Tag [ANONIM]
$messages_publik = [];
$messages_anonim = [];

if ($active_id) {
    $q_msg = mysqli_query($koneksi, "
        SELECT * FROM chat 
        WHERE (id_pengirim = '$id_pasien' AND id_penerima = '$active_id') 
           OR (id_pengirim = '$active_id' AND id_penerima = '$id_pasien')
        ORDER BY waktu_kirim ASC
    ");
    
    while ($m = mysqli_fetch_assoc($q_msg)) {
        if (strpos($m['isi_pesan'], '[ANONIM]') === 0) {
            $m['isi_pesan'] = substr($m['isi_pesan'], 8); // Hapus tag saat ditampilkan
            $messages_anonim[] = $m;
        } else {
            $messages_publik[] = $m;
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
        
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease;}
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center;}
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; color: #bae6fd; }
        .close-sidebar-btn { display: none; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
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

        .chat-app-container { display: flex; background: #ffffff; border-radius: 15px; box-shadow: 0 5px 25px rgba(0,0,0,0.05); flex-grow: 1; overflow: hidden; border: 1px solid #e2e8f0; }
        
        .chat-sidebar { width: 320px; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; background: #f8fafc; flex-shrink: 0;}
        .chat-search { padding: 15px; border-bottom: 1px solid #e2e8f0; }
        .chat-search input { width: 100%; padding: 10px 15px; border-radius: 20px; border: 1px solid #cbd5e1; outline: none; background: #ffffff; }
        .contact-list { overflow-y: auto; flex-grow: 1; }
        .contact-category { font-size: 0.8rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; padding: 15px 15px 5px 15px; }
        .contact-item { display: flex; align-items: center; padding: 15px; gap: 12px; cursor: pointer; transition: background 0.2s; border-bottom: 1px solid #f1f5f9; text-decoration: none;}
        .contact-item:hover { background: #f1f5f9; }
        .contact-item.active { background: #ccfbf1; border-left: 4px solid #0d9488; }
        .contact-info { flex-grow: 1; overflow: hidden; }
        .contact-info h4 { font-size: 0.95rem; color: #1e293b; margin-bottom: 3px; }
        .contact-info p { font-size: 0.85rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        
        .patient-avatar { width: 45px; height: 45px; background: #e0f2fe; color: #0369a1; font-weight: 700; font-size: 1.1rem; display: flex; justify-content: center; align-items: center; border-radius: 50%; flex-shrink: 0; object-fit: cover;}

        /* TAB BAR CHAT MODE */
        .chat-room-area { flex-grow: 1; display: flex; flex-direction: column; background: #ffffff; }
        .chat-room-header { display: flex; align-items: center; gap: 15px; padding: 15px 20px; background: #ffffff; flex-shrink: 0;}
        
        .chat-mode-tabs { display: flex; border-bottom: 1px solid #e2e8f0; background: #f8fafc; flex-shrink: 0;}
        .mode-tab { flex: 1; padding: 12px; text-align: center; font-size: 0.9rem; font-weight: 600; color: #64748b; background: none; border: none; cursor: pointer; transition: 0.2s; border-bottom: 3px solid transparent; }
        .mode-tab:hover { color: #0d9488; background: #ffffff; }
        .mode-tab.active { color: #0d9488; border-bottom-color: #0d9488; background: #ffffff;}
        .mode-tab.anonim.active { color: #8b5cf6; border-bottom-color: #8b5cf6; background: #ffffff;}

        .btn-back-chat { display: none; background: none; border: none; font-size: 1.5rem; color: #475569; cursor: pointer; padding-right: 10px; }
        
        .chat-messages { flex-grow: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 15px; background: #f8fafc; }
        .message { display: flex; flex-direction: column; max-width: 70%; }
        .message.received { align-self: flex-start; }
        .message.sent { align-self: flex-end; align-items: flex-end; }
        .bubble { padding: 12px 18px; border-radius: 15px; font-size: 0.95rem; line-height: 1.5; word-wrap: break-word;}
        .message.received .bubble { background: #ffffff; color: #334155; border: 1px solid #e2e8f0; border-bottom-left-radius: 2px; }
        .message.sent .bubble { background: #0d9488; color: #ffffff; border-bottom-right-radius: 2px; }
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
                    <p>Portal Pasien</p>
                </div>
                <button class="close-sidebar-btn" onclick="toggleSidebar()">&times;</button>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboardpasien.php">🏠 Beranda Saya</a></li>
                <li><a href="pesansesi.php">📅 Pesan Sesi Baru</a></li>
                <li><a href="jadwalkonsultasi.php">🤝 Jadwal Konsultasi</a></li>
                <li><a href="selfmonitoring.php">📊 Self-Monitoring</a></li>
                <li class="active"><a href="pesanpasien.php">💬 Pesan (Bisa Anonim)</a></li>
                <li><a href="transaksipasien.php">💳 Tagihan & Riwayat</a></li>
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
                        <h1>Pesan & Bantuan</h1>
                        <p class="text-muted">Hubungi konsultan Anda atau admin kami kapan saja.</p>
                    </div>
                </div>
            </header>

            <div class="chat-app-container <?php echo isset($_GET['id_penerima']) ? 'show-chat' : ''; ?>" id="chatWrapper">
                
                <!-- SISI KIRI: DAFTAR KONTAK -->
                <div class="chat-sidebar">
                    <div class="chat-search">
                        <input type="text" placeholder="Cari percakapan...">
                    </div>
                    
                    <div class="contact-list">
                        <?php
                        $has_admin = false;
                        $has_konsultan = false;

                        foreach ($contacts as $c) {
                            if ($c['role'] === 'Admin' && !$has_admin) {
                                echo '<div class="contact-category">Bantuan & Dukungan</div>';
                                $has_admin = true;
                            } elseif ($c['role'] === 'Konsultan' && !$has_konsultan) {
                                echo '<div class="contact-category">Konsultan & Psikolog</div>';
                                $has_konsultan = true;
                            }

                            $is_active = ($c['id_user'] == $active_id) ? 'active' : '';
                            $foto_c = !empty($c['foto_profil']) ? 'uploads/profil/' . $c['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($c['nama']) . '&background=e2e8f0&color=475569';
                            
                            if($c['role'] === 'Konsultan' && empty($c['foto_profil'])) {
                                $foto_c = 'https://ui-avatars.com/api/?name=' . urlencode($c['nama']) . '&background=f3e8ff&color=7e22ce';
                            }
                        ?>
                            <a href="pesanpasien.php?id_penerima=<?php echo $c['id_user']; ?>&mode=<?php echo $active_mode; ?>" class="contact-item <?php echo $is_active; ?>" onclick="openChatMobile()">
                                <img src="<?php echo htmlspecialchars($foto_c); ?>" class="patient-avatar" alt="Avatar">
                                <div class="contact-info">
                                    <h4><?php echo htmlspecialchars($c['nama']); ?></h4>
                                    <p><?php echo ($c['role'] === 'Admin') ? 'Admin SAS Health' : 'Konsultan/Psikolog'; ?></p>
                                </div>
                            </a>
                        <?php } ?>
                    </div>
                </div>

                <!-- SISI KANAN: AREA CHAT -->
                <div class="chat-room-area">
                    <?php if ($active_contact): 
                        $foto_active = !empty($active_contact['foto_profil']) ? 'uploads/profil/' . $active_contact['foto_profil'] : 'https://ui-avatars.com/api/?name=' . urlencode($active_contact['nama']) . '&background=f3e8ff&color=7e22ce';
                    ?>
                        <div class="chat-room-header">
                            <button class="btn-back-chat" onclick="closeChatMobile(event)">⬅</button>
                            <img src="<?php echo htmlspecialchars($foto_active); ?>" class="patient-avatar" alt="Avatar">
                            <div>
                                <h3 style="font-size: 1.1rem; color: #1e293b;"><?php echo htmlspecialchars($active_contact['nama']); ?></h3>
                            </div>
                        </div>

                        <!-- TAB BAR UNTUK MEMISAHKAN RUANG OBROLAN -->
                        <div class="chat-mode-tabs">
                            <button class="mode-tab <?php echo $active_mode === 'publik' ? 'active' : ''; ?>" onclick="switchChatMode('publik', this)">
                                Ruang Publik (<?php echo htmlspecialchars($nama_pasien); ?>)
                            </button>
                            <button class="mode-tab anonim <?php echo $active_mode === 'anonim' ? 'active' : ''; ?>" onclick="switchChatMode('anonim', this)">
                                Ruang Anonim 🎭
                            </button>
                        </div>

                        <div id="anon-banner" class="anon-banner" style="display: <?php echo $active_mode === 'anonim' ? 'block' : 'none'; ?>;">
                            🎭 Anda saat ini chatting menggunakan identitas <strong>Anonim</strong>. Identitas asli Anda disembunyikan.
                        </div>

                        <!-- CHAT ROOM: PUBLIK -->
                        <div class="chat-messages" id="chatPublik" style="display: <?php echo $active_mode === 'publik' ? 'flex' : 'none'; ?>;">
                            <?php 
                            if (count($messages_publik) > 0) {
                                foreach ($messages_publik as $m) {
                                    $is_sent_by_me = ($m['id_pengirim'] == $id_pasien);
                                    $class_msg = $is_sent_by_me ? 'sent' : 'received';
                                    $waktu = date('H:i', strtotime($m['waktu_kirim']));
                            ?>
                                <div class="message <?php echo $class_msg; ?>">
                                    <div class="bubble"><?php echo nl2br(htmlspecialchars($m['isi_pesan'])); ?></div>
                                    <div class="timestamp"><?php echo $waktu; ?></div>
                                </div>
                            <?php 
                                }
                            } else {
                                echo "<div style='text-align:center; color:#94a3b8; margin-top:20px; font-size:0.9rem;'>Belum ada riwayat pesan publik.</div>";
                            }
                            ?>
                        </div>

                        <!-- CHAT ROOM: ANONIM -->
                        <div class="chat-messages" id="chatAnonim" style="display: <?php echo $active_mode === 'anonim' ? 'flex' : 'none'; ?>;">
                            <?php 
                            if (count($messages_anonim) > 0) {
                                foreach ($messages_anonim as $m) {
                                    $is_sent_by_me = ($m['id_pengirim'] == $id_pasien);
                                    $class_msg = $is_sent_by_me ? 'sent' : 'received';
                                    $waktu = date('H:i', strtotime($m['waktu_kirim']));
                            ?>
                                <div class="message <?php echo $class_msg; ?>">
                                    <div class="bubble">
                                        <?php echo nl2br(htmlspecialchars($m['isi_pesan'])); ?>
                                    </div>
                                    <div class="timestamp"><?php echo $waktu; ?></div>
                                </div>
                            <?php 
                                }
                            } else {
                                echo "<div style='text-align:center; color:#94a3b8; margin-top:20px; font-size:0.9rem;'>Belum ada riwayat pesan anonim.</div>";
                            }
                            ?>
                        </div>

                        <form action="" method="POST" class="chat-input-area">
                            <input type="hidden" name="id_penerima" value="<?php echo $active_id; ?>">
                            <!-- Hidden input untuk mendeteksi apakah pesan dikirim via tab anonim -->
                            <input type="hidden" name="is_anonim" id="is_anonim_input" value="<?php echo $active_mode === 'anonim' ? '1' : '0'; ?>">
                            
                            <button type="button" class="attach-btn" onclick="alert('Fitur lampiran belum tersedia.')">📎</button>
                            <input type="text" name="isi_pesan" placeholder="Ketik pesan Anda di sini..." required autocomplete="off">
                            <button type="submit" name="kirim_pesan" class="send-btn">Kirim 🚀</button>
                        </form>
                    <?php else: ?>
                        <div style="flex:1; display:flex; justify-content:center; align-items:center; color:#94a3b8; flex-direction:column;">
                            <h2 style="font-size:3rem; margin-bottom:10px;">💬</h2>
                            <p>Pilih kontak di sebelah kiri untuk mulai mengirim pesan.</p>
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
            window.history.pushState({}, document.title, "pesanpasien.php");
        }

        // Auto scroll ke pesan terbawah
        function scrollToBottom() {
            const chatPublik = document.getElementById('chatPublik');
            const chatAnonim = document.getElementById('chatAnonim');
            if(chatPublik && chatPublik.style.display !== 'none') chatPublik.scrollTop = chatPublik.scrollHeight;
            if(chatAnonim && chatAnonim.style.display !== 'none') chatAnonim.scrollTop = chatAnonim.scrollHeight;
        }

        window.onload = scrollToBottom;

        // Logika Pindah Tab Mode Chat (Publik vs Anonim)
        function switchChatMode(mode, btnElement) {
            // Update tombol tab
            document.querySelectorAll('.mode-tab').forEach(b => b.classList.remove('active'));
            btnElement.classList.add('active');

            // Update hidden input agar pesan baru dikirim sesuai tab
            document.getElementById('is_anonim_input').value = (mode === 'anonim') ? '1' : '0';

            // Tampilkan container chat yang sesuai
            if (mode === 'anonim') {
                document.getElementById('chatPublik').style.display = 'none';
                document.getElementById('chatAnonim').style.display = 'flex';
                document.getElementById('anon-banner').style.display = 'block';
            } else {
                document.getElementById('chatPublik').style.display = 'flex';
                document.getElementById('chatAnonim').style.display = 'none';
                document.getElementById('anon-banner').style.display = 'none';
            }

            // Scroll ke bawah saat pindah tab
            scrollToBottom();
        }
    </script>
</body>
</html>