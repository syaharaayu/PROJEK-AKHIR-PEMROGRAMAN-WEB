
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
    <title>Tambah Syarat dan Ketentuan</title>
</head>
<body>

<h2>Tambah Syarat dan Ketentuan</h2>

<p><a href="syarat_ketentuan.php">Kembali</a></p>

<form action="../actions/tambah_syarat_ketentuan.php" method="POST">

    <label>Versi Ketentuan</label><br>
    <input
        type="text"
        name="versi"
        placeholder="Contoh: 1.0"
        required
    >

    <br><br>

    <label>Isi Ketentuan</label><br>
    <textarea
        name="isi_ketentuan"
        rows="10"
        cols="60"
        placeholder="Masukkan syarat dan ketentuan rental..."
        required
    ></textarea>

    <br><br>

    <label>Status</label><br>
    <select name="status" required>
        <option value="aktif">Aktif</option>
        <option value="nonaktif">Nonaktif</option>
    </select>

    <br><br>

    <button type="submit">Simpan Ketentuan</button>

</form>

</body>
</html>
