<?php
session_start();
if (!isset($_SESSION["nim"])) {
    header("Location: login_peminjam.php");
    exit;
}
require_once "koneksi.php";

$nim = (string) $_SESSION["nim"];
$data_riwayat = [];

$sql = "
    SELECT
        p.id_pinjam,
        p.tgl_pinjam,
        p.tgl_jatuh_tempo,
        p.tgl_kembali,
        p.status,
        b.judul
    FROM peminjaman p
    INNER JOIN anggota a ON p.id_anggota = a.id_anggota
    LEFT JOIN buku b ON p.id_buku = b.id_buku
    WHERE a.nim = ?
    ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC
";

$stmt = mysqli_prepare($koneksi, $sql);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "s", $nim);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($res)) {
        $tgl_pinjam_raw = (string) ($row["tgl_pinjam"] ?? "");
        $tgl_tempo_raw  = (string) ($row["tgl_jatuh_tempo"] ?? "");
        $status_db      = (string) ($row["status"] ?? "Dipinjam");

        if (strtolower($status_db) === "kembali") {
            $status_label = "Dikembalikan";
        } elseif ($tgl_tempo_raw !== "" && $tgl_tempo_raw < date("Y-m-d")) {
            $status_label = "Terlambat";
        } else {
            $status_label = "Dipinjam";
        }

        $pinjam_fmt = ($tgl_pinjam_raw !== "" && strtotime($tgl_pinjam_raw) !== false)
            ? date("d/m/Y", strtotime($tgl_pinjam_raw))
            : "-";

        $tempo_fmt = ($tgl_tempo_raw !== "" && strtotime($tgl_tempo_raw) !== false)
            ? date("d/m/Y", strtotime($tgl_tempo_raw))
            : "-";

        $data_riwayat[] = [
            "judul"  => (string) ($row["judul"] ?? "-"),
            "pinjam" => $pinjam_fmt,
            "tempo"  => $tempo_fmt,
            "status" => $status_label,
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
  <title>Riwayat - Perpustakaan Kelas</title>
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

    .form-select {
      border: 1px solid #d2ded9;
      border-radius: 8px;
      background-color: #ffffff;
    }

    .form-select:focus {
      border-color: var(--hijau-utama);
      box-shadow: 0 0 0 0.2rem rgba(19, 111, 86, 0.16);
    }

    .kartu-riwayat {
      background-color: var(--kartu-peminjam);
      border: 1px solid var(--border-halus) !important;
      border-radius: 12px;
    }

    .tabel-perpus thead th {
      background-color: #e6efe9;
      color: var(--teks-gelap);
      font-weight: 700;
      font-size: 13px;
      border-bottom: 1px solid var(--border-halus);
      padding: 12px 16px;
    }

    .tabel-perpus tbody td {
      padding: 12px 16px;
      font-size: 14px;
      border-bottom: 1px solid #eef2f0;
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
          <li class="nav-item"><a class="nav-link active" href="riwayat_peminjam.php">Riwayat</a></li>
          <li class="nav-item"><a class="nav-link" href="profil_peminjam.php">Profil</a></li>
          <li class="nav-item"><a class="nav-link" href="beranda_peminjam.php?aksi=keluar">Keluar</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="container py-4" style="max-width: 1000px;">

    <h1 class="judul-halaman fw-bold mb-4">Riwayat peminjaman</h1>

    <div class="d-flex align-items-center gap-3 mb-4">
      <label for="status" class="fw-bold">Status</label>
      <select class="form-select w-auto" id="status">
        <option value="">Semua</option>
        <option value="Dipinjam">Dipinjam</option>
        <option value="Dikembalikan">Dikembalikan</option>
        <option value="Terlambat">Terlambat</option>
      </select>
    </div>

    <div class="card kartu-riwayat shadow-sm">
      <div class="table-responsive">
        <table class="table tabel-perpus mb-0 align-middle">
          <thead>
            <tr>
              <th>Judul</th>
              <th>Tanggal pinjam</th>
              <th>Jatuh tempo</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="isi-tabel"></tbody>
        </table>
      </div>
    </div>
    <p id="kosong" class="text-center text-muted mt-4" hidden>Belum ada riwayat.</p>

  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const riwayat = <?= json_encode($data_riwayat, JSON_UNESCAPED_UNICODE) ?>;

    const warna = {
      "Dipinjam": "bg-warning-subtle text-warning-emphasis",
      "Terlambat": "bg-danger-subtle text-danger-emphasis",
      "Dikembalikan": "bg-success-subtle text-success-emphasis"
    };

    const isiTabel    = document.getElementById("isi-tabel");
    const pilihStatus = document.getElementById("status");
    const kosong      = document.getElementById("kosong");

    function escapeHtml(teks) {
      return String(teks ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
    }

    function tampilkan() {
      const dipilih = pilihStatus.value;
      const hasil = riwayat.filter(function (r) {
        return dipilih === "" || r.status === dipilih;
      });

      isiTabel.innerHTML = hasil.map(function (r) {
        const kelasBadge = warna[r.status] || "bg-secondary-subtle text-secondary-emphasis";
        return `
          <tr>
            <td>${escapeHtml(r.judul)}</td>
            <td>${escapeHtml(r.pinjam)}</td>
            <td>${escapeHtml(r.tempo)}</td>
            <td><span class="badge ${kelasBadge}">${escapeHtml(r.status)}</span></td>
          </tr>`;
      }).join("");

      kosong.hidden = hasil.length > 0;
    }

    pilihStatus.addEventListener("change", tampilkan);
    tampilkan();
  </script>
</body>
</html>
