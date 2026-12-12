
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../karyawan/serah_terima.php");
    exit;
}

$id_booking = filter_input(INPUT_POST, "id_booking", FILTER_VALIDATE_INT);
$id_booking_item = filter_input(INPUT_POST, "id_booking_item", FILTER_VALIDATE_INT);
$id_user = (int)$_SESSION["id_user"];

$verifikasi = isset($_POST["verifikasi_identitas"]) ? 1 : 0;
$catatan = trim($_POST["catatan"] ?? "");

if (!$id_booking || !$id_booking_item || !$verifikasi || $catatan === "") {
    die("Data serah terima belum lengkap.");
}

// Cari ID karyawan
$stmt = mysqli_prepare($conn, "
    SELECT id_employee
    FROM employees
    WHERE id_user = ?
      AND status_kerja = 'aktif'
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$data_karyawan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data_karyawan) {
    die("Data karyawan tidak ditemukan atau tidak aktif.");
}

$id_karyawan = (int)$data_karyawan["id_employee"];

// Validasi tanda tangan
function validasiTandaTangan($file) {
    if (
        !isset($file["error"]) ||
        $file["error"] !== UPLOAD_ERR_OK ||
        $file["size"] <= 0 ||
        $file["size"] > 2 * 1024 * 1024
    ) {
        return false;
    }

    $info = getimagesize($file["tmp_name"]);

    if (!$info) {
        return false;
    }

    $mime = $info["mime"] ?? "";

    return in_array($mime, ["image/png", "image/jpeg"], true)
        ? $mime
        : false;
}

$mime_penyewa = validasiTandaTangan($_FILES["ttd_penyewa"] ?? []);
$mime_karyawan = validasiTandaTangan($_FILES["ttd_karyawan"] ?? []);

if (!$mime_penyewa || !$mime_karyawan) {
    die("Tanda tangan harus PNG/JPG dan maksimal 2 MB.");
}

// Folder upload
$folder = "../uploads/tanda_tangan/";

if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
    die("Folder tanda tangan gagal dibuat.");
}

$nama_penyewa = "penyewa_" . $id_booking_item . "_" .
    bin2hex(random_bytes(8)) .
    ($mime_penyewa === "image/png" ? ".png" : ".jpg");

$nama_karyawan = "karyawan_" . $id_booking_item . "_" .
    bin2hex(random_bytes(8)) .
    ($mime_karyawan === "image/png" ? ".png" : ".jpg");

$path_penyewa = $folder . $nama_penyewa;
$path_karyawan = $folder . $nama_karyawan;

mysqli_begin_transaction($conn);

