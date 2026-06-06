<?php
session_start();

// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND DIHAPUS UNTUK PREVIEW DESAIN (MOCKUP)
// =========================================================================

// --- DATA DUMMY ---
$nama_pasien = "Kimi"; 
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pesan & Chat - BAC MentalHealth (Demo)</title>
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
        .contact-item { display: flex; align-items: center; padding: 15px; gap: 12px; cursor: pointer; transition: background 0.2s; border-bottom: 1px solid #f1f5f9; }
        .contact-item:hover { background: #f1f5f9; }
        .contact-item.active { background: #ccfbf1; border-left: 4px solid #0d9488; }
        .contact-info { flex-grow: 1; overflow: hidden; }
        .contact-info h4 { font-size: 0.95rem; color: #1e293b; margin-bottom: 3px; }
        .contact-info p { font-size: 0.85rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-time { font-size: 0.75rem; color: #94a3b8; }
        
        .patient-avatar { width: 45px; height: 45px; background: #e0f2fe; color: #0369a1; font-weight: 700; font-size: 1.1rem; display: flex; justify-content: center; align-items: center; border-radius: 50%; flex-shrink: 0;}
        .bg-purple { background: #f3e8ff; color: #7e22ce; }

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
        .timestamp { font-size: 0.75rem; color: #94a3b8; margin-top: 5px; }

        .chat-input-area { display: flex; padding: 15px 20px; background: #ffffff; border-top: 1px solid #e2e8f0; gap: 10px; align-items: center; flex-shrink: 0;}
        .attach-btn { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #64748b; }
        .chat-input-area input { flex-grow: 1; padding: 12px 20px; border: 1px solid #cbd5e1; border-radius: 25px; outline: none; font-size: 0.95rem; }
        .chat-input-area input:focus { border-color: #0d9488; }
        .send-btn { background: #0d9488; color: white; border: none; padding: 12px 20px; border-radius: 25px; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        .send-btn:hover { background: #0f766e; }

        .anon-toggle-container { display: flex; align-items: center; gap: 15px; background: #f1f5f9; padding: 8px 15px; border-radius: 20px; }
        .anon-banner { background: #ede9fe; color: #6d28d9; padding: 10px 20px; text-align: center; font-size: 0.85rem; border-bottom: 1px solid #ddd6fe; flex-shrink: 0;}
        
        .switch { position: relative; display: inline-block; width: 44px; height: 24px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .4s; }
        .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: white; transition: .4s; }
        input:checked + .slider { background-color: #8b5cf6; } 
        input:checked + .slider:before { transform: translateX(20px); }
        .slider.round { border-radius: 24px; }
        .slider.round:before { border-radius: 50%; }

        /* WARNING BANNER */
        .warning-banner { background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.9rem; font-weight: 600; border-bottom: 1px solid #fde68a; width: 100%; z-index: 100; flex-shrink: 0;}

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
            
            /* Toggle Chat Layout untuk Mobile */
            .chat-app-container { flex-direction: column; border-radius: 10px; }
            .chat-sidebar { width: 100%; display: flex; border-right: none; }
            .chat-room-area { display: none; width: 100%; }
            
            /* Ketika chat room sedang dibuka di mobile */
            .chat-app-container.show-chat .chat-sidebar { display: none; }
            .chat-app-container.show-chat .chat-room-area { display: flex; }
            .btn-back-chat { display: block; }
            
            .chat-messages { padding: 15px; }
            .chat-input-area { padding: 12px 15px; gap: 10px; }
            .chat-room-header { padding: 12px 15px; }
            .message { max-width: 85%; }
            
            .anon-toggle-container { align-self: flex-start; width: 100%; justify-content: space-between; }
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
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content" style="display: flex; flex-direction: column; height: 100vh; padding: 20px 30px;">
            
            <div class="warning-banner">
                ⚠️ Mode Demo: Fitur pesan interaktif di bawah ini hanya berupa simulasi antarmuka.
            </div>

            <header class="topbar" style="margin-top: 15px; margin-bottom: 20px;">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Pesan & Bantuan</h1>
                        <p class="text-muted">Hubungi konsultan Anda atau admin kami kapan saja.</p>
                    </div>
                </div>
                
                <div class="anon-toggle-container">
                    <span id="anon-status-text" style="font-size: 0.9rem; font-weight: 600; color: #64748b;">Mode Publik (*Nama Pasien)</span>
                    <label class="switch">
                        <input type="checkbox" id="anonToggle" onchange="toggleAnonMode()">
                        <span class="slider round"></span>
                    </label>
                </div>
            </header>

            <div class="chat-app-container" id="chatWrapper">
                
                <div class="chat-sidebar">
                    <div class="chat-search">
                        <input type="text" placeholder="Cari percakapan...">
                    </div>
                    
                    <div class="contact-list">
                        <div class="contact-category">Bantuan & Dukungan</div>
                        
                        <div class="contact-item" onclick="openChatMobile()">
                            <div class="patient-avatar" style="background: #e2e8f0; color: #475569;">🎧</div>
                            <div class="contact-info">
                                <h4>Admin SAS Health</h4>
                                <p>Tanya jadwal & pembayaran</p>
                            </div>
                        </div>

                        <div class="contact-category">Konsultan & Psikolog</div>
                        
                        <div class="contact-item active" onclick="openChatMobile()">
                            <div class="patient-avatar bg-purple">Dr</div>
                            <div class="contact-info">
                                <h4>Dr. Budi Santoso</h4>
                                <p>Baik, kita bahas besok ya.</p>
                            </div>
                            <div class="chat-time">10:32</div>
                        </div>

                        <div class="contact-item" onclick="openChatMobile()">
                            <div class="patient-avatar" style="background: #fce7f3; color: #db2777;">SA</div>
                            <div class="contact-info">
                                <h4>Siti Aminah, S.Psi</h4>
                                <p>Halo, bagaimana harimu?</p>
                            </div>
                            <div class="chat-time">Kemarin</div>
                        </div>
                    </div>
                </div>

                <div class="chat-room-area">
                    
                    <div class="chat-room-header">
                        <button class="btn-back-chat" onclick="closeChatMobile()">⬅</button>
                        
                        <div class="patient-avatar bg-purple">Dr</div>
                        <div>
                            <h3 style="font-size: 1.1rem; color: #1e293b;">Dr. Budi Santoso, M.Psi</h3>
                            <p style="font-size: 0.85rem; color: #10b981;">Online</p>
                        </div>
                    </div>

                    <div id="anon-banner" class="anon-banner" style="display: none;">
                        🎭 Anda saat ini chatting menggunakan identitas <strong>Anonim</strong>. Identitas asli Anda disembunyikan.
                    </div>

                    <div class="chat-messages" id="chatMessages">
                        
                        <div class="message received">
                            <div class="bubble">Halo <?php echo htmlspecialchars($nama_pasien); ?>, bagaimana perasaanmu setelah mencoba latihan pernapasan kemarin?</div>
                            <div class="timestamp">10:15 WIB</div>
                        </div>

                        <div class="message sent">
                            <div class="bubble">Halo Dok. Lumayan membantu, tapi tadi pagi saya masih sempat merasa sedikit panik sebelum presentasi.</div>
                            <div class="timestamp">10:20 WIB</div>
                        </div>

                        <div class="message received">
                            <div class="bubble">Itu wajar sekali. Panik sebelum presentasi adalah respon normal tubuh. Yang penting kamu bisa mengendalikannya. Baik, kita bahas lebih detail teknik grounding untuk ini di sesi besok ya.</div>
                            <div class="timestamp">10:32 WIB</div>
                        </div>

                    </div>

                    <div class="chat-input-area">
                        <button class="attach-btn">📎</button>
                        <input type="text" id="messageInput" placeholder="Ketik pesan Anda di sini..." onkeypress="kirimPesanEnter(event)">
                        <button class="send-btn" onclick="kirimPesan()">Kirim 🚀</button>
                    </div>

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

        // Logika Toggle Tampilan Chat di Mobile
        const chatWrapper = document.getElementById('chatWrapper');

        function openChatMobile() {
            // Menambahkan class untuk switch tampilan ke chat area jika layar kecil
            if(window.innerWidth <= 900) {
                chatWrapper.classList.add('show-chat');
            }
            
            // Scroll ke bawah saat chat dibuka
            const chatMessages = document.querySelector('.chat-messages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function closeChatMobile() {
            // Kembali ke daftar kontak
            chatWrapper.classList.remove('show-chat');
        }

        // Auto scroll to bottom pada awal load
        window.onload = function() {
            const chatMessages = document.querySelector('.chat-messages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        };

        function kirimPesan() {
            const input = document.getElementById('messageInput');
            const pesan = input.value.trim();
            if (pesan !== "") {
                const chatArea = document.getElementById('chatMessages');
                
                const waktu = new Date();
                const jam = waktu.getHours().toString().padStart(2, '0') + ":" + waktu.getMinutes().toString().padStart(2, '0') + " WIB";

                const bubbleBaru = `
                    <div class="message sent">
                        <div class="bubble">${pesan}</div>
                        <div class="timestamp">${jam}</div>
                    </div>
                `;
                
                chatArea.innerHTML += bubbleBaru;
                input.value = ""; 
                chatArea.scrollTop = chatArea.scrollHeight; 
            }
        }

        function kirimPesanEnter(event) {
            if (event.key === "Enter") { kirimPesan(); }
        }

        function toggleAnonMode() {
            const toggle = document.getElementById('anonToggle');
            const statusText = document.getElementById('anon-status-text');
            const banner = document.getElementById('anon-banner');
            
            if (toggle.checked) {
                statusText.innerText = "Mode Anonim Aktif 🎭";
                statusText.style.color = "#8b5cf6"; 
                banner.style.display = "block"; 
            } else {
                statusText.innerText = "Mode Publik (<?php echo htmlspecialchars($nama_pasien); ?>)";
                statusText.style.color = "#64748b";
                banner.style.display = "none";
            }
        }
    </script>
</body>
</html>