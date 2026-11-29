
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/tarif.php");
    exit;
}

$id_tarif = (int) ($_POST["id_tarif"] ?? 0);
$harga_per_jam = $_POST["harga_per_jam"] ?? "";
$jumlah_deposit = $_POST["jumlah_deposit"] ?? "";
$status = $_POST["status"] ?? "";

if (
    $id_tarif <= 0 ||
    !is_numeric($harga_per_jam) ||
    !is_numeric($jumlah_deposit) ||
    $harga_per_jam < 0 ||
    $jumlah_deposit < 0 ||
    !in_array($status, ["aktif", "nonaktif"], true)
) {
    die("Data tarif tidak valid.");
}

$query = "
    UPDATE category_rates
    SET harga_per_jam = ?,
        jumlah_deposit = ?,
        status = ?
    WHERE id_tarif = ?
";

$stmt = mysqli_prepare($conn, $query);

mysqli_stmt_bind_param(
    $stmt,
    "ddsi",
    $harga_per_jam,
    $jumlah_deposit,
    $status,
    $id_tarif
);

if (!mysqli_stmt_execute($stmt)) {
    die("Gagal memperbarui tarif: " . mysqli_stmt_error($stmt));
}

$id_user = $_SESSION["id_user"];
$aktivitas = "Mengubah tarif sewa";
$detail = "ID tarif: " . $id_tarif;

$log = mysqli_prepare(
    $conn,
    "INSERT INTO activity_logs (id_user, aktivitas, detail) VALUES (?, ?, ?)"
);

mysqli_stmt_bind_param($log, "iss", $id_user, $aktivitas, $detail);
mysqli_stmt_execute($log);

mysqli_stmt_close($log);
mysqli_stmt_close($stmt);

header("Location: ../admin/tarif.php?status=berhasil");
exit;
?>