try {

    // Kunci booking dan periksa status
    $stmt = mysqli_prepare($conn, "
        SELECT id_booking, id_user, status
        FROM bookings
        WHERE id_booking = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking);
    mysqli_stmt_execute($stmt);

    $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$booking || $booking["status"] !== "dikonfirmasi") {
        throw new Exception("Booking tidak valid atau belum dikonfirmasi.");
    }

    // Pastikan pembayaran berhasil dan jumlahnya sesuai
    $stmt = mysqli_prepare($conn, "
        SELECT
            COALESCE(SUM(jumlah_bayar), 0) AS total_bayar
        FROM payments
        WHERE id_booking = ?
          AND status = 'berhasil'
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking);
    mysqli_stmt_execute($stmt);

    $pembayaran = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "
        SELECT total_harga + total_deposit AS total_tagihan
        FROM bookings
        WHERE id_booking = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking);
    mysqli_stmt_execute($stmt);

    $tagihan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (
        (float)$pembayaran["total_bayar"] <
        (float)$tagihan["total_tagihan"]
    ) {
        throw new Exception("Pembayaran booking belum lunas.");
    }

    // Pastikan item benar-benar milik booking tersebut
    $stmt = mysqli_prepare($conn, "
        SELECT
            bi.id_booking_item,
            bi.id_sepeda,
            bi.durasi_jam,
            s.status AS status_sepeda
        FROM booking_items bi
        JOIN bikes s ON bi.id_sepeda = s.id_sepeda
        WHERE bi.id_booking_item = ?
          AND bi.id_booking = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "ii", $id_booking_item, $id_booking);
    mysqli_stmt_execute($stmt);

    $item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$item) {
        throw new Exception("Item booking tidak ditemukan.");
    }

    if ($item["status_sepeda"] !== "tersedia") {
        throw new Exception("Sepeda tidak tersedia untuk diserahkan.");
    }

    // Cegah serah terima ganda
    $stmt = mysqli_prepare($conn, "
        SELECT id_handover
        FROM rental_handovers
        WHERE id_booking_item = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $sudah_diserahkan = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
    mysqli_stmt_close($stmt);

    if ($sudah_diserahkan) {
        throw new Exception("Sepeda sudah diserahkan sebelumnya.");
    }

    // Pindahkan tanda tangan
    if (!move_uploaded_file($_FILES["ttd_penyewa"]["tmp_name"], $path_penyewa)) {
        throw new Exception("Gagal menyimpan tanda tangan penyewa.");
    }

    if (!move_uploaded_file($_FILES["ttd_karyawan"]["tmp_name"], $path_karyawan)) {
        throw new Exception("Gagal menyimpan tanda tangan karyawan.");
    }

    // Simpan tanda tangan
    $stmt = mysqli_prepare($conn, "
        INSERT INTO digital_signatures (
            id_booking,
            id_user,
            jenis_penanda_tangan,
            file_tanda_tangan
        )
        VALUES (?, ?, ?, ?)
    ");

    $jenis = "penyewa";
    $id_penyewa = (int)$booking["id_user"];

    mysqli_stmt_bind_param(
        $stmt,
        "iiss",
        $id_booking,
        $id_penyewa,
        $jenis,
        $nama_penyewa
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan tanda tangan penyewa.");
    }

    $jenis = "karyawan";

    mysqli_stmt_bind_param(
        $stmt,
        "iiss",
        $id_booking,
        $id_user,
        $jenis,
        $nama_karyawan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan tanda tangan karyawan.");
    }

    mysqli_stmt_close($stmt);

    // Simpan serah terima
    $stmt = mysqli_prepare($conn, "
        INSERT INTO rental_handovers (
            id_booking_item,
            id_karyawan,
            waktu_penyerahan,
            verifikasi_identitas,
            catatan
        )
        VALUES (?, ?, NOW(), ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iiis",
        $id_booking_item,
        $id_karyawan,
        $verifikasi,
        $catatan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan serah terima.");
    }

    mysqli_stmt_close($stmt);

    // Catat waktu sewa aktual
    $stmt = mysqli_prepare($conn, "
    UPDATE booking_items
    SET
        waktu_mulai_aktual = NOW(),
        waktu_selesai_aktual =
            DATE_ADD(NOW(), INTERVAL durasi_jam HOUR)
    WHERE id_booking_item = ?
    ");

mysqli_stmt_bind_param($stmt, "i", $id_booking_item);

if (!mysqli_stmt_execute($stmt)) {
    throw new Exception("Gagal memperbarui waktu sewa.");
}

mysqli_stmt_close($stmt);

// Ubah status sepeda menjadi disewa
$stmt = mysqli_prepare($conn, "
    UPDATE bikes
    SET status = 'disewa'
    WHERE id_sepeda = ?
");

mysqli_stmt_bind_param($stmt, "i", $item["id_sepeda"]);

if (!mysqli_stmt_execute($stmt)) {
    throw new Exception("Gagal memperbarui status sepeda.");
}

mysqli_stmt_close($stmt);

    // Periksa seluruh item booking
    $stmt = mysqli_prepare($conn, "
        SELECT
            COUNT(*) AS total_item,
            (
                SELECT COUNT(*)
                FROM rental_handovers rh
                JOIN booking_items bi2
                    ON rh.id_booking_item = bi2.id_booking_item
                WHERE bi2.id_booking = ?
            ) AS total_diserahkan
        FROM booking_items
        WHERE id_booking = ?
    ");

    mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_booking);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    // Booking berlangsung setelah seluruh sepeda diserahkan
    if (
        (int)$hasil["total_item"] > 0 &&
        (int)$hasil["total_item"] === (int)$hasil["total_diserahkan"]
    ) {
        $stmt = mysqli_prepare($conn, "
            UPDATE bookings
            SET status = 'berlangsung'
            WHERE id_booking = ?
              AND status = 'dikonfirmasi'
        ");

        mysqli_stmt_bind_param($stmt, "i", $id_booking);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Gagal memperbarui status booking.");
        }

        mysqli_stmt_close($stmt);
    }

    // Catat aktivitas
    $aktivitas = "Serah terima sepeda";
    $detail = "Booking ID " . $id_booking .
        ", item booking ID " . $id_booking_item;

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

    header("Location: ../karyawan/serah_terima.php?status=berhasil");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    if (file_exists($path_penyewa)) {
        unlink($path_penyewa);
    }

    if (file_exists($path_karyawan)) {
        unlink($path_karyawan);
    }

    die("Serah terima gagal: " .
        htmlspecialchars($e->getMessage()));
}
