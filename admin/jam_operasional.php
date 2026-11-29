
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$status = $_GET["status"] ?? "";
$tanggal_awal = $_GET["tanggal_awal"] ?? "";
$tanggal_akhir = $_GET["tanggal_akhir"] ?? "";

$status_valid = ["menunggu", "ditahan", "dikembalikan", "dipotong"];

$query = "
    SELECT
        d.id_deposit,
        d.id_booking_item,
        d.jumlah_deposit,
        d.jumlah_dikembalikan,
        d.status,
        d.tanggal_pembayaran,
        d.tanggal_pengembalian,
        d.keterangan,
        b.kode_booking,
        u.nama,
        s.nama_sepeda
    FROM deposits d
    JOIN booking_items bi ON d.id_booking_item = bi.id_booking_item
    JOIN bookings b ON bi.id_booking = b.id_booking
    JOIN users u ON b.id_user = u.id_user
    JOIN bikes s ON bi.id_sepeda = s.id_sepeda
    WHERE 1=1
";

$types = "";
$params = [];

if ($status !== "" && in_array($status, $status_valid, true)) {
    $query .= " AND d.status = ?";
    $types .= "s";
    $params[] = $status;
}

if ($tanggal_awal !== "" && $tanggal_akhir !== "") {
    $query .= " AND DATE(d.tanggal_pengembalian) BETWEEN ? AND ?";
    $types .= "ss";
    $params[] = $tanggal_awal;
    $params[] = $tanggal_akhir;
}

$query .= " ORDER BY d.created_at DESC";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<h2>Riwayat Deposit</h2>

<form method="GET">
    <label>Status Deposit:</label>
    <select name="status">
        <option value="">Semua Status</option>
        <?php foreach ($status_valid as $item): ?>
            <option value="<?= htmlspecialchars($item); ?>"
                <?= $status === $item ? "selected" : ""; ?>>
                <?= ucfirst($item); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <br><br>

    <label>Tanggal Awal Pengembalian:</label>
    <input type="date" name="tanggal_awal"
           value="<?= htmlspecialchars($tanggal_awal); ?>">

    <br><br>

    <label>Tanggal Akhir Pengembalian:</label>
    <input type="date" name="tanggal_akhir"
           value="<?= htmlspecialchars($tanggal_akhir); ?>">

    <br><br>

    <button type="submit">Filter</button>
    <a href="riwayat_deposit.php">Reset</a>
</form>

<br>

<table border="1" cellpadding="8" cellspacing="0">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Penyewa</th>
            <th>Sepeda</th>
            <th>Deposit Awal</th>
            <th>Dikembalikan</th>
            <th>Status</th>
            <th>Tanggal Pengembalian</th>
            <th>Aksi</th>
        </tr>
    </thead>

    <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php $no = 1; ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($row["kode_booking"]); ?></td>
                    <td><?= htmlspecialchars($row["nama"]); ?></td>
                    <td><?= htmlspecialchars($row["nama_sepeda"]); ?></td>
                    <td>Rp <?= number_format($row["jumlah_deposit"], 0, ",", "."); ?></td>
                    <td>Rp <?= number_format($row["jumlah_dikembalikan"], 0, ",", "."); ?></td>
                    <td><?= htmlspecialchars(ucfirst($row["status"])); ?></td>
                    <td>
                        <?= $row["tanggal_pengembalian"]
                            ? htmlspecialchars($row["tanggal_pengembalian"])
                            : "-"; ?>
                    </td>
                    <td>
                        <a href="detail_deposit.php?id=<?= (int) $row["id_deposit"]; ?>">
                            Detail
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="9">Data deposit tidak ditemukan.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
