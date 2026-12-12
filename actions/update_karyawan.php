
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/karyawan.php");
    exit;
}

$id = (int) ($_POST["id_employee"] ?? 0);
$jabatan = trim($_POST["jabatan"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");
$tanggal_mulai = $_POST["tanggal_mulai_kerja"] ?? "";
$status = $_POST["status_kerja"] ?? "";

$status_valid = ["aktif", "nonaktif"];

if (
    $id <= 0 ||
    $jabatan === "" ||
    $alamat === "" ||
    $tanggal_mulai === "" ||
    !in_array($status, $status_valid, true)
) {
    die("Data karyawan tidak valid.");
}

$stmt = mysqli_prepare(
    $conn,
    "UPDATE employees
     SET jabatan = ?,
         alamat = ?,
         tanggal_mulai_kerja = ?,
         status_kerja = ?
     WHERE id_employee = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "ssssi",
    $jabatan,
    $alamat,
    $tanggal_mulai,
    $status,
    $id
);

if (mysqli_stmt_execute($stmt)) {

    $id_admin = $_SESSION["id_user"];
    $aktivitas = "Mengubah data karyawan";
    $detail = "ID Karyawan: " . $id;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs
        (id_user, aktivitas, detail)
        VALUES (?, ?, ?)"
    );

    if ($log) {
        mysqli_stmt_bind_param(
            $log,
            "iss",
            $id_admin,
            $aktivitas,
            $detail
        );

        mysqli_stmt_execute($log);
        mysqli_stmt_close($log);
    }

    header("Location: ../admin/karyawan.php?status=edit_berhasil");
    exit;

} else {
    die("Gagal mengubah data karyawan: " . mysqli_stmt_error($stmt));
}

mysqli_stmt_close($stmt);
