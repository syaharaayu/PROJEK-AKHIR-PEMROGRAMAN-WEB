
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/aksesoris.php");
    exit;
}

$id = (int) ($_POST["id_aksesori"] ?? 0);
$nama = trim($_POST["nama_aksesoris"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");
$harga = (float) ($_POST["harga"] ?? -1);
$stok = (int) ($_POST["stok"] ?? -1);
$status = $_POST["status"] ?? "";

$status_valid = ["tersedia", "habis", "nonaktif"];

if (
    $id <= 0 ||
    $nama === "" ||
    $harga < 0 ||
    $stok < 0 ||
    !in_array($status, $status_valid, true)
) {
    die("Data aksesoris tidak valid.");
}

// Ambil stok lama
$stmt = mysqli_prepare(
    $conn,
    "SELECT stok, stok_tersedia
     FROM accessories
     WHERE id_aksesori = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data_lama = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data_lama) {
    die("Aksesoris tidak ditemukan.");
}

// Hitung jumlah aksesoris yang sedang dipinjam
$sedang_dipinjam =
    (int) $data_lama["stok"] -
    (int) $data_lama["stok_tersedia"];

if ($stok < $sedang_dipinjam) {
    die("Stok baru tidak boleh lebih kecil dari jumlah aksesoris yang sedang dipinjam.");
}

$stok_tersedia = $stok - $sedang_dipinjam;

// Update data aksesoris
$query = "
    UPDATE accessories
    SET nama_aksesori = ?,
        deskripsi = ?,
        harga_sewa = ?,
        stok = ?,
        stok_tersedia = ?,
        status = ?
    WHERE id_aksesori = ?
";

$stmt = mysqli_prepare($conn, $query);

mysqli_stmt_bind_param(
    $stmt,
    "ssdiisi",
    $nama,
    $deskripsi,
    $harga,
    $stok,
    $stok_tersedia,
    $status,
    $id
);

if (mysqli_stmt_execute($stmt)) {

    // Catat aktivitas admin
    $id_user = $_SESSION["id_user"];
    $aktivitas = "Mengubah aksesoris";
    $detail = "Aksesoris: " . $nama;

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
            $id_user,
            $aktivitas,
            $detail
        );

        mysqli_stmt_execute($log);
        mysqli_stmt_close($log);
    }

    header("Location: ../admin/aksesoris.php?status=edit_berhasil");
    exit;

} else {
    die("Gagal mengubah aksesoris: " . mysqli_stmt_error($stmt));
}

mysqli_stmt_close($stmt);
