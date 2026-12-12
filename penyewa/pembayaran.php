
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");

$id_booking = (int) ($_GET["id_booking"] ?? 0);
$id_user = (int) $_SESSION["id_user"];

if ($id_booking <= 0) {
    die("ID pemesanan tidak valid.");
}

// Ambil data booking milik penyewa
$query = "
    SELECT
        id_booking,
        kode_booking,
        total_harga,
        total_deposit,
        status
    FROM bookings
    WHERE id_booking = ? AND id_user = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$booking) {
    die("Pemesanan tidak ditemukan.");
}

// Periksa apakah sudah ada pembayaran yang berhasil
$query = "
    SELECT id_payment
    FROM payments
    WHERE id_booking = ? AND status = 'berhasil'
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_booking);
mysqli_stmt_execute($stmt);

$result_payment = mysqli_stmt_get_result($stmt);
$sudah_dibayar = mysqli_num_rows($result_payment) > 0;
mysqli_stmt_close($stmt);

$total_tagihan = (float) $booking["total_harga"]
               + (float) $booking["total_deposit"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - SaVi Ride</title>
</head>
<body>

    <h1>Pembayaran Penyewaan</h1>

    <p>
        <a href="riwayat_pemesanan.php">Kembali ke Riwayat Pemesanan</a>
    </p>

    <h3>Rincian Tagihan</h3>

    <table border="1" cellpadding="10" cellspacing="0">
        <tr>
            <td>Kode Booking</td>
            <td>
                <?= htmlspecialchars($booking["kode_booking"]); ?>
            </td>
        </tr>

        <tr>
            <td>Biaya Sewa</td>
            <td>
                Rp <?= number_format($booking["total_harga"], 0, ",", "."); ?>
            </td>
        </tr>

        <tr>
            <td>Deposit</td>
            <td>
                Rp <?= number_format($booking["total_deposit"], 0, ",", "."); ?>
            </td>
        </tr>

        <tr>
            <th>Total Tagihan</th>
            <th>
                Rp <?= number_format($total_tagihan, 0, ",", "."); ?>
            </th>
        </tr>
    </table>

    <h3>Status Booking</h3>
    <p><?= htmlspecialchars($booking["status"]); ?></p>

    <?php if ($sudah_dibayar): ?>

        <p>Pembayaran untuk pemesanan ini sudah berhasil.</p>

    <?php elseif ($booking["status"] !== "menunggu_pembayaran"): ?>

        <p>Pemesanan ini tidak sedang menunggu pembayaran.</p>

    <?php else: ?>

        <h3>Pilih Metode Pembayaran</h3>

        <form action="../actions/proses_pembayaran.php" method="POST">

            <input
                type="hidden"
                name="id_booking"
                value="<?= $booking["id_booking"]; ?>"
            >

            <label for="metode_pembayaran">
                Metode Pembayaran:
            </label>

            <select name="metode_pembayaran" id="metode_pembayaran" required>
                <option value="">-- Pilih Metode --</option>
                <option value="tunai">Tunai</option>
                <option value="transfer">Transfer</option>
                <option value="qris">QRIS</option>
            </select>

            <br><br>

            <label for="kode_referensi">
                Kode Referensi (jika ada):
            </label>

            <input
                type="text"
                name="kode_referensi"
                id="kode_referensi"
                maxlength="100"
            >

            <br><br>

            <button type="submit">Kirim Data Pembayaran</button>

        </form>

        <p>
            Catatan: Pembayaran akan berstatus menunggu sampai
            diverifikasi oleh petugas.
        </p>

    <?php endif; ?>

</body>
</html>
