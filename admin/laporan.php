
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

date_default_timezone_set("Asia/Jakarta");

// ==========================================
// 1. FILTER DAN VALIDASI TANGGAL
// ==========================================

$tanggal_awal = $_GET["tanggal_awal"] ?? "";
$tanggal_akhir = $_GET["tanggal_akhir"] ?? "";

function tanggalValid($tanggal) {
    if ($tanggal === "") {
        return true;
    }

    $bagian = explode("-", $tanggal);

    return count($bagian) === 3
        && checkdate((int)$bagian[1], (int)$bagian[2], (int)$bagian[0]);
}

if (
    !tanggalValid($tanggal_awal) ||
    !tanggalValid($tanggal_akhir) ||
    ($tanggal_awal !== "" && $tanggal_akhir !== "" && $tanggal_awal > $tanggal_akhir)
) {
    die("Filter tanggal tidak valid.");
}

// ==========================================
// 2. FUNGSI TOTAL KEUANGAN
// ==========================================

function ambilTotal($conn, $query, $kolomTanggal, $tanggal_awal, $tanggal_akhir) {
    if ($tanggal_awal !== "") {
        $query .= " AND DATE($kolomTanggal) >= ?";
    }

    if ($tanggal_akhir !== "") {
        $query .= " AND DATE($kolomTanggal) <= ?";
    }

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan laporan keuangan: " . mysqli_error($conn));
    }

    if ($tanggal_awal !== "" && $tanggal_akhir !== "") {
        mysqli_stmt_bind_param($stmt, "ss", $tanggal_awal, $tanggal_akhir);
    } elseif ($tanggal_awal !== "") {
        mysqli_stmt_bind_param($stmt, "s", $tanggal_awal);
    } elseif ($tanggal_akhir !== "") {
        mysqli_stmt_bind_param($stmt, "s", $tanggal_akhir);
    }

    mysqli_stmt_execute($stmt);

    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    return (float)($data["total"] ?? 0);
}

// ==========================================
// 3. RINGKASAN KEUANGAN
// ==========================================

// Pendapatan sewa saja, tidak termasuk deposit.
// Menggunakan total_harga dari bookings.
$total_sewa = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(b.total_harga), 0) AS total
     FROM bookings b
     INNER JOIN (
         SELECT id_booking, MAX(tanggal_bayar) AS tanggal_bayar
         FROM payments
         WHERE status = 'berhasil'
         GROUP BY id_booking
     ) p ON b.id_booking = p.id_booking
     WHERE 1=1",
    "p.tanggal_bayar",
    $tanggal_awal,
    $tanggal_akhir
);

// Denda yang dibayar langsung atau melalui deposit
$total_denda = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(f.jumlah_denda), 0) AS total
     FROM fines f
     LEFT JOIN returns r ON f.id_return = r.id_return
     WHERE f.status_pembayaran IN ('sudah_dibayar', 'dipotong_deposit')",
    "COALESCE(f.tanggal_pembayaran, r.waktu_pengembalian)",
    $tanggal_awal,
    $tanggal_akhir
);

// Deposit yang dikembalikan
$total_deposit_kembali = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(jumlah_dikembalikan), 0) AS total
     FROM deposits
     WHERE status IN ('dikembalikan', 'dipotong')",
    "tanggal_pengembalian",
    $tanggal_awal,
    $tanggal_akhir
);

// Deposit yang dipotong
$total_deposit_dipotong = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(jumlah_deposit - jumlah_dikembalikan), 0) AS total
     FROM deposits
     WHERE status = 'dipotong'",
    "tanggal_pengembalian",
    $tanggal_awal,
    $tanggal_akhir
);

// Deposit yang masih ditahan
$total_deposit_ditahan = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(jumlah_deposit), 0) AS total
     FROM deposits
     WHERE status = 'ditahan'",
    "tanggal_pembayaran",
    $tanggal_awal,
    $tanggal_akhir
);

// Total pemasukan sewa dan denda
$total_pemasukan = $total_sewa + $total_denda;

// ==========================================
// 4. RINCIAN TRANSAKSI
// ==========================================

$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        u.nama,
        b.tanggal_pesan,
        b.total_harga,
        b.total_deposit,
        b.status AS status_booking,
        p.metode_pembayaran,
        p.jumlah_bayar,
        p.status AS status_pembayaran

    FROM bookings b

    JOIN users u ON b.id_user = u.id_user

    LEFT JOIN (
        SELECT p1.*
        FROM payments p1
        INNER JOIN (
            SELECT id_booking, MAX(id_payment) AS id_payment
            FROM payments
            GROUP BY id_booking
        ) terbaru ON p1.id_payment = terbaru.id_payment
    ) p ON b.id_booking = p.id_booking

    WHERE 1=1
