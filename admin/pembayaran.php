
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil data pembayaran
$query = "
    SELECT
        p.id_payment,
        p.id_booking,
        p.metode_pembayaran,
        p.kode_referensi,
        p.jumlah_bayar,
        p.tanggal_bayar,
        p.status AS status_pembayaran,
        p.created_at,
        b.kode_booking,
        b.total_harga,
        b.total_deposit,
        b.batas_pembayaran,
        b.status AS status_booking,
        u.nama AS nama_penyewa
    FROM payments p
    JOIN bookings b ON p.id_booking = b.id_booking
    JOIN users u ON b.id_user = u.id_user
    ORDER BY p.created_at DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pembayaran - SaVi Ride</title>
</head>
<body>

<h1>Kelola Pembayaran</h1>

<p>
    <a href="dashboard.php">Kembali ke Dashboard Admin</a>
</p>

<?php if (isset($_GET["status"])): ?>
    <?php if ($_GET["status"] === "berhasil"): ?>
        <p>Pembayaran berhasil diproses.</p>
    <?php endif; ?>
<?php endif; ?>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Penyewa</th>
            <th>Metode Pembayaran</th>
            <th>Kode Referensi</th>
            <th>Total Tagihan</th>
            <th>Jumlah Dibayar</th>
            <th>Batas Pembayaran</th>
            <th>Tanggal Pengajuan</th>
            <th>Status Pembayaran</th>
            <th>Status Booking</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $no = 1; ?>

            <?php while ($payment = mysqli_fetch_assoc($result)): ?>

                <?php
                $total_tagihan =
                    (float) $payment["total_harga"] +
                    (float) $payment["total_deposit"];
                ?>

                <tr>
                    <td><?= $no++; ?></td>

                    <td><?= htmlspecialchars($payment["kode_booking"]); ?></td>

                    <td><?= htmlspecialchars($payment["nama_penyewa"]); ?></td>

                    <td><?= htmlspecialchars($payment["metode_pembayaran"]); ?></td>

                    <td><?= htmlspecialchars($payment["kode_referensi"] ?? "-"); ?></td>

                    <td>Rp <?= number_format($total_tagihan, 0, ",", "."); ?></td>

                    <td>Rp <?= number_format($payment["jumlah_bayar"], 0, ",", "."); ?></td>

                    <td>
                        <?= htmlspecialchars($payment["batas_pembayaran"] ?? "-"); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($payment["created_at"] ?? "-"); ?>
                    </td>

                    <td><?= htmlspecialchars($payment["status_pembayaran"]); ?></td>

                    <td><?= htmlspecialchars($payment["status_booking"]); ?></td>

                    <td>
                        <?php if (
                            $payment["status_pembayaran"] === "menunggu" &&
                            $payment["status_booking"] === "menunggu_pembayaran"
                        ): ?>

                                <form
                                     action="../actions/proses_pembayaran.php"
                                     method="POST"
                                >
                                <input
                                    type="hidden"
                                    name="id_payment"
                                    value="<?= (int) $payment["id_payment"]; ?>"
                                >

                                <button
                                    type="submit"
                                    name="aksi"
                                    value="setujui"
                                    onclick="return confirm('Setujui pembayaran ini?');"
                                >
                                    Setujui
                                </button>

                                <button
                                    type="submit"
                                    name="aksi"
                                    value="tolak"
                                    onclick="return confirm('Tolak pembayaran ini?');"
                                >
                                    Tolak
                                </button>
                            </form>

                        <?php else: ?>
                            Tidak ada aksi
                        <?php endif; ?>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>
            <tr>
                <td colspan="12">Belum ada data pembayaran.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>

<?php
mysqli_free_result($result);
?>
