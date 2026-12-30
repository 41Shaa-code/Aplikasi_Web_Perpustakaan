<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

session_start();
if (!isset($_SESSION["nim"])) {
    header("Location: login_peminjam.php");
    exit;
}
require_once "koneksi.php";

$nimSesi = (string) $_SESSION["nim"];

$pesanData     = "";
$errorData     = "";
$pesanPassword = "";
$errorPassword = "";
$bukaModeUbah  = false;

$profil = [
    "id_anggota" => 0,
    "nama"       => (string) ($_SESSION["nama"] ?? ""),
    "nim"        => $nimSesi,
    "kelas"      => "",
    "no_hp"      => "",
    "password"   => "",
];

$stmtAmbil = mysqli_prepare($koneksi, "SELECT id_anggota, nama, nim, kelas, no_hp, password FROM anggota WHERE nim = ? LIMIT 1");
if ($stmtAmbil) {
    mysqli_stmt_bind_param($stmtAmbil, "s", $nimSesi);
    mysqli_stmt_execute($stmtAmbil);
    $resAmbil = mysqli_stmt_get_result($stmtAmbil);
    if ($resAmbil && ($row = mysqli_fetch_assoc($resAmbil))) {
        $profil = [
            "id_anggota" => (int) ($row["id_anggota"] ?? 0),
            "nama"       => (string) ($row["nama"] ?? ""),
            "nim"        => (string) ($row["nim"] ?? $nimSesi),
            "kelas"      => (string) ($row["kelas"] ?? ""),
            "no_hp"      => (string) ($row["no_hp"] ?? ""),
            "password"   => (string) ($row["password"] ?? ""),
        ];
    }
    mysqli_stmt_close($stmtAmbil);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    if ($aksi === "ubah_data") {
        $namaBaru  = trim((string) ($_POST["nama"] ?? ""));
        $nimBaru   = trim((string) ($_POST["nim"] ?? ""));
        $kelasBaru = trim((string) ($_POST["kelas"] ?? ""));
        $hpBaru    = trim((string) ($_POST["no_hp"] ?? $_POST["hp"] ?? ""));

        $profil["nama"]  = $namaBaru;
        $profil["nim"]   = $nimBaru;
        $profil["kelas"] = $kelasBaru;
        $profil["no_hp"] = $hpBaru;

        $namaKosong = ($namaBaru === "");
        $nimKosong  = ($nimBaru === "");
        if ($namaKosong || $nimKosong) {
            $errorData = "Nama dan NIM wajib diisi.";
            $bukaModeUbah = true;
        } elseif ($hpBaru !== "" && !preg_match('/^[0-9]{9,15}$/', $hpBaru)) {
            $errorData = "No HP harus berupa angka (9-15 digit).";
            $bukaModeUbah = true;
        } else {
            $nimBentrok = false;
            $stmtCek = mysqli_prepare($koneksi, "SELECT id_anggota FROM anggota WHERE nim = ? AND nim <> ? LIMIT 1");
            if ($stmtCek) {
                mysqli_stmt_bind_param($stmtCek, "ss", $nimBaru, $nimSesi);
                mysqli_stmt_execute($stmtCek);
                $resCek = mysqli_stmt_get_result($stmtCek);
                if ($resCek && mysqli_fetch_assoc($resCek)) {
                    $nimBentrok = true;
                }
                mysqli_stmt_close($stmtCek);
            }

            if ($nimBentrok) {
                $errorData = "NIM sudah terdaftar.";
                $bukaModeUbah = true;
            } else {
                $hpDb = (string) $hpBaru;
                $stmtUpd = mysqli_prepare($koneksi, "UPDATE anggota SET nama = ?, nim = ?, kelas = ?, no_hp = ? WHERE nim = ?");
                if ($stmtUpd) {
                    mysqli_stmt_bind_param($stmtUpd, "sssss", $namaBaru, $nimBaru, $kelasBaru, $hpDb, $nimSesi);
                    if (mysqli_stmt_execute($stmtUpd)) {
                        $_SESSION["nim"]  = $nimBaru;
                        $_SESSION["nama"] = $namaBaru;
                        $nimSesi = $nimBaru;
                        $pesanData = "Data diri berhasil disimpan.";
                    } else {
                        $errorData = "Gagal menyimpan data diri.";
                        $bukaModeUbah = true;
                    }
                    mysqli_stmt_close($stmtUpd);
                } else {
                    $errorData = "Terjadi kesalahan pada sistem.";
                    $bukaModeUbah = true;
                }
            }
        }
    } elseif ($aksi === "ubah_password") {
        $pwLama  = (string) ($_POST["pw_lama"] ?? "");
        $pwBaru  = (string) ($_POST["pw_baru"] ?? "");
        $pwUlang = (string) ($_POST["pw_ulang"] ?? "");

        if ($pwLama === "") {
            $errorPassword = "Password lama wajib diisi.";
        } elseif (strlen($pwBaru) < 6) {
            $errorPassword = "Password baru minimal 6 karakter.";
        } elseif ($pwUlang !== $pwBaru) {
            $errorPassword = "Password tidak sama.";
        } else {
            $hashDb = (string) ($profil["password"] ?? "");
            $pwValid = ($hashDb !== "" && password_verify($pwLama, $hashDb));
            if (!$pwValid) {
                $errorPassword = "Password lama salah.";
            } else {
                $hashBaru = password_hash($pwBaru, PASSWORD_DEFAULT);
                $stmtPw = mysqli_prepare($koneksi, "UPDATE anggota SET password = ? WHERE nim = ?");
                if ($stmtPw) {
                    mysqli_stmt_bind_param($stmtPw, "ss", $hashBaru, $nimSesi);
                    if (mysqli_stmt_execute($stmtPw)) {
                        $profil["password"] = $hashBaru;
                        $pesanPassword = "Password berhasil diubah.";
                    } else {
                        $errorPassword = "Gagal mengubah password.";
                    }
                    mysqli_stmt_close($stmtPw);
                } else {
                    $errorPassword = "Terjadi kesalahan pada sistem.";
                }
            }
        }
    }
}

