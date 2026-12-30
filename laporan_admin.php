<?php
session_start();
require_once 'koneksi.php';

if (empty($_SESSION['id_admin']) || empty($_SESSION['username_admin'])) {
    header("Location: login_admin.php");
    exit;
}

$jenis_val   = trim($_GET['jenis'] ?? 'aktif');
$anggota_val = (int) ($_GET['id_anggota'] ?? 0);
$dari_val    = trim($_GET['dari'] ?? '');
$sampai_val  = trim($_GET['sampai'] ?? '');

$jenis_valid = ['aktif', 'riwayat', 'buku'];
if (!in_array($jenis_val, $jenis_valid, true)) {
    $jenis_val = 'aktif';
}

$daftar_anggota = [];
$res_agt = mysqli_query($koneksi, "SELECT id_anggota, nim, nama FROM anggota ORDER BY nama ASC, nim ASC");
if ($res_agt) {
    while ($row = mysqli_fetch_assoc($res_agt)) {
        $daftar_anggota[] = $row;
    }
}

$where  = [];
$types  = "";
$params = [];

if ($jenis_val === 'aktif') {
    $where[] = "(p.status = 'Dipinjam' OR p.tgl_kembali IS NULL)";
}

if ($anggota_val > 0) {
    $where[]  = "p.id_anggota = ?";
    $types   .= "i";
    $params[] = $anggota_val;
}

if ($dari_val !== '') {
    $where[]  = "p.tgl_pinjam >= ?";
    $types   .= "s";
    $params[] = $dari_val;
}

if ($sampai_val !== '') {
    $where[]  = "p.tgl_pinjam <= ?";
    $types   .= "s";
    $params[] = $sampai_val;
}

$sql_where = !empty($where) ? (" WHERE " . implode(" AND ", $where)) : "";

$data_laporan = [];
$total_ringkasan = 0;

if ($jenis_val === 'buku') {
    $sql = "
        SELECT
            b.id_buku,
            b.kode_buku,
            b.judul,
            COALESCE(k.nama_kategori, '-') AS nama_kategori,
            COUNT(p.id_pinjam) AS total_dipinjam,
            SUM(CASE WHEN p.status = 'Dipinjam' OR p.tgl_kembali IS NULL THEN 1 ELSE 0 END) AS sedang_dipinjam,
            SUM(CASE WHEN p.status = 'Kembali' OR p.tgl_kembali IS NOT NULL THEN 1 ELSE 0 END) AS sudah_kembali
        FROM peminjaman p
        LEFT JOIN buku b ON p.id_buku = b.id_buku
        LEFT JOIN kategori_buku k ON b.id_kategori = k.id_kategori
        $sql_where
        GROUP BY b.id_buku, b.kode_buku, b.judul, k.nama_kategori
        ORDER BY total_dipinjam DESC, b.judul ASC
    ";
} else {
    $sql = "
        SELECT
            p.id_pinjam,
            b.kode_buku,
            b.judul,
            a.nim,
            a.nama AS nama_peminjam,
            p.tgl_pinjam,
            p.tgl_jatuh_tempo,
            p.tgl_kembali,
            p.status
        FROM peminjaman p
        LEFT JOIN buku b ON p.id_buku = b.id_buku
        LEFT JOIN anggota a ON p.id_anggota = a.id_anggota
        $sql_where
        ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC
    ";
}

$stmt = mysqli_prepare($koneksi, $sql);
if ($stmt) {
    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res_lap = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res_lap)) {
        if ($jenis_val === 'buku') {
            $jml = (int) ($row['total_dipinjam'] ?? 0);
            $total_ringkasan += $jml;
            $data_laporan[] = [
                'kode'            => (string) ($row['kode_buku'] ?? '-'),
                'judul'           => (string) ($row['judul'] ?? '-'),
                'kategori'        => (string) ($row['nama_kategori'] ?? '-'),
                'sedang_dipinjam' => (int) ($row['sedang_dipinjam'] ?? 0),
                'sudah_kembali'   => (int) ($row['sudah_kembali'] ?? 0),
                'total_dipinjam'  => $jml,
            ];
        } else {
            $status_db = (string) ($row['status'] ?? '');
            if ($status_db === '') {
                $status_db = !empty($row['tgl_kembali']) ? 'Kembali' : 'Dipinjam';
            }
            $data_laporan[] = [
                'kode'      => (string) ($row['kode_buku'] ?? '-'),
                'judul'     => (string) ($row['judul'] ?? '-'),
                'peminjam'  => (string) ($row['nama_peminjam'] ?? '-'),
                'nim'       => (string) ($row['nim'] ?? '-'),
                'tglPinjam' => (string) ($row['tgl_pinjam'] ?? '-'),
                'tglTempo'  => (string) ($row['tgl_jatuh_tempo'] ?? '-'),
                'tglKembali'=> !empty($row['tgl_kembali']) ? (string) $row['tgl_kembali'] : '-',
                'status'    => $status_db,
            ];
        }
    }
    mysqli_stmt_close($stmt);
}

