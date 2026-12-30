<?php
session_start();
require_once "koneksi.php";

if (isset($_SESSION["nim"])) {
    header("Location: beranda_peminjam.php");
    exit;
}

$username    = "";
$errUsername = "";
$errPassword = "";
$errLogin    = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = (string) ($_POST["password"] ?? "");

    if ($username === "") {
        $errUsername = "NIM / Username wajib diisi.";
    }
    if ($password === "") {
        $errPassword = "Password wajib diisi.";
    }

    if ($errUsername === "" && $errPassword === "") {
        $stmt = mysqli_prepare($koneksi, "SELECT id_anggota, nim, nama, password FROM anggota WHERE nim = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $res  = mysqli_stmt_get_result($stmt);
            $data = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);

            $hashDb = (string) ($data["password"] ?? "");
            $validPassword = ($data && $hashDb !== "" && password_verify($password, $hashDb));

            if ($validPassword) {
                session_regenerate_id(true);
                $_SESSION["id_anggota"] = (int) $data["id_anggota"];
                $_SESSION["nim"]        = $data["nim"];
                $_SESSION["nama"]       = $data["nama"];
                header("Location: beranda_peminjam.php");
                exit;
            } else {
                $errLogin = "NIM/Username/password salah";
            }
        } else {
            $errLogin = "Terjadi kesalahan pada sistem.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - Perpustakaan Kelas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-peminjam: #edf2f0;
      --kartu-peminjam: #ffffff;
      --teks-gelap: #152220;
      --hijau-utama: #136f56;
      --hijau-gelap: #0e5441;
      --border-input: #d2ded9;
    }

    body {
      background-color: var(--bg-peminjam);
      color: var(--teks-gelap);
      font-family: Arial, sans-serif;
      min-height: 100vh;
      display: flex;
      align-items: center;
      margin: 0;
    }

    .judul-situs,
    .judul-kartu {
      font-family: 'Playfair Display', Georgia, serif;
      color: var(--teks-gelap);
    }

    .badge-peminjam {
      background-color: var(--hijau-utama) !important;
      color: #ffffff !important;
      font-weight: 600;
      padding: 0.38rem 0.75rem;
    }

    .kartu-masuk {
      background-color: var(--kartu-peminjam);
      border: 1px solid #dde7e3 !important;
      border-radius: 14px;
    }

    .form-control {
      border: 1px solid var(--border-input);
      border-radius: 8px;
      padding: 0.62rem 0.85rem;
      background-color: #fbfdfc;
    }

    .form-control:focus {
      border-color: var(--hijau-utama);
      box-shadow: 0 0 0 0.2rem rgba(19, 111, 86, 0.16);
      background-color: #ffffff;
    }

    .btn-hijau {
      background-color: var(--hijau-utama);
      border-color: var(--hijau-utama);
      color: #ffffff;
      font-weight: bold;
      border-radius: 8px;
      padding: 0.6rem 1rem;
    }

    .btn-hijau:hover,
    .btn-hijau:focus {
      background-color: var(--hijau-gelap);
      border-color: var(--hijau-gelap);
      color: #ffffff;
    }
  </style>
</head>
<body>
  <main class="container py-5" style="max-width: 440px;">

    <header class="d-flex justify-content-center align-items-center flex-wrap gap-2 mb-4">
      <h1 class="judul-situs h3 mb-0">Perpustakaan Kelas</h1>
      <span class="badge rounded-pill badge-peminjam">Halaman Peminjam</span>
    </header>

    <section class="card kartu-masuk shadow-sm">
      <div class="card-body p-4">
        <h2 class="judul-kartu h3 mb-3">Masuk</h2>

        <?php if ($errLogin !== ""): ?>
          <div class="alert alert-danger small py-2"><?= htmlspecialchars($errLogin) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" novalidate>
          <div class="mb-3">
            <label for="username" class="form-label fw-bold">NIM / Username</label>
            <input type="text" class="form-control <?= $errUsername ? 'is-invalid' : '' ?>"
                   id="username" name="username" autocomplete="username"
                   value="<?= htmlspecialchars($username) ?>">
            <div class="invalid-feedback"><?= htmlspecialchars($errUsername) ?></div>
          </div>

          <div class="mb-4">
            <label for="password" class="form-label fw-bold">Password</label>
            <input type="password" class="form-control <?= $errPassword ? 'is-invalid' : '' ?>"
                   id="password" name="password" autocomplete="current-password">
            <div class="invalid-feedback"><?= htmlspecialchars($errPassword) ?></div>
          </div>

          <button type="submit" class="btn btn-hijau w-100">Masuk</button>
        </form>
      </div>
    </section>
  </main>
</body>
</html>
