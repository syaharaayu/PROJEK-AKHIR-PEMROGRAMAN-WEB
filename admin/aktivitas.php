
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$keyword = trim($_GET["keyword"] ?? "");

$query = "
    SELECT
        a.id_log,
        a.aktivitas,
        a.detail,
        a.waktu_aktivitas,
        u.nama
    FROM activity_logs a
    LEFT JOIN users u ON a.id_user = u.id_user
";

if ($keyword !== "") {
    $query .= " WHERE a.aktivitas LIKE ? OR a.detail LIKE ? OR u.nama LIKE ?";
}

$query .= " ORDER BY a.waktu_aktivitas DESC";

$stmt = mysqli_prepare($conn, $query);

if ($keyword !== "") {
    $cari = "%" . $keyword . "%";
    mysqli_stmt_bind_param($stmt, "sss", $cari, $cari, $cari);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Aktivitas</title>
</head>
<body>

<h2>Riwayat Aktivitas Sistem</h2>

<p><a href="dashboard.php">Kembali ke Dashboard</a></p>

<form method="GET">
    <input
        type="text"
        name="keyword"
        placeholder="Cari aktivitas atau nama pengguna"
        value="<?= htmlspecialchars($keyword); ?>"
    >

    <button type="submit">Cari</button>
    <a href="aktivitas.php">Reset</a>
</form>

<br>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Pengguna</th>
            <th>Aktivitas</th>
            <th>Detail</th>
            <th>Waktu Aktivitas</th>
        </tr>
    </thead>

    <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $no = 1; ?>

            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($row["nama"] ?? "Pengguna tidak ditemukan"); ?></td>
                    <td><?= htmlspecialchars($row["aktivitas"]); ?></td>
                    <td><?= htmlspecialchars($row["detail"] ?? "-"); ?></td>
                    <td><?= htmlspecialchars($row["waktu_aktivitas"]); ?></td>
                </tr>
            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="5">Belum ada riwayat aktivitas.</td>
            </tr>

        <?php endif; ?>
    </tbody>
</table>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
