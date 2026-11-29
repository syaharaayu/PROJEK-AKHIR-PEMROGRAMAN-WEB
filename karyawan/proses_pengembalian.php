
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

$id_booking_item = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id_booking_item) {
    die("ID booking item tidak valid.");
}

// Ambil informasi booking, sepeda, dan harga sewa
$stmt = mysqli_prepare($conn, "
    SELECT
        bi.id_booking_item,
        bi.waktu_mulai_aktual,
        bi.waktu_selesai_aktual,
        bi.durasi_jam,
        bi.harga_sewa,
        bs.nama_sepeda,
        bs.kode_sepeda,
        b.kode_booking,
        u.nama AS nama_penyewa
    FROM booking_items bi
    INNER JOIN bookings b
        ON bi.id_booking = b.id_booking
    INNER JOIN users u
        ON b.id_user = u.id_user
    INNER JOIN bikes bs
        ON bi.id_sepeda = bs.id_sepeda
    INNER JOIN rental_handovers rh
        ON bi.id_booking_item = rh.id_booking_item
    LEFT JOIN returns r
        ON bi.id_booking_item = r.id_booking_item
    WHERE bi.id_booking_item = ?
      AND r.id_return IS NULL
");

mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data) {
    die("Data sepeda tidak ditemukan atau sudah dikembalikan.");
}

// Hitung keterlambatan
$waktu_sekarang = new DateTime();
$batas_pengembalian = new DateTime($data["waktu_selesai_aktual"]);

$selisih = $batas_pengembalian->diff($waktu_sekarang);

if ($waktu_sekarang > $batas_pengembalian) {
    $keterlambatan = ((int) $selisih->days * 24)
                   + (int) $selisih->h;

    if ((int) $selisih->i > 0 || (int) $selisih->s > 0) {
        $keterlambatan++;
    }
} else {
    $keterlambatan = 0;
}

// Gunakan harga sewa yang tersimpan saat booking
$tarif_per_jam = (float) $data["harga_sewa"];

// Hitung perkiraan denda keterlambatan
$perkiraan_denda = $keterlambatan * $tarif_per_jam;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Proses Pengembalian - SaVi Ride</title>
</head>
<body>

<h2>Proses Pengembalian Sepeda</h2>

<a href="pengembalian.php">Kembali</a>

<hr>

<h3>Informasi Penyewaan</h3>

<p>
    Kode Booking:
    <?php echo htmlspecialchars($data["kode_booking"]); ?>
</p>

<p>
    Nama Penyewa:
    <?php echo htmlspecialchars($data["nama_penyewa"]); ?>
</p>

<p>
    Sepeda:
    <?php echo htmlspecialchars($data["nama_sepeda"]); ?>
    (<?php echo htmlspecialchars($data["kode_sepeda"]); ?>)
</p>

<p>
    Waktu Penyerahan:
    <?php echo htmlspecialchars($data["waktu_mulai_aktual"]); ?>
</p>

<p>
    Batas Pengembalian:
    <?php echo htmlspecialchars($data["waktu_selesai_aktual"]); ?>
</p>

<p>
    Durasi Sewa:
    <?php echo (int) $data["durasi_jam"]; ?> jam
</p>

<hr>

<h3>Informasi Keterlambatan</h3>

<p>
    Keterlambatan:
    <strong><?php echo $keterlambatan; ?> jam</strong>
</p>

<p>
    Tarif Sewa per Jam:
    <strong>
        Rp<?php echo number_format($tarif_per_jam, 0, ',', '.'); ?>
    </strong>
</p>

<p>
    Perkiraan Denda:
    <strong>
        Rp<?php echo number_format($perkiraan_denda, 0, ',', '.'); ?>
    </strong>
</p>

<hr>

<h3>Pemeriksaan Kondisi Sepeda</h3>

<form action="../actions/simpan_pengembalian.php" method="POST">

    <input
        type="hidden"
        name="id_booking_item"
        value="<?php echo (int) $id_booking_item; ?>"
    >

    <label>Kondisi Sepeda:</label>
    <br>

   <select name="kondisi_sepeda" required>
        <option value="">-- Pilih Kondisi --</option>
        <option value="baik">Baik</option>
        <option value="rusak">Rusak</option>
        <option value="perlu_perawatan">Perlu Perawatan</option>
    </select>  

    <br><br>

    <label>Catatan Pengembalian:</label>
    <br>

    <textarea
        name="catatan"
        rows="4"
        placeholder="Tuliskan kondisi sepeda setelah diperiksa."
        required
    ></textarea>

    <br><br>

    <p>
        Perkiraan keterlambatan:
        <?php echo $keterlambatan; ?> jam
    </p>

    <p>
        Perkiraan denda:
        Rp<?php echo number_format($perkiraan_denda, 0, ',', '.'); ?>
    </p>

    <button
        type="submit"
        onclick="return confirm('Simpan data pengembalian sepeda?')"
    >
        Simpan Pengembalian
    </button>

</form>

</body>
</html>
