
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

$query = "
    SELECT
        bi.id_booking_item,
        bi.durasi_jam,
        bi.waktu_mulai_aktual,
        bi.waktu_selesai_aktual,
        bs.nama_sepeda,
        bs.kode_sepeda,
        b.kode_booking,
        u.nama AS nama_penyewa,
        u.no_hp
    FROM booking_items bi
    INNER JOIN bookings b ON bi.id_booking = b.id_booking
    INNER JOIN users u ON b.id_user = u.id_user
    INNER JOIN bikes bs ON bi.id_sepeda = bs.id_sepeda
    INNER JOIN rental_handovers rh
        ON bi.id_booking_item = rh.id_booking_item
    LEFT JOIN returns r
        ON bi.id_booking_item = r.id_booking_item
    WHERE r.id_return IS NULL
    ORDER BY bi.waktu_selesai_aktual ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data pengembalian: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Sepeda - SaVi Ride</title>
</head>
<body>

<h2>Daftar Pengembalian Sepeda</h2>

<a href="dashboard.php">Kembali ke Dashboard</a>

<hr>

<?php if (isset($_GET["status"]) && $_GET["status"] === "berhasil"): ?>
    <p style="color:green;">
        Pengembalian sepeda berhasil diproses.
    </p>
<?php endif; ?>

<?php if (mysqli_num_rows($result) > 0): ?>

<table border="1" cellpadding="10" cellspacing="0">

    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Penyewa</th>
            <th>No. HP</th>
            <th>Sepeda</th>
            <th>Waktu Penyerahan</th>
            <th>Batas Pengembalian</th>
            <th>Status Waktu</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>

    <?php $no = 1; ?>

    <?php while ($row = mysqli_fetch_assoc($result)): ?>

        <?php
        $batas = strtotime($row["waktu_selesai_aktual"]);
        $sekarang = time();

        $terlambat = $sekarang > $batas;
        ?>

        <tr>

            <td><?php echo $no++; ?></td>

            <td>
                <?php echo htmlspecialchars($row["kode_booking"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["nama_penyewa"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["no_hp"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["nama_sepeda"]); ?>
                (<?php echo htmlspecialchars($row["kode_sepeda"]); ?>)
            </td>

            <td>
                <?php echo htmlspecialchars($row["waktu_mulai_aktual"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($row["waktu_selesai_aktual"]); ?>
            </td>

            <td>
                <?php if ($terlambat): ?>
                    <strong style="color:red;">Terlambat</strong>
                <?php else: ?>
                    <strong style="color:green;">Belum Terlambat</strong>
                <?php endif; ?>
            </td>

            <td>
                <a href="proses_pengembalian.php?id=<?php echo (int) $row["id_booking_item"]; ?>">
                    Proses Pengembalian
                </a>
            </td>

        </tr>

    <?php endwhile; ?>

    </tbody>

</table>

<?php else: ?>

<p>Tidak ada sepeda yang menunggu pengembalian.</p>

<?php endif; ?>

</body>
</html>
