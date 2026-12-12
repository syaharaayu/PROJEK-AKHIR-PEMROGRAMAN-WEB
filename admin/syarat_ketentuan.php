
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

$query = "
    SELECT
        id_terms,
        versi,
        isi_ketentuan,
        status,
        tanggal_dibuat
    FROM terms_versions
    ORDER BY tanggal_dibuat DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data: " . mysqli_error($conn));
}

$totalKetentuan = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Syarat dan Ketentuan - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f7fc;
            color: #26354d;
        }

        .main-content {
            margin-left: 260px;
            padding: 32px;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 25px;
            color: #245da9;
            margin-bottom: 5px;
        }

        .page-header p {
            font-size: 13px;
            color: #7b8798;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            border-radius: 9px;
            background: #3979cf;
            color: white;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn:hover {
            background: #245da9;
        }

        .summary-card {
            background: white;
            max-width: 280px;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
            margin-bottom: 24px;
        }

        .summary-card .label {
            font-size: 12px;
            color: #8290a3;
            margin-bottom: 8px;
        }

        .summary-card .number {
            font-size: 28px;
            font-weight: 700;
            color: #3979cf;
        }

        .table-card {
            background: white;
            padding: 24px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
        }

        .table-header {
            margin-bottom: 18px;
        }

        .table-header h2 {
            font-size: 17px;
            color: #30435f;
        }

        .table-header p {
            font-size: 12px;
            color: #8995a5;
            margin-top: 4px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 750px;
            border-collapse: collapse;
        }

        th {
            padding: 14px;
            background: #eaf3ff;
            color: #245da9;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #edf0f5;
            color: #536176;
            font-size: 12px;
            vertical-align: top;
        }

        tbody tr:hover {
            background: #fafcff;
        }

        .version {
            font-weight: 600;
            color: #354965;
            white-space: nowrap;
        }

        .content-cell {
            min-width: 280px;
            max-width: 450px;
            line-height: 1.8;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .date {
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
            color: #929eae;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 22px;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 16px;
            }

            .page-header h1 {
                font-size: 21px;
            }

            .table-card {
                padding: 16px;
            }
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <div>
            <h1>Syarat & Ketentuan</h1>
            <p>
                Halo, <?= htmlspecialchars($namaAdmin); ?>.
                Kelola ketentuan penggunaan layanan rental SaVi Ride.
            </p>
        </div>

        <a href="tambah_syarat_ketentuan.php" class="btn">
            + Tambah Ketentuan Baru
        </a>
    </div>

    <section class="summary-card">
        <div class="label">Total Versi Ketentuan</div>
        <div class="number"><?= $totalKetentuan; ?></div>
    </section>

    <section class="table-card">
        <div class="table-header">
            <h2>Daftar Syarat dan Ketentuan</h2>
            <p>Riwayat versi ketentuan yang tersimpan dalam sistem.</p>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Versi</th>
                        <th>Isi Ketentuan</th>
                        <th>Status</th>
                        <th>Tanggal Dibuat</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($totalKetentuan > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td class="version">
                                    <?= htmlspecialchars($row["versi"]); ?>
                                </td>

                                <td class="content-cell">
                                    <?= nl2br(htmlspecialchars($row["isi_ketentuan"])); ?>
                                </td>

                                <td>
                                    <span class="status">
                                        <?= htmlspecialchars($row["status"]); ?>
                                    </span>
                                </td>

                                <td class="date">
                                    <?= htmlspecialchars($row["tanggal_dibuat"]); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada syarat dan ketentuan.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>

<?php mysqli_free_result($result); ?>
