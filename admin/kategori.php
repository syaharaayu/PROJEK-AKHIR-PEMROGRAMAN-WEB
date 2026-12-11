
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$query = "
    SELECT
        c.id_kategori,
        c.nama_kategori,
        COUNT(b.id_sepeda) AS jumlah_sepeda,
        MIN(cr.harga_per_jam) AS harga_per_jam,
        MIN(cr.jumlah_deposit) AS jumlah_deposit
    FROM bike_categories c
    LEFT JOIN bikes b
        ON c.id_kategori = b.id_kategori
    LEFT JOIN category_rates cr
        ON c.id_kategori = cr.id_kategori
        AND cr.status = 'aktif'
    GROUP BY c.id_kategori, c.nama_kategori
    ORDER BY c.id_kategori ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil kategori: " . mysqli_error($conn));
}

$kategori = [];

while ($row = mysqli_fetch_assoc($result)) {
    $kategori[] = $row;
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
    <title>Kategori Sepeda - SaVi Ride</title>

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

        .category-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }

        .category-card {
            background: white;
            border-radius: 15px;
            padding: 23px;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
            border-top: 4px solid #3979cf;
        }

        .category-card:nth-child(even) {
            border-top-color: #ef8eb8;
        }

        .category-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: #eaf3ff;
            font-size: 24px;
            margin-bottom: 17px;
        }

        .category-card:nth-child(even) .category-icon {
            background: #fff0f6;
        }

        .category-card h3 {
            color: #263f63;
            font-size: 17px;
            margin-bottom: 15px;
        }

        .category-info {
            padding: 10px 0;
            border-bottom: 1px solid #edf0f5;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
        }

        .category-info:last-child {
            border-bottom: none;
        }

        .category-info span:first-child {
            color: #8995a8;
        }

        .category-info strong {
            color: #3979cf;
            text-align: right;
        }

        .table-panel {
            background: white;
            padding: 23px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .table-panel h2 {
            color: #263f63;
            font-size: 19px;
            margin-bottom: 20px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th, td {
            padding: 14px;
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

        .empty {
            text-align: center;
            padding: 25px;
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

        @media (max-width: 1000px) {
            .category-grid {
                grid-template-columns: repeat(2, 1fr);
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
            .category-grid {
                grid-template-columns: 1fr;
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
        <a href="kategori.php" class="active">Kategori Sepeda</a>
        <a href="penyewaan.php">Data Penyewaan</a>
        <a href="pelanggan.php">Data Pelanggan</a>
        <a href="pegawai.php">Data Pegawai</a>
        <a href="pembayaran.php">Data Pembayaran</a>
        <a href="laporan.php">Laporan</a>
    </nav>

    <div class="menu-title">AKUN</div>
    <nav class="menu">
        <a href="../logout.php">Keluar</a>
    </nav>
</aside>

<main class="main">

    <header class="topbar">
        <h1>Kategori Sepeda</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Manajemen Kategori dan Tarif</h2>
        <p>
            Lihat kategori sepeda, jumlah unit, harga sewa per jam,
            dan deposit yang berlaku pada sistem SaVi Ride.
        </p>
    </section>

    <section class="category-grid">

        <?php
        $icons = [
            'Sepeda Gunung' => '🚵',
            'Sepeda Lipat' => '🚲',
            'Sepeda Listrik' => '⚡'
        ];
        ?>

        <?php foreach ($kategori as $item): ?>
            <article class="category-card">

                <div class="category-icon">
                    <?= $icons[$item['nama_kategori']] ?? '🚲' ?>
                </div>

                <h3>
                    <?= htmlspecialchars($item['nama_kategori']) ?>
                </h3>

                <div class="category-info">
                    <span>Jumlah Sepeda</span>
                    <strong>
                        <?= (int)$item['jumlah_sepeda'] ?> Unit
                    </strong>
                </div>

                <div class="category-info">
                    <span>Harga Sewa</span>
                    <strong>
                        <?= $item['harga_per_jam'] !== null
                            ? rupiah($item['harga_per_jam']) . '/jam'
                            : '-' ?>
                    </strong>
                </div>

                <div class="category-info">
                    <span>Deposit</span>
                    <strong>
                        <?= $item['jumlah_deposit'] !== null
                            ? rupiah($item['jumlah_deposit'])
                            : '-' ?>
                    </strong>
                </div>

            </article>
        <?php endforeach; ?>

        <?php if (count($kategori) === 0): ?>
            <p>Belum ada kategori sepeda.</p>
        <?php endif; ?>

    </section>

    <section class="table-panel">
        <h2>Daftar Kategori Sepeda</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kategori</th>
                        <th>Jumlah Sepeda</th>
                        <th>Harga per Jam</th>
                        <th>Deposit</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($kategori) > 0): ?>
                        <?php foreach ($kategori as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($item['nama_kategori']) ?></td>
                                <td><?= (int)$item['jumlah_sepeda'] ?> Unit</td>
                                <td>
                                    <?= $item['harga_per_jam'] !== null
                                        ? rupiah($item['harga_per_jam'])
                                        : '-' ?>
                                </td>
                                <td>
                                    <?= $item['jumlah_deposit'] !== null
                                        ? rupiah($item['jumlah_deposit'])
                                        : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada data kategori.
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
