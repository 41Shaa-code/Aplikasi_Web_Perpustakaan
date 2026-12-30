<?php
session_start();
require_once "koneksi.php";

if (isset($_GET["aksi"]) && $_GET["aksi"] === "keluar") {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            "",
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
    header("Location: login_peminjam.php");
    exit;
}

if (!isset($_SESSION["nim"])) {
    header("Location: login_peminjam.php");
    exit;
}

$nim  = (string) $_SESSION["nim"];
$nama = (string) ($_SESSION["nama"] ?? "Mahasiswa");

$sedang_dipinjam = [];
$jumlah_pinjam   = 0;
$jatuh_tempo_terdekat = "-";

$sql = "
    SELECT
        p.id_pinjam,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.status,
        b.judul
    FROM peminjaman p
    INNER JOIN anggota a ON p.id_anggota = a.id_anggota
    LEFT JOIN buku b ON p.id_buku = b.id_buku
    WHERE a.nim = ? AND p.status = 'Dipinjam'
    ORDER BY p.tgl_jatuh_tempo ASC, p.id_pinjam DESC
";

$stmt = mysqli_prepare($koneksi, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $nim);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($res)) {
        $tgl_pinjam_raw = (string) ($row["tgl_pinjam"] ?? "");
        $tgl_tempo_raw  = (string) ($row["tgl_jatuh_tempo"] ?? "");

        $terlambat = ($tgl_tempo_raw !== "" && $tgl_tempo_raw < date("Y-m-d"));
        $status_tampil = $terlambat ? "Terlambat" : "Dipinjam";

        $tgl_pinjam_fmt = ($tgl_pinjam_raw !== "" && strtotime($tgl_pinjam_raw) !== false)
            ? date("d/m/Y", strtotime($tgl_pinjam_raw))
            : "-";

        $tgl_tempo_fmt = ($tgl_tempo_raw !== "" && strtotime($tgl_tempo_raw) !== false)
            ? date("d/m/Y", strtotime($tgl_tempo_raw))
            : "-";

        if ($jumlah_pinjam === 0 && $tgl_tempo_fmt !== "-") {
            $jatuh_tempo_terdekat = $tgl_tempo_fmt;
        }

        $jumlah_pinjam++;
        $sedang_dipinjam[] = [
            "judul"     => (string) ($row["judul"] ?? "-"),
            "tglPinjam" => $tgl_pinjam_fmt,
            "tglTempo"  => $tgl_tempo_fmt,
            "status"    => $status_tampil,
            "terlambat" => $terlambat,
        ];
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Beranda - Perpustakaan Kelas</title>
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

        .kartu-peminjam {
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

        .table-perpus thead th {
            background-color: #e6efe9;
            color: var(--teks-gelap);
            font-weight: 700;
            font-size: 13px;
            border-bottom: 1px solid var(--border-halus);
            padding: 12px 16px;
        }

        .table-perpus tbody td {
            padding: 12px 16px;
            font-size: 14px;
            border-bottom: 1px solid #eef2f0;
        }

        .badge-dipinjam {
            background-color: #fff3cd;
            color: #7a5800;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
        }

        .badge-terlambat {
            background-color: #f8d7da;
            color: #9b1c1c;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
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
                    <li class="nav-item"><a class="nav-link active" href="beranda_peminjam.php">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="katalog_peminjam.php">Katalog</a></li>
                    <li class="nav-item"><a class="nav-link" href="riwayat_peminjam.php">Riwayat</a></li>
                    <li class="nav-item"><a class="nav-link" href="profil_peminjam.php">Profil</a></li>
                    <li class="nav-item"><a class="nav-link" href="beranda_peminjam.php?aksi=keluar">Keluar</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-4" style="max-width: 1000px;">
        <h1 class="judul-halaman display-6 mb-4">Halo, <span id="nama-pengguna"><?= htmlspecialchars($nama) ?></span></h1>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card kartu-peminjam shadow-sm h-100">
                    <div class="card-body">
                        <div class="fs-3 fw-bold"><?= (int) $jumlah_pinjam ?></div>
                        <div class="small fw-bold">Buku sedang dipinjam</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card kartu-peminjam shadow-sm h-100">
                    <div class="card-body">
                        <div class="fs-3 fw-bold"><?= htmlspecialchars($jatuh_tempo_terdekat) ?></div>
                        <div class="small fw-bold">Jatuh tempo terdekat</div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card kartu-peminjam shadow-sm h-100">
                    <div class="card-body">
                        <label for="cari" class="small fw-bold mb-2 d-block">Cari buku cepat</label>
                        <form method="get" action="katalog_peminjam.php">
                            <input type="text" class="form-control form-control-sm" id="cari" name="cari" placeholder="Judul atau Penulis">
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <h2 class="h5 fw-bold mb-3">Sedang dipinjam</h2>
        <div class="card kartu-peminjam shadow-sm">
            <div class="table-responsive">
                <table class="table table-perpus mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Tanggal pinjam</th>
                            <th>Jatuh tempo</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sedang_dipinjam)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Tidak ada buku yang sedang dipinjam.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sedang_dipinjam as $item): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item["judul"]) ?></td>
                                    <td><?= htmlspecialchars($item["tglPinjam"]) ?></td>
                                    <td><?= htmlspecialchars($item["tglTempo"]) ?></td>
                                    <td>
                                        <?php if ($item["terlambat"]): ?>
                                            <span class="badge-terlambat">Terlambat</span>
                                        <?php else: ?>
                                            <span class="badge-dipinjam">Dipinjam</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
