<?php
session_start();
// Penyesuaian lokasi koneksi karena file ini berada di dalam folder /design/
require '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// =========================================================================
// PROTEKSI HALAMAN DAN PROSES BACKEND PEMBAYARAN DIHAPUS 
// UNTUK KEBUTUHAN PREVIEW DESAIN (MOCKUP)
// =========================================================================

// --- DATA DUMMY CHECKOUT ---
$nama_konsultan = "Dr. Budi Santoso, M.Psi";
$jenis_sesi = "Online";
$tanggal_waktu = date('Y-m-d', strtotime('+1 days')) . " 10:00:00"; // Dummy besok jam 10 pagi

// Ubah $estimasi_biaya menjadi 0 jika ingin mengetes tampilan tombol Gratis (Benefit Binus)
$estimasi_biaya = 150000; 

// Perhitungan statis
$potongan_admin = $estimasi_biaya * 0.10;
$total_bayar = $estimasi_biaya; 
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pembayaran - BAC MentalHealth (Demo)</title>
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
        
        <div style="background-color: #fef3c7; color: #b45309; padding: 10px; text-align: center; font-size: 0.85rem; font-weight: 600; border-bottom: 1px solid #fde68a;">
            ⚠️ Mode Demo: Data pesanan statis. Tidak ada transaksi nyata yang dilakukan.
        </div>

        <div class="checkout-header">
            <h2>Penyelesaian Pemesanan</h2>
            <p>Tinjau detail sesi Anda sebelum melakukan pembayaran.</p>
        </div>

        <div class="checkout-body">
            <form action="" method="POST" onsubmit="event.preventDefault(); alert('Demo: Simulasi Pembayaran Berhasil Diproses! Mengarahkan Anda ke halaman jadwal...'); window.location.href='jadwalkonsultasi.php';">
                
                <h3 style="font-size: 1.1rem; color: #1e293b; margin-bottom: 15px;">Ringkasan Pesanan</h3>
                <div class="order-summary">
                    <div class="summary-item bold">
                        <span>Konsultan</span>
                        <span><?php echo htmlspecialchars($nama_konsultan); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Tipe Sesi</span>
                        <span><?php echo htmlspecialchars($jenis_sesi); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Jadwal</span>
                        <span><?php echo date('d M Y, H:i', strtotime($tanggal_waktu)); ?> WIB</span>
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