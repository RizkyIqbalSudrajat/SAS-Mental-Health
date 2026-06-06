<?php
session_start();
// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND DIHAPUS UNTUK KEBUTUHAN MOCKUP DESAIN
// =========================================================================

// Ambil nama depan saja untuk sapaan (Data Dummy)
$nama_admin = "Admin";

// Foto Profil Default Admin
$foto_profil_admin = 'https://ui-avatars.com/api/?name=' . urlencode($nama_admin) . '&background=1e293b&color=fff';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Pusat Pesan (Admin) - BAC MentalHealth (Demo)</title>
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
        .avatar-admin { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid #0ea5e9; }

        /* =========================================================
           CHAT UI STYLES
           ========================================================= */
        .chat-wrapper { display: flex; flex: 1; background: white; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.04); border: 1px solid #e2e8f0; overflow: hidden; min-height: 0; /* Important for scroll */ }
        
        /* --- SIDEBAR CHAT (CONTACT LIST) --- */
        .chat-sidebar { width: 340px; border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; background: #ffffff; flex-shrink: 0;}
        .chat-search { padding: 20px; border-bottom: 1px solid #e2e8f0; }
        .chat-search input { width: 100%; padding: 12px 18px; border-radius: 25px; border: 1px solid #cbd5e1; outline: none; font-size: 0.9rem; background: #f8fafc; transition: 0.2s;}
        .chat-search input:focus { border-color: #0ea5e9; background: white; box-shadow: 0 0 0 3px #e0f2fe; }
        
        .contact-list { flex: 1; overflow-y: auto; list-style: none; }
        .contact-item { display: flex; gap: 15px; padding: 15px 20px; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: 0.2s; align-items: center;}
        .contact-item:hover { background: #f8fafc; }
        .contact-item.active { background: #f0f9ff; border-left: 4px solid #0ea5e9; }
        .contact-avatar { width: 48px; height: 48px; border-radius: 50%; object-fit: cover; border: 1px solid #cbd5e1; }
        .contact-info { flex: 1; overflow: hidden; }
        .contact-name { font-size: 0.95rem; color: #1e293b; font-weight: 600; margin-bottom: 3px; display: flex; justify-content: space-between; align-items: center;}
        .contact-time { font-size: 0.7rem; color: #94a3b8; font-weight: normal;}
        .contact-role { font-size: 0.7rem; padding: 2px 6px; border-radius: 4px; background: #e2e8f0; color: #475569; display: inline-block; margin-bottom: 4px;}
        .contact-role.pasien { background: #dcfce7; color: #166534; }
        .contact-role.konsul { background: #fef3c7; color: #b45309; }
        .contact-preview { font-size: 0.8rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .unread-badge { background: #ef4444; color: white; font-size: 0.65rem; font-weight: bold; padding: 2px 6px; border-radius: 10px; margin-left: 5px;}

        /* --- CHAT AREA (MAIN MESSAGES) --- */
        .chat-area { flex: 1; display: flex; flex-direction: column; background: #f8fafc; }
        
        .chat-header { padding: 15px 25px; background: white; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;}
        .chat-header-info { display: flex; align-items: center; gap: 15px; }
        .btn-back-chat { display: none; background: none; border: none; font-size: 1.5rem; color: #475569; cursor: pointer; padding-right: 10px;}
        .chat-header h2 { font-size: 1.1rem; color: #1e293b; margin-bottom: 2px;}
        .chat-status { font-size: 0.8rem; color: #10b981; font-weight: 500; display: flex; align-items: center; gap: 5px;}
        .dot-online { width: 8px; height: 8px; background: #10b981; border-radius: 50%; display: inline-block; }
        .btn-options { background: none; border: none; font-size: 1.2rem; color: #64748b; cursor: pointer;}

        .chat-messages { flex: 1; padding: 25px; overflow-y: auto; display: flex; flex-direction: column; gap: 18px; }
        .message-row { display: flex; width: 100%; }
        .message-row.received { justify-content: flex-start; }
        .message-row.sent { justify-content: flex-end; }
        
        .message-bubble { max-width: 75%; padding: 12px 18px; font-size: 0.9rem; line-height: 1.5; position: relative; word-wrap: break-word;}
        .message-row.received .message-bubble { background: white; color: #334155; border: 1px solid #e2e8f0; border-radius: 15px 15px 15px 4px; box-shadow: 0 2px 5px rgba(0,0,0,0.02);}
        .message-row.sent .message-bubble { background: #0ea5e9; color: white; border-radius: 15px 15px 4px 15px; box-shadow: 0 2px 10px rgba(14,165,233,0.15); }
        
        .message-time { font-size: 0.7rem; margin-top: 5px; text-align: right; display: block; opacity: 0.8;}
        .message-row.received .message-time { color: #94a3b8; }
        .message-row.sent .message-time { color: #e0f2fe; }
        .date-divider { text-align: center; margin: 15px 0; }
        .date-divider span { background: #e2e8f0; color: #475569; font-size: 0.75rem; padding: 4px 12px; border-radius: 12px; font-weight: 600;}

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
            
            /* Chat Layout Toggle for Mobile */
            .chat-wrapper { border-radius: 10px; }
            .chat-sidebar { width: 100%; display: flex; }
            .chat-area { display: none; width: 100%; }
            
            /* When chat is active on mobile */
            .chat-wrapper.show-chat .chat-sidebar { display: none; }
            .chat-wrapper.show-chat .chat-area { display: flex; }
            .btn-back-chat { display: block; }
            
            .chat-messages { padding: 15px; }
            .chat-input-area { padding: 12px 15px; gap: 10px; }
            .chat-header { padding: 12px 15px; }
            .message-bubble { max-width: 85%; }
        }
    </style>
</head>
<body class="dashboard-body">

    <!-- OVERLAY SIDEBAR -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="dashboard-layout">
        <!-- SIDEBAR ADMIN -->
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
                <a href="../login.php" class="logout-btn">🚪 Keluar</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-btn" onclick="toggleSidebar()">☰</button>
                    <div>
                        <h1>Pusat Pesan & Bantuan</h1>
                        <p class="text-muted">Kelola pertanyaan dan bantuan teknis dari Pasien dan Konsultan.</p>
                    </div>
                </div>
            </header>

            <!-- CHAT UI WRAPPER -->
            <div class="chat-wrapper" id="chatWrapper">
                
                <!-- CONTACT LIST (KIRI) -->
                <div class="chat-sidebar">
                    <div class="chat-search">
                        <input type="text" placeholder="Cari nama atau pesan...">
                    </div>
                    
                    <ul class="contact-list">
                        <!-- Chat Aktif -->
                        <li class="contact-item active" onclick="openChatMobile()">
                            <img src="https://ui-avatars.com/api/?name=Rizky+Iqbal&background=e0f2fe&color=0369a1" class="contact-avatar" alt="User">
                            <div class="contact-info">
                                <div class="contact-name">
                                    <span>Rizky Iqbal</span>
                                    <span class="contact-time">10:45</span>
                                </div>
                                <span class="contact-role pasien">Pasien</span>
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span class="contact-preview" style="color: #1e293b; font-weight:600;">Terima kasih min, masalah pem...</span>
                                    <span class="unread-badge">1</span>
                                </div>
                            </div>
                        </li>

                        <!-- Kontak 2 -->
                        <li class="contact-item" onclick="openChatMobile()">
                            <img src="https://ui-avatars.com/api/?name=Dr+Lewis&background=fef3c7&color=b45309" class="contact-avatar" alt="User">
                            <div class="contact-info">
                                <div class="contact-name">
                                    <span>Dr. Mas Lewis</span>
                                    <span class="contact-time">Kemarin</span>
                                </div>
                                <span class="contact-role konsul">Konsultan</span>
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span class="contact-preview">Saya sudah unggah lisensi yang...</span>
                                </div>
                            </div>
                        </li>

                        <!-- Kontak 3 -->
                        <li class="contact-item" onclick="openChatMobile()">
                            <img src="https://ui-avatars.com/api/?name=Dina+Mariana&background=e0f2fe&color=0369a1" class="contact-avatar" alt="User">
                            <div class="contact-info">
                                <div class="contact-name">
                                    <span>Dina Mariana</span>
                                    <span class="contact-time">24 Mei</span>
                                </div>
                                <span class="contact-role pasien">Pasien</span>
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span class="contact-preview">Maaf mau tanya soal jadwal.</span>
                                </div>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- CHAT WINDOW (KANAN) -->
                <div class="chat-area">
                    <!-- Header Chat Aktif -->
                    <div class="chat-header">
                        <div class="chat-header-info">
                            <!-- Tombol back hanya muncul di layar kecil -->
                            <button class="btn-back-chat" onclick="closeChatMobile()">⬅</button>
                            <img src="https://ui-avatars.com/api/?name=Rizky+Iqbal&background=e0f2fe&color=0369a1" class="contact-avatar" style="width: 40px; height: 40px;" alt="User">
                            <div>
                                <h2>Rizky Iqbal</h2>
                                <span class="chat-status"><span class="dot-online"></span> Sedang Online</span>
                            </div>
                        </div>
                        <button class="btn-options">⋮</button>
                    </div>

                    <!-- Area Pesan (Mockup) -->
                    <div class="chat-messages">
                        <div class="date-divider"><span>Hari Ini</span></div>

                        <div class="message-row received">
                            <div class="message-bubble">
                                Halo min, mau nanya. Kemarin saya sudah melakukan pembayaran sesi via BCA Virtual Account tapi statusnya di dashboard masih pending. Tolong bantu cek ya.
                                <span class="message-time">10:30</span>
                            </div>
                        </div>

                        <div class="message-row sent">
                            <div class="message-bubble">
                                Halo kak Rizky. Mohon maaf atas ketidaknyamanannya. Boleh tolong sebutkan ID Sesi-nya agar kami bisa bantu cek di sistem pusat?
                                <span class="message-time">10:35</span>
                            </div>
                        </div>

                        <div class="message-row received">
                            <div class="message-bubble">
                                Baik min, ID Sesi saya #ID-1209.
                                <span class="message-time">10:38</span>
                            </div>
                        </div>

                        <div class="message-row sent">
                            <div class="message-bubble">
                                Siap, sudah kami tindak lanjuti dan sinkronisasi manual. Silakan muat ulang (refresh) halaman dashboard kak Rizky, statusnya seharusnya sudah berubah menjadi "Dikonfirmasi". 
                                <br><br>Ada hal lain yang bisa kami bantu?
                                <span class="message-time">10:42</span>
                            </div>
                        </div>

                        <div class="message-row received">
                            <div class="message-bubble">
                                Wah iya sudah berubah min. Terima kasih min, masalah pembayarannya sudah beres! 🙏
                                <span class="message-time">10:45</span>
                            </div>
                        </div>
                    </div>

                    <!-- Input Pesan -->
                    <div class="chat-input-area">
                        <button class="btn-attachment">📎</button>
                        <input type="text" placeholder="Ketik balasan pesan di sini...">
                        <button class="btn-send">➤</button>
                    </div>
                </div>
                
            </div>
        </main>
    </div>

    <!-- JAVASCRIPT UNTUK INTERAKSI UI -->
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
        
        // Auto scroll to bottom pada awal load (untuk mockup)
        window.onload = function() {
            const chatMessages = document.querySelector('.chat-messages');
            chatMessages.scrollTop = chatMessages.scrollHeight;
        };
    </script>
</body>
</html>