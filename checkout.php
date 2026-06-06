<?php
session_start();
require 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// PROTEKSI HALAMAN
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Pasien') {
    header("Location: login.php"); exit;
}
$id_pasien = $_SESSION['id_user'];

// Cek apakah ada data checkout di session (dilempar dari pesansesi.php)
if (!isset($_SESSION['checkout_data'])) {
    echo "<script>alert('Akses ilegal atau sesi kedaluwarsa.'); window.location.href='pesansesi.php';</script>";
    exit;
}

$checkout_data = $_SESSION['checkout_data'];
$id_konsultan = $checkout_data['id_konsultan'];
$estimasi_biaya = $checkout_data['estimasi_biaya'];

// Potongan 10% ini adalah potongan platform dari pendapatan konsultan
$potongan_admin = $estimasi_biaya * 0.10;
$total_bayar = $estimasi_biaya; // Pasien bayar full (Rp 150.000 atau Rp 0 jika gratis)

// Fetch Informasi Konsultan untuk ditampilkan di layar
$q_konsultan = mysqli_query($koneksi, "SELECT nama FROM users WHERE id_user = '$id_konsultan'");
$nama_konsultan = mysqli_fetch_assoc($q_konsultan)['nama'];

// =========================================================================
// LOGIKA PEMBAYARAN & INSERT DATABASE
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['proses_bayar'])) {
    
    $metode_pembayaran = mysqli_real_escape_string($koneksi, $_POST['metode_pembayaran']);
    $keluhan_awal = $checkout_data['keluhan_awal'];
    $jenis_sesi = $checkout_data['jenis_sesi'];
    $tanggal_waktu = $checkout_data['tanggal_waktu'];
    
    // Mulai Transaksi Database
    mysqli_begin_transaction($koneksi);

    try {
        // 1. Insert ke tabel sesi_konsultasi
        $query_sesi = "INSERT INTO sesi_konsultasi (id_pasien, id_konsultan, tanggal_waktu, tipe_sesi, status_sesi, keluhan_awal, estimasi_biaya) 
                       VALUES ('$id_pasien', '$id_konsultan', '$tanggal_waktu', '$jenis_sesi', 'Pending', '$keluhan_awal', '$total_bayar')";
        mysqli_query($koneksi, $query_sesi);
        
        // 2. Ambil ID Sesi yang baru saja dibuat
        $id_sesi_baru = mysqli_insert_id($koneksi);

        // 3. Insert ke tabel transaksi (SEKARANG MENYERTAKAN id_pasien dan id_konsultan)
        $waktu_sekarang = date('Y-m-d H:i:s');
        $query_transaksi = "INSERT INTO transaksi (id_sesi, id_pasien, id_konsultan, nominal, metode_pembayaran, status_pembayaran, tanggal_bayar) 
                            VALUES ('$id_sesi_baru', '$id_pasien', '$id_konsultan', '$total_bayar', '$metode_pembayaran', 'Success', '$waktu_sekarang')";
        mysqli_query($koneksi, $query_transaksi);

        // Komit ke database
        mysqli_commit($koneksi);
        
        // Hapus session checkout
        unset($_SESSION['checkout_data']);

        echo "<script>
                alert('Pembayaran Berhasil diproses! Sesi Anda telah dijadwalkan dan sedang menunggu konfirmasi Konsultan.');
                window.location.href = 'jadwalkonsultasi.php';
              </script>";
        exit;

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        echo "<script>alert('Terjadi kesalahan pada sistem pembayaran. Silakan coba lagi.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pembayaran - BAC MentalHealth</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #f1f5f9; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px;}
        
        .checkout-container { background: white; width: 100%; max-width: 600px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; }
        
        .checkout-header { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: white; padding: 25px 30px; text-align: center; }
        .checkout-header h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .checkout-header p { font-size: 0.9rem; color: #cbd5e1; }

        .checkout-body { padding: 30px; }
        
        .order-summary { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; margin-bottom: 25px; }
        .summary-item { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; font-size: 0.95rem; color: #475569; }
        .summary-item.bold { font-weight: 600; color: #1e293b; }
        .summary-divider { height: 1px; background: #e2e8f0; margin: 15px 0; }
        .summary-total { display: flex; justify-content: space-between; font-size: 1.2rem; font-weight: 700; color: #0f766e; margin-top: 15px; }

        .payment-methods { display: flex; flex-direction: column; gap: 12px; margin-bottom: 30px; }
        .payment-label { display: flex; align-items: center; gap: 15px; padding: 15px; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer; transition: 0.2s; }
        .payment-label:hover { border-color: #0d9488; background: #f0fdfa; }
        .payment-label input { margin-right: 5px; transform: scale(1.2); }
        .payment-icon { font-size: 1.5rem; }

        .btn-pay { background: #10b981; color: white; border: none; padding: 15px; border-radius: 8px; font-size: 1.1rem; font-weight: bold; cursor: pointer; width: 100%; transition: 0.2s; }
        .btn-pay:hover { background: #059669; }
        .btn-cancel { text-align: center; display: block; margin-top: 15px; color: #ef4444; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        .btn-cancel:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="checkout-container">
        <div class="checkout-header">
            <h2>Penyelesaian Pemesanan</h2>
            <p>Tinjau detail sesi Anda sebelum melakukan pembayaran.</p>
        </div>

        <div class="checkout-body">
            <form action="" method="POST">
                
                <h3 style="font-size: 1.1rem; color: #1e293b; margin-bottom: 15px;">Ringkasan Pesanan</h3>
                <div class="order-summary">
                    <div class="summary-item bold">
                        <span>Konsultan</span>
                        <span><?php echo htmlspecialchars($nama_konsultan); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Tipe Sesi</span>
                        <span><?php echo htmlspecialchars($checkout_data['jenis_sesi']); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Jadwal</span>
                        <span><?php echo date('d M Y, H:i', strtotime($checkout_data['tanggal_waktu'])); ?> WIB</span>
                    </div>
                    
                    <div class="summary-divider"></div>
                    
                    <div class="summary-item">
                        <span>Biaya Konsultasi</span>
                        <span>Rp <?php echo number_format($estimasi_biaya, 0, ',', '.'); ?></span>
                    </div>

                    <div class="summary-item">
                        <span>
                            Potongan Admin (10%)<br>
                            <small style="color: #94a3b8; font-size: 0.75rem;">*Dipotong dari penerimaan konsultan</small>
                        </span>
                        <span style="color: #ef4444;">- Rp <?php echo number_format($potongan_admin, 0, ',', '.'); ?></span>
                    </div>
                    
                    <div class="summary-divider"></div>
                    
                    <div class="summary-total">
                        <span>Total Tagihan Anda</span>
                        <span>Rp <?php echo number_format($total_bayar, 0, ',', '.'); ?></span>
                    </div>
                </div>

                <h3 style="font-size: 1.1rem; color: #1e293b; margin-bottom: 15px;">Pilih Metode Pembayaran</h3>
                <div class="payment-methods">
                    <label class="payment-label">
                        <input type="radio" name="metode_pembayaran" value="QRIS" required checked>
                        <span class="payment-icon">📱</span>
                        <div style="display:flex; flex-direction:column;">
                            <span style="font-weight:600; color:#1e293b; font-size:0.95rem;">QRIS (Gopay, OVO, Dana)</span>
                            <span style="font-size:0.8rem; color:#64748b;">Scan barcode instan</span>
                        </div>
                    </label>

                    <label class="payment-label">
                        <input type="radio" name="metode_pembayaran" value="Transfer Bank">
                        <span class="payment-icon">🏦</span>
                        <div style="display:flex; flex-direction:column;">
                            <span style="font-weight:600; color:#1e293b; font-size:0.95rem;">Transfer Virtual Account</span>
                            <span style="font-size:0.8rem; color:#64748b;">BCA, Mandiri, BNI, BRI</span>
                        </div>
                    </label>

                    <label class="payment-label">
                        <input type="radio" name="metode_pembayaran" value="Kartu Kredit">
                        <span class="payment-icon">💳</span>
                        <div style="display:flex; flex-direction:column;">
                            <span style="font-weight:600; color:#1e293b; font-size:0.95rem;">Kartu Kredit / Debit</span>
                            <span style="font-size:0.8rem; color:#64748b;">Visa, Mastercard, JCB</span>
                        </div>
                    </label>
                </div>

                <?php if ($total_bayar == 0): ?>
                    <button type="submit" name="proses_bayar" class="btn-pay" style="background: #0ea5e9;">Konfirmasi Pemesanan Gratis</button>
                <?php else: ?>
                    <button type="submit" name="proses_bayar" class="btn-pay">Bayar Sekarang</button>
                <?php endif; ?>
                
                <a href="pesansesi.php" class="btn-cancel">Batalkan Pemesanan</a>
            </form>
        </div>
    </div>

</body>
</html>