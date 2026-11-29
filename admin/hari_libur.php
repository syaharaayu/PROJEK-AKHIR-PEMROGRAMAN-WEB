
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$query = "
    SELECT id_libur, tanggal, alasan
    FROM closed_dates
    ORDER BY tanggal ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data hari libur: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Hari Libur - SaVi Ride</title>
</head>
<body>

    <h2>Kelola Hari Libur</h2>

    <?php if (($_GET["status"] ?? "") === "tambah_berhasil"): ?>
        <p>Hari libur berhasil ditambahkan.</p>
    <?php endif; ?>

    <?php if (($_GET["status"] ?? "") === "hapus_berhasil"): ?>
        <p>Hari libur berhasil dihapus.</p>
    <?php endif; ?>

    <a href="tambah_hari_libur.php">Tambah Hari Libur</a>

    <br><br>

    <table border="1" cellpadding="8" cellspacing="0">
        <tr>
            <th>No</th>
            <th>Tanggal Libur</th>
            <th>Alasan</th>
            <th>Aksi</th>
        </tr>

        <?php $no = 1; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php while ($libur = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($libur["tanggal"]); ?></td>
                    <td><?= htmlspecialchars($libur["alasan"] ?? "-"); ?></td>
                    <td>
                        <form action="../actions/hapus_hari_libur.php"
                              method="POST"
                              onsubmit="return confirm('Yakin ingin menghapus hari libur ini?');">

                            <input type="hidden"
                                   name="id_libur"
                                   value="<?= (int) $libur["id_libur"]; ?>">

                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="4">Belum ada data hari libur.</td>
            </tr>

        <?php endif; ?>
    </table>

    <br>

    <a href="dashboard.php">Kembali ke Dashboard</a>

</body>
</html>
