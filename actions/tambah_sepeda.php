
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/sepeda.php");
    exit;
}

$kode_sepeda = trim($_POST["kode_sepeda"] ?? "");
$nama_sepeda = trim($_POST["nama_sepeda"] ?? "");
$merek = trim($_POST["merek"] ?? "");
$id_kategori = (int) ($_POST["id_kategori"] ?? 0);
$kondisi = trim($_POST["kondisi"] ?? "");
$status = trim($_POST["status"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");

if (
    $kode_sepeda === "" ||
    $nama_sepeda === "" ||
    $merek === "" ||
    $id_kategori <= 0 ||
    !in_array($kondisi, ["baik", "rusak"], true) ||
    !in_array($status, ["tersedia", "perawatan"], true)
) {
    die("Data sepeda tidak valid. Silakan periksa kembali form.");
}

mysqli_begin_transaction($conn);

try {
    // Pastikan kode sepeda belum digunakan
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_sepeda FROM bikes WHERE kode_sepeda = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($cek, "s", $kode_sepeda);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) > 0) {
        throw new Exception("Kode sepeda sudah digunakan.");
    }

    mysqli_stmt_close($cek);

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

    // Simpan data sepeda
    $query = "
        INSERT INTO bikes
        (id_kategori, kode_sepeda, nama_sepeda, merek, kondisi, status, deskripsi)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param(
        $stmt,
        "issssss",
        $id_kategori,
        $kode_sepeda,
        $nama_sepeda,
        $merek,
        $kondisi,
        $status,
        $deskripsi
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan data sepeda.");
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas admin
    $id_user = $_SESSION["id_user"];
    $aktivitas = "Menambahkan sepeda";
    $detail = "Admin menambahkan sepeda " . $kode_sepeda . " - " . $nama_sepeda;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail) VALUES (?, ?, ?)"
    );
    mysqli_stmt_bind_param($log, "iss", $id_user, $aktivitas, $detail);

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/sepeda.php?status=tambah_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal menambahkan sepeda: " . htmlspecialchars($e->getMessage()));
}
?>
