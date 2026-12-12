
<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");

date_default_timezone_set("Asia/Jakarta");

// ==========================================
// 1. MENGAMBIL DATA SEPEDA YANG TERSEDIA
// ==========================================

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

// ==========================================
// 2. MENGAMBIL JAM OPERASIONAL
// ==========================================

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
    $jadwal[$row['hari']] = [
        'jam_buka' => substr($row['jam_buka'], 0, 5),
        'jam_tutup' => substr($row['jam_tutup'], 0, 5),
        'status_buka' => (int) $row['status_buka']
    ];
}

// ==========================================
// 3. MENGAMBIL DATA HARI LIBUR
// ==========================================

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

// ==========================================
// 4. MENGAMBIL PENGATURAN RENTAL
// ==========================================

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

// ==========================================
// 5. MENGAMBIL SYARAT DAN KETENTUAN AKTIF
// ==========================================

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
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Form Pemesanan - SaVi Ride</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        h1 {
            color: #245b45;
            text-align: center;
        }

        p {
            color: #555;
        }

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 11px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 13px;
            background: #245b45;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #194332;
        }

        .back {
            display: inline-block;
            margin: 10px 0 20px;
            color: #245b45;
            text-decoration: none;
        }

        .empty {
            background: #fff3cd;
            padding: 15px;
            border-radius: 5px;
        }

        .info {
            background: #eaf4ee;
            padding: 12px;
            border-radius: 5px;
            margin-top: 15px;
            font-size: 14px;
            color: #245b45;
        }

        .terms-box {
            background: #f5f8f6;
            border: 1px solid #cbded2;
            padding: 15px;
            border-radius: 7px;
            margin-top: 20px;
        }

        .terms-content {
            background: white;
            padding: 12px;
            border-radius: 5px;
            white-space: pre-line;
            line-height: 1.6;
            color: #444;
            max-height: 250px;
            overflow-y: auto;
        }

        .checkbox-terms {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 15px;
            font-weight: normal;
            line-height: 1.5;
        }

        .checkbox-terms input {
            width: auto;
            margin-top: 3px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Form Pemesanan Sepeda</h1>

    <p>Silakan pilih sepeda yang ingin kamu sewa di SaVi Ride.</p>

    <a href="dashboard.php" class="back">
        ← Kembali ke Dashboard
    </a>

    <hr>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <?php if ($terms): ?>

            <form
                action="../actions/proses_booking.php"
                method="POST"
                id="formPemesanan"
            >

                <label for="id_sepeda">Pilih Sepeda</label>

                <select name="id_sepeda" id="id_sepeda" required>
                    <option value="">-- Pilih Sepeda --</option>

                    <?php while ($sepeda = mysqli_fetch_assoc($result)): ?>

                        <option value="<?php echo (int) $sepeda['id_sepeda']; ?>">
                            <?php
                            echo htmlspecialchars($sepeda["nama_sepeda"]);
                            echo " - ";
                            echo htmlspecialchars($sepeda["nama_kategori"]);
                            echo " (Rp";
                            echo number_format(
                                $sepeda["harga_per_jam"],
                                0,
                                ",",
                                "."
                            );
                            echo "/jam)";
                            ?>
                        </option>

                    <?php endwhile; ?>
                </select>

                <label for="jenis_pengambilan">Jenis Pengambilan</label>

                <select
                    name="jenis_pengambilan"
                    id="jenis_pengambilan"
                    required
                >
                    <option value="">-- Pilih Pengambilan --</option>
                    <option value="sekarang">Ambil Sekarang</option>
                    <option value="nanti">Ambil Nanti</option>
                </select>

                <label for="tanggal_pengambilan">Tanggal Pengambilan</label>

                <input
                    type="date"
                    name="tanggal_pengambilan"
                    id="tanggal_pengambilan"
                    min="<?php echo htmlspecialchars($hari_ini); ?>"
                    max="<?php echo htmlspecialchars($tanggal_maksimal); ?>"
                    required
                >

                <label for="jam_pengambilan">Jam Pengambilan</label>

                <input
                    type="time"
                    name="jam_pengambilan"
                    id="jam_pengambilan"
                    required
                >

                <label for="durasi_jam">Durasi Sewa (Jam)</label>

                <input
                    type="number"
                    name="durasi_jam"
                    id="durasi_jam"
                    min="1"
                    max="<?php echo $maksimal_durasi; ?>"
                    placeholder="Masukkan durasi sewa"
                    required
                >

                <div class="info" id="infoJadwal">
                    Pilih tanggal pengambilan untuk melihat jam operasional.
                </div>

                <!-- SYARAT DAN KETENTUAN -->

                <div class="terms-box">

                    <h3>Syarat dan Ketentuan SaVi Ride</h3>

                    <p>
                        Versi:
                        <?php echo htmlspecialchars($terms['versi']); ?>
                    </p>

                    <div class="terms-content">
                        <?php
                        echo htmlspecialchars($terms['isi_ketentuan']);
                        ?>
                    </div>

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

                </div>

                <button type="submit">
                    Lanjutkan Pemesanan
                </button>

            </form>

        <?php else: ?>

            <div class="empty">
                Syarat dan ketentuan belum tersedia atau belum diaktifkan.
                Silakan hubungi admin sebelum melakukan pemesanan.
            </div>

        <?php endif; ?>

    <?php else: ?>

        <div class="empty">
            Maaf, belum ada sepeda yang tersedia untuk disewa.
        </div>

    <?php endif; ?>

</div>

<script>
const jadwal = <?php echo json_encode($jadwal); ?>;
const tanggalLibur = <?php echo json_encode($tanggal_libur); ?>;

const tanggalInput = document.getElementById("tanggal_pengambilan");
const jamInput = document.getElementById("jam_pengambilan");
const jenisInput = document.getElementById("jenis_pengambilan");
const durasiInput = document.getElementById("durasi_jam");
const infoJadwal = document.getElementById("infoJadwal");
const form = document.getElementById("formPemesanan");

const namaHari = [
    "Minggu",
    "Senin",
    "Selasa",
    "Rabu",
    "Kamis",
    "Jumat",
    "Sabtu"
];

function perbaruiJadwal() {

    const tanggal = tanggalInput.value;
    const jenis = jenisInput.value;

    jamInput.removeAttribute("min");
    jamInput.removeAttribute("max");

    if (!tanggal) {
        infoJadwal.textContent =
            "Pilih tanggal pengambilan untuk melihat jam operasional.";
        return;
    }

    if (jenis === "sekarang" && tanggal !== "<?php echo $hari_ini; ?>") {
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
    const hari = namaHari[tanggalObj.getDay()];
    const dataJadwal = jadwal[hari];

    if (!dataJadwal || dataJadwal.status_buka !== 1) {
        infoJadwal.textContent =
            "Maaf, SaVi Ride tutup pada hari " + hari + ".";
        return;
    }

    let jamMinimum = dataJadwal.jam_buka;

    if (jenis === "sekarang" && tanggal === "<?php echo $hari_ini; ?>") {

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
        " pada hari " + hari + ".";
}

tanggalInput.addEventListener("change", perbaruiJadwal);
jenisInput.addEventListener("change", perbaruiJadwal);

form.addEventListener("submit", function(event) {

    const tanggal = tanggalInput.value;
    const jenis = jenisInput.value;
    const jam = jamInput.value;
    const durasi = Number(durasiInput.value);

    if (!tanggal || !jam || !jenis) {
        event.preventDefault();
        alert("Silakan lengkapi semua data pemesanan.");
        return;
    }

    if (jenis === "sekarang" && tanggal !== "<?php echo $hari_ini; ?>") {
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
    const hari = namaHari[tanggalObj.getDay()];
    const dataJadwal = jadwal[hari];

    if (!dataJadwal || dataJadwal.status_buka !== 1) {
        event.preventDefault();
        alert("SaVi Ride tutup pada hari tersebut.");
        return;
    }

    if (
        jam < dataJadwal.jam_buka ||
        jam >= dataJadwal.jam_tutup
    ) {
        event.preventDefault();
        alert(
            "Jam pengambilan harus antara " +
            dataJadwal.jam_buka + " dan sebelum " +
            dataJadwal.jam_tutup + "."
        );
        return;
    }

    if (
        !Number.isInteger(durasi) ||
        durasi < 1 ||
        durasi > <?php echo $maksimal_durasi; ?>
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
