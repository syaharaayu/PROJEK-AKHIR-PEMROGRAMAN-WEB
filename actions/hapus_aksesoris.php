
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/aksesoris.php");
    exit;
}

$id = (int) ($_POST["id_aksesori"] ?? 0);

if ($id <= 0) {
    die("ID aksesoris tidak valid.");
}

// Ambil data aksesoris
$stmt = mysqli_prepare(
    $conn,
    "SELECT nama_aksesori, stok, stok_tersedia
     FROM accessories
     WHERE id_aksesori = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    die("Aksesoris tidak ditemukan.");
}

// Pastikan tidak ada aksesoris yang sedang dipinjam
if ((int) $data["stok"] !== (int) $data["stok_tersedia"]) {
    die("Aksesoris tidak dapat dihapus karena masih ada yang dipinjam.");
}

// Hapus aksesoris
$stmt = mysqli_prepare(
    $conn,
    "DELETE FROM accessories WHERE id_aksesori = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

if (mysqli_stmt_execute($stmt)) {

    $id_user = $_SESSION["id_user"];
    $aktivitas = "Menghapus aksesoris";
    $detail = "Aksesoris: " . $data["nama_aksesori"];

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if ($log) {
        mysqli_stmt_bind_param($log, "iss", $id_user, $aktivitas, $detail);
        mysqli_stmt_execute($log);
        mysqli_stmt_close($log);
    }

    header("Location: ../admin/aksesoris.php?status=hapus_berhasil");
    exit;

} else {
    die("Gagal menghapus aksesoris: " . mysqli_stmt_error($stmt));
}
