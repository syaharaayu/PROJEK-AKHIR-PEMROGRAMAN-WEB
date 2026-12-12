
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id_kategori = (int) ($_GET["id"] ?? 0);

if ($id_kategori <= 0) {
    die("ID kategori tidak valid.");
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_kategori, nama_kategori, deskripsi
     FROM bike_categories
     WHERE id_kategori = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_kategori);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$kategori = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$kategori) {
    die("Kategori tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kategori - SaVi Ride</title>
</head>
<body>

    <h2>Edit Kategori Sepeda</h2>

    <form action="../actions/update_kategori.php" method="POST">

        <input type="hidden" name="id_kategori"
               value="<?= $kategori["id_kategori"]; ?>">

        <label>Nama Kategori</label><br>
        <input
            type="text"
            name="nama_kategori"
            value="<?= htmlspecialchars($kategori["nama_kategori"]); ?>"
            required
        >
        <br><br>

        <label>Deskripsi</label><br>
        <textarea name="deskripsi" rows="4"><?= htmlspecialchars($kategori["deskripsi"] ?? ""); ?></textarea>
        <br><br>

        <button type="submit">Simpan Perubahan</button>
        <a href="kategori_sepeda.php">Kembali</a>

    </form>

</body>
</html>
