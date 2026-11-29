
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

$nama = $_SESSION["nama"] ?? "Karyawan";

// Menghitung booking yang siap diserahkan
$query_serah = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM bookings
    WHERE status = 'dikonfirmasi'
");

$total_serah = mysqli_fetch_assoc($query_serah)["total"] ?? 0;

// Menghitung sepeda yang sedang disewa
$query_sewa = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM booking_items bi
    INNER JOIN bookings b ON bi.id_booking = b.id_booking
    WHERE b.status = 'berlangsung'
");

$total_sewa = mysqli_fetch_assoc($query_sewa)["total"] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Karyawan - SaVi Ride</title>
</head>
<body>

<h1>Dashboard Karyawan SaVi Ride</h1>

<p>Selamat datang, 
    <strong><?php echo htmlspecialchars($nama); ?></strong>
</p>

<hr>

<h3>Ringkasan Aktivitas</h3>

<p>Booking siap diserahkan: <strong><?php echo $total_serah; ?></strong></p>

<p>Sepeda sedang disewa: <strong><?php echo $total_sewa; ?></strong></p>

<hr>

<h3>Menu Karyawan</h3>

<ul>
    <li><a href="serah_terima.php">Serah Terima Sepeda</a></li>
    <li><a href="pengembalian.php">Proses Pengembalian Sepeda</a></li>
    <li><a href="../actions/logout.php">Logout</a></li>
</ul>

</body>
</html>
