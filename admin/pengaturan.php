
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pesan = 'Pengaturan berhasil diperbarui pada tampilan. Penyimpanan permanen menunggu integrasi backend.';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Website - SaVi Ride</title>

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

        .notice {
            padding: 15px 18px;
            background: #fff0f6;
            border: 1px solid #f8d5e5;
            border-radius: 10px;
            color: #a34d77;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        .success {
            padding: 14px 17px;
            background: #eaf8ef;
            color: #287a48;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .settings-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
            margin-bottom: 22px;
        }

        .settings-card h2 {
            color: #263f63;
            font-size: 19px;
            margin-bottom: 7px;
        }

        .settings-card .description {
            color: #8995a8;
            font-size: 13px;
            margin-bottom: 22px;
            line-height: 1.6;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-size: 13px;
            font-weight: bold;
            color: #52647e;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
            color: #52647e;
            background: #fff;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #3979cf;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .color-options {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .color-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #65738a;
        }

        .color-box {
            width: 25px;
            height: 25px;
            border-radius: 6px;
        }

        .blue {
            background: #3979cf;
        }

        .pink {
            background: #ef8eb8;
        }

        .white {
            background: white;
            border: 1px solid #ddd;
        }

        .btn-save {
            border: none;
            background: #3979cf;
            color: white;
            padding: 13px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-save:hover {
            background: #245da9;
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
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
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
        <a href="laporan.php">Laporan</a>
        <a href="pengaturan.php" class="active">Pengaturan Website</a>
    </nav>

    <div class="menu-title">AKUN</div>
    <nav class="menu">
        <a href="../logout.php">Keluar</a>
    </nav>
</aside>

<main class="main">

    <header class="topbar">
        <h1>Pengaturan Website</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Pengaturan SaVi Ride</h2>
        <p>
            Kelola informasi umum dan identitas website SaVi Ride
            agar informasi layanan dapat ditampilkan dengan jelas
            kepada pelanggan.
        </p>
    </section>

    <?php if ($pesan): ?>
        <div class="success">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="notice">
        <strong>Catatan:</strong>
        Formulir ini masih berupa tampilan frontend. Tombol simpan
        belum menyimpan perubahan secara permanen ke database.
    </div>

    <form method="POST">

        <section class="settings-card">
            <h2>Identitas Website</h2>
            <p class="description">
                Informasi dasar yang digunakan pada website SaVi Ride.
            </p>

            <div class="form-grid">

                <div class="form-group">
                    <label>Nama Website</label>
                    <input type="text" name="nama_website"
                           value="SaVi Ride">
                </div>

                <div class="form-group">
                    <label>Nama Layanan</label>
                    <input type="text" name="nama_layanan"
                           value="Padang Rental Bike">
                </div>

                <div class="form-group full">
                    <label>Deskripsi Website</label>
                    <textarea name="deskripsi">SaVi Ride merupakan layanan penyewaan sepeda di Kota Padang yang memudahkan pelanggan menjelajahi kota dengan lebih bebas.</textarea>
                </div>

            </div>
        </section>

        <section class="settings-card">
            <h2>Informasi Kontak</h2>
            <p class="description">
                Informasi yang dapat digunakan pelanggan untuk menghubungi
                SaVi Ride.
            </p>

            <div class="form-grid">

                <div class="form-group">
                    <label>Nomor Telepon</label>
                    <input type="text" name="telepon"
                           placeholder="Masukkan nomor telepon">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email"
                           placeholder="Masukkan email">
                </div>

                <div class="form-group full">
                    <label>Alamat Usaha</label>
                    <textarea name="alamat"
                              placeholder="Masukkan alamat SaVi Ride"></textarea>
                </div>

            </div>
        </section>

        <section class="settings-card">
            <h2>Tampilan Website</h2>
            <p class="description">
                Identitas warna yang digunakan pada tampilan SaVi Ride.
            </p>

            <div class="color-options">

                <div class="color-item">
                    <span class="color-box blue"></span>
                    Biru Utama
                </div>

                <div class="color-item">
                    <span class="color-box pink"></span>
                    Pink Aksen
                </div>

                <div class="color-item">
                    <span class="color-box white"></span>
                    Putih
                </div>

            </div>
        </section>

        <button type="submit" class="btn-save">
            Simpan Pengaturan
        </button>

    </form>

    <a href="index.php" class="back">← Kembali ke Dashboard</a>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. All Rights Reserved.
    </footer>

</main>

</body>
</html>
