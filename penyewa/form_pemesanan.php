
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");
date_default_timezone_set("Asia/Jakarta");

// ID sepeda dari katalog
$id_sepeda_dipilih = isset($_GET['id_sepeda'])
    ? (int) $_GET['id_sepeda']
    : 0;

// 1. Mengambil data sepeda tersedia
$query = "
    SELECT
        b.id_sepeda,
        b.nama_sepeda,
        b.kode_sepeda,
        bc.nama_kategori,
        cr.harga_per_jam,
        cr.jumlah_deposit
    FROM bikes b
    INNER JOIN bike_categories bc
        ON b.id_kategori = bc.id_kategori
    INNER JOIN category_rates cr
        ON bc.id_kategori = cr.id_kategori
    WHERE b.status = 'tersedia'
      AND b.kondisi = 'baik'
      AND cr.status = 'aktif'
    ORDER BY b.nama_sepeda ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data sepeda: " . mysqli_error($conn));
}

// 2. Mengambil jam operasional
$jadwal = [];

$query_jadwal = "
    SELECT hari, jam_buka, jam_tutup, status_buka
    FROM operating_hours
";

$result_jadwal = mysqli_query($conn, $query_jadwal);

if (!$result_jadwal) {
    die("Gagal mengambil jam operasional: " . mysqli_error($conn));
}

while ($row = mysqli_fetch_assoc($result_jadwal)) {
    // Pastikan semua nama hari menjadi huruf kecil
    $nama_hari = strtolower(trim($row['hari']));

    $jadwal[$nama_hari] = [
        'jam_buka' => substr($row['jam_buka'], 0, 5),
        'jam_tutup' => substr($row['jam_tutup'], 0, 5),
        'status_buka' => (int) $row['status_buka']
    ];
}

// 3. Mengambil hari libur
$tanggal_libur = [];

$query_libur = "
    SELECT tanggal, alasan
    FROM closed_dates
    WHERE tanggal >= CURDATE()
";

$result_libur = mysqli_query($conn, $query_libur);

if (!$result_libur) {
    die("Gagal mengambil data hari libur: " . mysqli_error($conn));
}

while ($row = mysqli_fetch_assoc($result_libur)) {
    $tanggal_libur[$row['tanggal']] = $row['alasan'];
}

// 4. Mengambil pengaturan rental
$pengaturan = [];

$query_pengaturan = "
    SELECT nama_setting, nilai_setting
    FROM rental_settings
";

$result_pengaturan = mysqli_query($conn, $query_pengaturan);

if (!$result_pengaturan) {
    die("Gagal mengambil pengaturan rental: " . mysqli_error($conn));
}

while ($row = mysqli_fetch_assoc($result_pengaturan)) {
    $pengaturan[$row['nama_setting']] = $row['nilai_setting'];
}

$maksimal_hari = (int) ($pengaturan['maksimal_pemesanan_awal'] ?? 7);
$maksimal_durasi = (int) ($pengaturan['maksimal_durasi_sewa'] ?? 15);

$hari_ini = date('Y-m-d');

$tanggal_maksimal = date(
    'Y-m-d',
    strtotime("+$maksimal_hari days")
);

// 5. Mengambil syarat dan ketentuan aktif
$query_terms = "
    SELECT id_terms, versi, isi_ketentuan
    FROM terms_versions
    WHERE status = 'aktif'
    ORDER BY tanggal_dibuat DESC, id_terms DESC
    LIMIT 1
";

$result_terms = mysqli_query($conn, $query_terms);

if (!$result_terms) {
    die("Gagal mengambil syarat dan ketentuan: " . mysqli_error($conn));
}

$terms = mysqli_fetch_assoc($result_terms);

