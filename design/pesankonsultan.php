<?php
session_start();

// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND DIHAPUS UNTUK KEBUTUHAN PREVIEW DESAIN
// =========================================================================

// --- DATA DUMMY ---
$nama_konsultan = "Charles Ganteng";
$foto_profil = "charles.png";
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
        .dashboard-body { background-color: #f1f5f9; padding: 0; align-items: flex-start; display: block; }
        .dashboard-layout { display: flex; width: 100%; min-height: 100vh; }
        
        /* --- SIDEBAR --- */
        .sidebar { width: 260px; background: linear-gradient(180deg, #0369a1 0%, #0f766e 100%); color: white; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; transition: left 0.3s ease; }
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; justify-content: space-between; align-items: center;}
        .sidebar-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.85rem; color: #bae6fd; }
        .close-sidebar-btn { display: none; background: none; border: none; color: white; font-size: 1.5rem; cursor: pointer; }
        .sidebar-menu { list-style: none; padding: 20px 0; flex: 1; }
        .sidebar-menu li a { display: block; padding: 15px 25px; color: rgba(255,255,255,0.8); text-decoration: none; font-weight: 500; transition: all 0.3s; }
        .sidebar-menu li:hover a, .sidebar-menu li.active a { background: rgba(255,255,255,0.1); color: white; border-left: 4px solid #bae6fd; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { color: #fca5a5; text-decoration: none; font-weight: 600; display: block; }
        
        /* --- MAIN CONTENT & TOPBAR --- */
        .main-content { flex: 1; margin-left: 260px; padding: 30px 40px; display: flex; flex-direction: column; height: 100vh; }
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .topbar-left { display: flex; align-items: center; gap: 15px; }
        .menu-btn { display: none; background: none; border: none; font-size: 1.5rem; color: #1e293b; cursor: pointer; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; font-size: 0.95rem; }
        .avatar { font-size: 2.5rem; background: white; padding: 5px; border-radius: 50%; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }

        /* --- CHAT APPLICATION LAYOUT --- */
        .chat-wrapper { display: flex; flex: 1; background: #ffffff; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0; margin-bottom: 20px; }
        
        /* 1. CONTACT LIST (KIRI) */
        .contact-sidebar { width: 320px; background: #f8fafc; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; flex-shrink: 0;}
        .contact-search { padding: 20px; border-bottom: 1px solid #e2e8f0; }
        .contact-search input { width: 100%; padding: 12px 15px; border-radius: 8px; border: 1px solid #cbd5e1; outline: none; font-size: 0.9rem; }
        .contact-search input:focus { border-color: #0d9488; }
        .contact-list { flex: 1; overflow-y: auto; }
        
        .contact-item { display: flex; align-items: center; gap: 15px; padding: 15px 20px; border-bottom: 1px solid #e2e8f0; cursor: pointer; transition: all 0.2s; }
        .contact-item:hover { background: #f1f5f9; }
        .contact-item.active { background: #e0f2fe; border-left: 4px solid #0ea5e9; }
        
        .contact-avatar { width: 45px; height: 45px; border-radius: 50%; display: flex; justify-content: center; align-items: center; font-weight: bold; font-size: 1.1rem; flex-shrink: 0; }
        .contact-avatar.anon { background: #cbd5e1; color: #334155; }
        .contact-avatar.patient { background: #dbeafe; color: #0369a1; }
        
        .contact-info { flex: 1; overflow: hidden; }
        .contact-name { font-size: 0.95rem; color: #1e293b; font-weight: 600; margin-bottom: 4px; display: flex; justify-content: space-between; }
        .contact-time { font-size: 0.75rem; color: #94a3b8; font-weight: 400; }
        .contact-preview { font-size: 0.85rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .unread-badge { background: #ef4444; color: white; font-size: 0.7rem; font-weight: bold; padding: 2px 6px; border-radius: 20px; float: right; margin-top: -5px; }

        /* 2. CHAT AREA (KANAN) */
        .chat-area { flex: 1; display: flex; flex-direction: column; background: #ffffff; }
        
        .chat-header { padding: 20px 25px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;}
        .chat-header-info { display: flex; align-items: center; gap: 15px; }
        .btn-back-chat { display: none; background: none; border: none; font-size: 1.5rem; color: #475569; cursor: pointer; padding-right: 10px; }
        .chat-header-info h3 { font-size: 1.1rem; color: #1e293b; }
        .status-online { font-size: 0.8rem; color: #10b981; font-weight: 500; display: flex; align-items: center; gap: 5px; }
        .status-online::before { content: ''; display: inline-block; width: 8px; height: 8px; background: #10b981; border-radius: 50%; }
        
        .chat-actions button { background: transparent; border: 1px solid #cbd5e1; color: #475569; padding: 8px 15px; border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 600; transition: 0.2s; }
        .chat-actions button:hover { background: #f1f5f9; color: #1e293b; }

        .chat-messages { flex: 1; padding: 25px; overflow-y: auto; background: #f8fafc; display: flex; flex-direction: column; gap: 15px; }
        
        .msg-bubble { max-width: 70%; padding: 12px 18px; border-radius: 15px; font-size: 0.95rem; line-height: 1.5; position: relative; }
        .msg-time { font-size: 0.7rem; margin-top: 5px; opacity: 0.7; text-align: right; display: block; }
        
        .msg-received { background: #ffffff; color: #334155; border: 1px solid #e2e8f0; border-bottom-left-radius: 4px; align-self: flex-start; box-shadow: 0 2px 5px rgba(0,0,0,0.02); }
        .msg-sent { background: #0d9488; color: white; border-bottom-right-radius: 4px; align-self: flex-end; box-shadow: 0 2px 5px rgba(13,148,136,0.1); }

        .chat-input-box { padding: 20px 25px; border-top: 1px solid #e2e8f0; display: flex; gap: 15px; align-items: center; background: #ffffff; flex-shrink: 0;}
        .btn-attach { background: #f1f5f9; color: #64748b; border: none; width: 45px; height: 45px; border-radius: 50%; cursor: pointer; font-size: 1.2rem; transition: 0.2s; display: flex; align-items: center; justify-content: center;}
        .btn-attach:hover { background: #e2e8f0; color: #1e293b; }
        .chat-input-box input { flex: 1; padding: 15px 20px; border-radius: 25px; border: 1px solid #cbd5e1; outline: none; font-size: 0.95rem; background: #f8fafc; transition: 0.2s; }
        .chat-input-box input:focus { border-color: #0d9488; background: #ffffff; }
        .btn-send { background: #0ea5e9; color: white; border: none; width: 45px; height: 45px; border-radius: 50%; display: flex; justify-content: center; align-items: center; cursor: pointer; font-size: 1.2rem; transition: 0.2s; }
        .btn-send:hover { background: #0284c7; transform: scale(1.05); }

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
            
            .main-content { margin-left: 0 !important; padding: 15px !important; }
            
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
            .user-profile, .topbar > a { 
                position: static !important;
                flex-shrink: 0 !important;
                margin-top: 2px !important;
            }
            .avatar { width: 42px !important; height: 42px !important; font-size: 2rem !important; padding: 2px !important; }
            
            .menu-btn {
                display: block;
                margin-top: 0px !important;
                padding-right: 5px !important;
                font-size: 1.8rem !important;
            }
            
            /* Toggle Chat Layout untuk Mobile */
            .chat-wrapper { flex-direction: column; border-radius: 10px; }
            .contact-sidebar { width: 100%; display: flex; border-right: none; }
            .chat-area { display: none; width: 100%; }
            
            /* Ketika chat room sedang dibuka di mobile */
            .chat-wrapper.show-chat .contact-sidebar { display: none; }
            .chat-wrapper.show-chat .chat-area { display: flex; }
            .btn-back-chat { display: block; }
            
            .chat-messages { padding: 15px; }
            .chat-input-box { padding: 12px 15px; gap: 10px; }
            .chat-header { padding: 12px 15px; }
            .msg-bubble { max-width: 85%; }
            .chat-actions { display: none; } /* Sembunyikan aksi berlebihan di layar kecil */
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
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            
            <div class="warning-banner">
                ⚠️ Perhatian: Halaman ini hanya desain UI (Mockup) dan belum berfungsi penuh ke database.
            </div>

            <header class="topbar" style="margin-top: 15px;">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Pesan & Ruang Obrolan</h1>
                        <p class="text-muted">Balas pesan pasien, baik dari sesi aktif maupun pertanyaan anonim.</p>
                    </div>
                </div>
            </header>

            <div class="chat-wrapper" id="chatWrapper">
                
                <div class="contact-sidebar">
                    <div class="contact-search">
                        <input type="text" placeholder="Cari nama pasien atau pesan...">
                    </div>
                    <div class="contact-list">
                        
                        <div class="contact-item active" onclick="openChatMobile()">
                            <div class="contact-avatar anon">🕵️</div>
                            <div class="contact-info">
                                <div class="contact-name">Anonim #892 <span class="contact-time">10:45</span></div>
                                <div class="contact-preview">Saya tidak tahu pasti dok, tiba... <span class="unread-badge">1</span></div>
                            </div>
                        </div>

                        <div class="contact-item" onclick="openChatMobile()">
                            <div class="contact-avatar patient">AS</div>
                            <div class="contact-info">
                                <div class="contact-name">Andi Setiawan <span class="contact-time">Kemarin</span></div>
                                <div class="contact-preview">Terima kasih atas sesinya hari ini dok.</div>
                            </div>
                        </div>

                        <div class="contact-item" onclick="openChatMobile()">
                            <div class="contact-avatar patient">BR</div>
                            <div class="contact-info">
                                <div class="contact-name">Budi Raharjo <span class="contact-time">Senin</span></div>
                                <div class="contact-preview">Dok, apakah saya boleh reschedule...</div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="chat-area">
                    <div class="chat-header">
                        <div class="chat-header-info">
                            <button class="btn-back-chat" onclick="closeChatMobile()">⬅</button>

                            <div class="contact-avatar anon" style="width:50px; height:50px; font-size:1.5rem;">🕵️</div>
                            <div>
                                <h3>Anonim #892</h3>
                                <span class="status-online">Online</span>
                            </div>
                        </div>
                        <div class="chat-actions">
                            <button onclick="alert('Demo: Simulasi membuka profil pasien anonim.')">Lihat Profil (Tersembunyi)</button>
                            <button style="color: #ef4444; border-color: #fca5a5;" onclick="alert('Demo: Simulasi mengakhiri sesi percakapan.')">Akhiri Sesi Obrolan</button>
                        </div>
                    </div>

                    <div class="chat-messages" id="chatMessages">
                        <div style="text-align: center; margin-bottom: 10px;">
                            <span style="background: #e2e8f0; color: #475569; font-size: 0.75rem; padding: 4px 10px; border-radius: 10px;">Hari Ini</span>
                        </div>

                        <div class="msg-bubble msg-received">
                            Halo dok, saya merasa sangat cemas hari ini. Padahal tidak ada kejadian apa-apa, tapi dada saya berdebar kencang sejak pagi.
                            <span class="msg-time">10:30 WIB</span>
                        </div>

                        <div class="msg-bubble msg-sent">
                            Halo, selamat siang. Tarik napas dalam-dalam dulu ya. Apakah ini pertama kalinya Anda merasakan cemas seperti ini secara tiba-tiba? Coba ceritakan lebih detail aktivitas Anda pagi ini.
                            <span class="msg-time">10:35 WIB</span>
                        </div>

                        <div class="msg-bubble msg-received">
                            Sudah beberapa kali dok akhir-akhir ini. Pagi ini saya cuma minum kopi lalu bersiap kerja seperti biasa. Saya tidak tahu pasti dok, tiba-tiba saja jantung berdebar cepat kalau ingat pekerjaan.
                            <span class="msg-time">10:45 WIB</span>
                        </div>
                    </div>

                    <div class="chat-input-box">
                        <button class="btn-attach" title="Kirim Lampiran/File" onclick="alert('Demo: Simulasi menambahkan lampiran dokumen/foto.')">📎</button>
                        <input type="text" id="messageInput" placeholder="Ketik pesan balasan Anda di sini..." onkeypress="kirimPesanEnter(event)">
                        <button class="btn-send" title="Kirim Pesan" onclick="kirimPesan()">➤</button>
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
            if(window.innerWidth <= 900) {
                chatWrapper.classList.add('show-chat');
            }
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function closeChatMobile() {
            chatWrapper.classList.remove('show-chat');
        }

        // Auto scroll to bottom pada awal load
        window.onload = function() {
            const chatMessages = document.getElementById('chatMessages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        };

        // Fungsi kirim pesan sederhana untuk mockup
        function kirimPesan() {
            const input = document.getElementById('messageInput');
            const pesan = input.value.trim();
            if (pesan !== "") {
                const chatArea = document.getElementById('chatMessages');
                
                const waktu = new Date();
                const jam = waktu.getHours().toString().padStart(2, '0') + ":" + waktu.getMinutes().toString().padStart(2, '0') + " WIB";

                const bubbleBaru = `
                    <div class="msg-bubble msg-sent">
                        ${pesan}
                        <span class="msg-time">${jam}</span>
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
    </script>
</body>
</html>