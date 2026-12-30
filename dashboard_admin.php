<?php
session_start();
require_once 'koneksi.php';

if (isset($_GET['aksi']) && $_GET['aksi'] === 'keluar') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
    header("Location: login_admin.php");
    exit;
}

if (empty($_SESSION['id_admin']) || empty($_SESSION['username_admin'])) {
    header("Location: login_admin.php");
    exit;
}

$jumlah_buku         = 0;
$jumlah_anggota      = 0;
$sedang_dipinjam     = 0;
$transaksi_terlambat = 0;

$res_buku = mysqli_query($koneksi, "SELECT COALESCE(SUM(stok), 0) AS total_stok FROM buku");
if ($res_buku && $row = mysqli_fetch_assoc($res_buku)) {
    $jumlah_buku = (int) $row['total_stok'];
}

$res_anggota = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM anggota");
if ($res_anggota && $row = mysqli_fetch_assoc($res_anggota)) {
    $jumlah_anggota = (int) $row['total'];
}

$kondisi_aktif = "(LOWER(TRIM(COALESCE(status, ''))) = 'dipinjam' OR tgl_kembali IS NULL)";

$res_pinjam = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE $kondisi_aktif");
if ($res_pinjam && $row = mysqli_fetch_assoc($res_pinjam)) {
    $sedang_dipinjam = (int) $row['total'];
}

$res_telat = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM peminjaman WHERE $kondisi_aktif AND tgl_jatuh_tempo IS NOT NULL AND DATE(tgl_jatuh_tempo) < CURDATE()"
);
if ($res_telat && $row = mysqli_fetch_assoc($res_telat)) {
    $transaksi_terlambat = (int) $row['total'];
}

$hari_ini = date('Y-m-d');
$transaksi_terbaru = [];
$query_transaksi = "
    SELECT
        p.id_pinjam,
        p.tgl_jatuh_tempo,
        p.tgl_kembali,
        p.status,
        a.nama AS nama_anggota,
        b.judul AS judul_buku
    FROM peminjaman p
    LEFT JOIN anggota a ON p.id_anggota = a.id_anggota
    LEFT JOIN buku b ON p.id_buku = b.id_buku
    ORDER BY p.id_pinjam DESC
    LIMIT 6
