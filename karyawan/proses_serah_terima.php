
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

$id_booking = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id_booking) {
    die("ID booking tidak valid.");
}

// Ambil data booking dan penyewa
$stmt = mysqli_prepare($conn, "
    SELECT b.*, u.nama AS nama_penyewa, u.email, u.no_hp
    FROM bookings b
    INNER JOIN users u ON b.id_user = u.id_user
    WHERE b.id_booking = ? AND b.status = 'dikonfirmasi'
");

mysqli_stmt_bind_param($stmt, "i", $id_booking);
mysqli_stmt_execute($stmt);
$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$booking) {
    die("Booking tidak ditemukan atau belum siap diserahkan.");
}

// Ambil daftar sepeda dalam booking
$stmt_item = mysqli_prepare($conn, "
    SELECT
        bi.id_booking_item,
        bi.durasi_jam,
        bi.harga_sewa,
        bi.subtotal,
        bi.deposit,
        bs.nama_sepeda,
        bs.kode_sepeda
    FROM booking_items bi
    INNER JOIN bikes bs ON bi.id_sepeda = bs.id_sepeda
    WHERE bi.id_booking = ?
");

mysqli_stmt_bind_param($stmt_item, "i", $id_booking);
mysqli_stmt_execute($stmt_item);
$items = mysqli_stmt_get_result($stmt_item);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Serah Terima - SaVi Ride</title>
</head>
<body>

<h2>Proses Serah Terima Sepeda</h2>

<a href="serah_terima.php">Kembali</a>

<hr>

<h3>Informasi Booking</h3>

<p>Kode Booking:
    <?php echo htmlspecialchars($booking["kode_booking"]); ?>
</p>

<p>Nama Penyewa:
    <?php echo htmlspecialchars($booking["nama_penyewa"]); ?>
</p>

<p>Email:
    <?php echo htmlspecialchars($booking["email"]); ?>
</p>

<p>No. HP:
    <?php echo htmlspecialchars($booking["no_hp"]); ?>
</p>

<hr>

<h3>Daftar Sepeda dan Form Serah Terima</h3>

<?php if (mysqli_num_rows($items) > 0): ?>

<?php while ($item = mysqli_fetch_assoc($items)): ?>

    <?php
    // Cek apakah sepeda sudah diserahkan
    $cek = mysqli_prepare($conn, "
        SELECT id_handover
        FROM rental_handovers
        WHERE id_booking_item = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($cek, "i", $item["id_booking_item"]);
    mysqli_stmt_execute($cek);
    $sudah_diserahkan = mysqli_stmt_get_result($cek)->num_rows > 0;
    ?>

    <h4>
        <?php echo htmlspecialchars($item["nama_sepeda"]); ?>
        (<?php echo htmlspecialchars($item["kode_sepeda"]); ?>)
    </h4>

    <p>Durasi sewa: <?php echo (int) $item["durasi_jam"]; ?> jam</p>

    <?php if ($sudah_diserahkan): ?>

        <p>Sepeda ini sudah diserahkan.</p>

    <?php else: ?>

        <form action="../actions/simpan_serah_terima.php"
              method="POST"
              enctype="multipart/form-data">

            <input type="hidden" name="id_booking"
                   value="<?php echo (int) $id_booking; ?>">

            <input type="hidden" name="id_booking_item"
                   value="<?php echo (int) $item["id_booking_item"]; ?>">

            <p>
                <label>
                    <input type="checkbox"
                           name="verifikasi_identitas"
                           value="1" required>
                    Saya sudah memeriksa KTP asli penyewa.
                </label>
            </p>

            <p>
                <label>Catatan kondisi awal sepeda:</label><br>
                <textarea name="catatan" rows="3"
                          placeholder="Contoh: Kondisi sepeda baik, rem dan lampu berfungsi."
                          required></textarea>
            </p>

            <p>
                <label>Tanda tangan penyewa:</label><br>
                <input type="file" name="ttd_penyewa"
                       accept="image/png,image/jpeg" required>
            </p>

            <p>
                <label>Tanda tangan karyawan:</label><br>
                <input type="file" name="ttd_karyawan"
                       accept="image/png,image/jpeg" required>
            </p>

            <button type="submit"
                    onclick="return confirm('Simpan serah terima sepeda ini?')">
                Simpan Serah Terima
            </button>

        </form>

    <?php endif; ?>

    <hr>

<?php endwhile; ?>

<?php endif; ?>

</body>
</html>
