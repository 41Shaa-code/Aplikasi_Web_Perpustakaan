<?php
session_start();
if (!isset($_SESSION["nim"])) {
    header("Location: login_peminjam.php");
    exit;
}
require_once "koneksi.php";

$kode = trim($_GET["kode"] ?? "");
$b = null;

if ($kode !== "") {
    $kolom_cek = [];
    $res_col = mysqli_query($koneksi, "SHOW COLUMNS FROM buku");
    if ($res_col) {
        while ($col = mysqli_fetch_assoc($res_col)) {
            $kolom_cek[strtolower((string) $col["Field"])] = true;
        }
    }

    $select_extra = "";
    $select_extra .= isset($kolom_cek["sinopsis"]) ? ", b.sinopsis" : ", 'Belum ada sinopsis.' AS sinopsis";
    $select_extra .= isset($kolom_cek["gambar"])   ? ", b.gambar"   : ", '' AS gambar";

    $sql = "
        SELECT
            b.id_buku,
            b.kode_buku,
            b.judul,
            b.penulis,
            b.tahun,
            b.stok,
            k.nama_kategori
            {$select_extra}
        FROM buku b
        LEFT JOIN kategori_buku k ON b.id_kategori = k.id_kategori
        WHERE b.kode_buku = ?
        LIMIT 1
    ";

    $stmt = mysqli_prepare($koneksi, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $kode);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $b = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
    }
}

function url_cover_buku(string $gambar): string
{
    $gambar = trim($gambar);
    if ($gambar === "") {
        return "";
    }
    if (preg_match('#^https?://#i', $gambar) || strpos($gambar, "/") !== false || strpos($gambar, "\\") !== false) {
        return $gambar;
    }
    return "uploads/buku/" . $gambar;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Detail Buku - Perpustakaan Kelas</title>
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
    .judul-detail {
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

    .teks-hijau {
      color: var(--hijau-utama) !important;
    }

    .teks-hijau:hover {
      color: var(--hijau-gelap) !important;
    }

    .sampul-detail {
      height: 320px;
      width: 100%;
      border-radius: 12px;
      background-color: #e6efe9;
      border: 1px solid #d4e2dc;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 12px;
      text-align: center;
      color: var(--hijau-gelap);
      font-family: 'Playfair Display', Georgia, serif;
      font-weight: 700;
      font-size: 20px;
      line-height: 1.35;
      overflow: hidden;
    }

    .sampul-detail img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 8px;
    }

    .kartu-detail {
      background-color: var(--kartu-peminjam);
      border: 1px solid var(--border-halus) !important;
      border-radius: 12px;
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

    <a href="katalog_peminjam.php" class="fw-bold teks-hijau text-decoration-none">Kembali ke katalog</a>

    <div id="isi-detail" class="row g-4 mt-2">
      <?php if (!$b): ?>
        <div class="col-12">
          <p class="text-muted mb-0">Buku tidak ditemukan.</p>
        </div>
      <?php else: ?>
        <?php
        $judulBuku    = (string) ($b["judul"] ?? "-");
        $penulisBuku  = (string) ($b["penulis"] ?? "-");
        $tahunBuku    = (string) ($b["tahun"] ?? "-");
        $kategoriBuku = trim((string) ($b["nama_kategori"] ?? "")) !== "" ? (string) $b["nama_kategori"] : "-";
        $stokBuku     = (int) ($b["stok"] ?? 0);
        $sinopsisBuku = trim((string) ($b["sinopsis"] ?? "")) !== "" ? (string) $b["sinopsis"] : "Belum ada sinopsis.";
        $urlCover     = url_cover_buku((string) ($b["gambar"] ?? ""));
        ?>
        <div class="col-md-4 text-center">
          <div class="sampul-detail shadow-sm">
            <?php if ($urlCover !== ""): ?>
              <img src="<?= htmlspecialchars($urlCover) ?>"
                   alt="Sampul <?= htmlspecialchars($judulBuku) ?>"
                   onload="this.nextElementSibling.style.display='none'"
                   onerror="this.style.display='none'">
            <?php endif; ?>
            <span><?= htmlspecialchars($judulBuku) ?></span>
          </div>
        </div>
        <div class="col-md-8">
          <div class="card kartu-detail shadow-sm">
            <div class="card-body p-4">
              <h1 class="judul-detail h3 fw-bold mb-3"><?= htmlspecialchars($judulBuku) ?></h1>
              <dl class="row small mb-4">
                <dt class="col-sm-3">Kode Buku:</dt>
                <dd class="col-sm-9"><?= htmlspecialchars((string) ($b["kode_buku"] ?? "-")) ?></dd>
                <dt class="col-sm-3">Penulis:</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($penulisBuku) ?></dd>
                <dt class="col-sm-3">Tahun:</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($tahunBuku) ?></dd>
                <dt class="col-sm-3">Kategori:</dt>
                <dd class="col-sm-9"><?= htmlspecialchars($kategoriBuku) ?></dd>
                <dt class="col-sm-3">Stok:</dt>
                <dd class="col-sm-9">
                  <?php if ($stokBuku > 0): ?>
                    <span class="fw-bold teks-hijau"><?= $stokBuku ?> Tersedia</span>
                  <?php else: ?>
                    <span class="fw-bold text-danger">Stok habis</span>
                  <?php endif; ?>
                </dd>
              </dl>
              <h2 class="h6 fw-bold">Sinopsis</h2>
              <p class="small mb-0"><?= nl2br(htmlspecialchars($sinopsisBuku)) ?></p>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>

  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
