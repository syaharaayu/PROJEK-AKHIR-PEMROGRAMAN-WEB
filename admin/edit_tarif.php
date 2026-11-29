
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id_tarif = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id_tarif <= 0) {
    die("ID tarif tidak valid.");
}

$query = "
    SELECT
        cr.id_tarif,
        cr.id_kategori,
        bc.nama_kategori,
        cr.harga_per_jam,
        cr.jumlah_deposit,
        cr.status
    FROM category_rates cr
    JOIN bike_categories bc
        ON cr.id_kategori = bc.id_kategori
    WHERE cr.id_tarif = ?
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_tarif);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$tarif = mysqli_fetch_assoc($result);

if (!$tarif) {
    die("Data tarif tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Tarif Sewa</title>
</head>
<body>

<h2>Edit Tarif Sewa</h2>

<p>Kategori: <?= htmlspecialchars($tarif["nama_kategori"]); ?></p>

<form action="../actions/update_tarif.php" method="POST">

    <input type="hidden" name="id_tarif"
           value="<?= $tarif["id_tarif"]; ?>">

    <label>Harga Sewa per Jam</label><br>
    <input type="number" name="harga_per_jam"
           min="0" required
           value="<?= $tarif["harga_per_jam"]; ?>">
    <br><br>

    <label>Jumlah Deposit</label><br>
    <input type="number" name="jumlah_deposit"
           min="0" required
           value="<?= $tarif["jumlah_deposit"]; ?>">
    <br><br>

    <label>Status Tarif</label><br>
    <select name="status" required>
        <option value="aktif"
            <?= $tarif["status"] == "aktif" ? "selected" : ""; ?>>
            Aktif
        </option>
        <option value="nonaktif"
            <?= $tarif["status"] == "nonaktif" ? "selected" : ""; ?>>
            Nonaktif
        </option>
    </select>
    <br><br>

    <button type="submit">Simpan Perubahan</button>
    <a href="tarif.php">Batal</a>

</form>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
