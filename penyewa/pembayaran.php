
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$pemesanan = $_SESSION['pemesanan'] ?? null;

if (!$pemesanan) {
    header("Location: ../sepeda.html");
    exit;
}

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$totalSewa = (float)($pemesanan['total_harga'] ?? 0);
$totalDeposit = (float)($pemesanan['total_deposit'] ?? 0);
$totalBayar = $totalSewa + $totalDeposit;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pembayaran - SaVi Ride</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Poppins,sans-serif;background:#f4f8ff;color:#34445a;padding:25px 15px}
nav{max-width:720px;margin:0 auto 25px;color:#3979cf;font-size:24px;font-weight:800}
.container{max-width:720px;margin:auto}
.card{background:white;padding:30px;border-radius:18px;box-shadow:0 8px 30px rgba(40,90,150,.08)}
h1{color:#245da9;margin-bottom:8px}
.subtitle{color:#718096;line-height:1.7;margin-bottom:22px}
.kode{background:#eaf3ff;color:#245da9;padding:15px;border-radius:10px;font-weight:700;overflow-wrap:anywhere;margin-bottom:20px}
.info{display:flex;justify-content:space-between;gap:15px;padding:13px 0;border-bottom:1px solid #edf0f5}
.info span{color:#718096}
.info strong{text-align:right}
.total{margin-top:20px;padding:20px;background:#fff0f6;border-radius:12px}
.total span{color:#c44c83;font-weight:700}
.total h2{color:#245da9;margin-top:8px}
.notice{margin-top:20px;padding:16px;background:#eaf3ff;border-radius:10px;color:#245da9;line-height:1.7;font-size:13px}
.btn{display:block;text-align:center;text-decoration:none;padding:14px;border-radius:9px;margin-top:15px;font-weight:700}
.primary{background:#3979cf;color:white}
.secondary{background:#fff0f6;color:#c44c83}
footer{text-align:center;padding:25px;color:#8995a5;font-size:13px}
@media(max-width:520px){.card{padding:20px}.info{align-items:flex-start;flex-direction:column}.info strong{text-align:left}}
</style>
</head>

<body>
<nav>SaVi Ride</nav>

<div class="container">
<div class="card">

<h1>Pembayaran</h1>
<p class="subtitle">Periksa kembali rincian biaya pemesanan sepeda kamu.</p>

<div class="kode">
Kode Booking: <?= e($pemesanan['kode_booking'] ?? '-') ?>
</div>

<div class="info">
    <span>Nama Penyewa</span>
    <strong><?= e($pemesanan['nama'] ?? '-') ?></strong>
</div>

<div class="info">
    <span>Sepeda</span>
    <strong><?= e($pemesanan['nama_sepeda'] ?? '-') ?></strong>
</div>

<div class="info">
    <span>Tanggal Penyewaan</span>
    <strong><?= e($pemesanan['tanggal'] ?? '-') ?></strong>
</div>

<div class="info">
    <span>Jam Mulai</span>
    <strong><?= e($pemesanan['jam'] ?? '-') ?></strong>
</div>

<div class="info">
    <span>Durasi</span>
    <strong><?= e($pemesanan['durasi'] ?? '-') ?> jam</strong>
</div>

<div class="info">
    <span>Biaya Sewa</span>
    <strong><?= rupiah($totalSewa) ?></strong>
</div>

<div class="info">
    <span>Deposit</span>
    <strong><?= rupiah($totalDeposit) ?></strong>
</div>

<div class="total">
    <span>Total yang Perlu Dibayarkan</span>
    <h2><?= rupiah($totalBayar) ?></h2>
</div>

<div class="notice">
    <strong>Status: Menunggu Pembayaran</strong><br>
    Informasi metode pembayaran dan pengiriman bukti pembayaran
    akan ditampilkan setelah integrasi pembayaran dengan database selesai.
</div>

<a href="konfirmasi.php" class="btn primary">Kembali ke Konfirmasi</a>
<a href="riwayat.php" class="btn secondary">Lihat Riwayat Pemesanan</a>
<a href="../sepeda.html" class="btn secondary">Kembali ke Daftar Sepeda</a>

</div>
</div>

<footer>&copy; 2026 SaVi Ride - Padang Rental Bike</footer>
</body>
</html>
