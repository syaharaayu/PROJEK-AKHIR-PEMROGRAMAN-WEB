
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$query = "SELECT id_kategori, nama_kategori FROM bike_categories ORDER BY nama_kategori ASC";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil kategori: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Sepeda - SaVi Ride</title>
</head>
<body>

    <h2>Tambah Data Sepeda</h2>

    <form action="../actions/tambah_sepeda.php" method="POST">
        <label>Kode Sepeda</label><br>
        <input type="text" name="kode_sepeda" required><br><br>

        <label>Nama Sepeda</label><br>
        <input type="text" name="nama_sepeda" required><br><br>

        <label>Merek</label><br>
        <input type="text" name="merek" required><br><br>

        <label>Kategori</label><br>
        <select name="id_kategori" required>
            <option value="">-- Pilih Kategori --</option>
            <?php while ($kategori = mysqli_fetch_assoc($result)): ?>
                <option value="<?= $kategori["id_kategori"]; ?>">
                    <?= htmlspecialchars($kategori["nama_kategori"]); ?>
                </option>
            <?php endwhile; ?>
        </select><br><br>

        <label>Kondisi</label><br>
        <select name="kondisi" required>
            <option value="baik">Baik</option>
            <option value="rusak">Rusak</option>
        </select><br><br>

        <label>Status</label><br>
        <select name="status" required>
            <option value="tersedia">Tersedia</option>
            <option value="perawatan">Perawatan</option>
        </select><br><br>

        <label>Deskripsi</label><br>
        <textarea name="deskripsi" rows="4"></textarea><br><br>

        <button type="submit">Simpan Sepeda</button>
        <a href="sepeda.php">Kembali</a>
    </form>

</body>
</html>

<?php
mysqli_free_result($result);
?>
