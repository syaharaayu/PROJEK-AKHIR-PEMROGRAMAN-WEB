
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/pembayaran.php");
    exit;
}

$id_payment = (int)($_POST["id_payment"] ?? 0);
$aksi = $_POST["aksi"] ?? "";

if ($id_payment <= 0 || !in_array($aksi, ["setujui", "tolak"], true)) {
    die("Data verifikasi pembayaran tidak valid.");
}

$id_admin = (int)$_SESSION["id_user"];

mysqli_begin_transaction($conn);

try {

    // 1. Ambil data pembayaran dan booking
    $query = "
        SELECT
            p.id_payment,
            p.id_booking,
            p.jumlah_bayar,
            p.status AS status_payment,
            p.created_at AS waktu_pengajuan,
            b.total_harga,
            b.total_deposit,
            b.status AS status_booking,
            b.batas_pembayaran,

            CASE
                WHEN b.batas_pembayaran IS NULL THEN 1
                WHEN p.created_at <= b.batas_pembayaran THEN 1
                ELSE 0
            END AS pengajuan_tepat_waktu,

            CASE
                WHEN b.batas_pembayaran IS NOT NULL
                 AND b.batas_pembayaran < NOW() THEN 1
                ELSE 0
            END AS waktu_habis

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

    $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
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

    // 2. Periksa nominal pembayaran
    $total_tagihan =
        (float)$payment["total_harga"] +
        (float)$payment["total_deposit"];

    if (abs((float)$payment["jumlah_bayar"] - $total_tagihan) > 0.01) {
        throw new Exception("Jumlah pembayaran tidak sesuai tagihan.");
    }

    // 3. Periksa waktu pengajuan
    $pengajuanTepatWaktu =
        (int)$payment["pengajuan_tepat_waktu"] === 1;

    $waktuHabis =
        (int)$payment["waktu_habis"] === 1;

    if ($aksi === "setujui" && !$pengajuanTepatWaktu) {
        throw new Exception(
            "Pengajuan pembayaran melewati batas waktu. Pembayaran tidak dapat disetujui."
        );
    }

    // 4. Tentukan status
    if ($aksi === "setujui") {
        $status_payment = "berhasil";
        $status_booking = "dikonfirmasi";
    } else {
        $status_payment = "gagal";
        $status_booking = $waktuHabis
            ? "dibatalkan"
            : "menunggu_pembayaran";
    }

    // 5. Perbarui pembayaran
    $stmt = mysqli_prepare($conn, "
        UPDATE payments
        SET status = ?,
            tanggal_bayar = NOW()
        WHERE id_payment = ?
          AND status = 'menunggu'
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "si", $status_payment, $id_payment);

    if (!mysqli_stmt_execute($stmt) ||
        mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception("Pembayaran gagal diperbarui.");
    }

    mysqli_stmt_close($stmt);

    // 6. Perbarui booking
    $id_booking = (int)$payment["id_booking"];

    $stmt = mysqli_prepare($conn, "
        UPDATE bookings
        SET status = ?
        WHERE id_booking = ?
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "si", $status_booking, $id_booking);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // 7. Jika pembayaran disetujui, buat data deposit
    if ($aksi === "setujui") {

        $stmt = mysqli_prepare($conn, "
            SELECT id_booking_item, deposit
            FROM booking_items
            WHERE id_booking = ?
            FOR UPDATE
        ");

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "i", $id_booking);
        mysqli_stmt_execute($stmt);

        $result_items = mysqli_stmt_get_result($stmt);
        $jumlah_item = 0;

        while ($item = mysqli_fetch_assoc($result_items)) {

            $jumlah_item++;

            $id_booking_item = (int)$item["id_booking_item"];
            $jumlah_deposit = (float)$item["deposit"];

            // Jangan membuat deposit ganda
            $cek = mysqli_prepare($conn, "
                SELECT id_deposit
                FROM deposits
                WHERE id_booking_item = ?
                LIMIT 1
                FOR UPDATE
            ");

            if (!$cek) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param($cek, "i", $id_booking_item);
            mysqli_stmt_execute($cek);

            $deposit_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
            mysqli_stmt_close($cek);

            if (!$deposit_lama && $jumlah_deposit > 0) {

                $insert = mysqli_prepare($conn, "
                    INSERT INTO deposits (
                        id_booking_item,
                        jumlah_deposit,
                        jumlah_dikembalikan,
                        status,
                        tanggal_pembayaran
                    )
                    VALUES (?, ?, 0, 'ditahan', NOW())
                ");

                if (!$insert) {
                    throw new Exception(mysqli_error($conn));
                }

                mysqli_stmt_bind_param(
                    $insert,
                    "id",
                    $id_booking_item,
                    $jumlah_deposit
                );

                if (!mysqli_stmt_execute($insert)) {
                    throw new Exception(
                        "Gagal membuat data deposit: " .
                        mysqli_stmt_error($insert)
                    );
                }

                mysqli_stmt_close($insert);
            }
        }

        mysqli_stmt_close($stmt);

        if ($jumlah_item === 0) {
            throw new Exception("Detail sepeda pada booking tidak ditemukan.");
        }
    }

    // 8. Catat aktivitas admin
    $aktivitas = $aksi === "setujui"
        ? "Menyetujui pembayaran"
        : "Menolak pembayaran";

    $detail = "Pembayaran ID " . $id_payment .
        " untuk booking ID " . $id_booking .
        " diproses dengan status " . $status_payment . ".";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "iss", $id_admin, $aktivitas, $detail);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // 9. Simpan transaksi
    mysqli_commit($conn);

    header("Location: ../admin/pembayaran.php?status=berhasil");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die(
        "Verifikasi pembayaran gagal: " .
        htmlspecialchars($e->getMessage())
    );
}
?>
