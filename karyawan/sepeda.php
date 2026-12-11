
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Mengambil data sepeda dan kategori
$query = "
    SELECT
        b.id_sepeda,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
        b.kondisi,
        b.status,
        b.foto,
        c.nama_kategori
    FROM bikes b
    LEFT JOIN bike_categories c
        ON b.id_kategori = c.id_kategori
    ORDER BY b.id_sepeda ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data sepeda: " . mysqli_error($conn));
}

$sepeda = [];

while ($row = mysqli_fetch_assoc($result)) {
    $sepeda[] = $row;
}

$totalSepeda = count($sepeda);
$tersedia = 0;
$disewa = 0;
$perawatan = 0;

foreach ($sepeda as $item) {
    if ($item['status'] === 'tersedia') {
        $tersedia++;
    } elseif ($item['status'] === 'disewa') {
        $disewa++;
    }

    if ($item['kondisi'] !== 'baik') {
        $perawatan++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Sepeda - Pegawai SaVi Ride</title>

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

        .search-box {
            padding: 11px 13px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
            min-width: 240px;
        }

        .search-box:focus {
            border-color: #3979cf;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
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

        .bike-code {
            color: #3979cf;
            font-weight: bold;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            background: #eaf3ff;
            color: #3979cf;
        }

        .badge-pink {
            background: #fff0f6;
            color: #df6d9f;
        }

        .badge-orange {
            background: #fff5e7;
            color: #c18424;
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
            .search-box {
                width: 100%;
                min-width: 0;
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
        <a href="penyewaan.php">Data Penyewaan</a>
        <a href="sepeda.php" class="active">Data Sepeda</a>
        <a href="pelanggan.php">Data Pelanggan</a>
    </nav>

    <div class="menu-title">AKUN</div>

    <nav class="menu">
        <a href="../logout.php">Keluar</a>
    </nav>

</aside>

<main class="main">

    <header class="topbar">
        <h1>Data Sepeda</h1>
        <div class="employee-label">Pegawai SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Informasi Armada Sepeda</h2>
        <p>
            Lihat daftar sepeda SaVi Ride berdasarkan kategori,
            merek, kondisi, dan status ketersediaannya.
        </p>
    </section>

    <section class="summary">

        <div class="summary-card">
            <p>Total Sepeda</p>
            <h2><?= $totalSepeda ?></h2>
        </div>

        <div class="summary-card">
            <p>Sepeda Tersedia</p>
            <h2><?= $tersedia ?></h2>
        </div>

        <div class="summary-card">
            <p>Perlu Pemeriksaan</p>
            <h2><?= $perawatan ?></h2>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <h2>Daftar Armada Sepeda</h2>

            <input
                type="text"
                id="searchBike"
                class="search-box"
                placeholder="Cari kode, nama, merek, kategori..."
            >
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Sepeda</th>
                        <th>Nama Sepeda</th>
                        <th>Merek</th>
                        <th>Kategori</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="bikeTable">

                    <?php if ($totalSepeda > 0): ?>

                        <?php foreach ($sepeda as $i => $item): ?>

                            <tr>

                                <td><?= $i + 1 ?></td>

                                <td class="bike-code">
                                    <?= htmlspecialchars($item['kode_sepeda']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['nama_sepeda']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['merek']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['nama_kategori'] ?? '-') ?>
                                </td>

                                <td>
                                    <?php if ($item['kondisi'] === 'baik'): ?>
                                        <span class="badge">Baik</span>
                                    <?php else: ?>
                                        <span class="badge badge-orange">
                                            <?= htmlspecialchars($item['kondisi']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($item['status'] === 'tersedia'): ?>
                                        <span class="badge">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge badge-pink">
                                            <?= htmlspecialchars($item['status']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty">
                                Belum ada data sepeda.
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
    const searchBike = document.getElementById('searchBike');
    const bikeRows = document.querySelectorAll('#bikeTable tr');

    searchBike.addEventListener('input', function () {
        const keyword = this.value.toLowerCase();

        bikeRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(keyword) ? '' : 'none';
        });
    });
</script>

</body>
</html>
