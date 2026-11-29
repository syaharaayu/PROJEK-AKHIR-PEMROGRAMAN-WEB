
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/riwayat_deposit.php");
    exit;
}

$id_deposit = (int)($_POST["id_deposit"] ?? 0);
$jumlah_dikembalikan = (float)($_POST["jumlah_dikembalikan"] ?? -1);
$keterangan = trim($_POST["keterangan"] ?? "");
$id_user = (int)$_SESSION["id_user"];

mysqli_begin_transaction($conn);

try {
    if ($id_deposit <= 0 || $jumlah_dikembalikan < 0) {
        throw new Exception("Data deposit tidak valid.");
    }

    // Kunci deposit
    $stmt = mysqli_prepare($conn, "
        SELECT id_deposit, id_booking_item, jumlah_deposit, status
        FROM deposits
        WHERE id_deposit = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_deposit);
    mysqli_stmt_execute($stmt);
    $deposit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$deposit) {
        throw new Exception("Deposit tidak ditemukan.");
    }

    // Deposit harus sudah ditahan
    if ($deposit["status"] !== "ditahan") {
        throw new Exception("Deposit harus berstatus ditahan sebelum diproses.");
    }

    $jumlah_awal = (float)$deposit["jumlah_deposit"];

    if ($jumlah_dikembalikan > $jumlah_awal) {
        throw new Exception("Jumlah pengembalian melebihi deposit awal.");
    }

    $jumlah_dipotong = $jumlah_awal - $jumlah_dikembalikan;

    if ($jumlah_dipotong > 0 && $keterangan === "") {
        throw new Exception("Alasan pemotongan wajib diisi.");
    }

    if ($keterangan === "") {
        $keterangan = "Deposit dikembalikan penuh oleh admin.";
    }

    // Jika ada pemotongan, alokasikan ke denda yang belum dibayar
    if ($jumlah_dipotong > 0) {

        $stmt = mysqli_prepare($conn, "
            SELECT id_return
            FROM returns
            WHERE id_booking_item = ?
            LIMIT 1
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $deposit["id_booking_item"]
        );

        mysqli_stmt_execute($stmt);
        $data_return = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($data_return) {

            $stmt = mysqli_prepare($conn, "
                SELECT id_denda, jumlah_denda
                FROM fines
                WHERE id_return = ?
                  AND status_pembayaran = 'belum_dibayar'
                ORDER BY id_denda ASC
                FOR UPDATE
            ");

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $data_return["id_return"]
            );

            mysqli_stmt_execute($stmt);
            $result_denda = mysqli_stmt_get_result($stmt);

            $sisa_potongan = $jumlah_dipotong;

            while ($denda = mysqli_fetch_assoc($result_denda)) {

                if ($sisa_potongan <= 0) {
                    break;
                }

                if ((float)$denda["jumlah_denda"] <= $sisa_potongan) {

                    $status_denda = "dipotong_deposit";

                    $update = mysqli_prepare($conn, "
                        UPDATE fines
                        SET status_pembayaran = ?
                        WHERE id_denda = ?
                          AND status_pembayaran = 'belum_dibayar'
                    ");

                    mysqli_stmt_bind_param(
                        $update,
                        "si",
                        $status_denda,
                        $denda["id_denda"]
                    );

                    if (!mysqli_stmt_execute($update)) {
                        throw new Exception("Gagal memperbarui status denda.");
                    }

                    mysqli_stmt_close($update);

                    $sisa_potongan -= (float)$denda["jumlah_denda"];

                } else {
                    throw new Exception(
                        "Jumlah pemotongan deposit tidak sesuai dengan total denda. " .
                        "Periksa kembali rincian denda sebelum memproses."
                    );
                }
            }

            mysqli_stmt_close($stmt);
        }
    }

    $status = ($jumlah_dipotong > 0)
        ? "dipotong"
        : "dikembalikan";

    // Perbarui deposit
    $stmt = mysqli_prepare($conn, "
        UPDATE deposits
        SET
            jumlah_dikembalikan = ?,
            status = ?,
            tanggal_pengembalian = NOW(),
            keterangan = ?
        WHERE id_deposit = ?
          AND status = 'ditahan'
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "dssi",
        $jumlah_dikembalikan,
        $status,
        $keterangan,
        $id_deposit
    );

    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception("Gagal memperbarui deposit.");
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas
    $aktivitas = "Memproses pengembalian deposit";
    $detail = "Deposit ID " . $id_deposit .
        ", dikembalikan Rp " .
        number_format($jumlah_dikembalikan, 0, ",", ".") .
        ", dipotong Rp " .
        number_format($jumlah_dipotong, 0, ",", ".");

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    mysqli_stmt_bind_param($stmt, "iss", $id_user, $aktivitas, $detail);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: ../admin/detail_deposit.php?id=" .
        $id_deposit . "&status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die("Proses deposit gagal: " .
        htmlspecialchars($e->getMessage()));
}
