
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");

$id_booking = (int)($_GET["id_booking"] ?? 0);
$id_user = (int)$_SESSION["id_user"];

if ($id_booking <= 0) {
    die("ID pemesanan tidak valid.");
}

$query = "
    SELECT id_booking, kode_booking, total_harga,
           total_deposit, status
    FROM bookings
    WHERE id_booking = ? AND id_user = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
mysqli_stmt_execute($stmt);

$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$booking) {
    die("Pemesanan tidak ditemukan.");
}

$query = "
    SELECT id_payment
    FROM payments
    WHERE id_booking = ? AND status = 'berhasil'
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_booking);
mysqli_stmt_execute($stmt);

$sudah_dibayar = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
mysqli_stmt_close($stmt);

$query = "
    SELECT id_payment, metode_pembayaran, kode_referensi,
           jumlah_bayar, status, bukti_pembayaran
    FROM payments
    WHERE id_booking = ? AND status = 'menunggu'
    ORDER BY id_payment DESC
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_booking);
mysqli_stmt_execute($stmt);

$pembayaran_menunggu = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$total_tagihan = (float)$booking["total_harga"]
               + (float)$booking["total_deposit"];

function rupiahPembayaran($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pembayaran - SaVi Ride</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 45px 18px;
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #eaf4ff, #fff0f6, #f5f1ff);
    color: #34445d;
    min-height: 100vh;
}

.container {
    max-width: 680px;
    margin: auto;
    padding: 38px;
    background: #fff;
    border-radius: 25px;
    box-shadow: 0 12px 40px rgba(116,139,190,.13);
    border: 1px solid #f2eaf4;
    position: relative;
    overflow: hidden;
}

.container::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 8px;
    background: linear-gradient(90deg,#91c8ff,#f5a9c9,#b8a5f5);
}

