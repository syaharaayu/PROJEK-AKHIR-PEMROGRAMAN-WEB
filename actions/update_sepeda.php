
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/sepeda.php");
    exit;
}

$id_sepeda = (int) ($_POST["id_sepeda"] ?? 0);
$kode_sepeda = trim($_POST["kode_sepeda"] ?? "");
$nama_sepeda = trim($_POST["nama_sepeda"] ?? "");
$merek = trim($_POST["merek"] ?? "");
$id_kategori = (int) ($_POST["id_kategori"] ?? 0);
$kondisi = trim($_POST["kondisi"] ?? "");
$status = trim($_POST["status"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");

if (
    $id_sepeda <= 0 ||
    $kode_sepeda === "" ||
    $nama_sepeda === "" ||
    $merek === "" ||
    $id_kategori <= 0 ||
    !in_array($kondisi, ["baik", "rusak"], true) ||
    !in_array($status, ["tersedia", "perawatan"], true)
) {
    die("Data sepeda tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Pastikan sepeda yang diedit tersedia
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_sepeda FROM bikes WHERE id_sepeda = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($cek, "i", $id_sepeda);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) === 0) {
        throw new Exception("Data sepeda tidak ditemukan.");
    }

    mysqli_stmt_close($cek);

    // Pastikan kode tidak dipakai sepeda lain
    $cekKode = mysqli_prepare(
        $conn,
        "SELECT id_sepeda FROM bikes
         WHERE kode_sepeda = ? AND id_sepeda != ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($cekKode, "si", $kode_sepeda, $id_sepeda);
    mysqli_stmt_execute($cekKode);
    $hasilKode = mysqli_stmt_get_result($cekKode);

    if (mysqli_num_rows($hasilKode) > 0) {
        throw new Exception("Kode sepeda sudah digunakan sepeda lain.");
    }

    mysqli_stmt_close($cekKode);

    // Pastikan kategori tersedia
    $cekKategori = mysqli_prepare(
        $conn,
        "SELECT id_kategori FROM bike_categories WHERE id_kategori = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($cekKategori, "i", $id_kategori);
    mysqli_stmt_execute($cekKategori);
    $hasilKategori = mysqli_stmt_get_result($cekKategori);

    if (mysqli_num_rows($hasilKategori) === 0) {
        throw new Exception("Kategori sepeda tidak ditemukan.");
    }

    mysqli_stmt_close($cekKategori);

    // Perbarui data sepeda
    $query = "
        UPDATE bikes
        SET id_kategori = ?,
            kode_sepeda = ?,
            nama_sepeda = ?,
            merek = ?,
            kondisi = ?,
            status = ?,
            deskripsi = ?
        WHERE id_sepeda = ?
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param(
        $stmt,
        "issssssi",
        $id_kategori,
        $kode_sepeda,
        $nama_sepeda,
        $merek,
        $kondisi,
        $status,
        $deskripsi,
        $id_sepeda
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui data sepeda.");
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas admin
    $id_user = $_SESSION["id_user"];
    $aktivitas = "Mengubah data sepeda";
    $detail = "Admin mengubah data sepeda " . $kode_sepeda . " - " . $nama_sepeda;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );
    mysqli_stmt_bind_param($log, "iss", $id_user, $aktivitas, $detail);

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/sepeda.php?status=edit_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal mengubah data sepeda: " . htmlspecialchars($e->getMessage()));
}
?>
