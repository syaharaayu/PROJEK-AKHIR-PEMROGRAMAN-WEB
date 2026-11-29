
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$query = "
    SELECT id_aksesori, nama_aksesori, harga_sewa,
           stok, stok_tersedia, status
    FROM accessories
    ORDER BY id_aksesori DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data aksesoris: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Aksesoris - SaVi Ride</title>
</head>
<body>

    <h2>Kelola Aksesoris</h2>

<?php if (isset($_GET["status"])): ?>

    <?php if ($_GET["status"] === "tambah_berhasil"): ?>
        <p>Aksesoris berhasil ditambahkan.</p>

    <?php elseif ($_GET["status"] === "edit_berhasil"): ?>
        <p>Aksesoris berhasil diperbarui.</p>

    <?php elseif ($_GET["status"] === "hapus_berhasil"): ?>
        <p>Aksesoris berhasil dihapus.</p>
    <?php endif; ?>

<?php endif; ?>

    <a href="tambah_aksesoris.php">Tambah Aksesoris</a>
    <br><br>

    <table border="1" cellpadding="8" cellspacing="0">
        <tr>
            <th>No</th>
            <th>Nama Aksesoris</th>
            <th>Harga Sewa</th>
            <th>Stok</th>
            <th>Stok Tersedia</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>

        <?php $no = 1; ?>

        <?php while ($aksesoris = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?= $no++; ?></td>

                <td><?= htmlspecialchars($aksesoris["nama_aksesori"]); ?></td>

                <td>Rp<?= number_format($aksesoris["harga_sewa"], 0, ",", "."); ?></td>

                <td><?= (int) $aksesoris["stok"]; ?></td>

                <td><?= (int) $aksesoris["stok_tersedia"]; ?></td>

                <td><?= htmlspecialchars($aksesoris["status"]); ?></td>

               
<td>
    <a href="edit_aksesoris.php?id=<?= (int) $aksesoris["id_aksesori"]; ?>">
        Edit
    </a>

    <form action="../actions/hapus_aksesoris.php" method="POST"
          style="display:inline;"
          onsubmit="return confirm('Yakin ingin menghapus aksesoris ini?');">

        <input type="hidden" name="id_aksesori"
               value="<?= (int) $aksesoris["id_aksesori"]; ?>">

        <button type="submit">Hapus</button>
    </form>
</td>

            </tr>
        <?php endwhile; ?>

    </table>

    <br>
    <a href="dashboard.php">Kembali ke Dashboard</a>

</body>
</html>
