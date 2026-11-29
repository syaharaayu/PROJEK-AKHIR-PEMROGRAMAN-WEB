
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/hari_libur.php");
    exit;
}

$tanggal = $_POST["tanggal"] ?? "";
$alasan = trim($_POST["alasan"] ?? "");

$format_tanggal = DateTime::createFromFormat("Y-m-d", $tanggal);

if (
    !$format_tanggal ||
    $format_tanggal->format("Y-m-d") !== $tanggal ||
    $alasan === ""
) {
    die("Tanggal atau alasan hari libur tidak valid.");
}

// Periksa apakah tanggal sudah terdaftar
$cek = mysqli_prepare(
    $conn,
    "SELECT id_libur FROM closed_dates WHERE tanggal = ?"
);

mysqli_stmt_bind_param($cek, "s", $tanggal);
mysqli_stmt_execute($cek);

$hasil = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($hasil) > 0) {
    die("Tanggal tersebut sudah terdaftar sebagai hari libur.");
}

mysqli_stmt_close($cek);

// Simpan hari libur
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO closed_dates (tanggal, alasan) VALUES (?, ?)"
);

mysqli_stmt_bind_param($stmt, "ss", $tanggal, $alasan);

if (mysqli_stmt_execute($stmt)) {

    $id_admin = $_SESSION["id_user"];
    $aktivitas = "Menambahkan hari libur";
    $detail = "Tanggal: " . $tanggal . ", Alasan: " . $alasan;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if ($log) {
        mysqli_stmt_bind_param($log, "iss", $id_admin, $aktivitas, $detail);
        mysqli_stmt_execute($log);
        mysqli_stmt_close($log);
    }

    header("Location: ../admin/hari_libur.php?status=tambah_berhasil");
    exit;

} else {
    die("Gagal menambahkan hari libur: " . mysqli_error($conn));
}

mysqli_stmt_close($stmt);
