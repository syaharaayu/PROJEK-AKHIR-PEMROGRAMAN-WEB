
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/aksesoris.php");
    exit;
}

$nama = trim($_POST["nama_aksesoris"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");
$harga = (float) ($_POST["harga"] ?? 0);
$stok = (int) ($_POST["stok"] ?? 0);

if ($nama === "" || $harga < 0 || $stok < 0) {
    die("Data aksesoris tidak valid.");
}

$query = "
    INSERT INTO accessories
    (nama_aksesori, deskripsi, harga_sewa, stok, stok_tersedia, status)
    VALUES (?, ?, ?, ?, ?, 'tersedia')
";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param(
    $stmt,
    "ssdii",
    $nama,
    $deskripsi,
    $harga,
    $stok,
    $stok
);

if (mysqli_stmt_execute($stmt)) {
    $id_user = $_SESSION["id_user"];
    $aktivitas = "Menambahkan aksesoris";
    $detail = "Aksesoris: " . $nama;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail) VALUES (?, ?, ?)"
    );

    if ($log) {
        mysqli_stmt_bind_param($log, "iss", $id_user, $aktivitas, $detail);
        mysqli_stmt_execute($log);
        mysqli_stmt_close($log);
    }

    header("Location: ../admin/aksesoris.php?status=tambah_berhasil");
    exit;
}

die("Gagal menambahkan aksesoris: " . mysqli_stmt_error($stmt));
