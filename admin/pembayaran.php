
<?php
session_start();
require_once __DIR__ . '/../config/database.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pembayaran - Admin SaVi Ride</title>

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
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: white;
            padding: 25px 18px;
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
            margin-bottom: 28px;
        }

        .menu-title {
            color: #a0aabb;
            font-size: 11px;
            font-weight: bold;
            margin: 20px 0 10px;
        }

        .menu a {
            display: block;
            padding: 11px 13px;
            margin-bottom: 6px;
            color: #65738a;
            text-decoration: none;
            border-radius: 9px;
            font-size: 13px;
        }

        .menu a:hover,
        .menu a.active {
            background: #eaf3ff;
            color: #3979cf;
            font-weight: bold;
        }

        .menu a.logout {
            color: #df6d9f;
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 27px;
        }

        .topbar h1 {
            font-size: 25px;
            color: #263f63;
        }

        .admin-label {
            background: white;
            padding: 11px 17px;
            border-radius: 10px;
            color: #3979cf;
            font-size: 13px;
            font-weight: bold;
        }

        .intro {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            color: white;
            padding: 25px;
            border-radius: 16px;
            margin-bottom: 25px;
        }

        .intro h2 {
            font-size: 21px;
            margin-bottom: 9px;
        }

        .intro p {
            font-size: 14px;
            line-height: 1.7;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 17px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .stat-card p {
            color: #8995a8;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .stat-card h2 {
            color: #3979cf;
            font-size: 23px;
        }

        .stat-card:nth-child(2) h2 {
            color: #df6d9f;
        }

        .stat-card:nth-child(3) h2 {
            color: #d69a36;
        }

        .content {
            background: white;
            padding: 23px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
            margin-bottom: 22px;
        }

        .content h2 {
            color: #263f63;
            font-size: 19px;
            margin-bottom: 15px;
        }

        .notice {
            background: #fff0f6;
            border-left: 4px solid #ef8eb8;
            padding: 17px;
            border-radius: 9px;
            color: #a64e79;
            font-size: 13px;
            line-height: 1.7;
        }

        .notice strong {
            display: block;
            margin-bottom: 5px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
        }

        td {
            color: #8995a8;
        }

        .empty {
            text-align: center;
            padding: 30px;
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

        @media (max-width: 1000px) {
            .stats {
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
    <div class="role">ADMINISTRATOR PANEL</div>

    <div class="menu-title">DASHBOARD</div>

    <nav class="menu">
        <a href="index.php">Dashboard</a>
    </nav>

    <div class="menu-title">MANAJEMEN DATA</div>

    <nav class="menu">
        <a href="sepeda.php">Data Sepeda</a>
        <a href="kategori.php">Kategori Sepeda</a>
        <a href="penyewaan.php">Data Penyewaan</a>
        <a href="pelanggan.php">Data Pelanggan</a>
        <a href="pegawai.php">Data Pegawai</a>
        <a href="pembayaran.php" class="active">Data Pembayaran</a>
    </nav>

    <div class="menu-title">LAINNYA</div>

    <nav class="menu">
        <a href="laporan.php">Laporan</a>
        <a href="pengaturan.php">Pengaturan Website</a>
        <a href="../logout.php" class="logout">Keluar</a>
    </nav>

</aside>

<main class="main">

    <header class="topbar">
        <h1>Data Pembayaran</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Manajemen Pembayaran</h2>
        <p>
            Halaman ini disiapkan untuk memantau transaksi pembayaran
            penyewaan sepeda, bukti pembayaran, dan status verifikasi
            transaksi pelanggan.
        </p>
    </section>

    <section class="stats">

        <div class="stat-card">
            <p>Total Transaksi</p>
            <h2>Menunggu Integrasi</h2>
        </div>

        <div class="stat-card">
            <p>Pembayaran Menunggu Verifikasi</p>
            <h2>Menunggu Integrasi</h2>
        </div>

        <div class="stat-card">
            <p>Total Pembayaran Diterima</p>
            <h2>Menunggu Integrasi</h2>
        </div>

    </section>

    <section class="content">

        <h2>Informasi Integrasi Pembayaran</h2>

        <div class="notice">
            <strong>Halaman pembayaran sedang menunggu integrasi backend.</strong>

            Tampilan halaman sudah disiapkan. Data transaksi, nominal
            pembayaran, metode pembayaran, bukti transfer, dan status
            verifikasi akan ditampilkan setelah struktur tabel
            <b>payments</b> dikonfirmasi.
        </div>

    </section>

    <section class="content">

        <h2>Daftar Transaksi Pembayaran</h2>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Pembayaran</th>
                        <th>Kode Booking</th>
                        <th>Nama Pelanggan</th>
                        <th>Metode Pembayaran</th>
                        <th>Jumlah Pembayaran</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td colspan="7" class="empty">
                            Data pembayaran akan ditampilkan setelah
                            integrasi dengan database selesai.
                        </td>
                    </tr>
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
