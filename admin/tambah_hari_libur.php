
<?php
require_once "../includes/auth.php";

wajibRole("admin");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Hari Libur - SaVi Ride</title>
</head>
<body>

    <h2>Tambah Hari Libur</h2>

    <form action="../actions/tambah_hari_libur.php" method="POST">

        <p>
            <label>Tanggal Libur</label><br>
            <input type="date" name="tanggal" required>
        </p>

        <p>
            <label>Alasan Libur</label><br>
            <textarea
                name="alasan"
                placeholder="Contoh: Libur hari raya atau pemeliharaan"
                required
            ></textarea>
        </p>

        <button type="submit">Simpan Hari Libur</button>

    </form>

    <br>
    <a href="hari_libur.php">Kembali</a>

</body>
</html>
