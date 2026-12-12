
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id_sepeda = (int) ($_GET["id"] ?? 0);

if ($id_sepeda <= 0) {
    die("ID sepeda tidak valid.");
}

$query = "
    SELECT id_sepeda, id_kategori, kode_sepeda, nama_sepeda,
           merek, kondisi, status, deskripsi
    FROM bikes
    WHERE id_sepeda = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_sepeda);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$sepeda = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$sepeda) {
    die("Data sepeda tidak ditemukan.");
}

$queryKategori = "
    SELECT id_kategori, nama_kategori
    FROM bike_categories
    ORDER BY nama_kategori ASC
";

$resultKategori = mysqli_query($conn, $queryKategori);

if (!$resultKategori) {
    die("Gagal mengambil data kategori.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Sepeda - SaVi Ride</title>
</head>
<body>

    <h2>Edit Data Sepeda</h2>

    <form action="../actions/update_sepeda.php" method="POST">

        <input type="hidden" name="id_sepeda"
               value="<?= $sepeda["id_sepeda"]; ?>">

        <label>Kode Sepeda</label><br>
        <input type="text" name="kode_sepeda"
               value="<?= htmlspecialchars($sepeda["kode_sepeda"]); ?>" required>
        <br><br>

        <label>Nama Sepeda</label><br>
        <input type="text" name="nama_sepeda"
               value="<?= htmlspecialchars($sepeda["nama_sepeda"]); ?>" required>
        <br><br>

        <label>Merek</label><br>
        <input type="text" name="merek"
               value="<?= htmlspecialchars($sepeda["merek"]); ?>" required>
        <br><br>

        <label>Kategori</label><br>
        <select name="id_kategori" required>
            <?php while ($kategori = mysqli_fetch_assoc($resultKategori)): ?>
                <option
                    value="<?= $kategori["id_kategori"]; ?>"
                    <?= $kategori["id_kategori"] == $sepeda["id_kategori"] ? "selected" : ""; ?>>
                    <?= htmlspecialchars($kategori["nama_kategori"]); ?>
                </option>
            <?php endwhile; ?>
        </select>
        <br><br>

        <label>Kondisi</label><br>
        <select name="kondisi" required>
            <option value="baik" <?= $sepeda["kondisi"] === "baik" ? "selected" : ""; ?>>Baik</option>
            <option value="rusak" <?= $sepeda["kondisi"] === "rusak" ? "selected" : ""; ?>>Rusak</option>
        </select>
        <br><br>

        <label>Status</label><br>
        <select name="status" required>
            <option value="tersedia" <?= $sepeda["status"] === "tersedia" ? "selected" : ""; ?>>Tersedia</option>
            <option value="perawatan" <?= $sepeda["status"] === "perawatan" ? "selected" : ""; ?>>Perawatan</option>
        </select>
        <br><br>

        <label>Deskripsi</label><br>
        <textarea name="deskripsi" rows="4"><?= htmlspecialchars($sepeda["deskripsi"] ?? ""); ?></textarea>
        <br><br>

        <button type="submit">Simpan Perubahan</button>
        <a href="sepeda.php">Kembali</a>

    </form>

</body>
</html>

<?php
mysqli_free_result($resultKategori);
?>
