
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION["id_user"])) {
    if ($_SESSION["role"] === "admin") {
        header("Location: admin/dashboard.php");
    } elseif ($_SESSION["role"] === "karyawan") {
        header("Location: karyawan/dashboard.php");
    } else {
        header("Location: penyewa/dashboard.php");
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SaVi Ride</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .login-container {
            background: white;
            width: 100%;
            max-width: 420px;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }

        h1 {
            text-align: center;
            color: #245b45;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 25px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #245b45;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
        }

        button:hover {
            background: #194332;
        }

        .links {
            text-align: center;
            margin-top: 20px;
            color: #555;
        }

        a {
            color: #245b45;
            text-decoration: none;
        }

        .back {
            display: block;
            text-align: center;
            margin-top: 18px;
        }
    </style>
</head>

<body>

    <div class="login-container">

        <h1>SaVi Ride</h1>

        <p class="subtitle">Silakan login ke akun kamu</p>

        <form action="actions/login.php" method="POST">

            <label for="email">Email</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Masukkan email"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                required
            >

            <button type="submit">Login</button>

        </form>

        <div class="links">
            Belum punya akun?
            <a href="register.php">Daftar sekarang</a>
        </div>

        <a href="index.html" class="back">Kembali ke Beranda</a>

    </div>

</body>
</html>
