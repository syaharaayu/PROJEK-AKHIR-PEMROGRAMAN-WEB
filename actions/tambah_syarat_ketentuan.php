
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/syarat_ketentuan.php");
    exit;
}

$versi = trim($_POST["versi"] ?? "");
$isi_ketentuan = trim($_POST["isi_ketentuan"] ?? "");
$status = $_POST["status"] ?? "";

if (
    $versi === "" ||
    $isi_ketentuan === "" ||
    !in_array($status, ["aktif", "nonaktif"], true)
) {
    die("Data syarat dan ketentuan tidak valid.");
}

// Pastikan versi belum pernah digunakan
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_terms FROM terms_versions WHERE versi = ?"
);

mysqli_stmt_bind_param($stmt, "s", $versi);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) > 0) {
    die("Versi ketentuan tersebut sudah digunakan.");
}

mysqli_stmt_close($stmt);

// Jika versi baru aktif, nonaktifkan versi aktif sebelumnya
mysqli_begin_transaction($conn);

try {
    if ($status === "aktif") {
        mysqli_query(
            $conn,
            "UPDATE terms_versions SET status = 'nonaktif' WHERE status = 'aktif'"
        );
    }

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO terms_versions (versi, isi_ketentuan, status) VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sss",
        $versi,
        $isi_ketentuan,
        $status
    );

    mysqli_stmt_execute($stmt);

    $id_admin = $_SESSION["id_user"];
    $aktivitas = "Menambahkan syarat dan ketentuan";
    $detail = "Versi ketentuan: " . $versi;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail) VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param($log, "iss", $id_admin, $aktivitas, $detail);
    mysqli_stmt_execute($log);

    mysqli_commit($conn);

    mysqli_stmt_close($log);
    mysqli_stmt_close($stmt);

    header("Location: ../admin/syarat_ketentuan.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal menyimpan ketentuan: " . $e->getMessage());
}
?>
