
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil input pencarian dan filter
$cari = trim($_GET["cari"] ?? "");
$status_kerja = $_GET["status_kerja"] ?? "";

// Validasi filter status
if (!in_array($status_kerja, ["", "aktif", "nonaktif"], true)) {
    $status_kerja = "";
}

// Query daftar karyawan
$query = "
    SELECT
        e.id_employee,
        e.id_user,
        u.nama,
        u.email,
        u.no_hp,
        e.jabatan,
        e.alamat,
        e.tanggal_mulai_kerja,
        e.status_kerja
    FROM employees e
    JOIN users u ON e.id_user = u.id_user
    WHERE
        (u.nama LIKE ? OR u.email LIKE ?)
";

if ($status_kerja !== "") {
    $query .= " AND e.status_kerja = ?";
}

$query .= " ORDER BY e.id_employee DESC";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

$keyword = "%" . $cari . "%";

if ($status_kerja !== "") {
    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $keyword,
        $keyword,
        $status_kerja
    );
} else {
    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $keyword,
        $keyword
    );
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    die("Gagal mengambil data karyawan: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Karyawan - SaVi Ride</title>
</head>
<body>

    <h2>Kelola Karyawan</h2>

    <!-- Notifikasi -->
    <?php if (isset($_GET["status"]) && $_GET["status"] === "tambah_berhasil"): ?>
        <p>Data karyawan berhasil ditambahkan.</p>
    <?php endif; ?>

    <?php if (isset($_GET["status"]) && $_GET["status"] === "edit_berhasil"): ?>
        <p>Data karyawan berhasil diperbarui.</p>
    <?php endif; ?>

    <!-- Tombol tambah -->
    <a href="tambah_karyawan.php">Tambah Karyawan</a>

    <br><br>

    <!-- Form pencarian -->
    <form method="GET" action="">
        <input
            type="text"
            name="cari"
            placeholder="Cari nama atau email karyawan..."
            value="<?= htmlspecialchars($cari); ?>"
        >

        <button type="submit">Cari</button>
        <a href="karyawan.php">Reset</a>
    </form>

    <br>

    <!-- Form filter status -->
    <form method="GET" action="">
        <input
            type="hidden"
            name="cari"
            value="<?= htmlspecialchars($cari); ?>"
        >

        <select name="status_kerja">
            <option value="">Semua Status</option>

            <option value="aktif"
                <?= $status_kerja === "aktif" ? "selected" : ""; ?>>
                Aktif
            </option>

            <option value="nonaktif"
                <?= $status_kerja === "nonaktif" ? "selected" : ""; ?>>
                Nonaktif
            </option>
        </select>

        <button type="submit">Filter</button>
    </form>

    <br>

    <!-- Tabel karyawan -->
    <table border="1" cellpadding="8" cellspacing="0">
        <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Email</th>
            <th>No. HP</th>
            <th>Jabatan</th>
            <th>Alamat</th>
            <th>Tanggal Mulai Kerja</th>
            <th>Status Kerja</th>
            <th>Aksi</th>
        </tr>

        <?php $no = 1; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php while ($karyawan = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++; ?></td>

                    <td>
                        <?= htmlspecialchars($karyawan["nama"]); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($karyawan["email"]); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($karyawan["no_hp"] ?? "-"); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($karyawan["jabatan"] ?? "-"); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($karyawan["alamat"] ?? "-"); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($karyawan["tanggal_mulai_kerja"] ?? "-"); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($karyawan["status_kerja"]); ?>
                    </td>

                    <td>
                        <a href="edit_karyawan.php?id=<?= (int) $karyawan["id_employee"]; ?>">
                            Edit
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="9">Data karyawan tidak ditemukan.</td>
            </tr>

        <?php endif; ?>

    </table>

    <br>

    <a href="dashboard.php">Kembali ke Dashboard</a>

</body>
</html>
