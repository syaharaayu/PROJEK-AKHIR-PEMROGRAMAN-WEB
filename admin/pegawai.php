
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Mengambil struktur kolom tabel employees
$columns = [];
$excludedColumns = [
    'password',
    'password_hash',
    'token',
    'reset_token'
];

$columnResult = mysqli_query($conn, "SHOW COLUMNS FROM employees");

if (!$columnResult) {
    die("Gagal membaca struktur tabel pegawai: " . mysqli_error($conn));
}

while ($column = mysqli_fetch_assoc($columnResult)) {
    $field = $column['Field'];

    if (!in_array(strtolower($field), $excludedColumns, true)) {
        $columns[] = $field;
    }
}

// Mengambil data pegawai
$result = mysqli_query($conn, "SELECT * FROM employees LIMIT 100");

if (!$result) {
    die("Gagal mengambil data pegawai: " . mysqli_error($conn));
}

$pegawai = [];

while ($row = mysqli_fetch_assoc($result)) {
    $pegawai[] = $row;
}

$totalPegawai = count($pegawai);

function aman($value) {
    if ($value === null || $value === '') {
        return '-';
    }

    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pegawai - Admin SaVi Ride</title>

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
            left: 0;
            top: 0;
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

        .summary {
            background: white;
            padding: 22px;
            border-radius: 13px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .summary p {
            color: #8995a8;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .summary h2 {
            color: #3979cf;
            font-size: 28px;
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
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .content-header h2 {
            color: #263f63;
            font-size: 19px;
        }

        .search {
            padding: 11px 13px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
            min-width: 230px;
            font-size: 13px;
        }

        .search:focus {
            border-color: #3979cf;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf0f5;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
            white-space: nowrap;
        }

        td {
            color: #65738a;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #8995a8;
        }

        .notice {
            margin-top: 18px;
            padding: 13px 15px;
            background: #fff0f6;
            color: #a64e79;
            border-radius: 9px;
            font-size: 12px;
            line-height: 1.6;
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

        @media (max-width: 550px) {
            .search {
                width: 100%;
                min-width: 0;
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
        <a href="pegawai.php" class="active">Data Pegawai</a>
        <a href="pembayaran.php">Data Pembayaran</a>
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
        <h1>Data Pegawai</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Manajemen Data Pegawai</h2>
        <p>
            Halaman ini digunakan untuk melihat informasi pegawai
            yang tersimpan dalam database SaVi Ride.
        </p>
    </section>

    <section class="summary">
        <p>Total Data Pegawai</p>
        <h2><?= $totalPegawai ?></h2>
    </section>

    <section class="content">

        <div class="content-header">
            <h2>Daftar Pegawai</h2>

            <input
                type="text"
                id="searchPegawai"
                class="search"
                placeholder="Cari data pegawai..."
            >
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>

                        <?php foreach ($columns as $column): ?>
                            <th><?= aman($column) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>

                <tbody id="pegawaiTable">

                    <?php if ($totalPegawai > 0): ?>

                        <?php foreach ($pegawai as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>

                                <?php foreach ($columns as $column): ?>
                                    <td><?= aman($item[$column] ?? null) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="<?= count($columns) + 1 ?>" class="empty">
                                Belum ada data pegawai.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

        <div class="notice">
            Catatan: Halaman ini masih berfungsi untuk melihat data.
            Fitur tambah, ubah, dan hapus pegawai akan disambungkan
            setelah struktur tabel dan proses backend dikonfirmasi.
        </div>

    </section>

    <a href="index.php" class="back">← Kembali ke Dashboard</a>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. All Rights Reserved.
    </footer>

</main>

<script>
    const searchPegawai = document.getElementById('searchPegawai');
    const rows = document.querySelectorAll('#pegawaiTable tr');

    searchPegawai.addEventListener('input', function () {
        const keyword = this.value.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(keyword) ? '' : 'none';
        });
    });
</script>

</body>
</html>
