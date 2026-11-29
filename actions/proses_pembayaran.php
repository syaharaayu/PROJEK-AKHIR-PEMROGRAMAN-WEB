
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/pembayaran.php");
    exit;
}

$id_payment = (int) ($_POST["id_payment"] ?? 0);
$aksi = $_POST["aksi"] ?? "";

if ($id_payment <= 0 || !in_array($aksi, ["setujui", "tolak"], true)) {
    die("Data verifikasi pembayaran tidak valid.");
}

$id_admin = (int) $_SESSION["id_user"];

mysqli_begin_transaction($conn);

try {

    // Ambil pembayaran dan kunci datanya
    $query = "
        SELECT
            p.id_payment,
            p.id_booking,
            p.jumlah_bayar,
            p.status AS status_payment,
            b.total_harga,
            b.total_deposit,
            b.status AS status_booking,
            b.batas_pembayaran
        FROM payments p
        JOIN bookings b ON p.id_booking = b.id_booking
        WHERE p.id_payment = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id_payment);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $payment = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$payment) {
        throw new Exception("Data pembayaran tidak ditemukan.");
    }

    if ($payment["status_payment"] !== "menunggu") {
        throw new Exception("Pembayaran sudah pernah diverifikasi.");
    }

    if ($payment["status_booking"] !== "menunggu_pembayaran") {
        throw new Exception("Booking tidak lagi menunggu pembayaran.");
    }

    // Periksa nominal pembayaran
    $total_tagihan =
        (float) $payment["total_harga"] +
        (float) $payment["total_deposit"];

    if (abs((float) $payment["jumlah_bayar"] - $total_tagihan) > 0.01) {
        throw new Exception("Jumlah pembayaran tidak sesuai tagihan.");
    }

    // Periksa batas pembayaran
    $kedaluwarsa = false;

    if (!empty($payment["batas_pembayaran"])) {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT ? <= NOW() AS kedaluwarsa"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "s",
            $payment["batas_pembayaran"]
        );

        mysqli_stmt_execute($stmt);
        $hasil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $kedaluwarsa = (int) $hasil["kedaluwarsa"] === 1;
        mysqli_stmt_close($stmt);
    }

    if ($aksi === "setujui" && $kedaluwarsa) {
        throw new Exception(
            "Batas pembayaran sudah habis. Pembayaran tidak dapat disetujui."
        );
    }

    if ($aksi === "setujui") {

        $status_payment = "berhasil";
        $status_booking = "dikonfirmasi";

    } else {

        $status_payment = "gagal";
        $status_booking = $kedaluwarsa
            ? "dibatalkan"
            : "menunggu_pembayaran";
    }

    // Perbarui pembayaran
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE payments
         SET status = ?,
             tanggal_bayar = NOW()
         WHERE id_payment = ?
           AND status = 'menunggu'"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $status_payment,
        $id_payment
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    if (mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception("Pembayaran gagal diperbarui.");
    }

    mysqli_stmt_close($stmt);

    // Perbarui status booking
    $id_booking = (int) $payment["id_booking"];

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE bookings
         SET status = ?
         WHERE id_booking = ?"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $status_booking,
        $id_booking
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas admin
    $aktivitas = $aksi === "setujui"
        ? "Menyetujui pembayaran"
        : "Menolak pembayaran";

    $detail = "Pembayaran ID " . $id_payment .
        " untuk booking ID " . $id_booking .
        " diproses dengan status " . $status_payment . ".";

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs
            (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_admin,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header(
        "Location: ../admin/pembayaran.php?status=berhasil"
    );
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die(
        "Verifikasi pembayaran gagal: " .
        htmlspecialchars($e->getMessage())
    );
}
?>
