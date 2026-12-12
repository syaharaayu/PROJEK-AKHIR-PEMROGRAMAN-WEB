
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id_deposit = (int)($_GET["id"] ?? 0);

if ($id_deposit <= 0) {
    die("ID deposit tidak valid.");
}

$query = "
    SELECT
        d.*,
        b.kode_booking,
        b.tanggal_pesan,
        u.nama,
        u.email,
        u.no_hp,
        s.nama_sepeda,
        s.kode_sepeda
    FROM deposits d
    JOIN booking_items bi ON d.id_booking_item = bi.id_booking_item
    JOIN bookings b ON bi.id_booking = b.id_booking
    JOIN users u ON b.id_user = u.id_user
    JOIN bikes s ON bi.id_sepeda = s.id_sepeda
    WHERE d.id_deposit = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_deposit);
mysqli_stmt_execute($stmt);

$deposit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$deposit) {
    die("Data deposit tidak ditemukan.");
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

$jumlah_deposit = (float)$deposit["jumlah_deposit"];
$jumlah_dikembalikan = (float)$deposit["jumlah_dikembalikan"];

$jumlah_dipotong = max(
    0,
    $jumlah_deposit - $jumlah_dikembalikan
);

$status_bisa_diproses = in_array(
    $deposit["status"],
    ["menunggu", "ditahan"],
    true
);
?>

<h2>Detail Riwayat Deposit</h2>

<?php if (isset($_GET["status"]) && $_GET["status"] === "berhasil"): ?>
    <p style="color:green;">
        Deposit berhasil diproses.
    </p>
<?php endif; ?>

<table border="1" cellpadding="8" cellspacing="0">
    <tr>
        <th>Kode Booking</th>
        <td><?= htmlspecialchars($deposit["kode_booking"]); ?></td>
    </tr>
    <tr>
        <th>Nama Penyewa</th>
        <td><?= htmlspecialchars($deposit["nama"]); ?></td>
    </tr>
    <tr>
        <th>Email</th>
        <td><?= htmlspecialchars($deposit["email"]); ?></td>
    </tr>
    <tr>
        <th>No. HP</th>
        <td><?= htmlspecialchars($deposit["no_hp"]); ?></td>
    </tr>
    <tr>
        <th>Sepeda</th>
        <td>
            <?= htmlspecialchars($deposit["nama_sepeda"]); ?>
            (<?= htmlspecialchars($deposit["kode_sepeda"]); ?>)
        </td>
    </tr>
    <tr>
        <th>Tanggal Pemesanan</th>
        <td><?= htmlspecialchars($deposit["tanggal_pesan"]); ?></td>
    </tr>
    <tr>
        <th>Deposit Awal</th>
        <td><?= rupiah($jumlah_deposit); ?></td>
    </tr>
    <tr>
        <th>Jumlah Dikembalikan</th>
        <td><?= rupiah($jumlah_dikembalikan); ?></td>
    </tr>
    <tr>
        <th>Jumlah Dipotong</th>
        <td><?= rupiah($jumlah_dipotong); ?></td>
    </tr>
    <tr>
        <th>Status Deposit</th>
        <td><?= htmlspecialchars(ucfirst($deposit["status"])); ?></td>
    </tr>
    <tr>
        <th>Tanggal Pembayaran</th>
        <td>
            <?= $deposit["tanggal_pembayaran"]
                ? htmlspecialchars($deposit["tanggal_pembayaran"])
                : "-"; ?>
        </td>
    </tr>
    <tr>
        <th>Tanggal Pengembalian</th>
        <td>
            <?= $deposit["tanggal_pengembalian"]
                ? htmlspecialchars($deposit["tanggal_pengembalian"])
                : "-"; ?>
        </td>
    </tr>
    <tr>
        <th>Keterangan</th>
        <td><?= nl2br(htmlspecialchars($deposit["keterangan"] ?? "-")); ?></td>
    </tr>
</table>

<?php if ($status_bisa_diproses): ?>

    <h3>Proses Pengembalian Deposit</h3>

    <form action="../actions/proses_deposit.php" method="POST">

        <input
            type="hidden"
            name="id_deposit"
            value="<?= $id_deposit; ?>"
        >

        <p>
            <label>Deposit Awal</label><br>
            <input
                type="text"
                value="<?= rupiah($jumlah_deposit); ?>"
                readonly
            >
        </p>

        <p>
            <label>Jumlah yang Dikembalikan (Rp)</label><br>
            <input
                type="number"
                name="jumlah_dikembalikan"
                min="0"
                max="<?= $jumlah_deposit; ?>"
                step="0.01"
                value="<?= $jumlah_deposit; ?>"
                required
            >
        </p>

        <p>
            <label>Alasan / Keterangan</label><br>
            <textarea
                name="keterangan"
                rows="4"
                placeholder="Tuliskan alasan jika ada pemotongan deposit..."
            ></textarea>
        </p>

        <button
            type="submit"
            onclick="return confirm('Yakin ingin memproses deposit ini?')"
        >
            Proses Deposit
        </button>

    </form>

<?php else: ?>

    <p>
        <strong>Deposit ini sudah diproses dan tidak dapat diproses ulang.</strong>
    </p>

<?php endif; ?>

<br>

<a href="riwayat_deposit.php">Kembali ke Riwayat Deposit</a>
