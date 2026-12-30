<?php
require_once "koneksi.php";

$nama = $nim = $kelas = $hp = "";
$err = [];
$sukses = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama      = trim($_POST["nama"] ?? "");
    $nim       = trim($_POST["nim"] ?? "");
    $kelas     = trim($_POST["kelas"] ?? "");
    $hp        = trim($_POST["hp"] ?? "");
    $password  = (string) ($_POST["password"] ?? "");
    $password2 = (string) ($_POST["password2"] ?? "");

    if ($nama === "")  $err["nama"] = "Nama lengkap wajib diisi.";
    if ($kelas === "") $err["kelas"] = "Kelas wajib diisi.";

    if ($nim === "") {
        $err["nim"] = "NIM / NIS wajib diisi.";
    } else {
        $cek = mysqli_prepare($koneksi, "SELECT id_anggota FROM anggota WHERE nim = ? LIMIT 1");
        if ($cek) {
            mysqli_stmt_bind_param($cek, "s", $nim);
            mysqli_stmt_execute($cek);
            $resCek = mysqli_stmt_get_result($cek);
            if ($resCek && mysqli_fetch_assoc($resCek)) {
                $err["nim"] = "NIM sudah terdaftar";
            }
            mysqli_stmt_close($cek);
        } else {
            $err["nim"] = "Gagal memeriksa ketersediaan NIM.";
        }
    }

    if ($hp !== "" && !preg_match('/^[0-9]{9,15}$/', $hp)) {
        $err["hp"] = "No HP harus berupa angka (9-15 digit).";
    }
    if (strlen($password) < 6) {
        $err["password"] = "Password minimal 6 karakter.";
    }
    if ($password2 !== $password) {
        $err["password2"] = "Password tidak sama.";
    }

    if (empty($err)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $hpDb = ($hp === "") ? null : $hp;

        $stmt = mysqli_prepare($koneksi, "INSERT INTO anggota (nim, nama, kelas, no_hp, password) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "sssss", $nim, $nama, $kelas, $hpDb, $hash);
            if (mysqli_stmt_execute($stmt)) {
                $sukses = true;
                $nama = $nim = $kelas = $hp = "";
                header("Refresh: 2; url=login_peminjam.php");
            } else {
                $err["umum"] = "Gagal menyimpan akun baru.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $err["umum"] = "Terjadi kesalahan pada sistem.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar - Perpustakaan kelas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-peminjam: #edf2f0;
            --kartu-peminjam: #ffffff;
            --teks-gelap: #152220;
            --teks-muted: #5b6d68;
            --hijau-utama: #136f56;
            --hijau-gelap: #0e5441;
            --hijau-muda: #e3f1ec;
            --border-input: #d2ded9;
        }

        body {
            background-color: var(--bg-peminjam);
            color: var(--teks-gelap);
            font-family: Arial, sans-serif;
            min-height: 100vh;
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

        .kartu-daftar {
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

        .teks-bantuan {
            color: var(--teks-muted);
        }

        .link-masuk {
            color: var(--hijau-utama);
            text-decoration: none;
        }

        .link-masuk:hover {
            color: var(--hijau-gelap);
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <main class="container py-5" style="max-width: 440px;">

        <header class="d-flex justify-content-center align-items-center flex-wrap gap-2 mb-4">
            <h1 class="judul-situs h3 mb-0">Perpustakaan kelas</h1>
            <span class="badge rounded-pill badge-peminjam">Halaman Peminjam</span>
        </header>

        <section class="card kartu-daftar shadow-sm">
            <div class="card-body p-4">
                <h2 class="judul-kartu h3 mb-1">Daftar akun baru</h2>
                <p class="small teks-bantuan mb-3">Isi data dirimu. kolom bertanda (wajib) harus diisi.</p>

                <?php if (isset($err["umum"])): ?>
                    <div class="alert alert-danger small py-2"><?= htmlspecialchars($err["umum"]) ?></div>
                <?php endif; ?>

                <form method="post" action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" novalidate>
                    <div class="mb-3">
                        <label for="nama" class="form-label fw-bold">Nama lengkap (wajib)</label>
                        <input type="text" class="form-control <?= isset($err['nama']) ? 'is-invalid' : '' ?>"
                               id="nama" name="nama" value="<?= htmlspecialchars($nama) ?>">
                        <div class="invalid-feedback"><?= htmlspecialchars($err['nama'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="nim" class="form-label fw-bold">NIM / NIS (wajib)</label>
                        <input type="text" class="form-control <?= isset($err['nim']) ? 'is-invalid' : '' ?>"
                               id="nim" name="nim" value="<?= htmlspecialchars($nim) ?>">
                        <div class="invalid-feedback"><?= htmlspecialchars($err['nim'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="kelas" class="form-label fw-bold">Kelas (wajib)</label>
                        <input type="text" class="form-control <?= isset($err['kelas']) ? 'is-invalid' : '' ?>"
                               id="kelas" name="kelas" value="<?= htmlspecialchars($kelas) ?>">
                        <div class="invalid-feedback"><?= htmlspecialchars($err['kelas'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="hp" class="form-label fw-bold">No HP</label>
                        <input type="tel" class="form-control <?= isset($err['hp']) ? 'is-invalid' : '' ?>"
                               id="hp" name="hp" value="<?= htmlspecialchars($hp) ?>">
                        <div class="invalid-feedback"><?= htmlspecialchars($err['hp'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label fw-bold">Password (wajib)</label>
                        <input type="password" class="form-control <?= isset($err['password']) ? 'is-invalid' : '' ?>"
                               id="password" name="password">
                        <div class="invalid-feedback"><?= htmlspecialchars($err['password'] ?? '') ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="password2" class="form-label fw-bold">Ulangi password (wajib)</label>
                        <input type="password" class="form-control <?= isset($err['password2']) ? 'is-invalid' : '' ?>"
                               id="password2" name="password2">
                        <div class="invalid-feedback"><?= htmlspecialchars($err['password2'] ?? '') ?></div>
                    </div>

                    <button type="submit" class="btn btn-hijau w-100">Daftar</button>
                </form>

                <?php if ($sukses): ?>
                <div class="alert alert-success text-center small mt-3 mb-0">
                    Akun berhasil dibuat
                </div>
                <?php endif; ?>

                <p class="text-center small teks-bantuan mt-4 mb-0">
                    Sudah punya akun? <a href="login_peminjam.php" class="fw-bold link-masuk">Masuk</a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
