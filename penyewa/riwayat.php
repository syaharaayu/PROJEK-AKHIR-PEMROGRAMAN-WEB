
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$idUser = (int)$_SESSION['id_user'];

$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.nama_penyewa,
        b.no_hp_penyewa,
        b.tanggal_pesan,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        b.status,
        GROUP_CONCAT(
            CONCAT(bs.nama_sepeda, ' (', bi.durasi_jam, ' jam)')
            SEPARATOR ', '
        ) AS daftar_sepeda
    FROM bookings b
    LEFT JOIN booking_items bi ON b.id_booking = bi.id_booking
    LEFT JOIN bikes bs ON bi.id_sepeda = bs.id_sepeda
    WHERE b.id_user = ?
    GROUP BY b.id_booking
    ORDER BY b.tanggal_pesan DESC
";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal mengambil data riwayat pemesanan.");
}

mysqli_stmt_bind_param($stmt, "i", $idUser);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

function formatRupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function formatStatus($status) {
    return ucwords(str_replace('_', ' ', $status ?? 'menunggu_pembayaran'));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Riwayat Pemesanan - SaVi Ride</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Poppins,sans-serif;background:#f4f8ff;color:#26364d}
nav{background:white;padding:18px 7%;display:flex;justify-content:space-between;align-items:center;gap:15px;box-shadow:0 2px 12px rgba(0,0,0,.06)}
.logo{color:#3979cf;font-size:24px;font-weight:800}
nav a{text-decoration:none;color:#3979cf;font-weight:600}
.container{width:90%;max-width:1100px;margin:45px auto}
.heading{margin-bottom:25px}
.heading h1{color:#245da9;margin-bottom:8px}
.heading p{color:#718096;line-height:1.7}
.booking-card{background:white;padding:25px;border-radius:15px;margin-bottom:20px;box-shadow:0 5px 20px rgba(0,0,0,.05);border-left:5px solid #3979cf}
.card-top{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;margin-bottom:18px}
.kode{color:#245da9;font-weight:700;font-size:17px;overflow-wrap:anywhere}
.status{background:#fff0f6;color:#c44c83;padding:8px 13px;border-radius:20px;font-size:12px;font-weight:700}
.detail{display:grid;grid-template-columns:repeat(2,1fr);gap:17px;margin-bottom:20px}
.detail small{display:block;color:#8995a5;margin-bottom:5px}
.detail strong{color:#34445a;font-size:14px;overflow-wrap:anywhere}
.total{border-top:1px solid #edf0f5;padding-top:17px;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
.total strong{color:#245da9;font-size:18px}
.btn{display:inline-block;background:#3979cf;color:white;text-decoration:none;padding:11px 18px;border-radius:8px;font-size:13px;font-weight:700}
.btn:hover{background:#245da9}
.empty{background:white;text-align:center;padding:55px 20px;border-radius:15px}
.empty h3{color:#245da9;margin-bottom:10px}
.empty p{color:#718096;margin-bottom:20px}
footer{text-align:center;padding:25px;color:#8995a5;font-size:13px}
@media(max-width:600px){.detail{grid-template-columns:1fr}.total{align-items:flex-start;flex-direction:column}.booking-card{padding:20px}nav{padding:16px 5%}}
</style>
</head>

<body>

<nav>
    <div class="logo">SaVi Ride</div>
    <a href="../index.html">Kembali ke Beranda</a>
</nav>

<div class="container">

    <div class="heading">
        <h1>Riwayat Pemesanan</h1>
        <p>Lihat semua transaksi penyewaan sepeda kamu di SaVi Ride.</p>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php while ($booking = mysqli_fetch_assoc($result)): ?>

            <div class="booking-card">

                <div class="card-top">
                    <div class="kode">
                        <?= e($booking['kode_booking']) ?>
                    </div>

                    <span class="status">
                        <?= e(formatStatus($booking['status'])) ?>
                    </span>
                </div>

                <div class="detail">

                    <div>
                        <small>Nama Penyewa</small>
                        <strong><?= e($booking['nama_penyewa']) ?></strong>
                    </div>

                    <div>
                        <small>Nomor HP</small>
                        <strong><?= e($booking['no_hp_penyewa']) ?></strong>
                    </div>

                    <div>
                        <small>Sepeda</small>
                        <strong><?= e($booking['daftar_sepeda'] ?? '-') ?></strong>
                    </div>

                    <div>
                        <small>Tanggal Pemesanan</small>
                        <strong>
                            <?= date('d-m-Y H:i', strtotime($booking['tanggal_pesan'])) ?>
                        </strong>
                    </div>

                    <div>
                        <small>Waktu Mulai</small>
                        <strong>
                            <?= date('d-m-Y H:i', strtotime($booking['waktu_mulai'])) ?>
                        </strong>
                    </div>

                    <div>
                        <small>Waktu Selesai</small>
                        <strong>
                            <?= date('d-m-Y H:i', strtotime($booking['waktu_selesai'])) ?>
                        </strong>
                    </div>

                    <div>
                        <small>Deposit</small>
                        <strong><?= formatRupiah($booking['total_deposit']) ?></strong>
                    </div>

                </div>

                <div class="total">
                    <div>
                        <small>Total Harga Sewa</small>
                        <strong><?= formatRupiah($booking['total_harga']) ?></strong>
                    </div>

                    <a class="btn"
                       href="detail-riwayat.php?id_booking=<?= (int)$booking['id_booking'] ?>">
                        Lihat Detail Pemesanan
                    </a>
                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            <h3>Belum Ada Pemesanan</h3>
            <p>Kamu belum memiliki riwayat penyewaan sepeda.</p>
            <a href="../sepeda.html" class="btn">Mulai Sewa</a>
        </div>

    <?php endif; ?>

</div>

<footer>
    &copy; 2026 SaVi Ride - Padang Rental Bike
</footer>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
