
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id = (int) ($_GET["id"] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT e.*, u.nama, u.email, u.no_hp
     FROM employees e
     JOIN users u ON e.id_user = u.id_user
     WHERE e.id_employee = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$karyawan = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$karyawan) {
    die("Data karyawan tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Karyawan - SaVi Ride</title>
</head>
<body>

    <h2>Edit Data Karyawan</h2>

    <p>Nama: <?= htmlspecialchars($karyawan["nama"]); ?></p>
    <p>Email: <?= htmlspecialchars($karyawan["email"]); ?></p>
    <p>No. HP: <?= htmlspecialchars($karyawan["no_hp"]); ?></p>

    <form action="../actions/update_karyawan.php" method="POST">

        <input type="hidden" name="id_employee"
               value="<?= (int) $karyawan["id_employee"]; ?>">

        <label>Jabatan</label><br>
        <input type="text" name="jabatan" maxlength="100"
               value="<?= htmlspecialchars($karyawan["jabatan"] ?? ""); ?>"
               required>
        <br><br>

        <label>Alamat</label><br>
        <textarea name="alamat" required><?= htmlspecialchars($karyawan["alamat"] ?? ""); ?></textarea>
        <br><br>

        <label>Tanggal Mulai Kerja</label><br>
        <input type="date" name="tanggal_mulai_kerja"
               value="<?= htmlspecialchars($karyawan["tanggal_mulai_kerja"] ?? ""); ?>"
               required>
        <br><br>

        <label>Status Kerja</label><br>
        <select name="status_kerja" required>
            <option value="aktif" <?= $karyawan["status_kerja"] === "aktif" ? "selected" : ""; ?>>
                Aktif
            </option>
            <option value="nonaktif" <?= $karyawan["status_kerja"] === "nonaktif" ? "selected" : ""; ?>>
                Nonaktif
            </option>
        </select>
        <br><br>

        <button type="submit">Simpan Perubahan</button>
        <a href="karyawan.php">Kembali</a>

    </form>

</body>
</html>