";

if ($tanggal_awal !== "") {
    $query .= " AND DATE(b.tanggal_pesan) >= ?";
}

if ($tanggal_akhir !== "") {
    $query .= " AND DATE(b.tanggal_pesan) <= ?";
}

$query .= " ORDER BY b.tanggal_pesan DESC";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan rincian transaksi: " . mysqli_error($conn));
}

if ($tanggal_awal !== "" && $tanggal_akhir !== "") {
    mysqli_stmt_bind_param($stmt, "ss", $tanggal_awal, $tanggal_akhir);
} elseif ($tanggal_awal !== "") {
    mysqli_stmt_bind_param($stmt, "s", $tanggal_awal);
} elseif ($tanggal_akhir !== "") {
    mysqli_stmt_bind_param($stmt, "s", $tanggal_akhir);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - SaVi Ride</title>
</head>
<body>

<h2>Laporan Keuangan SaVi Ride</h2>

<p>
    <a href="dashboard.php">Kembali ke Dashboard</a>
</p>

<hr>

<h3>Ringkasan Keuangan</h3>

<table border="1" cellpadding="10" cellspacing="0">

    <tr>
        <th>Total Pendapatan Sewa</th>
        <td>Rp <?= number_format($total_sewa, 0, ",", "."); ?></td>
    </tr>

    <tr>
        <th>Total Denda Dibayar</th>
        <td>Rp <?= number_format($total_denda, 0, ",", "."); ?></td>
    </tr>

    <tr>
        <th>Total Pemasukan Sewa dan Denda</th>
        <td>
            <strong>Rp <?= number_format($total_pemasukan, 0, ",", "."); ?></strong>
        </td>
    </tr>

    <tr>
        <th>Total Deposit Dikembalikan</th>
        <td>Rp <?= number_format($total_deposit_kembali, 0, ",", "."); ?></td>
    </tr>

    <tr>
        <th>Total Deposit Dipotong</th>
        <td>Rp <?= number_format($total_deposit_dipotong, 0, ",", "."); ?></td>
    </tr>

    <tr>
        <th>Total Deposit Masih Ditahan</th>
        <td>Rp <?= number_format($total_deposit_ditahan, 0, ",", "."); ?></td>
    </tr>

</table>

<p>
    <small>
        Catatan: Deposit bukan pendapatan sewa. Deposit yang dikembalikan,
        dipotong, atau masih ditahan ditampilkan secara terpisah.
    </small>
</p>

<hr>

<h3>Filter Periode Transaksi</h3>

<form method="GET">

    <label>Tanggal Awal</label><br>
    <input
        type="date"
        name="tanggal_awal"
        value="<?= htmlspecialchars($tanggal_awal); ?>"
    >

    <br><br>

    <label>Tanggal Akhir</label><br>
    <input
        type="date"
        name="tanggal_akhir"
        value="<?= htmlspecialchars($tanggal_akhir); ?>"
    >

    <br><br>

    <button type="submit">Tampilkan</button>

    <a href="laporan.php">Reset</a>

    <a
        href="cetak_laporan.php?<?= htmlspecialchars(http_build_query([
            "tanggal_awal" => $tanggal_awal,
            "tanggal_akhir" => $tanggal_akhir
        ])); ?>"
        target="_blank"
    >
        Cetak Laporan
    </a>

</form>

<hr>

<h3>Rincian Transaksi Penyewaan</h3>

<table border="1" cellpadding="10" cellspacing="0">

    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Penyewa</th>
            <th>Tanggal Pesan</th>
            <th>Total Sewa</th>
            <th>Deposit</th>
            <th>Metode Pembayaran</th>
            <th>Jumlah Dibayar</th>
            <th>Status Pembayaran</th>
            <th>Status Booking</th>
        </tr>
    </thead>

    <tbody>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php $no = 1; ?>

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <tr>
                    <td><?= $no++; ?></td>

                    <td>
                        <?= htmlspecialchars($row["kode_booking"]); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row["nama"]); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row["tanggal_pesan"]); ?>
                    </td>

                    <td>
                        Rp <?= number_format((float)$row["total_harga"], 0, ",", "."); ?>
                    </td>

                    <td>
                        Rp <?= number_format((float)$row["total_deposit"], 0, ",", "."); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row["metode_pembayaran"] ?? "-"); ?>
                    </td>

                    <td>
                        Rp <?= number_format((float)($row["jumlah_bayar"] ?? 0), 0, ",", "."); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row["status_pembayaran"] ?? "Belum bayar"); ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row["status_booking"]); ?>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="10">Belum ada data transaksi.</td>
            </tr>

        <?php endif; ?>

    </tbody>

</table>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
