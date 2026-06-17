<?php
session_start();
require 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// PROTEKSI HALAMAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pasien') {
    header("Location: login.php");
    exit;
}

$id_pasien = $_SESSION['id_user'];

// --- PROSES SUBMIT KUISONER (UPDATE ATAU INSERT) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_kuisoner'])) {
    $jenis = mysqli_real_escape_string($koneksi, $_POST['jenis_kuisoner']);
    
    // Menghitung total skor dari 10 pertanyaan
    $skor = 0;
    for ($i = 1; $i <= 10; $i++) {
        $skor += (int)$_POST["q$i"];
    }
    
    // Rentang Kategori Baru (Total Max: 30)
    $kategori = "Normal";
    if ($skor >= 10 && $skor <= 14) {
        $kategori = "Ringan";
    } elseif ($skor >= 15 && $skor <= 21) {
        $kategori = "Sedang";
    } elseif ($skor > 21) {
        $kategori = "Berat";
    }

    // Mengecek apakah sudah pernah mengisi jenis kuesioner ini
    $cek_riwayat = mysqli_query($koneksi, "SELECT id_kuisoner FROM kuisoner WHERE id_pasien = '$id_pasien' AND jenis_kuisoner = '$jenis'");
    
    if (mysqli_num_rows($cek_riwayat) > 0) {
        // REPLACE / UPDATE JIKA SUDAH ADA (tanggal_isi akan otomatis terupdate)
        $query_save = "UPDATE kuisoner SET skor = '$skor', kategori_hasil = '$kategori', tanggal_isi = CURRENT_TIMESTAMP WHERE id_pasien = '$id_pasien' AND jenis_kuisoner = '$jenis'";
    } else {
        // INSERT JIKA BELUM PERNAH (tanggal_isi otomatis menggunakan waktu saat insert dari skema DB)
        $query_save = "INSERT INTO kuisoner (id_pasien, jenis_kuisoner, skor, kategori_hasil) VALUES ('$id_pasien', '$jenis', '$skor', '$kategori')";
    }
    
    if (mysqli_query($koneksi, $query_save)) {
        echo "<script>alert('Kuesioner berhasil diselesaikan! Hasil tes Anda untuk $jenis adalah: $kategori'); window.location.href='kuisoner.php';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal menyimpan data kuesioner.');</script>";
    }
}