function rupiah($angka) {
    return "Rp" . number_format((float) $angka, 0, ",", ".");
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Form Pemesanan - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --blue: #4384d1;
            --blue-dark: #2868b5;
            --pink: #e88eae;
            --pink-soft: #fff0f5;
            --ink: #26364b;
            --muted: #7b8798;
            --line: #e7edf5;
            --white: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 34px 18px 50px;
            font-family: "Poppins", "Segoe UI", Arial, sans-serif;
            color: var(--ink);
            background:
                radial-gradient(ellipse at 8% 8%, rgba(116,174,235,.25), transparent 34%),
                radial-gradient(ellipse at 92% 12%, rgba(239,164,192,.28), transparent 34%),
                linear-gradient(135deg, #edf5ff 0%, #f8f7fc 52%, #fff0f5 100%);
        }

        .page-wrap {
            width: min(100%, 1040px);
            margin: 0 auto;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin: 0 auto 25px;
            padding: 15px 22px;
            background: rgba(255,255,255,.86);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 18px;
            box-shadow: 0 8px 28px rgba(52,87,130,.07);
            backdrop-filter: blur(10px);
        }

        .brand {
            color: var(--blue);
            font-size: 27px;
            font-weight: 850;
            letter-spacing: -1.4px;
            text-decoration: none;
        }

        .brand span {
            color: var(--pink);
        }

        .brand-caption {
            display: block;
            margin-top: -3px;
            color: #8a96a7;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .back-link {
            color: var(--blue-dark);
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 30px;
            background: #edf5ff;
            transition: .2s ease;
        }

        .back-link:hover {
            background: #e2efff;
        }

        .intro {
            text-align: center;
            margin: 30px 0 24px;
        }

        .eyebrow {
            margin: 0 0 9px;
            color: var(--pink);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2.2px;
            text-transform: uppercase;
        }

        h1 {
            margin: 0;
            color: #2f659f;
            font-size: clamp(27px, 4vw, 38px);
            line-height: 1.2;
            letter-spacing: -.8px;
        }

        .intro p {
            max-width: 590px;
            margin: 12px auto 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .booking-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 285px;
            gap: 27px;
            padding: 30px;
            background: rgba(255,255,255,.96);
            border: 1px solid rgba(255,255,255,.95);
            border-radius: 25px;
            box-shadow: 0 18px 55px rgba(58,91,135,.12);
        }

        .form-main {
            min-width: 0;
        }

        .section-heading {
            margin: 0 0 17px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--line);
            color: #315f91;
            font-size: 16px;
            font-weight: 800;
        }

        .section-heading small {
            display: block;
            margin-top: 5px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 400;
        }

        .field-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px 15px;
        }

        .field {
            min-width: 0;
        }

        .field.full {
            grid-column: 1 / -1;
        }

        label.field-label {
            display: block;
            margin: 0 0 7px;
            color: #45566c;
            font-size: 12px;
            font-weight: 750;
        }

        input,
        select {
            display: block;
            width: 100%;
            min-height: 46px;
            padding: 11px 13px;
            border: 1px solid #dfe7f1;
            border-radius: 11px;
            outline: none;
            background: #fbfdff;
            color: #34445a;
            font: inherit;
            font-size: 13px;
            transition: .2s;
        }

        input:focus,
        select:focus {
            border-color: #79a9e2;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(67,132,209,.12);
        }

        input::placeholder {
            color: #a5afbd;
        }

        .info {
            margin-top: 17px;
            padding: 13px 15px;
            border: 1px solid #dceaff;
            border-radius: 12px;
            background: linear-gradient(110deg, #eef6ff, #fff2f7);
            color: #55718f;
            font-size: 12px;
            line-height: 1.6;
        }

        .terms-box {
            margin-top: 22px;
            padding: 18px;
            border: 1px solid #f0dce5;
            border-radius: 15px;
            background: linear-gradient(135deg, #fff8fb, #f5f9ff);
        }

        .terms-box h3 {
            margin: 0 0 5px;
            color: #426f9f;
            font-size: 15px;
        }

        .terms-version {
            margin: 0 0 12px;
            color: var(--muted);
            font-size: 11px;
        }

        .terms-content {
            max-height: 190px;
            overflow-y: auto;
            padding: 13px;
            border: 1px solid #edf0f5;
            border-radius: 10px;
            background: #fff;
            color: #667386;
            font-size: 12px;
            line-height: 1.75;
            white-space: pre-line;
        }

        .checkbox-terms {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin-top: 13px;
            color: #59677a;
            font-size: 12px;
            line-height: 1.6;
        }

        .checkbox-terms input {
            width: 16px;
            min-height: 16px;
            height: 16px;
            margin: 2px 0 0;
            accent-color: var(--blue);
            flex: 0 0 auto;
        }

        .submit-btn {
            width: 100%;
            min-height: 49px;
            margin-top: 21px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(100deg, #4384d1, #e58eae);
            color: #fff;
            font: inherit;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 8px 18px rgba(85,129,190,.2);
            transition: .2s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            filter: saturate(1.06);
            box-shadow: 0 11px 22px rgba(85,129,190,.25);
        }

        .side-panel {
            align-self: start;
            padding: 21px;
            border: 1px solid #e8edf6;
            border-radius: 18px;
            background: linear-gradient(155deg, #f0f7ff 0%, #fff1f6 100%);
        }

        .side-panel h2 {
            margin: 0 0 8px;
            color: #386fae;
            font-size: 17px;
        }

        .side-panel > p {
            margin: 0 0 18px;
            color: #7d8999;
            font-size: 12px;
            line-height: 1.7;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid rgba(133,158,190,.2);
            font-size: 12px;
        }

        .summary-item span:first-child {
            color: #77869a;
        }

        .summary-item strong {
            color: #3c5e84;
            text-align: right;
        }

        .summary-note {
            margin-top: 15px;
            padding: 12px;
            border-radius: 11px;
            background: rgba(255,255,255,.75);
            color: #78869a;
            font-size: 11px;
            line-height: 1.65;
        }

        .empty {
            padding: 25px;
            border: 1px solid #f2d9e2;
            border-radius: 13px;
            background: #fff4f7;
            color: #98647a;
            font-size: 13px;
            line-height: 1.7;
            text-align: center;
        }

        .footer-note {
            margin-top: 22px;
            color: #8793a3;
            text-align: center;
            font-size: 11px;
        }

        @media (max-width: 760px) {
            body {
                padding: 18px 12px 35px;
            }

            .booking-card {
                grid-template-columns: 1fr;
                padding: 20px;
                gap: 22px;
            }

            .side-panel {
                order: -1;
            }

            .topbar {
                padding: 12px 15px;
            }

            .brand {
                font-size: 24px;
            }
        }

        @media (max-width: 480px) {
            .field-grid {
                grid-template-columns: 1fr;
            }

            .field.full {
                grid-column: auto;
            }

            .intro {
                margin: 25px 0 20px;
            }

            .booking-card {
                padding: 16px;
                border-radius: 19px;
            }

            .back-link {
                font-size: 11px;
                padding: 9px 11px;
            }
        }
    </style>
</head>

<body>

<div class="page-wrap">

    <header class="topbar">
        <a class="brand" href="../index.html" aria-label="SaVi Ride">
            SaVi<span>Ride</span>
            <span class="brand-caption">PADANG BIKE RENTAL</span>
        </a>

        <a href="dashboard.php" class="back-link">
            Kembali ke Dashboard
        </a>
    </header>

    <section class="intro">
        <p class="eyebrow">SaVi Ride · Padang Bike Rental</p>

        <h1>Form Pemesanan Sepeda</h1>

        <p>
            Pilih sepeda dan atur jadwal perjalananmu.
            Pastikan data pemesanan sudah benar sebelum melanjutkan.
        </p>
    </section>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php if ($terms): ?>

            <form
                action="../actions/proses_booking.php"
                method="POST"
                id="formPemesanan"
            >

                <div class="booking-card">

                    <main class="form-main">

                        <h2 class="section-heading">
                            Detail Pemesanan
                            <small>
                                Lengkapi pilihan sepeda dan jadwal penyewaan.
                            </small>
                        </h2>

                        <div class="field-grid">

                            <div class="field full">
                                <label class="field-label" for="id_sepeda">
                                    Pilih Sepeda
                                </label>

                                <select name="id_sepeda" id="id_sepeda" required>
                                    <option value="">
                                        -- Pilih sepeda yang tersedia --
                                    </option>

                                    <?php while ($sepeda = mysqli_fetch_assoc($result)): ?>
                                        <option
                                            value="<?php echo (int) $sepeda['id_sepeda']; ?>"
                                            data-kategori="<?php echo htmlspecialchars($sepeda['nama_kategori'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-harga="<?php echo (float) $sepeda['harga_per_jam']; ?>"
                                            data-deposit="<?php echo (float) $sepeda['jumlah_deposit']; ?>"
                                            <?php echo ($id_sepeda_dipilih === (int) $sepeda['id_sepeda']) ? 'selected' : ''; ?>
                                        >
                                            <?php
                                            echo htmlspecialchars($sepeda['nama_sepeda']);
                                            echo " - " . htmlspecialchars($sepeda['nama_kategori']);
                                            echo " (" . rupiah($sepeda['harga_per_jam']) . "/jam)";
                                            ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label class="field-label" for="jenis_pengambilan">
                                    Jenis Pengambilan
                                </label>

                                <select
                                    name="jenis_pengambilan"
                                    id="jenis_pengambilan"
                                    required
                                >
                                    <option value="">-- Pilih jenis --</option>
                                    <option value="sekarang">Ambil Sekarang</option>
                                    <option value="nanti">Ambil Nanti</option>
                                </select>
                            </div>

                            <div class="field">
                                <label class="field-label" for="tanggal_pengambilan">
                                    Tanggal Pengambilan
                                </label>

                                <input
                                    type="date"
                                    name="tanggal_pengambilan"
                                    id="tanggal_pengambilan"
                                    min="<?php echo htmlspecialchars($hari_ini); ?>"
                                    max="<?php echo htmlspecialchars($tanggal_maksimal); ?>"
                                    required
                                >
                            </div>

                            <div class="field">
                                <label class="field-label" for="jam_pengambilan">
                                    Jam Pengambilan
                                </label>

                                <input
                                    type="time"
                                    name="jam_pengambilan"
                                    id="jam_pengambilan"
                                    required
                                >
                            </div>

                            <div class="field">
                                <label class="field-label" for="durasi_jam">
                                    Durasi Sewa (Jam)
                                </label>

                                <input
                                    type="number"
                                    name="durasi_jam"
                                    id="durasi_jam"
                                    min="1"
                                    max="<?php echo $maksimal_durasi; ?>"
                                    placeholder="Contoh: 3"
                                    required
                                >
                            </div>

                        </div>

                        <div class="info" id="infoJadwal" aria-live="polite">
                            Pilih tanggal pengambilan untuk melihat jam operasional.
                        </div>

                        <section class="terms-box">
                            <h3>Syarat dan Ketentuan SaVi Ride</h3>

                            <p class="terms-version">
                                Versi:
                                <?php echo htmlspecialchars($terms['versi']); ?>
                            </p>

                            <div class="terms-content"><?php
                                echo htmlspecialchars($terms['isi_ketentuan']);
                            ?></div>

                            <label class="checkbox-terms">
                                <input
                                    type="checkbox"
                                    name="persetujuan_terms"
                                    value="1"
                                    required
                                >

                                <span>
                                    Saya telah membaca dan menyetujui seluruh
                                    syarat dan ketentuan SaVi Ride.
                                </span>
                            </label>

                            <input
                                type="hidden"
                                name="id_terms"
                                value="<?php echo (int) $terms['id_terms']; ?>"
                            >
                        </section>

                        <button type="submit" class="submit-btn">
                            Lanjutkan Pemesanan
                        </button>

                    </main>

                    <aside class="side-panel">

                        <h2>Ringkasan Sewa</h2>

                        <p>
                            Informasi sepeda dan perkiraan biaya akan
                            ditampilkan setelah kamu memilih sepeda dan durasi.
                        </p>

                        <div class="summary-item">
                            <span>Sepeda</span>
                            <strong id="ringkasanSepeda">Belum dipilih</strong>
                        </div>

                        <div class="summary-item">
                            <span>Kategori</span>
                            <strong id="ringkasanKategori">-</strong>
                        </div>

                        <div class="summary-item">
                            <span>Harga per jam</span>
                            <strong id="ringkasanHarga">-</strong>
                        </div>

                        <div class="summary-item">
                            <span>Durasi</span>
                            <strong id="ringkasanDurasi">-</strong>
                        </div>

                        <div class="summary-item">
                            <span>Perkiraan sewa</span>
                            <strong id="ringkasanTotal">-</strong>
                        </div>

                        <div class="summary-item">
                            <span>Deposit</span>
                            <strong id="ringkasanDeposit">-</strong>
                        </div>

                        <div class="summary-note">
                            Rincian ini merupakan estimasi tampilan.
                            Perhitungan dan ketentuan pembayaran akhir
                            tetap diproses oleh sistem pemesanan.
                        </div>

                    </aside>

                </div>

            </form>

        <?php else: ?>

            <div class="empty">
                Syarat dan ketentuan belum tersedia atau belum diaktifkan.
                Silakan hubungi admin.
            </div>

        <?php endif; ?>

    <?php else: ?>

        <div class="empty">
            Maaf, belum ada sepeda yang tersedia untuk disewa.
        </div>

    <?php endif; ?>

    <p class="footer-note">
        © 2026 SaVi Ride · Padang Bike Rental
    </p>

</div>

<script>
// Data dari database
const jadwal = <?php echo json_encode($jadwal); ?>;
const tanggalLibur = <?php echo json_encode($tanggal_libur); ?>;

const tanggalInput = document.getElementById("tanggal_pengambilan");
const jamInput = document.getElementById("jam_pengambilan");
const jenisInput = document.getElementById("jenis_pengambilan");
const durasiInput = document.getElementById("durasi_jam");
const sepedaInput = document.getElementById("id_sepeda");
const infoJadwal = document.getElementById("infoJadwal");
const form = document.getElementById("formPemesanan");

const namaHari = [
    "Minggu", "Senin", "Selasa", "Rabu",
    "Kamis", "Jumat", "Sabtu"
];

const hariIni = "<?php echo $hari_ini; ?>";
const maksimalDurasi = <?php echo $maksimal_durasi; ?>;

function formatRupiah(angka) {
    return "Rp" + Number(angka).toLocaleString("id-ID");
}

// Memperbarui ringkasan harga
function perbaruiRingkasan() {
    if (!sepedaInput) return;

    const option = sepedaInput.options[sepedaInput.selectedIndex];
    const dipilih = option && option.value !== "";

    const harga = dipilih ? Number(option.dataset.harga || 0) : 0;
    const deposit = dipilih ? Number(option.dataset.deposit || 0) : 0;
    const durasi = Number(durasiInput.value || 0);

    document.getElementById("ringkasanSepeda").textContent =
        dipilih ? option.text.split(" - ")[0] : "Belum dipilih";

    document.getElementById("ringkasanKategori").textContent =
        dipilih ? option.dataset.kategori : "-";

    document.getElementById("ringkasanHarga").textContent =
        dipilih ? formatRupiah(harga) + "/jam" : "-";

    document.getElementById("ringkasanDurasi").textContent =
        durasi > 0 ? durasi + " jam" : "-";

    document.getElementById("ringkasanTotal").textContent =
        dipilih && durasi > 0 ? formatRupiah(harga * durasi) : "-";

    document.getElementById("ringkasanDeposit").textContent =
        dipilih ? formatRupiah(deposit) : "-";
}

// Memeriksa jadwal operasional
function perbaruiJadwal() {
    if (!tanggalInput || !jamInput || !jenisInput) return;

    const tanggal = tanggalInput.value;
    const jenis = jenisInput.value;

    jamInput.removeAttribute("min");
    jamInput.removeAttribute("max");

    if (!tanggal) {
        infoJadwal.textContent =
            "Pilih tanggal pengambilan untuk melihat jam operasional.";
        return;
    }

    if (jenis === "sekarang" && tanggal !== hariIni) {
        infoJadwal.textContent =
            "Pengambilan sekarang hanya dapat dilakukan hari ini.";
        return;
    }

    if (tanggalLibur[tanggal] !== undefined) {
        infoJadwal.textContent =
            "Tanggal ini merupakan hari libur: " + tanggalLibur[tanggal];
        return;
    }

    const tanggalObj = new Date(tanggal + "T00:00:00");
    const indeksHari = tanggalObj.getDay();

    // Nama hari untuk pencarian selalu huruf kecil
    const hari = namaHari[indeksHari].toLowerCase();

    // Nama hari untuk tampilan tetap menggunakan huruf kapital
    const namaHariTampil = namaHari[indeksHari];

    const dataJadwal = jadwal[hari];

    if (!dataJadwal || Number(dataJadwal.status_buka) !== 1) {
        infoJadwal.textContent =
            "Maaf, SaVi Ride tutup pada hari " + namaHariTampil + ".";
        return;
    }

    let jamMinimum = dataJadwal.jam_buka;

    if (jenis === "sekarang" && tanggal === hariIni) {
        const sekarang = new Date();

        const jamSekarang =
            String(sekarang.getHours()).padStart(2, "0") + ":" +
            String(sekarang.getMinutes()).padStart(2, "0");

        if (jamSekarang > jamMinimum) {
            jamMinimum = jamSekarang;
        }
    }

    jamInput.min = jamMinimum;
    jamInput.max = dataJadwal.jam_tutup;

    infoJadwal.textContent =
        "SaVi Ride buka pukul " +
        dataJadwal.jam_buka +
        " sampai " +
        dataJadwal.jam_tutup +
        " pada hari " +
        namaHariTampil +
        ".";
}

// Event ringkasan
if (sepedaInput) {
    sepedaInput.addEventListener("change", perbaruiRingkasan);
}

if (durasiInput) {
    durasiInput.addEventListener("input", perbaruiRingkasan);
}

// Event jadwal
if (tanggalInput) {
    tanggalInput.addEventListener("change", perbaruiJadwal);
}

if (jenisInput) {
    jenisInput.addEventListener("change", perbaruiJadwal);
}

// Ringkasan awal
perbaruiRingkasan();

// Validasi sebelum pemesanan dikirim
if (form) {
    form.addEventListener("submit", function(event) {

        const tanggal = tanggalInput.value;
        const jenis = jenisInput.value;
        const jam = jamInput.value;
        const durasi = Number(durasiInput.value);

        if (!tanggal || !jam || !jenis || !sepedaInput.value) {
            event.preventDefault();
            alert("Silakan lengkapi semua data pemesanan.");
            return;
        }

        if (jenis === "sekarang" && tanggal !== hariIni) {
            event.preventDefault();
            alert("Pengambilan sekarang hanya berlaku untuk hari ini.");
            return;
        }

        if (tanggalLibur[tanggal] !== undefined) {
            event.preventDefault();
            alert("Tanggal tersebut merupakan hari libur.");
            return;
        }

        const tanggalObj = new Date(tanggal + "T00:00:00");
        const indeksHari = tanggalObj.getDay();

        // Samakan format nama hari dengan array PHP
        const hari = namaHari[indeksHari].toLowerCase();
        const dataJadwal = jadwal[hari];

        if (!dataJadwal || Number(dataJadwal.status_buka) !== 1) {
            event.preventDefault();
            alert("SaVi Ride tutup pada hari tersebut.");
            return;
        }

        if (jam < dataJadwal.jam_buka || jam >= dataJadwal.jam_tutup) {
            event.preventDefault();
            alert(
                "Jam pengambilan harus antara " +
                dataJadwal.jam_buka +
                " dan sebelum " +
                dataJadwal.jam_tutup + "."
            );
            return;
        }

        if (
            !Number.isInteger(durasi) ||
            durasi < 1 ||
            durasi > maksimalDurasi
        ) {
            event.preventDefault();
            alert("Durasi sewa tidak sesuai ketentuan.");
            return;
        }

        const [jamAngka, menitAngka] = jam.split(":").map(Number);

        const totalMenit =
            jamAngka * 60 + menitAngka + durasi * 60;

        const [tutupJam, tutupMenit] =
            dataJadwal.jam_tutup.split(":").map(Number);

        if (totalMenit > tutupJam * 60 + tutupMenit) {
            event.preventDefault();
            alert("Durasi sewa melewati jam operasional.");
            return;
        }
    });
}
</script>

</body>
</html>

<?php
mysqli_free_result($result);
mysqli_free_result($result_jadwal);
mysqli_free_result($result_libur);
mysqli_free_result($result_pengaturan);
mysqli_free_result($result_terms);
?>
