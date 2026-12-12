
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil data denda
$query = "
    SELECT
        f.id_denda,
        f.jenis_denda,
        f.jumlah_denda,
        f.keterangan,
        f.status_pembayaran,
        f.tanggal_pembayaran,
        r.waktu_pengembalian,
        bi.id_booking_item,
        b.kode_booking,
        u.nama,
        s.nama_sepeda
    FROM fines f
    INNER JOIN returns r ON f.id_return = r.id_return
    INNER JOIN booking_items bi ON r.id_booking_item = bi.id_booking_item
    INNER JOIN bookings b ON bi.id_booking = b.id_booking
    INNER JOIN users u ON b.id_user = u.id_user
    INNER JOIN bikes s ON bi.id_sepeda = s.id_sepeda
    ORDER BY f.created_at DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data denda: " . mysqli_error($conn));
}

// Ambil pengembalian sepeda rusak yang belum memiliki denda kerusakan
$query_rusak = "
    SELECT
        r.id_return,
        bi.id_booking_item,
        b.kode_booking,
        u.nama,
        s.nama_sepeda,
        r.kondisi_sepeda
    FROM returns r
    JOIN booking_items bi ON r.id_booking_item = bi.id_booking_item
    JOIN bookings b ON bi.id_booking = b.id_booking
    JOIN users u ON b.id_user = u.id_user
    JOIN bikes s ON bi.id_sepeda = s.id_sepeda
    WHERE r.kondisi_sepeda IN ('rusak', 'perlu_perawatan')
    AND NOT EXISTS (
        SELECT 1
        FROM fines f
        WHERE f.id_return = r.id_return
        AND f.jenis_denda = 'kerusakan'
    )
    ORDER BY r.waktu_pengembalian DESC
";

$result_rusak = mysqli_query($conn, $query_rusak);

if (!$result_rusak) {
    die("Gagal mengambil data kerusakan: " . mysqli_error($conn));
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Denda - SaVi Ride</title>
</head>
<body>

<h2>Data Denda SaVi Ride</h2>

<p>
    <a href="dashboard.php">Kembali ke Dashboard</a>
</p>

<h3>Pengembalian Sepeda yang Mengalami Kerusakan</h3>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Penyewa</th>
            <th>Sepeda</th>
            <th>Kondisi</th>
            <th>Tindakan</th>
        </tr>
    </thead>

    <tbody>
    <?php if (mysqli_num_rows($result_rusak) > 0): ?>
        <?php $no = 1; ?>

        <?php while ($rusak = mysqli_fetch_assoc($result_rusak)): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= htmlspecialchars($rusak["kode_booking"]); ?></td>
                <td><?= htmlspecialchars($rusak["nama"]); ?></td>
                <td><?= htmlspecialchars($rusak["nama_sepeda"]); ?></td>
                <td><?= htmlspecialchars($rusak["kondisi_sepeda"]); ?></td>
                <td>
                    <form action="../actions/tambah_denda_kerusakan.php" method="POST">
                        <input type="hidden" name="id_return"
                               value="<?= (int)$rusak["id_return"]; ?>">

                        <label>Nominal Denda (Rp)</label><br>
                        <input type="number" name="jumlah_denda"
                               min="1" step="0.01" required><br><br>

                        <label>Keterangan</label><br>
                        <textarea name="keterangan" required></textarea><br><br>

                        <button type="submit"
                            onclick="return confirm('Simpan denda kerusakan ini?')">
                            Simpan Denda
                        </button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr>
            <td colspan="6">Tidak ada pengembalian rusak yang belum dicatat dendanya.</td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>

<hr>

<h3>Riwayat Seluruh Denda</h3>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Penyewa</th>
            <th>Sepeda</th>
            <th>Jenis Denda</th>
            <th>Jumlah Denda</th>
            <th>Keterangan</th>
            <th>Status Pembayaran</th>
            <th>Tanggal Pengembalian</th>
            <th>Tanggal Pembayaran</th>
            <th>Tindakan</th>
        </tr>
    </thead>

    <tbody>
    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php $no = 1; ?>

        <?php while ($denda = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= htmlspecialchars($denda["kode_booking"]); ?></td>
                <td><?= htmlspecialchars($denda["nama"]); ?></td>
                <td><?= htmlspecialchars($denda["nama_sepeda"]); ?></td>
                <td><?= htmlspecialchars($denda["jenis_denda"]); ?></td>
                <td><?= rupiah($denda["jumlah_denda"]); ?></td>
                <td><?= htmlspecialchars($denda["keterangan"] ?? "-"); ?></td>
                <td><?= htmlspecialchars($denda["status_pembayaran"]); ?></td>
                <td><?= htmlspecialchars($denda["waktu_pengembalian"] ?? "-"); ?></td>
                <td><?= htmlspecialchars($denda["tanggal_pembayaran"] ?? "-"); ?></td>
                <td>
                    <?php if ($denda["status_pembayaran"] === "belum_dibayar"): ?>
                        <form action="../actions/verifikasi_denda.php"
                              method="POST"
                              onsubmit="return confirm('Verifikasi pembayaran denda ini?');">

                            <input type="hidden" name="id_denda"
                                   value="<?= (int)$denda["id_denda"]; ?>">

                            <button type="submit">Tandai Sudah Dibayar</button>
                        </form>
                    <?php elseif ($denda["status_pembayaran"] === "dipotong_deposit"): ?>
                     Dipotong dari Deposit
                <?php elseif ($denda["status_pembayaran"] === "sudah_dibayar"): ?>
                    Sudah Dibayar
                <?php else: ?>
                    Sudah Diproses
                <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr>
            <td colspan="11">Belum ada data denda.</td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>

</body>
</html>
