
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$query = "
    SELECT
        cr.id_tarif,
        cr.id_kategori,
        bc.nama_kategori,
        cr.harga_per_jam,
        cr.jumlah_deposit,
        cr.status
    FROM category_rates cr
    JOIN bike_categories bc
        ON cr.id_kategori = bc.id_kategori
    ORDER BY cr.id_tarif ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data tarif: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Tarif Sewa</title>
</head>
<body>

<h2>Kelola Tarif Sewa</h2>

<p><a href="dashboard.php">Kembali ke Dashboard</a></p>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Kategori Sepeda</th>
            <th>Harga per Jam</th>
            <th>Deposit</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $no = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($row["nama_kategori"]); ?></td>
                    <td>Rp <?= number_format($row["harga_per_jam"], 0, ",", "."); ?></td>
                    <td>Rp <?= number_format($row["jumlah_deposit"], 0, ",", "."); ?></td>
                    <td><?= htmlspecialchars($row["status"]); ?></td>
                    <td>
                        <a href="edit_tarif.php?id=<?= $row["id_tarif"]; ?>">
                            Edit Tarif
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6">Belum ada data tarif.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

</body>
</html>

<?php
mysqli_free_result($result);
?>
