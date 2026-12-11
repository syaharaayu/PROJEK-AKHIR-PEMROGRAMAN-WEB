
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Mengambil seluruh data penyewaan
$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.nama_penyewa,
        b.no_hp_penyewa,
        b.tanggal_pesan,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        b.status,
        COUNT(bi.id_booking_item) AS jumlah_sepeda
    FROM bookings b
    LEFT JOIN booking_items bi
        ON b.id_booking = bi.id_booking
    GROUP BY
        b.id_booking,
        b.kode_booking,
        b.nama_penyewa,
        b.no_hp_penyewa,
        b.tanggal_pesan,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        b.status
    ORDER BY b.tanggal_pesan DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data penyewaan: " . mysqli_error($conn));
}

$penyewaan = [];

while ($row = mysqli_fetch_assoc($result)) {
    $penyewaan[] = $row;
}

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penyewaan - Pegawai SaVi Ride</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fc;
            color: #26344a;
        }

        .sidebar {
            width: 245px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: white;
            padding: 27px 18px;
            box-shadow: 3px 0 15px rgba(0,0,0,.05);
            overflow-y: auto;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            color: #3979cf;
        }

        .brand span {
            color: #ef8eb8;
        }

        .role {
            color: #8995a8;
            font-size: 12px;
            margin-top: 7px;
            margin-bottom: 35px;
        }

        .menu-title {
            color: #a0aabb;
            font-size: 11px;
            font-weight: bold;
            margin: 20px 0 12px;
        }

        .menu a {
            display: block;
            padding: 12px 13px;
            margin-bottom: 7px;
            text-decoration: none;
            color: #65738a;
            border-radius: 9px;
            font-size: 14px;
        }

        .menu a:hover,
        .menu a.active {
            background: #eaf3ff;
            color: #3979cf;
            font-weight: bold;
        }

        .main {
            margin-left: 245px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 28px;
        }

        .topbar h1 {
            font-size: 24px;
            color: #263f63;
        }

        .employee-label {
            background: white;
            color: #3979cf;
            padding: 11px 17px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: bold;
        }

        .intro {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            padding: 25px;
            border-radius: 16px;
            color: white;
            margin-bottom: 25px;
        }

        .intro h2 {
            margin-bottom: 9px;
            font-size: 21px;
        }

        .intro p {
            font-size: 14px;
            line-height: 1.7;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 17px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .summary-card p {
            color: #8995a8;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .summary-card h2 {
            color: #3979cf;
            font-size: 27px;
        }

        .summary-card:nth-child(2) h2 {
            color: #df6d9f;
        }

        .summary-card:nth-child(3) h2 {
            color: #d69a36;
        }

        .content {
            background: white;
            padding: 23px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .content-header h2 {
            color: #263f63;
            font-size: 19px;
        }

        .filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filters input,
        .filters select {
            padding: 11px 13px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
            background: white;
            font-size: 13px;
        }

        .filters input:focus,
        .filters select:focus {
            border-color: #3979cf;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 950px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 13px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
        }

        td {
            color: #65738a;
        }

        .booking-code {
            color: #3979cf;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #fff0f6;
            color: #df6d9f;
            font-size: 11px;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #8995a8;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #3979cf;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            color: #9aa5b5;
            font-size: 12px;
            margin-top: 30px;
        }

        @media (max-width: 900px) {
            .summary {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 20px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media (max-width: 550px) {
            .filters {
                width: 100%;
            }

            .filters input,
            .filters select {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">SaVi<span>Ride</span></div>
    <div class="role">EMPLOYEE PANEL</div>

    <div class="menu-title">MENU UTAMA</div>

    <nav class="menu">
        <a href="index.php">Dashboard</a>
        <a href="penyewaan.php" class="active">Data Penyewaan</a>
        <a href="sepeda.php">Data Sepeda</a>
        <a href="pelanggan.php">Data Pelanggan</a>
    </nav>

    <div class="menu-title">AKUN</div>

    <nav class="menu">
        <a href="../logout.php">Keluar</a>
    </nav>

</aside>

<main class="main">

    <header class="topbar">
        <h1>Data Penyewaan</h1>
        <div class="employee-label">Pegawai SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Informasi Penyewaan Sepeda</h2>
        <p>
            Pantau seluruh pemesanan pelanggan, tanggal penyewaan,
            jumlah sepeda, serta status transaksi SaVi Ride.
        </p>
    </section>

    <section class="summary">

        <div class="summary-card">
            <p>Total Penyewaan</p>
            <h2><?= count($penyewaan) ?></h2>
        </div>

        <div class="summary-card">
            <p>Menunggu Pembayaran</p>
            <h2>
                <?php
                $menunggu = 0;

                foreach ($penyewaan as $item) {
                    if ($item['status'] === 'menunggu_pembayaran') {
                        $menunggu++;
                    }
                }

                echo $menunggu;
                ?>
            </h2>
        </div>

        <div class="summary-card">
            <p>Total Nilai Sewa</p>
            <h2>
                <?= rupiah(array_sum(array_column($penyewaan, 'total_harga'))) ?>
            </h2>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <h2>Daftar Pemesanan</h2>

            <div class="filters">

                <input
                    type="text"
                    id="searchBooking"
                    placeholder="Cari kode atau nama..."
                >

                <select id="filterStatus">
                    <option value="">Semua Status</option>
                    <option value="menunggu_pembayaran">Menunggu Pembayaran</option>
                    <option value="dikonfirmasi">Dikonfirmasi</option>
                    <option value="selesai">Selesai</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>

            </div>
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Booking</th>
                        <th>Nama Pelanggan</th>
                        <th>Nomor HP</th>
                        <th>Tanggal Pesan</th>
                        <th>Jumlah Sepeda</th>
                        <th>Total Sewa</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="bookingTable">

                    <?php if (count($penyewaan) > 0): ?>

                        <?php foreach ($penyewaan as $i => $item): ?>

                            <tr data-status="<?= htmlspecialchars($item['status']) ?>">

                                <td><?= $i + 1 ?></td>

                                <td class="booking-code">
                                    <?= htmlspecialchars($item['kode_booking']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['nama_penyewa']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['no_hp_penyewa']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['tanggal_pesan']) ?>
                                </td>

                                <td>
                                    <?= (int)$item['jumlah_sepeda'] ?>
                                </td>

                                <td>
                                    <?= rupiah($item['total_harga']) ?>
                                </td>

                                <td>
                                    <span class="status">
                                        <?= htmlspecialchars($item['status']) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty">
                                Belum ada data penyewaan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

    <a href="index.php" class="back">← Kembali ke Dashboard</a>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. All Rights Reserved.
    </footer>

</main>

<script>
    const searchInput = document.getElementById('searchBooking');
    const filterStatus = document.getElementById('filterStatus');
    const rows = document.querySelectorAll('#bookingTable tr');

    function filterBookings() {
        const keyword = searchInput.value.toLowerCase();
        const status = filterStatus.value.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const rowStatus = row.dataset.status || '';

            const cocokNama = text.includes(keyword);
            const cocokStatus = status === '' || rowStatus === status;

            row.style.display =
                cocokNama && cocokStatus ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterBookings);
    filterStatus.addEventListener('change', filterBookings);
</script>

</body>
</html>
