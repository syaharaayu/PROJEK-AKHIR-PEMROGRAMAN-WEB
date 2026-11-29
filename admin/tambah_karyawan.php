
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil akun yang belum terdaftar sebagai karyawan
$query = "
    SELECT u.id_user, u.nama, u.email
    FROM users u
    LEFT JOIN employees e ON u.id_user = e.id_user
    WHERE u.role = 'karyawan'
      AND e.id_employee IS NULL
      AND u.status = 'aktif'
    ORDER BY u.nama ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data akun: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Karyawan - SaVi Ride</title>
</head>
<body>

    <h2>Tambah Data Karyawan</h2>

    <form action="../actions/tambah_karyawan.php" method="POST">

        <label>Pilih Akun Karyawan</label><br>
        <select name="id_user" required>
            <option value="">-- Pilih Akun --</option>

            <?php while ($akun = mysqli_fetch_assoc($result)): ?>
                <option value="<?= (int) $akun["id_user"]; ?>">
                    <?= htmlspecialchars($akun["nama"]); ?>
                    - <?= htmlspecialchars($akun["email"]); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <br><br>

        <label>Jabatan</label><br>
        <input type="text" name="jabatan" maxlength="100" required>

        <br><br>

        <label>Alamat</label><br>
        <textarea name="alamat" required></textarea>

        <br><br>

        <label>Tanggal Mulai Kerja</label><br>
        <input type="date" name="tanggal_mulai_kerja" required>

        <br><br>

        <button type="submit">Simpan Karyawan</button>
        <a href="karyawan.php">Kembali</a>

    </form>

</body>
</html>
