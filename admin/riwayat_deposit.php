
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil filter
$keyword = trim($_GET["keyword"] ?? "");
$status = $_GET["status"] ?? "";
$tanggal_awal = $_GET["tanggal_awal"] ?? "";
$tanggal_akhir = $_GET["tanggal_akhir"] ?? "";

$status_valid = ["menunggu", "ditahan", "dikembalikan", "dipotong"];

if (!in_array($status, $status_valid, true)) {
    $status = "";
}

// Query dasar
$where = " WHERE 1=1 ";
$types = "";
$params = [];

if ($keyword !== "") {
    $where .= "
        AND (
            b.kode_booking LIKE ?
            OR u.nama LIKE ?
            OR s.nama_sepeda LIKE ?
        )
    ";

    $cari = "%" . $keyword . "%";
    $types .= "sss";
    $params[] = $cari;
    $params[] = $cari;
    $params[] = $cari;
}

if ($status !== "") {
    $where .= " AND d.status = ? ";
    $types .= "s";
    $params[] = $status;
}

if ($tanggal_awal !== "") {
    $where .= " AND DATE(d.tanggal_pengembalian) >= ? ";
    $types .= "s";
    $params[] = $tanggal_awal;
}

if ($tanggal_akhir !== "") {
    $where .= " AND DATE(d.tanggal_pengembalian) <= ? ";
    $types .= "s";
    $params[] = $tanggal_akhir;
}

// Query rekap dan tabel menggunakan filter yang sama
$from = "
    FROM deposits d
    JOIN booking_items bi ON d.id_booking_item = bi.id_booking_item
    JOIN bookings b ON bi.id_booking = b.id_booking
    JOIN users u ON b.id_user = u.id_user
    JOIN bikes s ON bi.id_sepeda = s.id_sepeda
";

// Rekap deposit
$query_rekap = "
    SELECT
        COALESCE(SUM(d.jumlah_deposit), 0) AS total_deposit,
        COALESCE(SUM(d.jumlah_dikembalikan), 0) AS total_dikembalikan,
        COALESCE(SUM(
            CASE
                WHEN d.status = 'dipotong'
                THEN GREATEST(d.jumlah_deposit - d.jumlah_dikembalikan, 0)
                ELSE 0
            END
        ), 0) AS total_dipotong
    $from
    $where
";

$stmt_rekap = mysqli_prepare($conn, $query_rekap);

if (!$stmt_rekap) {
    die("Gagal menyiapkan rekap: " . mysqli_error($conn));
}

if ($params) {
    mysqli_stmt_bind_param($stmt_rekap, $types, ...$params);
}

mysqli_stmt_execute($stmt_rekap);
$rekap = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_rekap));

// Query daftar deposit
$query = "
    SELECT
        d.id_deposit,
        d.jumlah_deposit,
        d.jumlah_dikembalikan,
        d.status,
        d.tanggal_pembayaran,
        d.tanggal_pengembalian,
        d.keterangan,
        b.kode_booking,
        u.nama,
        s.nama_sepeda
    $from
    $where
    ORDER BY d.created_at DESC
";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan data deposit: " . mysqli_error($conn));
}

if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}
?>

<h2>Riwayat Deposit</h2>

<h3>Rekap Deposit</h3>

<table border="1" cellpadding="10" cellspacing="0">
    <tr>
        <th>Total Deposit Awal</th>
        <th>Total Dikembalikan</th>
        <th>Total Dipotong</th>
    </tr>
    <tr>
        <td><?= rupiah($rekap["total_deposit"]); ?></td>
        <td><?= rupiah($rekap["total_dikembalikan"]); ?></td>
        <td><?= rupiah($rekap["total_dipotong"]); ?></td>
    </tr>
</table>

<br>

<h3>Pencarian dan Filter</h3>

<form method="GET">
    <label>Cari Booking / Penyewa / Sepeda:</label><br>
    <input
        type="text"
        name="keyword"
        value="<?= htmlspecialchars($keyword); ?>"
        placeholder="Masukkan kata kunci"
    >

    <br><br>

    <label>Status Deposit:</label><br>
    <select name="status">
        <option value="">Semua Status</option>
        <?php foreach ($status_valid as $item): ?>
            <option value="<?= $item; ?>"
                <?= $status === $item ? "selected" : ""; ?>>
                <?= ucfirst($item); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <br><br>

    <label>Tanggal Awal Pengembalian:</label><br>
    <input
        type="date"
        name="tanggal_awal"
        value="<?= htmlspecialchars($tanggal_awal); ?>"
    >

    <br><br>

    <label>Tanggal Akhir Pengembalian:</label><br>
    <input
        type="date"
        name="tanggal_akhir"
        value="<?= htmlspecialchars($tanggal_akhir); ?>"
    >

    <br><br>

    <button type="submit">Cari dan Filter</button>
    <a href="riwayat_deposit.php">Reset</a>
</form>

<br>

<h3>Daftar Transaksi Deposit</h3>

<table border="1" cellpadding="8" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Penyewa</th>
            <th>Sepeda</th>
            <th>Deposit Awal</th>
            <th>Dikembalikan</th>
            <th>Dipotong</th>
            <th>Status</th>
            <th>Tanggal Pengembalian</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $no = 1; ?>

            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <?php
                $dipotong = 0;

                if ($row["status"] === "dipotong") {
                    $dipotong = max(
                        0,
                        (float)$row["jumlah_deposit"] -
                        (float)$row["jumlah_dikembalikan"]
                    );
                }
                ?>

                <tr>
                    <td><?= $no++; ?></td>

                    <td><?= htmlspecialchars($row["kode_booking"]); ?></td>

                    <td><?= htmlspecialchars($row["nama"]); ?></td>

                    <td><?= htmlspecialchars($row["nama_sepeda"]); ?></td>

                    <td><?= rupiah($row["jumlah_deposit"]); ?></td>

                    <td><?= rupiah($row["jumlah_dikembalikan"]); ?></td>

                    <td><?= rupiah($dipotong); ?></td>

                    <td><?= htmlspecialchars(ucfirst($row["status"])); ?></td>

                    <td>
                        <?= $row["tanggal_pengembalian"]
                            ? htmlspecialchars($row["tanggal_pengembalian"])
                            : "-"; ?>
                    </td>

                    <td>
                        <a href="detail_deposit.php?id=<?= (int)$row["id_deposit"]; ?>">
                            Detail
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>

        <?php else: ?>
            <tr>
                <td colspan="10">Data deposit tidak ditemukan.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<br>

<a href="dashboard.php">Kembali ke Dashboard</a>
