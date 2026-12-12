
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil seluruh data sepeda beserta nama kategorinya
$query = "
    SELECT
        b.id_sepeda,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
        b.kondisi,
        b.status,
        b.foto,
        k.nama_kategori
    FROM bikes b
    LEFT JOIN bike_categories k
        ON b.id_kategori = k.id_kategori
    ORDER BY b.id_sepeda DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data sepeda: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Sepeda - Admin SaVi Ride</title>
</head>
<body>

    <h2>Kelola Data Sepeda</h2>

    <?php if (isset($_GET["status"])): ?>
    <?php if ($_GET["status"] === "tambah_berhasil"): ?>
        <p style="color: green;">Data sepeda berhasil ditambahkan.</p>

    <?php elseif ($_GET["status"] === "edit_berhasil"): ?>
        <p style="color: green;">Data sepeda berhasil diperbarui.</p>

    <?php elseif ($_GET["status"] === "hapus_berhasil"): ?>
        <p style="color: green;">Data sepeda berhasil dihapus.</p>
    <?php endif; ?>
<?php endif; ?>

    <p>
        <a href="dashboard.php">Kembali ke Dashboard</a> |
        <a href="tambah_sepeda.php">Tambah Sepeda</a>
    </p>

    <table border="1" cellpadding="10" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Sepeda</th>
                <th>Nama Sepeda</th>
                <th>Merek</th>
                <th>Kategori</th>
                <th>Kondisi</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php $no = 1; ?>
                <?php while ($sepeda = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($sepeda["kode_sepeda"]); ?></td>
                        <td><?= htmlspecialchars($sepeda["nama_sepeda"]); ?></td>
                        <td><?= htmlspecialchars($sepeda["merek"]); ?></td>
                        <td><?= htmlspecialchars($sepeda["nama_kategori"] ?? "-"); ?></td>
                        <td><?= htmlspecialchars($sepeda["kondisi"]); ?></td>
                        <td><?= htmlspecialchars($sepeda["status"]); ?></td>
                        <td>
                           <a href="edit_sepeda.php?id=<?= $sepeda["id_sepeda"]; ?>">Edit</a>

<form action="../actions/hapus_sepeda.php" method="POST"
      onsubmit="return confirm('Yakin ingin menghapus sepeda ini?');"
      style="display:inline;">
    <input type="hidden" name="id_sepeda"
           value="<?= $sepeda["id_sepeda"]; ?>">
    <button type="submit">Hapus</button>
</form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8">Belum ada data sepeda.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>

<?php
mysqli_free_result($result);
?>
