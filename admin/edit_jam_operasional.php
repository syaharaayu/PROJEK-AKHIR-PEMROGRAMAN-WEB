
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id = (int) ($_GET["id"] ?? 0);

if ($id <= 0) {
    header("Location: jam_operasional.php");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM operating_hours WHERE id_jam = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$jam = mysqli_fetch_assoc($result);

if (!$jam) {
    die("Data jam operasional tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jam Operasional - SaVi Ride</title>
</head>
<body>

    <h2>Edit Jam Operasional</h2>

    <form action="../actions/update_jam_operasional.php" method="POST">

        <input
            type="hidden"
            name="id_jam"
            value="<?= (int) $jam["id_jam"]; ?>"
        >

        <p>
            <label>Hari</label><br>
            <input
                type="text"
                value="<?= htmlspecialchars(ucfirst($jam["hari"])); ?>"
                readonly
            >
        </p>

        <p>
            <label>Jam Buka</label><br>
            <input
                type="time"
                name="jam_buka"
                value="<?= htmlspecialchars($jam["jam_buka"]); ?>"
                required
            >
        </p>

        <p>
            <label>Jam Tutup</label><br>
            <input
                type="time"
                name="jam_tutup"
                value="<?= htmlspecialchars($jam["jam_tutup"]); ?>"
                required
            >
        </p>

        <p>
            <label>Status Operasional</label><br>
            <select name="status_buka" required>
                <option value="1" <?= $jam["status_buka"] == 1 ? "selected" : ""; ?>>
                    Buka
                </option>

                <option value="0" <?= $jam["status_buka"] == 0 ? "selected" : ""; ?>>
                    Tutup
                </option>
            </select>
        </p>

        <button type="submit">Simpan Perubahan</button>

    </form>

    <br>
    <a href="jam_operasional.php">Kembali</a>

</body>
</html>
