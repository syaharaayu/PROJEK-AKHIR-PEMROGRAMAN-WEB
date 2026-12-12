
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");
date_default_timezone_set("Asia/Jakarta");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../penyewa/riwayat.php");
    exit;
}

$id_booking = (int)($_POST["id_booking"] ?? 0);
$id_user = (int)$_SESSION["id_user"];
$metode = $_POST["metode_pembayaran"] ?? "";
$kode_referensi = trim($_POST["kode_referensi"] ?? "");

if (
    $id_booking <= 0 ||
    !in_array($metode, ["tunai", "transfer", "qris"], true)
) {
    die("Data pembayaran tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Pastikan booking milik penyewa dan masih menunggu pembayaran
    $query = "
        SELECT id_booking, total_harga, total_deposit, status
        FROM bookings
        WHERE id_booking = ? AND id_user = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
    mysqli_stmt_execute($stmt);

    $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$booking) {
        throw new Exception("Pemesanan tidak ditemukan.");
    }

    if ($booking["status"] !== "menunggu_pembayaran") {
        throw new Exception("Pemesanan tidak sedang menunggu pembayaran.");
    }

    // Cegah pembayaran ganda yang masih menunggu atau sudah berhasil
    $query = "
        SELECT id_payment
        FROM payments
        WHERE id_booking = ?
          AND status IN ('menunggu', 'berhasil')
        LIMIT 1
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id_booking);
    mysqli_stmt_execute($stmt);

    $paymentAda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($paymentAda) {
        throw new Exception("Data pembayaran untuk pemesanan ini sudah dikirim.");
    }

    $jumlah_bayar = (float)$booking["total_harga"]
                  + (float)$booking["total_deposit"];

    // Simpan pembayaran dengan status menunggu verifikasi
    $query = "
        INSERT INTO payments
            (id_booking, metode_pembayaran, kode_referensi,
             jumlah_bayar, status)
        VALUES (?, ?, ?, ?, 'menunggu')
    ";

    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
    $stmt,
    "issd",
    $id_booking,
    $metode,
    $kode_referensi,
    $jumlah_bayar
);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: ../penyewa/pembayaran.php?id_booking=" . $id_booking . "&status=terkirim");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Pembayaran gagal dikirim: " . htmlspecialchars($e->getMessage()));
}
