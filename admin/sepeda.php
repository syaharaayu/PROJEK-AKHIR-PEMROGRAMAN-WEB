
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Sepeda - SaVi Ride</title>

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
            margin-bottom: 28px;
            gap: 15px;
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
            margin-bottom: 22px;
        }

        .content-header h2 {
            color: #263f63;
            font-size: 19px;
        }

        .search-filter {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-filter input,
        .search-filter select {
            padding: 11px 13px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
            background: white;
        }

        .search-filter input:focus,
        .search-filter select:focus {
            border-color: #3979cf;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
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

        .bike-image {
            width: 55px;
            height: 45px;
            object-fit: cover;
            border-radius: 8px;
            background: #f1f4f8;
        }

        .no-image {
            width: 55px;
            height: 45px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 8px;
            background: #eaf3ff;
            font-size: 23px;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            background: #eaf3ff;
            color: #3979cf;
        }

        .status-unavailable {
            background: #fff0f6;
            color: #df6d9f;
        }

        .empty {
            padding: 30px;
            text-align: center;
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
        <a href="sepeda.php" class="active">Kelola Sepeda</a>
        <a href="kategori.php">Kategori Sepeda</a>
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
        <h1>Kelola Sepeda</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Data Sepeda SaVi Ride</h2>
        <p>
            Halaman ini digunakan untuk melihat dan memantau seluruh
            sepeda yang tersedia dalam sistem penyewaan SaVi Ride.
        </p>
    </section>

    <section class="content">

        <div class="content-header">
            <h2>Daftar Sepeda</h2>

            <div class="search-filter">
                <input
                    type="text"
                    id="searchBike"
                    placeholder="Cari kode atau nama sepeda..."
                >

                <select id="filterCategory">
                    <option value="">Semua Kategori</option>
                    <?php
                    $kategori = [];

                    foreach ($sepeda as $bike) {
                        $namaKategori = $bike['nama_kategori'] ?? '';

                        if ($namaKategori !== '' && !in_array($namaKategori, $kategori)) {
                            $kategori[] = $namaKategori;
                        }
                    }

                    foreach ($kategori as $namaKategori):
                    ?>
                        <option value="<?= htmlspecialchars($namaKategori) ?>">
                            <?= htmlspecialchars($namaKategori) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Foto</th>
                        <th>Kode Sepeda</th>
                        <th>Nama Sepeda</th>
                        <th>Merek</th>
                        <th>Kategori</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="bikeTable">
                    <?php if (count($sepeda) > 0): ?>
                        <?php foreach ($sepeda as $i => $bike): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td>
                                    <?php if (!empty($bike['foto'])): ?>
                                        <img
                                            class="bike-image"
                                            src="../<?= htmlspecialchars($bike['foto']) ?>"
                                            alt="Foto sepeda"
                                        >
                                    <?php else: ?>
                                        <div class="no-image">🚲</div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($bike['kode_sepeda']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($bike['nama_sepeda']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($bike['merek']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($bike['nama_kategori'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($bike['kondisi']) ?>
                                </td>

                                <td>
                                    <?php
                                    $status = strtolower($bike['status']);
                                    $tersedia = ($status === 'tersedia');
                                    ?>

                                    <span class="status <?= !$tersedia ? 'status-unavailable' : '' ?>">
                                        <?= htmlspecialchars(ucfirst($bike['status'])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="empty">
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
    const searchInput = document.getElementById('searchBike');
    const categoryFilter = document.getElementById('filterCategory');
    const rows = document.querySelectorAll('#bikeTable tr');

    function filterBikes() {
        const keyword = searchInput.value.toLowerCase();
        const category = categoryFilter.value.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const matchKeyword = text.includes(keyword);
            const matchCategory = !category || text.includes(category);

            row.style.display =
                matchKeyword && matchCategory ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterBikes);
    categoryFilter.addEventListener('change', filterBikes);
</script>

</body>
</html>