// --- FETCH RIWAYAT KUISONER ---
$q_riwayat = mysqli_query($koneksi, "SELECT * FROM kuisoner WHERE id_pasien = '$id_pasien' ORDER BY jenis_kuisoner ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kuesioner Psikologis Mandiri - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #f8fafc; color: #334155; }
        
        .container { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
        
        /* HEADER & NAVIGATION */
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .topbar h1 { color: #1e293b; font-size: 1.8rem; }
        .text-muted { color: #64748b; margin-top: 5px; font-size: 0.95rem; }
        
        .btn-back { display: inline-flex; align-items: center; gap: 8px; background: white; color: #0f766e; font-weight: 600; text-decoration: none; padding: 10px 20px; border-radius: 8px; border: 1px solid #cbd5e1; transition: 0.2s; box-shadow: 0 2px 5px rgba(0,0,0,0.02);}
        .btn-back:hover { background: #f0fdfa; border-color: #0d9488; transform: translateX(-2px); }

        /* CARDS */
        .card { background: white; padding: 30px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); margin-bottom: 30px; border: 1px solid #f1f5f9; }
        .card-header { margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f1f5f9;}
        .card-header h2 { font-size: 1.3rem; color: #1e293b; }

        /* SELECTION BUTTONS */
        .selection-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 10px; }
        .select-btn { background: #f8fafc; border: 2px solid #e2e8f0; padding: 20px; border-radius: 12px; cursor: pointer; text-align: left; transition: 0.2s; position: relative;}
        .select-btn:hover { border-color: #5eead4; background: #f0fdfa; transform: translateY(-3px);}
        .select-btn.active { border-color: #0d9488; background: #ccfbf1; box-shadow: 0 5px 15px rgba(13, 148, 136, 0.15);}
        .select-btn h3 { font-size: 1.1rem; color: #0f766e; margin-bottom: 5px; }
        .select-btn p { font-size: 0.85rem; color: #64748b; line-height: 1.4;}

        /* FORM QUESTION */
        .question-box { display: none; background: #ffffff; animation: fadeIn 0.4s ease; padding-top: 10px;}
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px);} to { opacity: 1; transform: translateY(0);} }
        .q-item { margin-bottom: 25px; padding: 20px; border-radius: 12px; background: #f8fafc; border: 1px solid #e2e8f0; }
        .q-label { font-size: 1.05rem; font-weight: 600; color: #1e293b; margin-bottom: 15px; display: block; line-height: 1.5;}
        .options-group { display: flex; flex-direction: column; gap: 8px; }
        .radio-label { display: flex; align-items: center; gap: 12px; font-size: 0.95rem; color: #475569; cursor: pointer; padding: 10px 15px; border-radius: 8px; border: 1px solid transparent; transition: 0.2s; background: white; }
        .radio-label:hover { background: #e0f2fe; border-color: #bae6fd; }
        .radio-label input { transform: scale(1.2); }

        .btn-submit { background: #0ea5e9; color: white; border: none; padding: 15px 25px; border-radius: 8px; font-size: 1.1rem; font-weight: bold; cursor: pointer; width: 100%; margin-top: 15px; transition: 0.2s; box-shadow: 0 4px 10px rgba(14, 165, 233, 0.2);}
        .btn-submit:hover { background: #0284c7; }

        /* HISTORY TABLE */
        .table-riwayat { width: 100%; border-collapse: collapse; }
        .table-riwayat th, .table-riwayat td { padding: 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        .table-riwayat th { background: #f1f5f9; color: #475569; font-weight: 600; font-size: 0.95rem; }
        .table-riwayat td { color: #1e293b; font-size: 0.95rem; font-weight: 500;}
        
        .badge { padding: 6px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 700; text-transform: uppercase;}
        .badge.normal { background: #dcfce7; color: #166534; }
        .badge.ringan { background: #fef3c7; color: #b45309; }
        .badge.sedang { background: #ffedd5; color: #c2410c; }
        .badge.berat { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <div class="container">
        <header class="topbar">
            <div>
                <h1>Evaluasi Psikologis Mandiri</h1>
                <p class="text-muted">Jawablah pertanyaan berikut sesuai dengan apa yang paling menggambarkan perasaan Anda akhir-akhir ini.</p>
            </div>
            <a href="dashboardpasien.php" class="btn-back">⬅ Kembali ke Dashboard</a>
        </header>

        <div class="card">
            <div class="card-header">
                <h2 style="margin: 0;">Pilih Topik Evaluasi</h2>
            </div>
            
            <div class="selection-grid">
                <div class="select-btn" onclick="tampilkanKuesioner('Kecemasan', this)">
                    <h3>Kecemasan (Anxiety)</h3>
                    <p>Mengukur tingkat kepanikan, ketakutan, dan respons fisik terhadap kekhawatiran.</p>
                </div>
                <div class="select-btn" onclick="tampilkanKuesioner('Stres', this)">
                    <h3>Stres (Stress)</h3>
                    <p>Mengukur tingkat ketegangan, iritabilitas, dan kesulitan untuk bersantai.</p>
                </div>
                <div class="select-btn" onclick="tampilkanKuesioner('Depresi', this)">
                    <h3>Depresi (Depression)</h3>
                    <p>Mengukur tingkat keputusasaan, hilangnya minat, dan pesimisme.</p>
                </div>
            </div>

            <div id="kuesioner-container" class="question-box">
                <h3 id="judul_form" style="margin-top: 15px; margin-bottom: 25px; color:#0f766e; border-left: 4px solid #0d9488; padding-left: 10px; font-size: 1.4rem;">Formulir</h3>
                
                <form action="" method="POST">
                    <input type="hidden" name="jenis_kuisoner" id="input_jenis">
                    
                    <div id="daftar_pertanyaan">
                        </div>

                    <button type="submit" name="submit_kuisoner" class="btn-submit">Selesaikan & Hitung Hasil Saya</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 style="margin: 0;">Hasil Evaluasi Terakhir Anda</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="table-riwayat">
                    <thead>
                        <tr>
                            <th>Evaluasi</th>
                            <th>Terakhir Diisi</th>
                            <th>Total Skor</th>
                            <th>Tingkat Keparahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($q_riwayat) > 0) {
                            while($row = mysqli_fetch_assoc($q_riwayat)) {
                                $kategori = strtolower($row['kategori_hasil']);
                                $badge_class = 'normal';
                                if ($kategori == 'ringan') $badge_class = 'ringan';
                                if ($kategori == 'sedang') $badge_class = 'sedang';
                                if ($kategori == 'berat') $badge_class = 'berat';
                                
                                // Format tanggal agar lebih mudah dibaca (Misal: 25 Mei 2026, 14:30 WIB)
                                $tanggal_isi = date('d M Y, H:i', strtotime($row['tanggal_isi']));
                        ?>
                            <tr>
                                <td>Kuesioner <?php echo htmlspecialchars($row['jenis_kuisoner']); ?></td>
                                <td style="color: #64748b; font-size: 0.85rem;"><?php echo $tanggal_isi; ?> WIB</td>
                                <td><?php echo $row['skor']; ?> Poin</td>
                                <td><span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($row['kategori_hasil']); ?></span></td>
                            </tr>
                        <?php 
                            } 
                        } else {
                            echo "<tr><td colspan='4' style='text-align:center; color:#94a3b8; padding: 25px;'>Anda belum menyelesaikan evaluasi apa pun. Silakan pilih topik di atas.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Bank Soal Diperdalam (10 Pertanyaan Per Kategori)
        const bankPertanyaan = {
            'Kecemasan': [
                "Saya merasa detak jantung saya meningkat drastis meskipun tidak melakukan aktivitas fisik yang berat.",
                "Saya sering merasa khawatir berlebihan terhadap kejadian yang belum tentu terjadi di masa depan.",
                "Saya merasa sulit bernapas atau dada terasa sesak saat memikirkan tanggung jawab saya.",
                "Saya merasa gemetar atau menggigil secara tiba-tiba ketika dihadapkan pada situasi sosial yang baru.",
                "Saya merasa takut atau panik tanpa alasan yang jelas, seolah-olah sesuatu yang buruk akan segera terjadi.",
                "Saya sering berkeringat dingin saat merasa tertekan oleh situasi di sekitar saya.",
                "Saya kesulitan memusatkan perhatian karena pikiran saya terus dipenuhi oleh rasa khawatir.",
                "Saya merasa ingin menghindari situasi atau tempat tertentu karena takut memicu serangan panik.",
                "Saya merasa tegang di bagian otot, terutama di leher atau bahu, setiap kali merasa cemas.",
                "Saya sering merasa seperti kehilangan kendali atas diri saya sendiri saat ketakutan melanda."
            ],
            'Stres': [
                "Saya merasa sangat kesulitan untuk meredakan ketegangan setelah melewati hari yang sibuk.",
                "Saya cenderung bereaksi secara berlebihan terhadap masalah kecil yang tidak berjalan sesuai rencana.",
                "Saya merasa kehabisan energi saraf, sehingga sulit memotivasi diri untuk memulai sesuatu.",
                "Saya mendapati diri saya sangat mudah merasa kesal atau terganggu oleh tindakan orang lain.",
                "Saya merasa sangat sulit untuk bersantai dan membiarkan pikiran saya beristirahat sejenak.",
                "Saya sering merasa terburu-buru dalam melakukan aktivitas sehari-hari tanpa alasan yang urgensi.",
                "Saya merasa tidak sabar ketika pekerjaan saya tertunda atau ada halangan yang mengganggu rutinitas saya.",
                "Saya mudah tersinggung atau meledak marah jika ada orang yang menginterupsi saat saya sedang fokus.",
                "Saya merasa gelisah secara fisik hingga sulit duduk diam di satu tempat dalam waktu yang lama.",
                "Saya sering merasa bahwa saya memikul terlalu banyak beban sehingga sulit menolerir gangguan sekecil apa pun."
            ],
            'Depresi': [
                "Saya tidak mampu menemukan hal yang membuat saya merasa antusias atau bersemangat saat bangun tidur.",
                "Saya merasa tidak ada pencapaian berarti yang bisa saya harapkan atau tuju di masa depan.",
                "Saya kehilangan ketertarikan pada hobi atau aktivitas yang dulunya sangat saya nikmati.",
                "Saya kerap kali merasa bahwa hidup saya hampa dan tidak memiliki makna atau arah yang jelas.",
                "Saya sering merasa bahwa saya adalah orang yang gagal dan selalu mengecewakan diri sendiri maupun orang lain.",
                "Saya merasa sangat sulit untuk menemukan emosi positif meskipun sedang berada di lingkungan yang menyenangkan.",
                "Saya sering merasa sangat lelah, lesu, dan tidak memiliki dorongan atau motivasi untuk beraktivitas.",
                "Saya merasa bahwa keberadaan saya tidak membawa dampak atau manfaat yang berarti bagi orang-orang terdekat.",
                "Saya sering kali lebih memilih untuk mengurung diri dan menghindari segala bentuk interaksi sosial.",
                "Saya merasa sulit melihat sisi terang dari suatu kejadian dan selalu terpaku pada hal-hal yang menyedihkan."
            ]
        };

        // Opsi jawaban disembunyikan nilai skornya di UI agar pasien menjawab lebih jujur
        const opsiJawaban = [
            { nilai: 0, teks: "Tidak pernah saya rasakan" },
            { nilai: 1, teks: "Kadang-kadang saya rasakan" },
            { nilai: 2, teks: "Sering saya rasakan" },
            { nilai: 3, teks: "Sangat sering / Hampir setiap saat" }
        ];

        function tampilkanKuesioner(jenis, elemenBtn) {
            // Ubah gaya tombol aktif
            let buttons = document.querySelectorAll('.select-btn');
            buttons.forEach(btn => btn.classList.remove('active'));
            elemenBtn.classList.add('active');

            // Setup Form Data
            document.getElementById('input_jenis').value = jenis;
            document.getElementById('judul_form').innerText = "Kuesioner Indikasi " + jenis;
            
            let containerPertanyaan = document.getElementById('daftar_pertanyaan');
            containerPertanyaan.innerHTML = ''; 

            let pertanyaan = bankPertanyaan[jenis];
            
            // Loop pembuatan elemen pertanyaan
            for (let i = 0; i < pertanyaan.length; i++) {
                let htmlOpsi = '';
                
                opsiJawaban.forEach(opsi => {
                    htmlOpsi += `
                        <label class="radio-label">
                            <input type="radio" name="q${i+1}" value="${opsi.nilai}" required>
                            <span>${opsi.teks}</span>
                        </label>
                    `;
                });

                let itemHTML = `
                    <div class="q-item">
                        <span class="q-label">${i+1}. ${pertanyaan[i]}</span>
                        <div class="options-group">
                            ${htmlOpsi}
                        </div>
                    </div>
                `;
                containerPertanyaan.innerHTML += itemHTML;
            }

            // Tampilkan container form secara halus
            document.getElementById('kuesioner-container').style.display = 'block';
            
            // Auto scroll perlahan ke form
            setTimeout(() => {
                document.getElementById('kuesioner-container').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 100);
        }
    </script>
</body>
</html>