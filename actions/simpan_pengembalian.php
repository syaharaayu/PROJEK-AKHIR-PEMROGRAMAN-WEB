
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../karyawan/pengembalian.php");
    exit;
}

$id_booking_item = (int) ($_POST["id_booking_item"] ?? 0);
$kondisi = $_POST["kondisi_sepeda"] ?? "";
$catatan = trim($_POST["catatan"] ?? "");
$id_user = (int) $_SESSION["id_user"];

if (
    $id_booking_item <= 0 ||
    !in_array($kondisi, ["baik", "rusak", "perlu_perawatan"], true) ||
    $catatan === ""
) {
    die("Data pengembalian tidak valid.");
}

// Ambil ID karyawan
$stmt = mysqli_prepare($conn, "
    SELECT id_employee
    FROM employees
    WHERE id_user = ?
      AND status_kerja = 'aktif'
    LIMIT 1
");

if (!$stmt) {
    die("Gagal menyiapkan data karyawan.");
}

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$data_karyawan = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$data_karyawan) {
    die("Data karyawan tidak ditemukan atau tidak aktif.");
}

$id_karyawan = (int) $data_karyawan["id_employee"];

mysqli_begin_transaction($conn);

try {

    // 1. Ambil dan kunci data booking item
    $stmt = mysqli_prepare($conn, "
        SELECT
            bi.id_booking_item,
            bi.id_sepeda,
            bi.harga_sewa,
            bi.waktu_selesai_aktual,
            b.id_booking,
            b.status
        FROM booking_items bi
        JOIN bookings b ON bi.id_booking = b.id_booking
        JOIN rental_handovers rh
            ON bi.id_booking_item = rh.id_booking_item
        WHERE bi.id_booking_item = ?
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$item) {
        throw new Exception("Data serah terima tidak ditemukan.");
    }

    // 2. Cek pengembalian sebelumnya
    $stmt = mysqli_prepare($conn, "
        SELECT id_return
        FROM returns
        WHERE id_booking_item = ?
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $sudah_kembali = mysqli_num_rows(
        mysqli_stmt_get_result($stmt)
    ) > 0;

    mysqli_stmt_close($stmt);

    if ($sudah_kembali) {
        throw new Exception("Sepeda sudah dikembalikan sebelumnya.");
    }

    if (empty($item["waktu_selesai_aktual"])) {
        throw new Exception("Waktu selesai sewa belum tersedia.");
    }

    // 3. Hitung keterlambatan
    $batas = strtotime($item["waktu_selesai_aktual"]);
    $sekarang = time();

    $terlambat = 0;

    if ($sekarang > $batas) {
        $terlambat = (int) ceil(
            ($sekarang - $batas) / 3600
        );
    }

    $harga_per_jam = (float) $item["harga_sewa"];
    $jumlah_denda = $terlambat * $harga_per_jam;

    // 4. Simpan pengembalian
    $stmt = mysqli_prepare($conn, "
        INSERT INTO returns (
            id_booking_item,
            id_karyawan,
            waktu_pengembalian,
            kondisi_sepeda,
            keterlambatan_jam,
            catatan
        )
        VALUES (?, ?, NOW(), ?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iisis",
        $id_booking_item,
        $id_karyawan,
        $kondisi,
        $terlambat,
        $catatan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    $id_return = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    // 5. Simpan denda keterlambatan
    if ($jumlah_denda > 0) {

        $jenis_denda = "keterlambatan";
        $status_denda = "belum_dibayar";

        $keterangan = "Keterlambatan " .
            $terlambat . " jam. Denda Rp " .
            number_format($jumlah_denda, 0, ",", ".");

        $stmt = mysqli_prepare($conn, "
            INSERT INTO fines (
                id_return,
                jenis_denda,
                jumlah_denda,
                keterangan,
                status_pembayaran
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "isdss",
            $id_return,
            $jenis_denda,
            $jumlah_denda,
            $keterangan,
            $status_denda
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);
    }

    // 6. Perbarui status sepeda
    $status_sepeda = ($kondisi === "baik")
        ? "tersedia"
        : "perawatan";

    $stmt = mysqli_prepare($conn, "
        UPDATE bikes
        SET status = ?
        WHERE id_sepeda = ?
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "si",
        $status_sepeda,
        $item["id_sepeda"]
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // 7. Proses deposit
    $stmt = mysqli_prepare($conn, "
        SELECT id_deposit, jumlah_deposit
        FROM deposits
        WHERE id_booking_item = ?
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $deposit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($deposit) {

        $jumlah_deposit = (float) $deposit["jumlah_deposit"];

        if ($kondisi !== "baik") {

            // Deposit ditahan untuk pemeriksaan kondisi sepeda
            $dikembalikan = 0;
            $status_deposit = "ditahan";

            $ket_deposit =
                "Deposit ditahan karena sepeda " .
                ($kondisi === "rusak" ? "rusak." : "memerlukan perawatan.") .
                " Perlu pemeriksaan lebih lanjut.";

        } else {

            // Deposit digunakan untuk membayar denda keterlambatan
            $potongan = min($jumlah_deposit, $jumlah_denda);

            $dikembalikan = $jumlah_deposit - $potongan;

            $status_deposit = ($potongan > 0)
                ? "dipotong"
                : "dikembalikan";

            if ($potongan > 0) {
                $ket_deposit =
                    "Deposit dipotong Rp " .
                    number_format($potongan, 0, ",", ".") .
                    " untuk denda keterlambatan.";

                // Kurangi sisa denda yang belum terbayar
                if ($jumlah_denda <= $jumlah_deposit) {

                    $stmt = mysqli_prepare($conn, "
                        UPDATE fines
                        SET
                            status_pembayaran = 'sudah_dibayar',
                            tanggal_pembayaran = NOW(),
                            keterangan = CONCAT(
                                COALESCE(keterangan, ''),
                                ' Denda telah dilunasi melalui potongan deposit.'
                            )
                        WHERE id_return = ?
                          AND jenis_denda = 'keterlambatan'
                    ");

                    if (!$stmt) {
                        throw new Exception(mysqli_error($conn));
                    }

                    mysqli_stmt_bind_param($stmt, "i", $id_return);

                } else {

                    $sisa_denda = $jumlah_denda - $jumlah_deposit;

                    $stmt = mysqli_prepare($conn, "
                        UPDATE fines
                        SET
                            jumlah_denda = ?,
                            keterangan = CONCAT(
                                COALESCE(keterangan, ''),
                                ' Sebagian denda Rp ',
                                ?,
                                ' telah dipotong dari deposit.'
                            )
                        WHERE id_return = ?
                          AND jenis_denda = 'keterlambatan'
                    ");

                    if (!$stmt) {
                        throw new Exception(mysqli_error($conn));
                    }

                    $potongan_teks = number_format(
                        $jumlah_deposit,
                        0,
                        ",",
                        "."
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "dsi",
                        $sisa_denda,
                        $potongan_teks,
                        $id_return
                    );
                }

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }

                mysqli_stmt_close($stmt);

            } else {
                $ket_deposit = "Deposit dikembalikan penuh.";
            }
        }

        $stmt = mysqli_prepare($conn, "
            UPDATE deposits
            SET
                jumlah_dikembalikan = ?,
                status = ?,
                tanggal_pengembalian = NOW(),
                keterangan = ?
            WHERE id_deposit = ?
        ");

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "dssi",
            $dikembalikan,
            $status_deposit,
            $ket_deposit,
            $deposit["id_deposit"]
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);
    }

    // 8. Periksa apakah semua sepeda sudah dikembalikan
    $stmt = mysqli_prepare($conn, "
        SELECT
            COUNT(*) AS total,
            COUNT(r.id_return) AS selesai
        FROM booking_items bi
        LEFT JOIN returns r
            ON bi.id_booking_item = r.id_booking_item
        WHERE bi.id_booking = ?
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $item["id_booking"]);
    mysqli_stmt_execute($stmt);

    $data_total = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (
        (int) $data_total["total"] > 0 &&
        (int) $data_total["total"] === (int) $data_total["selesai"]
    ) {

        $stmt = mysqli_prepare($conn, "
            UPDATE bookings
            SET status = 'selesai'
            WHERE id_booking = ?
        ");

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $item["id_booking"]
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);
    }

    // 9. Catat aktivitas karyawan
    $aktivitas = "Pengembalian sepeda";

    $detail = "Pengembalian booking item ID " .
        $id_booking_item .
        " berhasil diproses. Kondisi: " . $kondisi .
        ". Keterlambatan: " . $terlambat . " jam.";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (
            id_user,
            aktivitas,
            detail
        )
        VALUES (?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_user,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // 10. Simpan seluruh perubahan
    mysqli_commit($conn);

    header(
        "Location: ../karyawan/pengembalian.php?status=berhasil"
    );
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die(
        "Pengembalian gagal: " .
        htmlspecialchars($e->getMessage())
    );
}
?>
