
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Mengambil ringkasan laporan penyewaan
$queryRingkasan = "
    SELECT
        COUNT(*) AS total_pesanan,
        COALESCE(SUM(total_harga), 0) AS total_pendapatan,
        COALESCE(SUM(total_deposit), 0) AS total_deposit
    FROM bookings
";

$resultRingkasan = mysqli_query($conn, $queryRingkasan);

if (!$resultRingkasan) {
    die("Gagal mengambil laporan: " . mysqli_error($conn));
}

$ringkasan = mysqli_fetch_assoc($resultRingkasan);

// Mengambil jumlah pesanan berdasarkan status
$queryStatus = "
    SELECT status, COUNT(*) AS jumlah
    FROM bookings
    GROUP BY status
";

$resultStatus = mysqli_query($conn, $queryStatus);

if (!$resultStatus) {
    die("Gagal mengambil status pesanan: " . mysqli_error($conn));
}

$totalStatus = [];

while ($row = mysqli_fetch_assoc($resultStatus)) {
    $totalStatus[] = $row;
}

// Mengambil daftar transaksi
$queryTransaksi = "
    SELECT
        kode_booking,
        nama_penyewa,
        tanggal_pesan,
        total_harga,
        total_deposit,
        status
    FROM bookings
    ORDER BY tanggal_pesan DESC
";

$resultTransaksi = mysqli_query($conn, $queryTransaksi);

if (!$resultTransaksi) {
    die("Gagal mengambil transaksi: " . mysqli_error($conn));
}

$transaksi = [];

while ($row = mysqli_fetch_assoc($resultTransaksi)) {
    $transaksi[] = $row;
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
    <title>Laporan - SaVi Ride</title>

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

        .admin-label {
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
            font-size: 23px;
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
            margin-bottom: 23px;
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

        .btn-print {
            border: none;
            background: #3979cf;
            color: white;
            padding: 11px 17px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
        }

        .btn-print:hover {
            background: #245da9;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 750px;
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
            margin-top: 5px;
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

        @media print {
            .sidebar,
            .topbar,
            .btn-print,
            .back {
                display: none !important;
            }

            .main {
                margin: 0;
                padding: 10px;
            }

            body {
                background: white;
            }

            .content,
            .summary-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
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
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">SaVi<span>Ride</span></div>
    <div class="role">ADMIN PANEL</div>

    <div class="menu-title">DASHBOARD</div>
    <nav class="menu">
        <a href="index.php">Dashboard</a>
    </nav>

    <div class="menu-title">MANAJEMEN DATA</div>
    <nav class="menu">
        <a href="sepeda.php">Kelola Sepeda</a>
        <a href="kategori.php">Kategori Sepeda</a>
        <a href="penyewaan.php">Data Penyewaan</a>
        <a href="pelanggan.php">Data Pelanggan</a>
        <a href="pegawai.php">Data Pegawai</a>
        <a href="pembayaran.php">Data Pembayaran</a>
        <a href="laporan.php" class="active">Laporan</a>
    </nav>

    <div class="menu-title">AKUN</div>
    <nav class="menu">
        <a href="../logout.php">Keluar</a>
    </nav>
</aside>

<main class="main">

    <header class="topbar">
        <h1>Laporan SaVi Ride</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Ringkasan Laporan Penyewaan</h2>
        <p>
            Pantau aktivitas penyewaan sepeda dan ringkasan nilai transaksi
            yang tercatat dalam sistem SaVi Ride.
        </p>
    </section>

    <section class="summary">

        <div class="summary-card">
            <p>Total Pesanan</p>
            <h2><?= (int)$ringkasan['total_pesanan'] ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Nilai Sewa</p>
            <h2><?= rupiah($ringkasan['total_pendapatan']) ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Deposit Tercatat</p>
            <h2><?= rupiah($ringkasan['total_deposit']) ?></h2>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <h2>Jumlah Pesanan Berdasarkan Status</h2>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Status Pesanan</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($totalStatus) > 0): ?>

                        <?php foreach ($totalStatus as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($item['status']) ?></td>
                                <td><?= (int)$item['jumlah'] ?> pesanan</td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3" class="empty">
                                Belum ada data pesanan.
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <h2>Rincian Transaksi Penyewaan</h2>

            <button class="btn-print" onclick="window.print()">
                Cetak Laporan
            </button>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Booking</th>
                        <th>Nama Pelanggan</th>
                        <th>Tanggal Pesan</th>
                        <th>Total Sewa</th>
                        <th>Deposit</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($transaksi) > 0): ?>

                        <?php foreach ($transaksi as $i => $item): ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($item['kode_booking']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['nama_penyewa']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['tanggal_pesan']) ?>
                                </td>

                                <td>
                                    <?= rupiah($item['total_harga']) ?>
                                </td>

                                <td>
                                    <?= rupiah($item['total_deposit']) ?>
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
                            <td colspan="7" class="empty">
                                Belum ada transaksi penyewaan.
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

</body>
</html>