$dataProfilJs = [
    "nama"  => (string) ($profil["nama"] ?? ""),
    "nim"   => (string) ($profil["nim"] ?? ""),
    "kelas" => (string) ($profil["kelas"] ?? ""),
    "hp"    => (string) ($profil["no_hp"] ?? ""),
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profil - Perpustakaan Kelas</title>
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
      --border-halus: #dde7e3;
    }

    body {
      background-color: var(--bg-peminjam);
      color: var(--teks-gelap);
      font-family: Arial, sans-serif;
      min-height: 100vh;
      margin: 0;
    }

    .navbar-perpus {
      background-color: #ffffff;
      border-bottom: 2px solid var(--hijau-utama);
      padding-top: 0.7rem;
      padding-bottom: 0.7rem;
    }

    .judul-situs,
    .judul-halaman {
      font-family: 'Playfair Display', Georgia, serif;
      color: var(--teks-gelap);
    }

    .badge-peminjam {
      background-color: var(--hijau-utama) !important;
      color: #ffffff !important;
      font-weight: 600;
      padding: 0.35rem 0.7rem;
    }

    .navbar-perpus .nav-link {
      color: var(--teks-muted);
      font-weight: 500;
      padding: 0.45rem 0.75rem;
      border-bottom: 2px solid transparent;
    }

    .navbar-perpus .nav-link:hover,
    .navbar-perpus .nav-link.active {
      color: var(--hijau-utama);
      font-weight: 700;
      border-bottom-color: var(--hijau-utama);
    }

    .kartu-profil {
      background-color: var(--kartu-peminjam);
      border: 1px solid var(--border-halus) !important;
      border-radius: 12px;
    }

    .form-control {
      border: 1px solid #d2ded9;
      border-radius: 8px;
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

  <nav class="navbar navbar-expand-md navbar-perpus">
    <div class="container" style="max-width: 1000px;">
      <a class="navbar-brand d-flex align-items-center gap-2" href="beranda_peminjam.php">
        <span class="judul-situs h5 mb-0">Perpustakaan Kelas</span>
        <span class="badge rounded-pill badge-peminjam">Halaman Peminjam</span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse justify-content-end" id="menu">
        <ul class="navbar-nav">
          <li class="nav-item"><a class="nav-link" href="beranda_peminjam.php">Beranda</a></li>
          <li class="nav-item"><a class="nav-link" href="katalog_peminjam.php">Katalog</a></li>
          <li class="nav-item"><a class="nav-link" href="riwayat_peminjam.php">Riwayat</a></li>
          <li class="nav-item"><a class="nav-link active" href="profil_peminjam.php">Profil</a></li>
          <li class="nav-item"><a class="nav-link" href="beranda_peminjam.php?aksi=keluar">Keluar</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container py-4" style="max-width: 1000px;">

    <h1 class="judul-halaman fw-bold mb-4">Profil saya</h1>

    <div class="row g-4">

      <div class="col-md-6">
        <div class="card kartu-profil shadow-sm h-100">
          <div class="card-body p-4">
            <h2 class="h6 fw-bold mb-3">Data diri:</h2>

            <form method="post" action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" id="form-data-diri" novalidate>
              <input type="hidden" name="aksi" value="ubah_data">
              <dl class="row small mb-4" id="data-diri"></dl>
              <div class="d-flex gap-2">
                <button type="button" id="btn-ubah" class="btn btn-outline-secondary btn-sm fw-bold">Ubah data diri</button>
                <button type="button" id="btn-batal" class="btn btn-light border btn-sm fw-bold" hidden>Batal</button>
              </div>
            </form>

            <?php if ($errorData !== ""): ?>
              <div id="error-data" class="alert alert-danger small mt-3 mb-0"><?= htmlspecialchars($errorData) ?></div>
            <?php endif; ?>

            <div id="pesan-data" class="alert alert-success small mt-3 mb-0" <?= $pesanData !== "" ? "" : "hidden" ?>>
              <?= htmlspecialchars($pesanData !== "" ? $pesanData : "Data diri berhasil disimpan.") ?>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="card kartu-profil shadow-sm h-100">
          <div class="card-body p-4">
            <h2 class="h6 fw-bold mb-3">Ubah password:</h2>
            <form method="post" action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" id="form-password" novalidate>
              <input type="hidden" name="aksi" value="ubah_password">
              <div class="mb-3">
                <label for="pw-lama" class="form-label small fw-bold">Password lama</label>
                <input type="password" class="form-control" id="pw-lama" name="pw_lama">
                <div class="invalid-feedback"></div>
              </div>
              <div class="mb-3">
                <label for="pw-baru" class="form-label small fw-bold">Password baru</label>
                <input type="password" class="form-control" id="pw-baru" name="pw_baru">
                <div class="invalid-feedback"></div>
              </div>
              <div class="mb-4">
                <label for="pw-ulang" class="form-label small fw-bold">Ulangi password baru</label>
                <input type="password" class="form-control" id="pw-ulang" name="pw_ulang">
                <div class="invalid-feedback"></div>
              </div>
              <div class="text-center">
                <button type="submit" class="btn btn-hijau px-4">Simpan password</button>
              </div>
            </form>

            <?php if ($errorPassword !== ""): ?>
              <div id="error-password" class="alert alert-danger small mt-3 mb-0"><?= htmlspecialchars($errorPassword) ?></div>
            <?php endif; ?>

            <div id="pesan-password" class="alert alert-success small mt-3 mb-0" <?= $pesanPassword !== "" ? "" : "hidden" ?>>
              <?= htmlspecialchars($pesanPassword !== "" ? $pesanPassword : "Password berhasil diubah.") ?>
            </div>
          </div>
        </div>
      </div>

    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const profilDb = <?= json_encode($dataProfilJs, JSON_UNESCAPED_UNICODE) ?>;
    const mulaiModeUbah = <?= $bukaModeUbah ? "true" : "false" ?>;

    const kolom = [
      ["nama", "Nama", "nama", "text", "nama"],
      ["nim", "NIM", "nim", "text", "nim"],
      ["kelas", "Kelas", "kelas", "text", "kelas"],
      ["hp", "No HP", "hp", "tel", "no_hp"]
    ];

    const formDataDiri = document.getElementById("form-data-diri");
    const dataDiri     = document.getElementById("data-diri");
    const btnUbah      = document.getElementById("btn-ubah");
    const btnBatal     = document.getElementById("btn-batal");
    const pesanData    = document.getElementById("pesan-data");
    const errorData    = document.getElementById("error-data");
    let modeUbah       = false;

    function escapeHtml(teks) {
      return String(teks ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
    }

    function tampilLihat() {
      dataDiri.innerHTML = kolom.map(function (k) {
        const nilai = String(profilDb[k[2]] ?? "").trim();
        const isi = nilai !== "" ? escapeHtml(nilai) : "-";
        return '<dt class="col-4">' + escapeHtml(k[1]) + ':</dt><dd class="col-8">' + isi + '</dd>';
      }).join("");
      btnUbah.type = "button";
      btnUbah.textContent = "Ubah data diri";
      btnBatal.hidden = true;
      modeUbah = false;
    }

    function tampilUbah() {
      dataDiri.innerHTML = kolom.map(function (k) {
        const nilai = escapeHtml(profilDb[k[2]] ?? "");
        return '<dt class="col-4 pt-1">' + escapeHtml(k[1]) + ':</dt>' +
               '<dd class="col-8"><input type="' + k[3] + '" class="form-control form-control-sm" id="in-' + k[0] + '" name="' + k[4] + '" value="' + nilai + '"></dd>';
      }).join("");
      btnUbah.type = "button";
      btnUbah.textContent = "Simpan data diri";
      btnBatal.hidden = false;
      modeUbah = true;
      if (pesanData) pesanData.hidden = true;
      if (errorData) errorData.hidden = true;
    }

    btnUbah.addEventListener("click", function () {
      if (!modeUbah) {
        tampilUbah();
        return;
      }
      const inNama = document.getElementById("in-nama");
      const inNim  = document.getElementById("in-nim");
      const nama = inNama ? inNama.value.trim() : "";
      const nim  = inNim ? inNim.value.trim() : "";
      if (nama === "" || nim === "") {
        alert("Nama dan NIM wajib diisi.");
        return;
      }
      formDataDiri.submit();
    });

    btnBatal.addEventListener("click", function () {
      tampilLihat();
    });

    if (mulaiModeUbah) {
      tampilUbah();
    } else {
      tampilLihat();
    }

    const formPassword = document.getElementById("form-password");
    const f = (id) => document.getElementById(id);

    function cek(input, salah, pesan) {
      input.classList.toggle("is-invalid", salah);
      if (salah) input.nextElementSibling.textContent = pesan;
      return !salah;
    }

    formPassword.addEventListener("submit", function (e) {
      if (pesanData) pesanData.hidden = true;
      if (f("pesan-password")) f("pesan-password").hidden = true;
      if (f("error-password")) f("error-password").hidden = true;

      let ok = true;
      ok = cek(f("pw-lama"), f("pw-lama").value === "", "Password lama wajib diisi.") && ok;
      ok = cek(f("pw-baru"), f("pw-baru").value.length < 6, "Password baru minimal 6 karakter.") && ok;
      ok = cek(f("pw-ulang"), f("pw-ulang").value !== f("pw-baru").value, "Password tidak sama.") && ok;

      if (!ok) {
        e.preventDefault();
      }
    });

    formPassword.querySelectorAll("input").forEach(function (input) {
      input.addEventListener("input", function () {
        input.classList.remove("is-invalid");
      });
    });
  </script>
</body>
</html>