if ($jenis_val !== 'buku') {
    $total_ringkasan = count($data_laporan);
}

$label_jenis = match ($jenis_val) {
    'aktif'   => 'Peminjaman Aktif (Sedang Dipinjam)',
    'riwayat' => 'Riwayat Peminjaman & Pengembalian',
    'buku'    => 'Rekap Jumlah Peminjaman per Buku',
    default   => 'Laporan Peminjaman',
};

$label_total = match ($jenis_val) {
    'aktif'   => 'Total Buku Sedang Dipinjam',
    'riwayat' => 'Total Transaksi Peminjaman',
    'buku'    => 'Total Akumulasi Peminjaman',
    default   => 'Total',
};

$label_periode = 'Semua Tanggal';
if ($dari_val !== '' && $sampai_val !== '') {
    $label_periode = $dari_val . ' s/d ' . $sampai_val;
} elseif ($dari_val !== '') {
    $label_periode = 'Mulai ' . $dari_val;
} elseif ($sampai_val !== '') {
    $label_periode = 'Sampai ' . $sampai_val;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Peminjaman</title>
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
            font-size: 28px;
            font-family: serif;
            margin-bottom: 20px;
        }

        .print-meta {
            display: none;
            font-size: 13px;
            color: #444;
            margin-bottom: 16px;
            line-height: 1.5;
        }

        /* Filter Bar */
        .filter-bar {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-size: 12px;
            color: #555;
            margin-bottom: 5px;
        }

        .filter-group select,
        .filter-group input {
            padding: 9px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: white;
            font-size: 13px;
            outline: none;
        }

        .button-group {
            display: flex;
            gap: 10px;
        }

        .btn-submit {
            background-color: #136f56;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-submit:hover {
            background-color: #0f5844;
        }

        .btn-print {
            background-color: white;
            color: #333;
            border: 1px solid #ddd;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
        }

        .btn-print:hover {
            background-color: #eee;
        }

        /* Table */
        .table-container {
            width: 100%;
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            white-space: nowrap;
        }

        .header-row td {
            color: #333;
            background-color: #e8f1f5;
        }

        .text-right {
            text-align: right;
        }

        .footer-row td {
            background-color: #e8f1f5;
            color: #122b39;
        }

        .badge-status {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-pinjam {
            background-color: #fff4e5;
            color: #9a5b00;
        }

        .status-kembali {
            background-color: #e6f4ea;
            color: #136f56;
        }

        @page {
            size: A4 landscape;
            margin: 14mm;
        }

        @media print {
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
                display: block !important;
                min-height: auto !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .sidebar,
            .filter-bar {
                display: none !important;
            }

            .main-content {
                padding: 0 !important;
                overflow: visible !important;
            }

            .main-content h1 {
                font-size: 22px;
                margin-bottom: 6px;
                color: #000000 !important;
            }

            .print-meta {
                display: block !important;
            }

            .table-container {
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }

            table {
                width: 100% !important;
                border-collapse: collapse !important;
            }

            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            td {
                white-space: normal !important;
                word-break: break-word;
                padding: 8px 10px !important;
                font-size: 12px !important;
                border: 1px solid #cccccc !important;
            }

            .header-row td,
            .footer-row td {
                background-color: #e8f1f5 !important;
                color: #000000 !important;
            }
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
            <li><a href="dashboard_admin.php">Beranda</a></li>
            <li><a href="kelola_buku_admin.php">Kelola Buku</a></li>
            <li><a href="kelola_anggota_admin.php">Kelola Anggota</a></li>
            <li><a href="kelola_peminjaman_admin.php">Kelola Peminjaman</a></li>
            <li><a href="laporan_admin.php" class="active">Laporan</a></li>
            <li><a href="dashboard_admin.php?aksi=keluar" class="btn-keluar">Keluar</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Laporan Peminjaman</h1>

        <div class="print-meta">
            <div><b>Perpustakaan Kelas</b> &mdash; Jenis: <?= htmlspecialchars($label_jenis) ?></div>
            <div>Periode: <?= htmlspecialchars($label_periode) ?> &bull; Dicetak: <?= date('Y-m-d H:i') ?></div>
        </div>

        <!-- Filter Bar -->
        <form id="formFilterLaporan" class="filter-bar" method="get" action="laporan_admin.php">
            <div class="filter-group">
                <label for="jenis">Jenis laporan</label>
                <select id="jenis" name="jenis">
                    <option value="aktif" <?= $jenis_val === 'aktif' ? 'selected' : '' ?>>Peminjaman aktif</option>
                    <option value="riwayat" <?= $jenis_val === 'riwayat' ? 'selected' : '' ?>>Riwayat peminjaman &amp; pengembalian</option>
                    <option value="buku" <?= $jenis_val === 'buku' ? 'selected' : '' ?>>Rekap per buku (paling sering dipinjam)</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="id_anggota">Anggota</label>
                <select id="id_anggota" name="id_anggota">
                    <option value="0">Semua Anggota</option>
                    <?php foreach ($daftar_anggota as $agt): ?>
                        <?php $id_agt = (int) $agt['id_anggota']; ?>
                        <option value="<?= $id_agt ?>" <?= $anggota_val === $id_agt ? 'selected' : '' ?>>
                            <?= htmlspecialchars($agt['nama'] . ' (' . $agt['nim'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="dari">Dari</label>
                <input type="date" id="dari" name="dari" value="<?= htmlspecialchars($dari_val) ?>">
            </div>

            <div class="filter-group">
                <label for="sampai">Sampai</label>
                <input type="date" id="sampai" name="sampai" value="<?= htmlspecialchars($sampai_val) ?>">
            </div>

            <div class="button-group">
                <button type="submit" class="btn-submit">Tampilkan</button>
                <button type="button" class="btn-print" id="btnCetakLaporan">Cetak</button>
            </div>
        </form>

        <!-- Table Section -->
        <div class="table-container">
            <table id="tabelLaporan">
                <?php if ($jenis_val === 'buku'): ?>
                    <tr class="header-row">
                        <td><b>Kode</b></td>
                        <td><b>Judul Buku</b></td>
                        <td><b>Kategori</b></td>
                        <td class="text-right"><b>Sedang Dipinjam</b></td>
                        <td class="text-right"><b>Sudah Kembali</b></td>
                        <td class="text-right"><b>Total Dipinjam</b></td>
                    </tr>
                    <?php if (empty($data_laporan)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #888;">Data tidak ditemukan</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data_laporan as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['kode']) ?></td>
                                <td><?= htmlspecialchars($row['judul']) ?></td>
                                <td><?= htmlspecialchars($row['kategori']) ?></td>
                                <td class="text-right"><?= (int) $row['sedang_dipinjam'] ?></td>
                                <td class="text-right"><?= (int) $row['sudah_kembali'] ?></td>
                                <td class="text-right"><b><?= (int) $row['total_dipinjam'] ?></b></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="footer-row">
                            <td colspan="5"><b><?= htmlspecialchars($label_total) ?></b></td>
                            <td class="text-right"><b><?= (int) $total_ringkasan ?></b></td>
                        </tr>
                    <?php endif; ?>
                <?php else: ?>
                    <tr class="header-row">
                        <td><b>Kode</b></td>
                        <td><b>Judul</b></td>
                        <td><b>Peminjam</b></td>
                        <td><b>Tanggal Pinjam</b></td>
                        <td><b>Jatuh Tempo</b></td>
                        <td><b>Tanggal Kembali</b></td>
                        <td><b>Status</b></td>
                    </tr>
                    <?php if (empty($data_laporan)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #888;">Data tidak ditemukan</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($data_laporan as $row): ?>
                            <?php $is_kembali = (strtolower($row['status']) === 'kembali'); ?>
                            <tr>
                                <td><?= htmlspecialchars($row['kode']) ?></td>
                                <td><?= htmlspecialchars($row['judul']) ?></td>
                                <td><?= htmlspecialchars($row['peminjam']) ?></td>
                                <td><?= htmlspecialchars($row['tglPinjam']) ?></td>
                                <td><?= htmlspecialchars($row['tglTempo']) ?></td>
                                <td><?= htmlspecialchars($row['tglKembali']) ?></td>
                                <td>
                                    <span class="badge-status <?= $is_kembali ? 'status-kembali' : 'status-pinjam' ?>">
                                        <?= htmlspecialchars($row['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="footer-row">
                            <td colspan="6"><b><?= htmlspecialchars($label_total) ?></b></td>
                            <td class="text-right"><b><?= (int) $total_ringkasan ?></b></td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const btnCetak = document.getElementById("btnCetakLaporan");
            if (btnCetak) {
                btnCetak.addEventListener("click", function () {
                    const jenis      = document.getElementById("jenis")?.value || "aktif";
                    const idAnggota  = document.getElementById("id_anggota")?.value || "0";
                    const dari       = document.getElementById("dari")?.value || "";
                    const sampai     = document.getElementById("sampai")?.value || "";

                    const params = new URLSearchParams({
                        jenis: jenis,
                        id_anggota: idAnggota,
                        dari: dari,
                        sampai: sampai
                    });

                    window.location.href = "cetak_laporan_pdf.php?" + params.toString();
                });
            }
        });
    </script>

</body>
</html>
