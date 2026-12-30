<?php
session_start();
require_once __DIR__ . '/koneksi.php';

if (!empty($_SESSION['id_admin']) && !empty($_SESSION['username_admin'])) {
    header("Location: dashboard_admin.php");
    exit;
}

$error = "";
$nama_val = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_val     = trim($_POST['nama'] ?? '');
    $password_val = $_POST['password'] ?? '';

    if ($nama_val === '' || $password_val === '') {
        $error = "username atau password salah";
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id_admin, username, nama, password FROM admin WHERE username = ? OR nama = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ss", $nama_val, $nama_val);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $admin = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            $db_pass = (string) ($admin['password'] ?? '');
            $valid = false;

            if ($admin && $db_pass !== '') {
                $valid = password_verify($password_val, $db_pass) || hash_equals($db_pass, $password_val);
            }

            if ($valid) {
                session_regenerate_id(true);
                $_SESSION['id_admin']       = (int) $admin['id_admin'];
                $_SESSION['username_admin'] = (string) $admin['username'];
                $_SESSION['nama_admin']     = (string) ($admin['nama'] ?? $admin['username']);
                header("Location: dashboard_admin.php");
                exit;
            } else {
                $error = "username atau password salah";
            }
        } else {
            $error = "username atau password salah";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #122b39;
            font-family: serif;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 16px;
        }

        .container-login h2 {
            color: white;
            font-size: 32px;
            margin-bottom: 20px;
            font-weight: normal;
            text-align: center;
        }

        form {
            width: 380px;
            max-width: 100%;
            padding: 30px;
            background-color: #ffffff;
            border-radius: 24px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            box-sizing: border-box;
        }

        form h3 {
            margin-top: 0;
            margin-bottom: 24px;
            font-size: 24px;
            color: #122b39;
            font-family: serif;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: #333;
            font-weight: normal;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-bottom: 16px;
            border: none;
            background-color: #f4f6f8;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 14px;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background-color: #136f56;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            margin-top: 10px;
        }

        .btn-login:hover {
            background-color: #0f5844;
            color: white;
        }

        .pesan-error {
            background-color: #fde8e8;
            color: #9b1c1c;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>
    <div class="container-login">
        <h2>Perpustakaan Kelas</h2>
        <form id="formLoginAdmin" method="post" novalidate>
            <h3>Login Admin</h3>

            <div id="boxError" class="pesan-error <?= $error !== '' ? '' : 'd-none' ?>">
                <?= htmlspecialchars($error) ?>
            </div>

            <label for="nama">Username:</label>
            <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama_val) ?>">

            <label for="password">Password:</label>
            <input type="password" id="password" name="password">

            <button type="submit" class="btn-login">Login</button>
        </form>
    </div>

    <script>
        const formLogin = document.getElementById("formLoginAdmin");
        const inputNama = document.getElementById("nama");
        const inputPass = document.getElementById("password");
        const boxError  = document.getElementById("boxError");

        formLogin.addEventListener("submit", function (e) {
            if (inputNama.value.trim() === "" || inputPass.value === "") {
                e.preventDefault();
                boxError.textContent = "username atau password salah";
                boxError.classList.remove("d-none");
            }
        });
    </script>
</body>
</html>
