
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/karyawan.php");
    exit;
}

$id_user = (int) ($_POST["id_user"] ?? 0);
$jabatan = trim($_POST["jabatan"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");
$tanggal_mulai = $_POST["tanggal_mulai_kerja"] ?? "";

if (
    $id_user <= 0 ||
    $jabatan === "" ||
    $alamat === "" ||
    $tanggal_mulai === ""
) {
    die("Semua data karyawan wajib diisi.");
}

// Pastikan akun merupakan akun karyawan yang aktif
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user FROM users
     WHERE id_user = ? AND role = 'karyawan' AND status = 'aktif'"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$akun = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$akun) {
    die("Akun karyawan tidak ditemukan atau tidak aktif.");
}

// Pastikan akun belum terdaftar sebagai karyawan
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_employee FROM employees WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$sudah_terdaftar = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if ($sudah_terdaftar) {
    die("Akun tersebut sudah terdaftar sebagai karyawan.");
}

// Simpan data karyawan
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO employees
    (id_user, jabatan, alamat, tanggal_mulai_kerja, status_kerja)
    VALUES (?, ?, ?, ?, 'aktif')"
);

mysqli_stmt_bind_param(
    $stmt,
    "isss",
    $id_user,
    $jabatan,
    $alamat,
    $tanggal_mulai
);

if (mysqli_stmt_execute($stmt)) {

    $id_admin = $_SESSION["id_user"];
    $aktivitas = "Menambahkan karyawan";
    $detail = "Jabatan: " . $jabatan;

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

    header("Location: ../admin/karyawan.php?status=tambah_berhasil");
    exit;

} else {
    die("Gagal menambahkan karyawan: " . mysqli_stmt_error($stmt));
}

mysqli_stmt_close($stmt);
