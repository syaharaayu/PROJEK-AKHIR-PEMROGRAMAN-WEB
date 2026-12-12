
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");
date_default_timezone_set("Asia/Jakarta");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../penyewa/form_pemesanan.php");
    exit;
}

$id_user = (int)$_SESSION["id_user"];
$id_sepeda = (int)($_POST["id_sepeda"] ?? 0);
$jenis_pengambilan = $_POST["jenis_pengambilan"] ?? "";
$tanggal = trim($_POST["tanggal_pengambilan"] ?? "");
$jam = trim($_POST["jam_pengambilan"] ?? "");
$durasi = (int)($_POST["durasi_jam"] ?? 0);
$id_terms = (int)($_POST["id_terms"] ?? 0);
$persetujuan = $_POST["persetujuan_terms"] ?? "";

if (
    $id_sepeda <= 0 ||
    !in_array($jenis_pengambilan, ["sekarang", "nanti"], true) ||
    $durasi < 1 ||
    $tanggal === "" ||
    $jam === "" ||
    $id_terms <= 0 ||
    $persetujuan !== "1"
) {
    die("Data pemesanan tidak valid atau belum lengkap.");
}

// Validasi tanggal dan jam
$mulai = DateTime::createFromFormat("!Y-m-d H:i", $tanggal . " " . $jam);

if (
    !$mulai ||
    $mulai->format("Y-m-d H:i") !== $tanggal . " " . $jam
) {
    die("Format tanggal atau jam tidak valid.");
}

$sekarang = new DateTime();

if ($mulai <= $sekarang) {
    die("Waktu pengambilan harus setelah waktu sekarang.");
}

// Ambil pengaturan
$result = mysqli_query($conn, "
    SELECT nama_setting, nilai_setting
    FROM rental_settings
    WHERE nama_setting IN (
        'maksimal_durasi_sewa',
        'maksimal_pemesanan_awal',
        'batas_pembayaran'
    )
");

if (!$result) {
    die("Gagal membaca pengaturan rental.");
}

$settings = [];

while ($row = mysqli_fetch_assoc($result)) {
    $settings[$row["nama_setting"]] = (int)$row["nilai_setting"];
}

$maksimal_durasi = $settings["maksimal_durasi_sewa"] ?? 15;
$maksimal_pemesanan = $settings["maksimal_pemesanan_awal"] ?? 7;
$batas_menit = $settings["batas_pembayaran"] ?? 60;

if ($durasi > $maksimal_durasi) {
    die("Durasi sewa maksimal $maksimal_durasi jam.");
}

if ($jenis_pengambilan === "sekarang") {
    if ($tanggal !== $sekarang->format("Y-m-d")) {
        die("Ambil Sekarang hanya berlaku untuk hari ini.");
    }
} else {
    $batas = (clone $sekarang)->modify("+$maksimal_pemesanan days");

    if ($mulai > $batas) {
        die("Pemesanan maksimal $maksimal_pemesanan hari sebelumnya.");
    }
}

// Hitung waktu selesai
$selesai = clone $mulai;
$selesai->modify("+$durasi hours");

if ($selesai->format("Y-m-d") !== $tanggal) {
    die("Pengembalian harus dilakukan pada hari yang sama.");
}

$waktu_mulai = $mulai->format("Y-m-d H:i:s");
$waktu_selesai = $selesai->format("Y-m-d H:i:s");

// Validasi hari libur
$stmt = mysqli_prepare($conn, "
    SELECT alasan
    FROM closed_dates
    WHERE tanggal = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "s", $tanggal);
mysqli_stmt_execute($stmt);
$libur = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($libur) {
    die("Rental libur pada tanggal tersebut. " .
        htmlspecialchars($libur["alasan"] ?? ""));
}

// Validasi jam operasional
$daftar_hari = [
    "Monday" => "senin",
    "Tuesday" => "selasa",
    "Wednesday" => "rabu",
    "Thursday" => "kamis",
    "Friday" => "jumat",
    "Saturday" => "sabtu",
    "Sunday" => "minggu"
];

$hari = $daftar_hari[$mulai->format("l")] ?? "";

$stmt = mysqli_prepare($conn, "
    SELECT jam_buka, jam_tutup, status_buka
    FROM operating_hours
    WHERE hari = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "s", $hari);
mysqli_stmt_execute($stmt);
$jadwal = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$jadwal || (int)$jadwal["status_buka"] !== 1) {
    die("Rental tidak beroperasi pada hari tersebut.");
}

$jam_mulai = $mulai->format("H:i:s");
$jam_selesai = $selesai->format("H:i:s");