";
$res_trx = mysqli_query($koneksi, $query_transaksi);
if ($res_trx) {
    while ($row = mysqli_fetch_assoc($res_trx)) {
        $status_db   = trim((string) ($row['status'] ?? ''));
        $sudah_balik = !empty($row['tgl_kembali']) || strtolower($status_db) === 'kembali';

        if ($status_db === '') {
            $status_db = $sudah_balik ? 'Kembali' : 'Dipinjam';
        }

        $jatuh_tempo = trim((string) ($row['tgl_jatuh_tempo'] ?? ''));
        $tgl_tempo_only = $jatuh_tempo !== '' ? substr($jatuh_tempo, 0, 10) : '';
        $terlambat = (!$sudah_balik && $tgl_tempo_only !== '' && $tgl_tempo_only < $hari_ini);
        $status_tampil = $terlambat ? 'Terlambat' : $status_db;

        $transaksi_terbaru[] = [
            'anggota'     => (string) ($row['nama_anggota'] ?? '[Nama Anggota]'),
            'buku'        => (string) ($row['judul_buku'] ?? '-'),
            'jatuh_tempo' => $tgl_tempo_only !== '' ? $tgl_tempo_only : '-',
            'status'      => $status_tampil,
            'terlambat'   => $terlambat,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background-color: #f4f6f8;
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background-color: #122b39;
            color: white;
            display: flex;
            flex-direction: column;
            padding: 20px 0;
            flex-shrink: 0;
        }

        .sidebar-header {
            padding: 0 20px 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h2 {
            font-size: 22px;
            margin: 0 0 10px 0;
            font-family: serif;
        }

        .badge-admin {
            background-color: white;
            color: #122b39;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 20px 0 0 0;
        }

        .nav-links li a {
            display: block;
            color: #b0c4de;
            text-decoration: none;
            padding: 12px 20px;
            font-size: 15px;
            transition: 0.2s;
        }

        .nav-links li a:hover,
        .nav-links li a.active {
            background-color: #136f56;
            color: white;
        }

        .nav-links li a.btn-keluar:hover {
            background-color: #a94442;
            color: white;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            min-width: 0;
            padding: 30px;
            overflow-y: auto;
        }

        .main-content h1 {
            color: #122b39;
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 28px;
            font-family: serif;
        }

        /* Cards - 4 kolom sama rata */
        .card-container {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        @media (max-width: 992px) {
            .card-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 576px) {
            .card-container {
                grid-template-columns: 1fr;
            }
        }

        .stat-card {
            background: white;
            padding: 24px 22px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .stat-card h2 {
            margin: 0 0 6px 0;
            font-size: 32px;
            font-weight: bold;
            color: #122b39;
        }

        .stat-card p {
            margin: 0;
            color: #555;
            font-size: 14px;
        }

        .stat-card.card-alert h2,
        .stat-card.card-alert p {
            color: #a94442;
        }

        /* Table Section */
        .table-section {
            background: white;
            padding: 22px 24px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }

        .table-section h3 {
            color: #122b39;
            margin-top: 0;
            margin-bottom: 16px;
            font-size: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 13px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            color: #333;
        }

        .header-row td {
            background-color: #f8f9fa;
            color: #333;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        .text-danger td {
            color: #a94442;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Perpustakaan Kelas</h2>
            <span class="badge-admin">Admin</span>
        </div>
        <ul class="nav-links">
            <li><a href="dashboard_admin.php" class="active">Beranda</a></li>
            <li><a href="kelola_buku_admin.php">Kelola Buku</a></li>
            <li><a href="kelola_anggota_admin.php">Kelola Anggota</a></li>
            <li><a href="kelola_peminjaman_admin.php">Kelola Peminjaman</a></li>
            <li><a href="laporan_admin.php">Laporan</a></li>
            <li><a href="dashboard_admin.php?aksi=keluar" id="linkKeluar" class="btn-keluar">Keluar</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Beranda</h1>

        <!-- Cards Section -->
        <div class="card-container">
            <div class="stat-card">
                <h2><?= $jumlah_buku ?></h2>
                <p>Jumlah Buku</p>
            </div>
            <div class="stat-card">
                <h2><?= $jumlah_anggota ?></h2>
                <p>Jumlah Anggota</p>
            </div>
            <div class="stat-card">
                <h2><?= $sedang_dipinjam ?></h2>
                <p>Buku sedang dipinjam</p>
            </div>
            <div class="stat-card card-alert">
                <h2><?= $transaksi_terlambat ?></h2>
                <p>Transaksi Terlambat</p>
            </div>
        </div>

        <!-- Table Section -->
        <div class="table-section">
            <h3>Transaksi terbaru</h3>
            <table>
                <tr class="header-row">
                    <td><b>Anggota</b></td>
                    <td><b>Buku</b></td>
                    <td><b>Jatuh Tempo</b></td>
                    <td><b>Status</b></td>
                </tr>
                <?php if (empty($transaksi_terbaru)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #777;">Belum ada transaksi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transaksi_terbaru as $trx): ?>
                        <tr class="<?= $trx['terlambat'] ? 'text-danger' : '' ?>">
                            <td><?= htmlspecialchars($trx['anggota']) ?></td>
                            <td><?= htmlspecialchars($trx['buku']) ?></td>
                            <td><?= htmlspecialchars($trx['jatuh_tempo']) ?></td>
                            <td><?= htmlspecialchars($trx['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <script>
        const linkKeluar = document.getElementById("linkKeluar");
        if (linkKeluar) {
            linkKeluar.addEventListener("click", function (e) {
                if (!confirm("Yakin ingin keluar dari akun admin?")) {
                    e.preventDefault();
                }
            });
        }
    </script>
</body>
</html>
