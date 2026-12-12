
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/penyewa.php");
    exit;
}

$id_user = (int) ($_POST["id_user"] ?? 0);
$status = $_POST["status"] ?? "";

if ($id_user <= 0 || !in_array($status, ["aktif", "nonaktif"], true)) {
    die("Data tidak valid.");
}

// Pastikan akun merupakan penyewa
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user FROM users WHERE id_user = ? AND role = 'penyewa'"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    die("Data penyewa tidak ditemukan.");
}

mysqli_stmt_close($stmt);

// Update status akun
$stmt = mysqli_prepare(
    $conn,
    "UPDATE users SET status = ? WHERE id_user = ? AND role = 'penyewa'"
);

mysqli_stmt_bind_param($stmt, "si", $status, $id_user);
mysqli_stmt_execute($stmt);

$id_admin = $_SESSION["id_user"];
$aktivitas = "Mengubah status akun penyewa";
$detail = "ID penyewa: $id_user, status: $status";

$log = mysqli_prepare(
    $conn,
    "INSERT INTO activity_logs (id_user, aktivitas, detail) VALUES (?, ?, ?)"
);

mysqli_stmt_bind_param($log, "iss", $id_admin, $aktivitas, $detail);
mysqli_stmt_execute($log);

mysqli_stmt_close($log);
mysqli_stmt_close($stmt);

header("Location: ../admin/penyewa.php?status=berhasil");
exit;
?>
