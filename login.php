<?php
session_start();

// Memanggil file koneksi database
require 'koneksi.php';

$error_message = ""; // Variabel penampung pesan error

// Cek apakah form login sudah disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Tangkap data dari form dan cegah SQL Injection
    $email = mysqli_real_escape_string($koneksi, trim($_POST['email']));
    $password_input = $_POST['password'];

    if (empty($email) || empty($password_input)) {
        $error_message = "Email dan Kata Sandi tidak boleh kosong!";
    } else {
        // Fetching data user berdasarkan email
        $query = mysqli_query($koneksi, "SELECT * FROM users WHERE email = '$email'");

        // Jika email ditemukan
        if (mysqli_num_rows($query) === 1) {
            $user = mysqli_fetch_assoc($query);

            // Verifikasi password (cocokkan inputan dengan hash di database)
            if (password_verify($password_input, $user['password'])) {

                $login_diizinkan = true; // Penanda apakah user boleh lanjut login

                // VALIDASI KHUSUS KONSULTAN (Cek status di tabel konsultan)
                if ($user['role'] === 'Konsultan') {
                    $id_user = $user['id_user'];
                    $query_konsultan = mysqli_query($koneksi, "SELECT status_validasi FROM konsultan WHERE id_konsultan = '$id_user'");

                    if (mysqli_num_rows($query_konsultan) > 0) {
                        $data_konsultan = mysqli_fetch_assoc($query_konsultan);

                        if ($data_konsultan['status_validasi'] === 'Pending') {
                            $login_diizinkan = false;
                            $error_message = "Akun Konsultan Anda masih dalam status <b>Pending</b>. Harap tunggu proses verifikasi oleh Admin.";
                        } elseif ($data_konsultan['status_validasi'] === 'Rejected') {
                            $login_diizinkan = false;
                            $error_message = "Maaf, pendaftaran akun Konsultan Anda <b>Ditolak</b> oleh Admin.";
                        }
                    } else {
                        // Jika role Konsultan tapi datanya tidak ada di tabel konsultan (anomali data)
                        $login_diizinkan = false;
                        $error_message = "Terjadi kesalahan: Data Konsultan tidak ditemukan!";
                    }
                }

                // Jika lolos semua validasi, buat session dan redirect
                if ($login_diizinkan) {
                    $_SESSION['id_user'] = $user['id_user'];
                    $_SESSION['nama'] = $user['nama'];
                    $_SESSION['role'] = $user['role'];

                    // Pengecekan Role dan Redirect ke halaman yang benar
                    if ($user['role'] === 'Admin') {
                        header("Location: dashboardadmin.php");
                    } elseif ($user['role'] === 'Konsultan') {
                        header("Location: dashboardkonsultan.php");
                    } elseif ($user['role'] === 'Pasien') {
                        header("Location: dashboardpasien.php");
                    }
                    exit;
                }
            } else {
                $error_message = "Kata sandi yang Anda masukkan salah!";
            }
        } else {
            $error_message = "Email tidak terdaftar di sistem kami!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Portal Kesejahteraan Mental</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f0fdfa 0%, #e0f2fe 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(13, 148, 136, 0.15);
            display: flex;
            max-width: 1000px;
            width: 100%;
            overflow: hidden;
            position: relative;
        }

        /* --- Info Section (Kiri) --- */
        .info-section {
            background: linear-gradient(135deg, #0f766e 0%, #0369a1 100%);
            color: white;
            padding: 50px 40px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .info-section::before {
            content: '';
            position: absolute;
            top: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            z-index: 0;
        }

        .info-content {
            position: relative;
            z-index: 1;
        }

        .info-section h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            font-weight: 700;
            line-height: 1.2;
        }

        .info-section p {
            font-size: 1rem;
            line-height: 1.6;
            opacity: 0.9;
        }

        .illustration {
            margin-top: 30px;
            font-size: 4rem;
            text-align: center;
        }

        /* --- DISCLAIMER BOX (PERINGATAN TUGAS) --- */
        .disclaimer-box {
            background: rgba(255, 255, 255, 0.1);
            border-left: 4px solid #fde047;
            padding: 15px 20px;
            margin-top: 30px;
            border-radius: 0 8px 8px 0;
            font-size: 0.85rem;
            line-height: 1.5;
            color: #f8fafc;
            backdrop-filter: blur(5px);
        }

        .disclaimer-box strong {
            color: #fde047;
            display: block;
            margin-bottom: 5px;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        /* --- CREDIT SECTION (DIPERBARUI MENJADI MENColok) --- */
        .credit-box {
            margin-top: 40px;
            background: rgba(15, 23, 42, 0.45);
            /* Latar gelap transparan */
            border: 1px solid rgba(125, 211, 252, 0.4);
            border-radius: 12px;
            padding: 18px 20px;
            text-align: center;
            backdrop-filter: blur(10px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            transition: transform 0.3s ease, border-color 0.3s ease;
        }

        .credit-box:hover {
            transform: translateY(-3px);
            border-color: #38bdf8;
        }

        .credit-text {
            font-size: 0.9rem;
            color: #e2e8f0;
            line-height: 1.6;
        }

        .credit-text span {
            color: #fde047;
            /* Warna kuning terang agar langsung terbaca */
            font-weight: 800;
            font-size: 1.15rem;
            display: inline-block;
            margin: 6px 0;
            text-shadow: 0 2px 15px rgba(253, 224, 71, 0.4);
            /* Efek cahaya / glow pada nama */
            letter-spacing: 0.5px;
        }

        /* --- Form Section (Kanan) --- */
        .form-section {
            padding: 40px;
            flex: 1;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-section h2 {
            color: #1e293b;
            font-size: 1.8rem;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .subtitle {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 25px;
        }

        /* --- TABS SEGMENTED CONTROL --- */
        .tabs-container {
            display: flex;
            background: #f1f5f9;
            border-radius: 12px;
            padding: 5px;
            margin-bottom: 30px;
        }

        .tab-btn {
            flex: 1;
            padding: 10px 0;
            text-align: center;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            border: none;
            background: transparent;
            transition: all 0.3s ease;
        }

        .tab-btn.active {
            background: #ffffff;
            color: #0d9488;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        /* TAB CONTENT ANIMATION */
        .tab-content {
            display: none;
            animation: fadeIn 0.4s ease;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* --- INPUT STYLES --- */
        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .input-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.95rem;
            outline: none;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .input-group input:focus {
            border-color: #0d9488;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.1);
        }

        .forgot-password {
            text-align: right;
            margin-bottom: 25px;
        }

        .forgot-password a {
            color: #0ea5e9;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: color 0.2s;
        }

        .forgot-password a:hover {
            color: #0284c7;
        }

        /* --- BUTTONS --- */
        .btn-primary,
        .btn-secondary,
        .btn-outline {
            display: block;
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-primary {
            background: #0d9488;
            color: white;
            box-shadow: 0 4px 15px rgba(13, 148, 136, 0.2);
        }

        .btn-primary:hover {
            background: #0f766e;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 148, 136, 0.3);
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #0f766e;
            margin-bottom: 10px;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #0d9488;
            color: #0d9488;
        }

        .btn-outline:hover {
            background: #f0fdfa;
        }

        /* DEMO BUTTONS */
        .btn-demo {
            display: block;
            width: 100%;
            padding: 14px;
            border-radius: 12px;
            text-align: left;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 12px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-demo:hover {
            transform: translateX(5px);
        }

        .btn-pasien {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            box-shadow: 0 4px 10px rgba(14, 165, 233, 0.3);
        }

        .btn-konsultan {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
        }

        .btn-admin {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            box-shadow: 0 4px 10px rgba(30, 41, 59, 0.3);
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 25px 0;
            color: #94a3b8;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }

        .divider span {
            padding: 0 15px;
        }

        .action-buttons p {
            text-align: center;
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        /* --- POPUP ERROR STYLING --- */
        .error-modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(4px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .error-modal-content {
            background: #ffffff;
            border-radius: 20px;
            width: 90%;
            max-width: 400px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15);
            animation: popIn 0.3s ease-out forwards;
        }

        @keyframes popIn {
            0% {
                opacity: 0;
                transform: scale(0.8);
            }

            100% {
                opacity: 1;
                transform: scale(1);
            }
        }

        .error-icon {
            font-size: 3.5rem;
            margin-bottom: 15px;
        }

        .error-modal-content h3 {
            color: #1e293b;
            font-size: 1.3rem;
            margin-bottom: 10px;
        }

        .error-modal-content p {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .error-btn {
            background: #ef4444;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background 0.2s;
            font-size: 1rem;
        }

        .error-btn:hover {
            background: #dc2626;
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }

            .info-section {
                padding: 40px 25px;
                border-radius: 24px 24px 0 0;
            }

            .form-section {
                padding: 30px 25px;
            }

            .illustration {
                display: none;
            }

            /* Hide illustration to save space on mobile */
            .credit-box {
                margin-top: 20px;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <div class="info-section">
            <div class="info-content">
                <h1>SAS MentalHealth</h1>
                <p>Selamat datang di ruang amanmu. Platform ini didedikasikan untuk mendukung perjalanan kesehatan mental dan wellness kamu. Temukan panduan, jadwal konseling, dan dukungan yang kamu butuhkan setiap harinya.</p>

                <div class="illustration">
                    🌱 💙
                </div>

                <div class="disclaimer-box">
                    <strong>⚠️ PEMBERITAHUAN PENTING</strong>
                    Aplikasi ini dikembangkan sebatas <b>prototipe/tugas akademik</b>. Mohon untuk <b>TIDAK</b> memasukkan data pribadi, email asli, atau kata sandi nyata Anda.
                </div>

                <div class="credit-box">
                    <div class="credit-text">
                        👨‍💻 Website ini didesain & dibuat sepenuhnya oleh <br>
                        <span>Rizky Iqbal Sudrajat</span> <br>
                        <b style="color: #f8fafc; font-size: 0.95rem; display: block; margin-bottom: 8px;">Computer Science</b>
                        <small style="color: #bae6fd; font-size: 0.85rem; font-weight: 500;">Bersama rekan AI saya (Gemini, ChatGPT, dan Claude)</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-section">

            <div class="tabs-container">
                <button class="tab-btn active" onclick="switchTab('login', this)">🔑 Login Akun</button>
                <button class="tab-btn" onclick="switchTab('demo', this)">👁️ Demo Reviewer</button>
            </div>

            <div id="tab-login" class="tab-content active">
                <h2>Masuk ke Akun</h2>
                <p class="subtitle">Silakan masukkan email dan kata sandi Anda.</p>

                <form action="" method="POST">
                    <div class="input-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="contoh@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>

                    <div class="input-group">
                        <label for="password">Kata Sandi</label>
                        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required>
                    </div>

                    <div class="forgot-password">
                        <a href="#">Lupa kata sandi?</a>
                    </div>

                    <button type="submit" class="btn-primary">Masuk ke Dashboard</button>
                </form>

                <div class="divider">
                    <span>atau daftar baru</span>
                </div>

                <div class="action-buttons">
                    <a href="register.php" class="btn-secondary">Daftar sebagai Pasien</a>
                    <a href="register_konsultan.php" class="btn-outline">Daftar sebagai Konsultan</a>
                </div>
            </div>

            <div id="tab-demo" class="tab-content">
                <h2>Mode Review UI</h2>
                <p class="subtitle" style="margin-bottom: 20px;">Akses instan untuk melihat mockup desain (UI/UX) tanpa perlu proses login.</p>

                <div>
                    <a href="design/dashboardpasien.php" class="btn-demo btn-pasien">
                        <span style="font-size:1.3rem;">🧑‍🤝‍🧑</span> Dashboard Pasien (Demo)
                    </a>

                    <a href="design/dashboardkonsultan.php" class="btn-demo btn-konsultan">
                        <span style="font-size:1.3rem;">👨‍⚕️</span> Dashboard Konsultan (Demo)
                    </a>

                    <a href="design/dashboardadmin.php" class="btn-demo btn-admin">
                        <span style="font-size:1.3rem;">🛡️</span> Dashboard Admin (Demo)
                    </a>
                </div>

                <div class="divider" style="margin-top: 30px;">
                    <span>Informasi</span>
                </div>

                <p style="font-size: 0.85rem; color: #64748b; text-align: center; line-height: 1.5; background: #f8fafc; padding: 15px; border-radius: 10px; border: 1px dashed #cbd5e1;">
                    Akses fitur demo untuk meninjau desain visual dan pengalaman pengguna (UI/UX) website. Anda dapat melihat keseluruhan tata letak dashboard secara bebas tanpa batasan login.
                </p>
            </div>

        </div>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="error-modal-overlay" id="errorModal" style="display: flex;">
            <div class="error-modal-content">
                <div class="error-icon">⚠️</div>
                <h3>Gagal Masuk</h3>
                <p><?php echo $error_message; ?></p>
                <button class="error-btn" onclick="tutupError()">Coba Lagi</button>
            </div>
        </div>

        <script>
            function tutupError() {
                document.getElementById('errorModal').style.display = 'none';
            }

            window.onclick = function(event) {
                let modal = document.getElementById("errorModal");
                if (event.target == modal) {
                    modal.style.display = "none";
                }
            }
        </script>
    <?php endif; ?>

    <script>
        function switchTab(tabName, btnElement) {
            // Remove active class from all buttons and contents
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

            // Add active class to clicked button and target content
            btnElement.classList.add('active');
            document.getElementById('tab-' + tabName).classList.add('active');
        }
    </script>
</body>

</html>