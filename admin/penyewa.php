
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$keyword = trim($_GET["keyword"] ?? "");
$status = $_GET["status"] ?? "";

$query = "
    SELECT
        u.id_user,
        u.nama,
        u.email,
        u.no_hp,
        u.status
    FROM users u
    WHERE u.role = 'penyewa'
";

if ($keyword !== "") {
    $query .= " AND (u.nama LIKE ? OR u.email LIKE ?)";
}

if (in_array($status, ["aktif", "nonaktif"], true)) {
    $query .= " AND u.status = ?";
}

$query .= " ORDER BY u.id_user DESC";

$stmt = mysqli_prepare($conn, $query);

if ($keyword !== "" && in_array($status, ["aktif", "nonaktif"], true)) {
    $cari = "%" . $keyword . "%";
    mysqli_stmt_bind_param($stmt, "sss", $cari, $cari, $status);
} elseif ($keyword !== "") {
    $cari = "%" . $keyword . "%";
    mysqli_stmt_bind_param($stmt, "ss", $cari, $cari);
} elseif (in_array($status, ["aktif", "nonaktif"], true)) {
    mysqli_stmt_bind_param($stmt, "s", $status);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Penyewa</title>
</head>
<body>

<h2>Kelola Data Penyewa</h2>

<p><a href="dashboard.php">Kembali ke Dashboard</a></p>

<?php if (isset($_GET["status"]) && $_GET["status"] === "berhasil"): ?>
    <p>Status akun penyewa berhasil diperbarui.</p>
<?php endif; ?>

<form method="GET">
    <input
        type="text"
        name="keyword"
        placeholder="Cari nama atau email"
        value="<?= htmlspecialchars($keyword); ?>"
    >

    <select name="status">
        <option value="">Semua Status</option>
        <option value="aktif" <?= $status === "aktif" ? "selected" : ""; ?>>
            Aktif
        </option>
        <option value="nonaktif" <?= $status === "nonaktif" ? "selected" : ""; ?>>
            Nonaktif
        </option>
    </select>

    <button type="submit">Cari</button>
    <a href="penyewa.php">Reset</a>
</form>

<br>

<table border="1" cellpadding="10" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Email</th>
            <th>No. HP</th>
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

                    <td>
                        <?= htmlspecialchars($row["nama"]); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row["email"]); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row["no_hp"]); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row["status"]); ?>
                    </td>

                    <td>
                        <form
                            action="../actions/update_status_penyewa.php"
                            method="POST"
                        >
                            <input
                                type="hidden"
                                name="id_user"
                                value="<?= $row["id_user"]; ?>"
                            >

                            <?php if ($row["status"] === "aktif"): ?>

                                <input
                                    type="hidden"
                                    name="status"
                                    value="nonaktif"
                                >

                                <button
                                    type="submit"
                                    onclick="return confirm('Nonaktifkan akun penyewa ini?')"
                                >
                                    Nonaktifkan
                                </button>

                            <?php else: ?>

                                <input
                                    type="hidden"
                                    name="status"
                                    value="aktif"
                                >

                                <button
                                    type="submit"
                                    onclick="return confirm('Aktifkan kembali akun penyewa ini?')"
                                >
                                    Aktifkan
                                </button>

                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="6">Data penyewa tidak ditemukan.</td>
            </tr>

        <?php endif; ?>
    </tbody>
</table>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
