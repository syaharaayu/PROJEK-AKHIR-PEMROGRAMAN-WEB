
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

// Ambil booking yang sudah dikonfirmasi
$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        u.nama AS nama_penyewa,
        u.no_hp,
        GROUP_CONCAT(
            CONCAT(bs.nama_sepeda, ' (', bi.durasi_jam, ' jam)')
            SEPARATOR ', '
        ) AS daftar_sepeda
    FROM bookings b
    INNER JOIN users u
        ON b.id_user = u.id_user
    INNER JOIN booking_items bi
        ON b.id_booking = bi.id_booking
    INNER JOIN bikes bs
        ON bi.id_sepeda = bs.id_sepeda
    WHERE b.status = 'dikonfirmasi'
    GROUP BY
        b.id_booking,
        b.kode_booking,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        u.nama,
        u.no_hp
    ORDER BY b.waktu_mulai ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data booking: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serah Terima Sepeda - SaVi Ride</title>
</head>
<body>

<h2>Daftar Serah Terima Sepeda</h2>

<a href="dashboard.php">Kembali ke Dashboard</a>

<hr>

<?php if (mysqli_num_rows($result) > 0): ?>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Penyewa</th>
            <th>No. HP</th>
            <th>Sepeda</th>
            <th>Waktu Pengambilan</th>
            <th>Waktu Pengembalian</th>
            <th>Total Sewa</th>
            <th>Deposit</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>

    <?php $no = 1; ?>

    <?php while ($row = mysqli_fetch_assoc($result)): ?>

        <tr>
            <td><?php echo $no++; ?></td>

            <td>
                <?php echo htmlspecialchars($row['kode_booking']); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row['nama_penyewa']); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row['no_hp']); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row['daftar_sepeda']); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row['waktu_mulai']); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row['waktu_selesai']); ?>
            </td>

            <td>
                Rp<?php echo number_format($row['total_harga'], 0, ',', '.'); ?>
            </td>

            <td>
                Rp<?php echo number_format($row['total_deposit'], 0, ',', '.'); ?>
            </td>

            <td>
                <a href="proses_serah_terima.php?id=<?php echo (int) $row['id_booking']; ?>">
                    Proses Serah Terima
                </a>
            </td>
        </tr>

    <?php endwhile; ?>

    </tbody>
</table>

<?php else: ?>

    <p>Belum ada booking yang siap untuk serah terima.</p>

<?php endif; ?>

</body>
</html>
