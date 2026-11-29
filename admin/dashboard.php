
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Mengambil jumlah data untuk ringkasan dashboard
function hitungData($conn, $query) {
    $result = mysqli_query($conn, $query);

    if (!$result) {
        return 0;
    }

    $data = mysqli_fetch_assoc($result);
    return (int) ($data["total"] ?? 0);
}

$total_sepeda = hitungData($conn, "SELECT COUNT(*) AS total FROM bikes");
$total_penyewa = hitungData($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'penyewa'");
$total_booking = hitungData($conn, "SELECT COUNT(*) AS total FROM bookings");
$total_pembayaran = hitungData($conn, "SELECT COUNT(*) AS total FROM payments WHERE status = 'menunggu'");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SaVi Ride</title>
</head>
<body>

    <h1>Dashboard Admin SaVi Ride</h1>

    <p>
        Selamat datang,
        <strong><?= htmlspecialchars($_SESSION["nama"]); ?></strong>
    </p>

    <hr>

    <h2>Ringkasan Data</h2>

    <table border="1" cellpadding="12" cellspacing="0">
        <tr>
            <th>Total Sepeda</th>
            <th>Total Penyewa</th>
            <th>Total Booking</th>
            <th>Pembayaran Menunggu</th>
        </tr>

        <tr>
            <td><?= $total_sepeda; ?></td>
            <td><?= $total_penyewa; ?></td>
            <td><?= $total_booking; ?></td>
            <td><?= $total_pembayaran; ?></td>
        </tr>
    </table>

    <hr>

    <h2>Menu Admin</h2>

<ul>
    <li><a href="aksesoris.php">Kelola Aksesoris</a></li>
    <li><a href="sepeda.php">Kelola Sepeda</a></li>
    <li><a href="kategori_sepeda.php">Kelola Kategori Sepeda</a></li>
    <li><a href="tarif.php">Kelola Tarif Sewa</a></li>
    <li><a href="pembayaran.php">Kelola Pembayaran</a></li>
    <li><a href="karyawan.php">Kelola Karyawan</a></li>
    <li><a href="jam_operasional.php">Kelola Jam Operasional</a></li>
    <li><a href="hari_libur.php">Kelola Hari Libur</a></li>
    <li><a href="penyewa.php">Kelola Data Penyewa</a></li>
    <li><a href="laporan.php">Laporan Transaksi</a></li>
    <li><a href="aktivitas.php">Riwayat Aktivitas</a></li>
    <li><a href="denda.php">Kelola Denda</a>
    <li><a href="syarat_ketentuan.php">Kelola Syarat dan Ketentuan</a></li>
    <li><a href="riwayat_deposit.php">Riwayat Deposit</a></li>
    <li><a href="../index.html">Lihat Website</a></li>
    <li><a href="../actions/logout.php">Logout</a></li>
</ul>

</body>
</html>
