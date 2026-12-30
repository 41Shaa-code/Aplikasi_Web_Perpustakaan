<?php
session_start();
if (!isset($_SESSION["nim"])) {
    header("Location: login_peminjam.php");
    exit;
}
require_once "koneksi.php";

$cari     = trim($_GET["cari"] ?? "");
$kategori = trim($_GET["kategori"] ?? "");

$daftarKategori = [];
$resKat = mysqli_query($koneksi, "SELECT nama_kategori FROM kategori_buku ORDER BY nama_kategori ASC");
if ($resKat) {
    while ($rowKat = mysqli_fetch_assoc($resKat)) {
        $namaKat = trim((string) ($rowKat["nama_kategori"] ?? ""));
        if ($namaKat !== "") {
            $daftarKategori[] = $namaKat;
        }
    }
}
if (empty($daftarKategori)) {
    $daftarKategori = ["Novel", "Pelajaran", "Komik", "Antologi"];
}

$sql = "
    SELECT
        b.id_buku,
        b.kode_buku,
        b.judul,
        b.penulis,
        b.stok,
        b.gambar,
        k.nama_kategori
    FROM buku b
    LEFT JOIN kategori_buku k ON b.id_kategori = k.id_kategori
    WHERE (b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ?)
";

$kata  = "%" . $cari . "%";
$tipe  = "sss";
$param = [$kata, $kata, $kata];

if ($kategori !== "") {
    $sql    .= " AND LOWER(k.nama_kategori) = LOWER(?)";
    $tipe   .= "s";
    $param[] = $kategori;
}

$sql .= " ORDER BY b.judul ASC, b.id_buku ASC";

$daftarBuku = [];
$stmt = mysqli_prepare($koneksi, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$param);
    mysqli_stmt_execute($stmt);
    $resBuku = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($resBuku)) {
        $daftarBuku[] = $row;
    }
    mysqli_stmt_close($stmt);
}

function url_cover_katalog(string $gambar): string
{
    $gambar = trim($gambar);
    if ($gambar === "") {
        return "";
    }
    if (preg_match('#^https?://#i', $gambar) || strpos($gambar, "/") !== false || strpos($gambar, "\\") !== false) {
        return $gambar;
    }
    return "uploads/" . $gambar;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Katalog - Perpustakaan Kelas</title>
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

    .kartu-buku {
      background-color: var(--kartu-peminjam);
      border: 1px solid var(--border-halus) !important;
      border-radius: 12px;
    }

    .sampul-buku {
      height: 170px;
      width: 100%;
      border-radius: 8px;
      background-color: #e6efe9;
      border: 1px solid #d4e2dc;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 8px;
      text-align: center;
      color: var(--hijau-gelap);
      font-family: 'Playfair Display', Georgia, serif;
      font-weight: 700;
      font-size: 16px;
      line-height: 1.3;
      overflow: hidden;
    }

    .sampul-buku img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 6px;
    }

    .teks-hijau {
      color: var(--hijau-utama) !important;
    }

    .teks-hijau:hover {
      color: var(--hijau-gelap) !important;
    }

    .form-control,
    .form-select {
      border: 1px solid #d2ded9;
      border-radius: 8px;
      background-color: #ffffff;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: var(--hijau-utama);
      box-shadow: 0 0 0 0.2rem rgba(19, 111, 86, 0.16);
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
          <li class="nav-item"><a class="nav-link active" href="katalog_peminjam.php">Katalog</a></li>
          <li class="nav-item"><a class="nav-link" href="riwayat_peminjam.php">Riwayat</a></li>
          <li class="nav-item"><a class="nav-link" href="profil_peminjam.php">Profil</a></li>
          <li class="nav-item"><a class="nav-link" href="beranda_peminjam.php?aksi=keluar">Keluar</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container py-4" style="max-width: 1000px;">

    <h1 class="judul-halaman fw-bold mb-4">Katalog buku</h1>

    <form method="get" action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" class="row g-2 mb-4">
      <div class="col-12 col-md">
        <input type="text" class="form-control" id="cari" name="cari"
               placeholder="Cari Judul, Penulis, atau Kode" value="<?= htmlspecialchars($cari) ?>">
      </div>
      <div class="col-7 col-md-auto">
        <select class="form-select" id="kategori" name="kategori" onchange="this.form.submit()">
          <option value="">Semua kategori</option>
          <?php foreach ($daftarKategori as $k): ?>
            <option value="<?= htmlspecialchars($k) ?>" <?= strtolower($kategori) === strtolower($k) ? "selected" : "" ?>>
              <?= htmlspecialchars($k) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-5 col-md-auto">
        <button type="submit" class="btn btn-hijau w-100 px-4">Cari</button>
      </div>
    </form>

    <div class="row g-4 row-cols-1 row-cols-sm-2 row-cols-lg-3" id="daftar-buku">
      <?php foreach ($daftarBuku as $b): ?>
        <?php
        $kodeBuku    = (string) ($b["kode_buku"] ?? "");
        $judulBuku   = (string) ($b["judul"] ?? "-");
        $penulisBuku = (string) ($b["penulis"] ?? "-");
        $stokBuku    = (int) ($b["stok"] ?? 0);
        $urlCover    = url_cover_katalog((string) ($b["gambar"] ?? ""));
        ?>
        <div class="col">
          <div class="card kartu-buku shadow-sm h-100">
            <div class="card-body d-flex flex-column">
              <div class="sampul-buku mb-3">
                <?php if ($urlCover !== ""): ?>
                  <img src="<?= htmlspecialchars($urlCover) ?>"
                       alt="Sampul <?= htmlspecialchars($judulBuku) ?>"
                       onload="this.nextElementSibling.style.display='none'"
                       onerror="this.style.display='none'">
                <?php endif; ?>
                <span><?= htmlspecialchars($judulBuku) ?></span>
              </div>
              <h2 class="h6 fw-bold mb-1"><?= htmlspecialchars($judulBuku) ?></h2>
              <div class="small text-muted mb-3"><?= htmlspecialchars($penulisBuku) ?></div>
              <div class="mt-auto">
                <?php if ($stokBuku > 0): ?>
                  <div class="small fw-bold teks-hijau mb-1">Tersedia</div>
                <?php else: ?>
                  <div class="small fw-bold text-danger mb-1">Dipinjam (stok habis)</div>
                <?php endif; ?>
                <a href="detail_peminjam.php?kode=<?= urlencode($kodeBuku) ?>" class="small fw-bold teks-hijau text-decoration-none">Lihat detail</a>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if (empty($daftarBuku)): ?>
      <p class="text-center text-muted mt-4">buku tidak ditemukan</p>
    <?php endif; ?>

  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