if (
    $jam_mulai < $jadwal["jam_buka"] ||
    $jam_mulai >= $jadwal["jam_tutup"] ||
    $jam_selesai > $jadwal["jam_tutup"]
) {
    die("Waktu sewa harus berada dalam jam operasional " .
        $jadwal["jam_buka"] . " sampai " . $jadwal["jam_tutup"] . ".");
}

$batas_pembayaran = (clone $sekarang)
    ->modify("+$batas_menit minutes")
    ->format("Y-m-d H:i:s");

mysqli_begin_transaction($conn);

try {

    // Pastikan syarat ketentuan masih aktif
    $stmt = mysqli_prepare($conn, "
        SELECT id_terms
        FROM terms_versions
        WHERE id_terms = ?
          AND status = 'aktif'
        FOR UPDATE
    ");
    mysqli_stmt_bind_param($stmt, "i", $id_terms);
    mysqli_stmt_execute($stmt);
    $terms = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$terms) {
        throw new Exception("Syarat dan ketentuan sudah tidak aktif.");
    }

    // Kunci data sepeda dan tarif
    $stmt = mysqli_prepare($conn, "
        SELECT
            b.id_sepeda,
            b.status,
            b.kondisi,
            cr.harga_per_jam,
            cr.jumlah_deposit
        FROM bikes b
        INNER JOIN category_rates cr
            ON b.id_kategori = cr.id_kategori
        WHERE b.id_sepeda = ?
          AND b.status = 'tersedia'
          AND b.kondisi = 'baik'
          AND cr.status = 'aktif'
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_sepeda);
    mysqli_stmt_execute($stmt);
    $sepeda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$sepeda) {
        throw new Exception("Sepeda tidak tersedia atau tarif tidak aktif.");
    }

    // Periksa bentrok waktu pemesanan
    $stmt = mysqli_prepare($conn, "
        SELECT COUNT(*) AS jumlah
        FROM booking_items bi
        INNER JOIN bookings b
            ON bi.id_booking = b.id_booking
        WHERE bi.id_sepeda = ?
          AND b.status IN (
              'menunggu_pembayaran',
              'dikonfirmasi',
              'berlangsung'
          )
          AND (
              b.status <> 'menunggu_pembayaran'
              OR b.batas_pembayaran > NOW()
          )
          AND b.waktu_mulai < ?
          AND b.waktu_selesai > ?
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_sepeda,
        $waktu_selesai,
        $waktu_mulai
    );

    mysqli_stmt_execute($stmt);
    $bentrok = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ((int)$bentrok["jumlah"] > 0) {
        throw new Exception("Sepeda sudah dipesan pada waktu tersebut.");
    }

    // Hitung harga dari database
    $harga = (float)$sepeda["harga_per_jam"];
    $deposit = (float)$sepeda["jumlah_deposit"];
    $subtotal = $harga * $durasi;

    // Buat kode booking
    $kode_booking = "SVR-" . date("YmdHis") . "-" .
        strtoupper(bin2hex(random_bytes(3)));

    // Simpan booking
    $stmt = mysqli_prepare($conn, "
        INSERT INTO bookings (
            kode_booking,
            id_user,
            batas_pembayaran,
            waktu_mulai,
            waktu_selesai,
            jenis_pengambilan,
            total_harga,
            total_deposit,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_pembayaran')
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "sissssdd",
        $kode_booking,
        $id_user,
        $batas_pembayaran,
        $waktu_mulai,
        $waktu_selesai,
        $jenis_pengambilan,
        $subtotal,
        $deposit
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan booking.");
    }

    mysqli_stmt_close($stmt);
    $id_booking = mysqli_insert_id($conn);

    // Simpan detail sepeda
    $stmt = mysqli_prepare($conn, "
        INSERT INTO booking_items (
            id_booking,
            id_sepeda,
            durasi_jam,
            harga_sewa,
            subtotal,
            deposit
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iiiddd",
        $id_booking,
        $id_sepeda,
        $durasi,
        $harga,
        $subtotal,
        $deposit
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan detail sepeda.");
    }

    mysqli_stmt_close($stmt);

    // Simpan persetujuan ketentuan
    $disetujui = 1;

    $stmt = mysqli_prepare($conn, "
        INSERT INTO booking_consents (
            id_booking,
            id_terms,
            disetujui,
            waktu_persetujuan
        )
        VALUES (?, ?, ?, NOW())
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $id_booking,
        $id_terms,
        $disetujui
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan persetujuan.");
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas
    $aktivitas = "Membuat pemesanan sepeda";
    $detail = "Booking: " . $kode_booking;

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_user,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: ../penyewa/detail_booking.php?id=" . $id_booking);
    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    die("Pemesanan gagal: " .
        htmlspecialchars($e->getMessage()));
}
