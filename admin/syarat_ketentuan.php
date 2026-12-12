
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$query = "
    SELECT
        id_terms,
        versi,
        isi_ketentuan,
        status,
        tanggal_dibuat
    FROM terms_versions
    ORDER BY tanggal_dibuat DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Syarat dan Ketentuan</title>
</head>
<body>

<h2>Kelola Syarat dan Ketentuan Rental</h2>

<p><a href="dashboard.php">Kembali ke Dashboard</a></p>

<p>
    <a href="tambah_syarat_ketentuan.php">Tambah Ketentuan Baru</a>
</p>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Versi</th>
            <th>Isi Ketentuan</th>
            <th>Status</th>
            <th>Tanggal Dibuat</th>
        </tr>
    </thead>

    <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $no = 1; ?>

            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($row["versi"]); ?></td>
                    <td>
                        <?= nl2br(htmlspecialchars($row["isi_ketentuan"])); ?>
                    </td>
                    <td><?= htmlspecialchars($row["status"]); ?></td>
                    <td><?= htmlspecialchars($row["tanggal_dibuat"]); ?></td>
                </tr>
            <?php endwhile; ?>

        <?php else: ?>
            <tr>
                <td colspan="5">Belum ada syarat dan ketentuan.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>

<?php mysqli_free_result($result); ?>
