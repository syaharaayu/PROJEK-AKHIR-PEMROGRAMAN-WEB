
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

$folder_upload = "../uploads/bukti_pembayaran/";
$nama_file = null;
$file_tersimpan = false;

mysqli_begin_transaction($conn);

try {
    // 1. Periksa booking milik penyewa
    $query = "
        SELECT id_booking, total_harga, total_deposit,
               status, batas_pembayaran
        FROM bookings
        WHERE id_booking = ? AND id_user = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $query);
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

    // 2. Periksa batas pembayaran
    if (
        !empty($booking["batas_pembayaran"]) &&
        strtotime($booking["batas_pembayaran"]) < time()
    ) {
        throw new Exception("Batas waktu pembayaran sudah berakhir.");
    }

    // 3. Cegah pengajuan pembayaran ganda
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
        throw new Exception("Pembayaran untuk pemesanan ini sudah diajukan.");
    }

    // 4. Validasi bukti pembayaran
    if (in_array($metode, ["transfer", "qris"], true)) {

        if (
            !isset($_FILES["bukti_pembayaran"]) ||
            $_FILES["bukti_pembayaran"]["error"] !== UPLOAD_ERR_OK
        ) {
            throw new Exception("Bukti pembayaran wajib diunggah.");
        }

        $file = $_FILES["bukti_pembayaran"];

        if ($file["size"] > 2 * 1024 * 1024) {
            throw new Exception("Ukuran bukti pembayaran maksimal 2 MB.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);

        $format_diizinkan = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!isset($format_diizinkan[$mime])) {
            throw new Exception("Format bukti harus JPG, PNG, atau WEBP.");
        }

        if (!is_dir($folder_upload)) {
            throw new Exception("Folder penyimpanan bukti tidak ditemukan.");
        }

        $nama_file = "bukti_" . $id_booking . "_" .
                     bin2hex(random_bytes(8)) . "." .
                     $format_diizinkan[$mime];

        $tujuan_file = $folder_upload . $nama_file;

        if (!move_uploaded_file($file["tmp_name"], $tujuan_file)) {
            throw new Exception("Gagal menyimpan file bukti pembayaran.");
        }

        $file_tersimpan = true;
    }

    // 5. Hitung total tagihan
    $jumlah_bayar = (float)$booking["total_harga"]
                  + (float)$booking["total_deposit"];

    // 6. Simpan pembayaran
    $query = "
        INSERT INTO payments (
            id_booking,
            metode_pembayaran,
            kode_referensi,
            jumlah_bayar,
            status,
            bukti_pembayaran
        )
        VALUES (?, ?, ?, ?, 'menunggu', ?)
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "issds",
        $id_booking,
        $metode,
        $kode_referensi,
        $jumlah_bayar,
        $nama_file
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header(
        "Location: ../penyewa/pembayaran.php?id_booking=" .
        $id_booking . "&status=terkirim"
    );
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    // Hapus file jika transaksi database gagal
    if ($file_tersimpan && isset($tujuan_file) && file_exists($tujuan_file)) {
        unlink($tujuan_file);
    }

    die(
        "Pembayaran gagal dikirim: " .
        htmlspecialchars($e->getMessage())
    );
}
?>