.back {
    display: inline-block;
    margin-bottom: 22px;
    color: #356da9;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

.back:hover {
    color: #d66f9a;
}

h1 {
    margin: 0;
    color: #356da9;
    font-size: 27px;
    font-weight: 800;
}

.subtitle {
    margin-top: 7px;
    color: #687b96;
    font-size: 13px;
    font-weight: 500;
}

h3 {
    margin-top: 30px;
    margin-bottom: 13px;
    color: #356da9;
    font-size: 16px;
    font-weight: 800;
}

.detail {
    padding: 20px;
    background: linear-gradient(135deg,#f0f7ff,#fff4f8);
    border: 1px solid #e9eaf8;
    border-radius: 17px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 12px 0;
    border-bottom: 1px dashed #e1dfea;
    font-size: 13px;
}

.detail-row span {
    color: #526783;
    font-weight: 700;
}

.detail-row strong {
    color: #3f5f87;
    font-weight: 800;
    text-align: right;
    overflow-wrap: anywhere;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-row.total {
    margin-top: 8px;
    padding: 16px;
    background: #ffeaf2;
    border-radius: 12px;
    border: none;
}

.detail-row.total span,
.detail-row.total strong {
    color: #bd4f80;
    font-size: 16px;
    font-weight: 800;
}

.status {
    padding: 16px 18px;
    background: #eef6ff;
    border-left: 4px solid #91bff0;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.9;
    color: #365b85;
    font-weight: 700;
}

.status.success {
    background: #fff0f6;
    border-left-color: #ed9cbe;
    color: #a94370;
}

label {
    display: block;
    margin: 17px 0 8px;
    font-size: 13px;
    font-weight: 700;
    color: #3f648e;
}

input,
select {
    width: 100%;
    padding: 13px 15px;
    border: 1.5px solid #dce7f5;
    border-radius: 12px;
    background: #fafdff;
    color: #405c7d;
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    font-weight: 600;
    outline: none;
    transition: .3s;
}

input:focus,
select:focus {
    border-color: #e9a5c3;
    background: #fffafd;
    box-shadow: 0 0 0 4px rgba(245,169,201,.13);
}

input[type="file"] {
    background: #fff5f9;
    border-color: #f3d5e3;
    cursor: pointer;
}

.upload-group {
    display: none;
    margin-top: 8px;
    padding: 17px;
    background: #fff5f9;
    border: 1px dashed #edb1ca;
    border-radius: 14px;
}

.upload-group small {
    display: block;
    margin-top: 9px;
    color: #8b7181;
    font-size: 11px;
    line-height: 1.7;
}

button {
    width: 100%;
    margin-top: 25px;
    padding: 15px;
    border: none;
    border-radius: 13px;
    background: linear-gradient(100deg,#83b9ee,#e99fbe);
    color: #fff;
    font-family: 'Poppins', sans-serif;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(197,151,190,.22);
    transition: .3s;
}

button:hover {
    transform: translateY(-2px);
    box-shadow: 0 9px 20px rgba(197,151,190,.3);
}

.info {
    margin-top: 20px;
    padding: 16px;
    background: #fff2f7;
    border: 1px solid #f8dce8;
    border-radius: 13px;
    color: #965875;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.8;
}

.footer {
    margin-top: 28px;
    text-align: center;
    color: #526783;
    font-size: 11px;
    font-weight: 700;
}

@media(max-width:600px) {
    body {
        padding: 22px 12px;
    }

    .container {
        padding: 27px 20px;
        border-radius: 20px;
    }

    h1 {
        font-size: 22px;
    }

    .detail-row {
        font-size: 12px;
    }

    .detail-row.total span,
    .detail-row.total strong {
        font-size: 14px;
    }
}
</style>
</head>

<body>

<div class="container">

    <a class="back" href="riwayat.php">
        &larr; Kembali ke Riwayat
    </a>

    <h1>Pembayaran Penyewaan</h1>
    <p class="subtitle">Selesaikan pembayaran sewa sepeda SaVi Ride.</p>

    <?php if (isset($_GET["status"]) && $_GET["status"] === "terkirim"): ?>
        <div class="status success">
            Pengajuan pembayaran berhasil dikirim.
            Silakan menunggu verifikasi admin.
        </div>
    <?php endif; ?>

    <h3>Rincian Tagihan</h3>

    <div class="detail">
        <div class="detail-row">
            <span>Kode Booking</span>
            <strong><?= htmlspecialchars($booking["kode_booking"]); ?></strong>
        </div>

        <div class="detail-row">
            <span>Biaya Sewa</span>
            <strong><?= rupiahPembayaran($booking["total_harga"]); ?></strong>
        </div>

        <div class="detail-row">
            <span>Deposit</span>
            <strong><?= rupiahPembayaran($booking["total_deposit"]); ?></strong>
        </div>

        <div class="detail-row total">
            <span>Total Tagihan</span>
            <strong><?= rupiahPembayaran($total_tagihan); ?></strong>
        </div>
    </div>

    <h3>Status Booking</h3>

    <p class="status">
        <?= htmlspecialchars($booking["status"]); ?>
    </p>

    <?php if ($sudah_dibayar): ?>

        <div class="status success">
            Pembayaran untuk pemesanan ini sudah berhasil.
        </div>

    <?php elseif ($pembayaran_menunggu): ?>

        <div class="status">
            Pengajuan pembayaran sudah dikirim dan sedang menunggu verifikasi.
            <br>
            Metode:
            <?= htmlspecialchars($pembayaran_menunggu["metode_pembayaran"]); ?>
            <br>
            Jumlah:
            <?= rupiahPembayaran($pembayaran_menunggu["jumlah_bayar"]); ?>
        </div>

    <?php elseif ($booking["status"] !== "menunggu_pembayaran"): ?>

        <div class="status">
            Pemesanan ini tidak sedang menunggu pembayaran.
        </div>

    <?php else: ?>

        <h3>Pilih Metode Pembayaran</h3>

        <form
            action="../actions/kirim_pembayaran.php"
            method="POST"
            enctype="multipart/form-data"
        >
            <input
                type="hidden"
                name="id_booking"
                value="<?= (int)$booking["id_booking"]; ?>"
            >

            <label for="metode_pembayaran">Metode Pembayaran</label>

            <select name="metode_pembayaran" id="metode_pembayaran" required>
                <option value="">-- Pilih Metode --</option>
                <option value="tunai">Tunai</option>
                <option value="transfer">Transfer</option>
                <option value="qris">QRIS</option>
            </select>

            <div class="upload-group" id="uploadGroup">
                <label for="bukti_pembayaran">Unggah Bukti Pembayaran</label>

                <input
                    type="file"
                    name="bukti_pembayaran"
                    id="bukti_pembayaran"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small>
                    Format JPG, JPEG, PNG, atau WEBP.
                    Maksimal ukuran file akan diperiksa oleh sistem.
                </small>
            </div>

            <label for="kode_referensi">
                Kode Referensi (jika ada)
            </label>

            <input
                type="text"
                name="kode_referensi"
                id="kode_referensi"
                maxlength="100"
                placeholder="Masukkan kode referensi jika tersedia"
            >

            <button type="submit">Kirim Data Pembayaran</button>
        </form>

        <div class="info">
            Pembayaran transfer dan QRIS wajib menyertakan bukti pembayaran.
            Pembayaran tunai tidak memerlukan unggahan bukti.
            Semua pengajuan akan menunggu verifikasi admin.
        </div>

    <?php endif; ?>

    <div class="footer">
        SaVi Ride - Padang Bike Rental
    </div>

</div>

<script>
const metodePembayaran = document.getElementById("metode_pembayaran");
const uploadGroup = document.getElementById("uploadGroup");
const buktiPembayaran = document.getElementById("bukti_pembayaran");

if (metodePembayaran) {
    metodePembayaran.addEventListener("change", function () {
        const perluBukti = ["transfer", "qris"].includes(this.value);

        uploadGroup.style.display = perluBukti ? "block" : "none";
        buktiPembayaran.required = perluBukti;

        if (!perluBukti) {
            buktiPembayaran.value = "";
        }
    });
}
</script>

</body>
</html>
