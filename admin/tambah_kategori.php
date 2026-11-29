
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
    <title>Tambah Kategori - SaVi Ride</title>
</head>
<body>

    <h2>Tambah Kategori Sepeda</h2>

    <form action="../actions/tambah_kategori.php" method="POST">

        <label>Nama Kategori</label><br>
        <input type="text" name="nama_kategori" required>
        <br><br>

        <label>Deskripsi</label><br>
        <textarea name="deskripsi" rows="4"></textarea>
        <br><br>

        <button type="submit">Simpan Kategori</button>
        <a href="kategori_sepeda.php">Kembali</a>

    </form>

</body>
</html>
