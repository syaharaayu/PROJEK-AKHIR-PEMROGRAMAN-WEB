
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
$kataKunci = trim($_GET["cari"] ?? "");

// Statistik karyawan
$totalKaryawan = 0;
$totalAktif = 0;
$totalNonaktif = 0;

$resultTotal = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'aktif'), 0) AS aktif,
        COALESCE(SUM(status = 'nonaktif'), 0) AS nonaktif
    FROM users
    WHERE role = 'karyawan'
");

if ($resultTotal) {
    $dataTotal = $resultTotal->fetch_assoc();

    $totalKaryawan = (int) $dataTotal["total"];
    $totalAktif = (int) $dataTotal["aktif"];
    $totalNonaktif = (int) $dataTotal["nonaktif"];
}

// Data karyawan
$sql = "
    SELECT
        id_user,
        nama,
        email,
        no_hp,
        status,
        created_at
    FROM users
    WHERE role = 'karyawan'
";

if ($kataKunci !== "") {
    $sql .= "
        AND (
            nama LIKE ?
            OR email LIKE ?
            OR no_hp LIKE ?
        )
    ";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

if ($kataKunci !== "") {
    $pencarian = "%" . $kataKunci . "%";
    $stmt->bind_param(
        "sss",
        $pencarian,
        $pencarian,
        $pencarian
    );
}

$stmt->execute();
$dataKaryawan = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Karyawan | SaVi Ride</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: #356da9;
            background: linear-gradient(
                135deg,
                #dceeff 0%,
                #eaf1ff 38%,
                #f8e8f0 72%,
                #ffe4ed 100%
            );
            background-attachment: fixed;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* AREA UTAMA */
        .main {
            margin-left: 255px;
            padding: 32px;
            min-height: 100vh;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 25px;
            font-weight: 800;
            color: #356da9;
        }

        .topbar p {
            font-size: 13px;
            color: #6686a9;
            margin-top: 5px;
        }

        .admin-profile {
            background: rgba(255, 255, 255, .85);
            padding: 11px 18px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            color: #356da9;
            box-shadow: 0 5px 18px rgba(93, 130, 170, .12);
        }

        /* WELCOME */
        .welcome {
            background: rgba(255, 255, 255, .78);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 22px;
            padding: 28px 32px;
            margin-bottom: 25px;
            box-shadow: 0 7px 22px rgba(93, 130, 170, .10);
        }

        .welcome h2 {
            font-size: 22px;
            font-weight: 800;
            color: #356da9;
            margin-bottom: 7px;
        }

        .welcome p {
            color: #6686a9;
            font-size: 13px;
        }

        /* STATISTIK */
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, .9);
            padding: 22px;
            border-radius: 18px;
            box-shadow: 0 6px 20px rgba(93, 130, 170, .12);
            border: 1px solid rgba(255, 255, 255, .8);
            transition: .2s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
        }

        .stat-card .label {
            font-size: 12px;
            font-weight: 700;
            color: #8199b5;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 27px;
            font-weight: 800;
            color: #356da9;
        }

        .stat-card.aktif .number {
            color: #319b79;
        }

        .stat-card.nonaktif .number {
            color: #df7897;
        }

        /* DAFTAR KARYAWAN */
        .section-title {
            font-size: 19px;
            font-weight: 800;
            color: #356da9;
            margin-bottom: 17px;
        }

        .table-container {
            background: rgba(255, 255, 255, .92);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 6px 20px rgba(93, 130, 170, .12);
            overflow-x: auto;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .table-header h2 {
            font-size: 16px;
            font-weight: 800;
            color: #356da9;
        }

        .search-form {
            display: flex;
            gap: 8px;
        }

        .search-form input {
            width: 260px;
            padding: 10px 13px;
            border: 1px solid #d8e5f3;
            border-radius: 10px;
            outline: none;
            font-family: inherit;
            font-size: 12px;
            color: #52779e;
            background: #ffffff;
        }

        .search-form input:focus {
            border-color: #8bb5e8;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .08);
        }

        .search-form button {
            border: none;
            background: #3979cf;
            color: white;
            padding: 10px 18px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .search-form button:hover {
            background: #245da9;
        }

        .reset-search {
            display: inline-flex;
            align-items: center;
            padding: 9px 12px;
            border-radius: 10px;
            background: #fff0f5;
            color: #df7897;
            font-size: 12px;
            font-weight: 700;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th {
            text-align: left;
            padding: 13px 10px;
            font-size: 11px;
            color: #8aa0b9;
            border-bottom: 1px solid #edf1f7;
        }

        td {
            padding: 14px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #52779e;
            border-bottom: 1px solid #f1f4f8;
        }

        tbody tr:hover {
            background: #fbfdff;
        }

        .nama-karyawan {
            color: #356da9;
            font-weight: 800;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
        }

        .status.aktif {
            background: #e2f7ef;
            color: #319b79;
        }

        .status.nonaktif {
            background: #fff0f5;
            color: #df7897;
        }

        .empty {
            text-align: center;
            padding: 30px 15px;
            color: #91a9c5;
            font-size: 12px;
        }

        /* RESPONSIVE */
        @media (max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 750px) {
            .main {
                margin-left: 0;
                padding: 20px;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .table-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .search-form {
                width: 100%;
            }

            .search-form input {
                width: 100%;
            }
        }

        @media (max-width: 450px) {
            .stats {
                grid-template-columns: 1fr;
            }

            .search-form {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Data Karyawan</h1>
            <p>Kelola dan pantau seluruh akun karyawan SaVi Ride.</p>
        </div>

        <div class="admin-profile">
            <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </div>

    <section class="welcome">
        <h2>Manajemen Data Karyawan</h2>
        <p>
            Halaman ini menampilkan informasi akun karyawan yang terdaftar
            sebagai karyawan di sistem SaVi Ride.
        </p>
    </section>

    <section class="stats">

        <div class="stat-card">
            <div class="label">TOTAL KARYAWAN</div>
            <div class="number"><?= $totalKaryawan; ?></div>
        </div>

        <div class="stat-card aktif">
            <div class="label">KARYAWAN AKTIF</div>
            <div class="number"><?= $totalAktif; ?></div>
        </div>

        <div class="stat-card nonaktif">
            <div class="label">KARYAWAN NONAKTIF</div>
            <div class="number"><?= $totalNonaktif; ?></div>
        </div>

    </section>

    <h2 class="section-title">Daftar Akun Karyawan</h2>

    <section class="table-container">

        <div class="table-header">

            <h2>Informasi Karyawan</h2>

            <form method="GET" class="search-form">

                <input
                    type="text"
                    name="cari"
                    placeholder="Cari nama, email, atau nomor HP..."
                    value="<?= htmlspecialchars($kataKunci); ?>"
                >

                <button type="submit">Cari</button>

                <?php if ($kataKunci !== ""): ?>
                    <a href="karyawan.php" class="reset-search">Reset</a>
                <?php endif; ?>

            </form>

        </div>

        <table>

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Karyawan</th>
                    <th>Email</th>
                    <th>Nomor HP</th>
                    <th>Status</th>
                    <th>Tanggal Daftar</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($dataKaryawan && $dataKaryawan->num_rows > 0): ?>

                    <?php $nomor = 1; ?>

                    <?php while ($karyawan = $dataKaryawan->fetch_assoc()): ?>

                        <tr>
                            <td><?= $nomor++; ?></td>

                            <td class="nama-karyawan">
                                <?= htmlspecialchars($karyawan["nama"]); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($karyawan["email"]); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($karyawan["no_hp"] ?? "-"); ?>
                            </td>

                            <td>
                                <span class="status <?= htmlspecialchars($karyawan["status"]); ?>">
                                    <?= htmlspecialchars(ucfirst($karyawan["status"])); ?>
                                </span>
                            </td>

                            <td>
                                <?= date("d-m-Y H:i", strtotime($karyawan["created_at"])); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            <?php if ($kataKunci !== ""): ?>
                                Data karyawan tidak ditemukan.
                            <?php else: ?>
                                Belum ada akun dengan role karyawan.
                            <?php endif; ?>
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

</main>

</body>
</html>

<?php
$stmt->close();
?>
