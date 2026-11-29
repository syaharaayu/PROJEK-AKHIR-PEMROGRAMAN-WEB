
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/hari_libur.php");
    exit;
}

$id = (int) ($_POST["id_libur"] ?? 0);

if ($id <= 0) {
    die("ID hari libur tidak valid.");
}

// Ambil data sebelum dihapus
$stmt = mysqli_prepare(
    $conn,
    "SELECT tanggal, alasan FROM closed_dates WHERE id_libur = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$libur = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$libur) {
    die("Data hari libur tidak ditemukan.");
}

// Hapus data
$hapus = mysqli_prepare(
    $conn,
    "DELETE FROM closed_dates WHERE id_libur = ?"
);

mysqli_stmt_bind_param($hapus, "i", $id);

if (mysqli_stmt_execute($hapus)) {

    $id_admin = $_SESSION["id_user"];
    $aktivitas = "Menghapus hari libur";
    $detail = "Tanggal: " . $libur["tanggal"];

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

    header("Location: ../admin/hari_libur.php?status=hapus_berhasil");
    exit;

} else {
    die("Gagal menghapus hari libur: " . mysqli_error($conn));
}

mysqli_stmt_close($hapus);
