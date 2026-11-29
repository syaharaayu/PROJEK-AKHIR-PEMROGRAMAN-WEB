
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Aksesoris - SaVi Ride</title>
</head>
<body>

    <h2>Tambah Aksesoris</h2>

    <form action="../actions/tambah_aksesoris.php" method="POST">

        <label>Nama Aksesoris</label><br>
        <input type="text" name="nama_aksesoris" maxlength="100" required>
        <br><br>

        <label>Deskripsi</label><br>
        <textarea name="deskripsi"></textarea>
        <br><br>

        <label>Harga Sewa</label><br>
        <input type="number" name="harga" min="0" step="0.01" required>
        <br><br>

        <label>Stok</label><br>
        <input type="number" name="stok" min="0" required>
        <br><br>

        <button type="submit">Simpan Aksesoris</button>
        <a href="aksesoris.php">Kembali</a>

    </form>

</body>
</html>
