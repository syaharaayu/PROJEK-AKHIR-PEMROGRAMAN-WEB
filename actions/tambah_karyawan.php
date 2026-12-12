
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/pegawai.php");
    exit;
}

$id_user = (int)($_POST["id_user"] ?? 0);
$jabatan = trim($_POST["jabatan"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");
$tanggal_mulai = $_POST["tanggal_mulai_kerja"] ?? "";
$id_admin = (int)$_SESSION["id_user"];

if (
    $id_user <= 0 ||
    $jabatan === "" ||
    $alamat === "" ||
    $tanggal_mulai === ""
) {
    die("Semua data karyawan wajib diisi.");
}

if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai) ||
    !checkdate(
        (int)substr($tanggal_mulai, 5, 2),
        (int)substr($tanggal_mulai, 8, 2),
        (int)substr($tanggal_mulai, 0, 4)
    )
) {
    die("Tanggal mulai kerja tidak valid.");
}

mysqli_begin_transaction($conn);

try {

    // Ambil akun penyewa yang aktif
    $stmt = mysqli_prepare($conn, "
        SELECT id_user
        FROM users
        WHERE id_user = ?
          AND role = 'penyewa'
          AND status = 'aktif'
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);

    $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$akun) {
        throw new Exception("Akun penyewa tidak ditemukan atau tidak aktif.");
    }

    // Pastikan belum terdaftar sebagai pegawai
    $stmt = mysqli_prepare($conn, "
        SELECT id_employee
        FROM employees
        WHERE id_user = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);

    $sudah_terdaftar = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($sudah_terdaftar) {
        throw new Exception("Akun tersebut sudah terdaftar sebagai pegawai.");
    }

    // Masukkan data ke tabel employees
    $stmt = mysqli_prepare($conn, "
        INSERT INTO employees
        (id_user, jabatan, alamat, tanggal_mulai_kerja, status_kerja)
        VALUES (?, ?, ?, ?, 'aktif')
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "isss",
        $id_user,
        $jabatan,
        $alamat,
        $tanggal_mulai
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan data pegawai.");
    }

    mysqli_stmt_close($stmt);

    // Ubah role akun menjadi karyawan
    $stmt = mysqli_prepare($conn, "
        UPDATE users
        SET role = 'karyawan'
        WHERE id_user = ?
          AND role = 'penyewa'
          AND status = 'aktif'
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_user);

    if (
        !mysqli_stmt_execute($stmt) ||
        mysqli_stmt_affected_rows($stmt) !== 1
    ) {
        throw new Exception("Gagal mengubah akun menjadi karyawan.");
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas admin
    $aktivitas = "Menambahkan karyawan";
    $detail = "ID User: " . $id_user . ", Jabatan: " . $jabatan;

    $log = mysqli_prepare($conn, "
        INSERT INTO activity_logs
        (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    if (!$log) {
        throw new Exception("Gagal menyiapkan catatan aktivitas.");
    }

    mysqli_stmt_bind_param(
        $log,
        "iss",
        $id_admin,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas admin.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/pegawai.php?status=tambah_berhasil");
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die("Penambahan pegawai gagal: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
