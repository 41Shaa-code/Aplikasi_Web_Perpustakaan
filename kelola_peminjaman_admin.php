<?php
session_start();
require_once 'koneksi.php';

if (empty($_SESSION['id_admin']) || empty($_SESSION['username_admin'])) {
    header("Location: login_admin.php");
    exit;
}

$pesan_sukses = "";
$pesan_error  = "";

if (!empty($_SESSION['flash_sukses'])) {
    $pesan_sukses = (string) $_SESSION['flash_sukses'];
    unset($_SESSION['flash_sukses']);
}
if (!empty($_SESSION['flash_error'])) {
    $pesan_error = (string) $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

$tgl_pinjam_val = date('Y-m-d');
$tgl_tempo_val  = date('Y-m-d', strtotime('+7 days'));
$id_anggota_val = 0;
$id_buku_val    = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'pinjam';

    if ($aksi === 'kembali') {
        $id_pinjam = (int) ($_POST['id_pinjam'] ?? 0);
        if ($id_pinjam > 0) {
            mysqli_begin_transaction($koneksi);
            try {
                $stmt_cek = mysqli_prepare($koneksi, "SELECT id_buku, status FROM peminjaman WHERE id_pinjam = ? FOR UPDATE");
                mysqli_stmt_bind_param($stmt_cek, "i", $id_pinjam);
                mysqli_stmt_execute($stmt_cek);
                $res_cek = mysqli_stmt_get_result($stmt_cek);
                $trx = mysqli_fetch_assoc($res_cek);
                mysqli_stmt_close($stmt_cek);

                if (!$trx) {
                    throw new Exception("Data peminjaman tidak ditemukan.");
                }

                if ($trx['status'] === 'Dipinjam') {
                    $id_bk = (int) $trx['id_buku'];

                    $stmt_upd = mysqli_prepare($koneksi, "UPDATE peminjaman SET status = 'Kembali', tgl_kembali = CURDATE() WHERE id_pinjam = ?");
                    mysqli_stmt_bind_param($stmt_upd, "i", $id_pinjam);
                    mysqli_stmt_execute($stmt_upd);
                    mysqli_stmt_close($stmt_upd);

                    $stmt_stok = mysqli_prepare($koneksi, "UPDATE buku SET stok = stok + 1 WHERE id_buku = ?");
                    mysqli_stmt_bind_param($stmt_stok, "i", $id_bk);
                    mysqli_stmt_execute($stmt_stok);
                    mysqli_stmt_close($stmt_stok);
                }

                mysqli_commit($koneksi);
                $_SESSION['flash_sukses'] = "Pengembalian berhasil";
            } catch (Throwable $e) {
                mysqli_rollback($koneksi);
                $_SESSION['flash_error'] = "Gagal menandai pengembalian buku.";
            }
            header("Location: kelola_peminjaman_admin.php");
            exit;
        }
    } else {
        $id_anggota_val = (int) ($_POST['nama'] ?? 0);
        $id_buku_val    = (int) ($_POST['buku'] ?? 0);
        $tgl_pinjam_val = trim($_POST['tgl_pinjam'] ?? date('Y-m-d'));
        $tgl_tempo_val  = trim($_POST['tgl_tempo'] ?? '');

        if ($tgl_tempo_val === '' && $tgl_pinjam_val !== '') {
            $tgl_tempo_val = date('Y-m-d', strtotime($tgl_pinjam_val . ' +7 days'));
        }

        if ($id_anggota_val <= 0 || $id_buku_val <= 0 || $tgl_pinjam_val === '' || $tgl_tempo_val === '') {
            $pesan_error = "Nama peminjam, buku, tanggal pinjam, dan tanggal jatuh tempo wajib diisi.";
        } else {
            mysqli_begin_transaction($koneksi);
            try {
                $stmt_bk = mysqli_prepare($koneksi, "SELECT stok FROM buku WHERE id_buku = ? FOR UPDATE");
                mysqli_stmt_bind_param($stmt_bk, "i", $id_buku_val);
                mysqli_stmt_execute($stmt_bk);
                $res_bk = mysqli_stmt_get_result($stmt_bk);
                $buku_row = mysqli_fetch_assoc($res_bk);
                mysqli_stmt_close($stmt_bk);

                $stok_saat_ini = (int) ($buku_row['stok'] ?? 0);
                if (!$buku_row || $stok_saat_ini <= 0) {
                    mysqli_rollback($koneksi);
                    $pesan_error = "Gagal: stok buku habis";
                } else {
                    $stmt_ins = mysqli_prepare($koneksi, "INSERT INTO peminjaman (id_anggota, id_buku, tgl_pinjam, tgl_jatuh_tempo, status) VALUES (?, ?, ?, ?, 'Dipinjam')");
                    mysqli_stmt_bind_param($stmt_ins, "iiss", $id_anggota_val, $id_buku_val, $tgl_pinjam_val, $tgl_tempo_val);
                    mysqli_stmt_execute($stmt_ins);
                    mysqli_stmt_close($stmt_ins);

                    $stmt_kurang = mysqli_prepare($koneksi, "UPDATE buku SET stok = stok - 1 WHERE id_buku = ?");
                    mysqli_stmt_bind_param($stmt_kurang, "i", $id_buku_val);
                    mysqli_stmt_execute($stmt_kurang);
                    mysqli_stmt_close($stmt_kurang);

                    mysqli_commit($koneksi);
                    $_SESSION['flash_sukses'] = "Peminjaman berhasil dicatat";
                    header("Location: kelola_peminjaman_admin.php");
                    exit;
                }
            } catch (Throwable $e) {
                mysqli_rollback($koneksi);
                $pesan_error = "Gagal menyimpan data peminjaman.";
            }
        }
    }
}

$daftar_anggota = [];
$res_agt = mysqli_query($koneksi, "SELECT id_anggota, nim, nama, kelas FROM anggota ORDER BY nama ASC");
if ($res_agt) {
    while ($row = mysqli_fetch_assoc($res_agt)) {
        $daftar_anggota[] = $row;
    }
}

$daftar_buku = [];
$res_bk = mysqli_query($koneksi, "SELECT id_buku, kode_buku, judul, stok FROM buku ORDER BY kode_buku ASC");
if ($res_bk) {
    while ($row = mysqli_fetch_assoc($res_bk)) {
        $daftar_buku[] = $row;
    }
}

$pinjaman_aktif = [];
$query_aktif = "
    SELECT
        p.id_pinjam,
        p.tgl_jatuh_tempo,
        p.status,
        a.nama AS nama_anggota,
        b.judul AS judul_buku
    FROM peminjaman p
    LEFT JOIN anggota a ON p.id_anggota = a.id_anggota
    LEFT JOIN buku b ON p.id_buku = b.id_buku
    WHERE p.status = 'Dipinjam'
    ORDER BY p.tgl_jatuh_tempo ASC, p.id_pinjam DESC
";
$res_aktif = mysqli_query($koneksi, $query_aktif);
if ($res_aktif) {
    while ($row = mysqli_fetch_assoc($res_aktif)) {
        $jatuh_tempo = (string) ($row['tgl_jatuh_tempo'] ?? '-');
        $terlambat   = ($jatuh_tempo !== '-' && $jatuh_tempo < date('Y-m-d'));
        $pinjaman_aktif[] = [
            'id_pinjam'   => (int) $row['id_pinjam'],
            'nama'        => (string) ($row['nama_anggota'] ?? '[Nama]'),
            'buku'        => (string) ($row['judul_buku'] ?? '-'),
            'jatuh_tempo' => $jatuh_tempo,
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
    <title>Kelola Peminjaman</title>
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

        .alert-box {
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .alert-sukses {
            background-color: #e6f4ea;
            color: #136f56;
            border: 1px solid #b7e1c4;
        }

        .alert-error {
            background-color: #fde8e8;
            color: #a94442;
            border: 1px solid #f5c2c2;
        }

        /* Layout Kiri Kanan */
        .content-wrapper {
            display: flex;
            gap: 30px;
            align-items: flex-start;
        }

        @media (max-width: 900px) {
            .content-wrapper {
                flex-direction: column;
            }
            .form-card {
                width: 100% !important;
            }
        }

        /* Form Card (Kiri) */
        .form-card {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            width: 380px;
            flex-shrink: 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            height: fit-content;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            color: #333;
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background-color: #fafafa;
            font-size: 13px;
            box-sizing: border-box;
        }

        .error-text {
            color: #a94442;
            font-size: 13px;
            margin-top: -8px;
            margin-bottom: 15px;
        }

        .button-group {
            display: flex;
            gap: 10px;
        }

        .btn-save {
            background-color: #136f56;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        .btn-save:hover {
            background-color: #0f5844;
        }

        .btn-cancel {
            background-color: white;
            color: #333;
            border: 1px solid #ccc;
            padding: 8px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        .btn-cancel:hover {
            background-color: #eee;
        }

        /* Table Section (Kanan) */
        .table-section {
            flex: 1;
            min-width: 0;
            width: 100%;
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            height: fit-content;
            overflow-x: auto;
        }

        .table-section h3 {
            color: #122b39;
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 13px;
            white-space: nowrap;
        }

        .header-row td {
            color: #333;
            background-color: #e8f1f5;
            font-weight: bold;
        }

        .text-danger td {
            color: #a94442;
            font-weight: bold;
        }

        .btn-action {
            background-color: transparent;
            color: #136f56;
            border: 1px solid #136f56;
            padding: 4px 10px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-action:hover {
            background-color: #136f56;
            color: white;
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
            <li><a href="kelola_peminjaman_admin.php" class="active">Kelola Peminjaman</a></li>
            <li><a href="laporan_admin.php">Laporan</a></li>
            <li><a href="dashboard_admin.php?aksi=keluar" class="btn-keluar">Keluar</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Kelola Peminjaman</h1>

        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert-box alert-sukses"><?= htmlspecialchars($pesan_sukses) ?></div>
        <?php endif; ?>

        <?php if ($pesan_error !== '' && $pesan_error !== 'Gagal: stok buku habis'): ?>
            <div class="alert-box alert-error"><?= htmlspecialchars($pesan_error) ?></div>
        <?php endif; ?>

        <div class="content-wrapper">
            <!-- Form Peminjaman di Kiri -->
            <div class="form-card">
                <form id="formPeminjaman" action="kelola_peminjaman_admin.php" method="post">
                    <input type="hidden" name="aksi" value="pinjam">

                    <div class="form-group">
                        <label for="nama">Nama</label>
                        <select id="nama" name="nama" required>
                            <option value="">Nama Peminjam</option>
                            <?php foreach ($daftar_anggota as $agt): ?>
                                <?php $id_a = (int) $agt['id_anggota']; ?>
                                <option value="<?= $id_a ?>" <?= ($id_anggota_val === $id_a) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($agt['nama']) ?> (<?= htmlspecialchars($agt['nim']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="buku">Buku</label>
                        <select id="buku" name="buku" onchange="cekStok(this)" required>
                            <option value="" data-stok="1">Pilih Buku</option>
                            <?php foreach ($daftar_buku as $bk): ?>
                                <?php
                                $id_b   = (int) $bk['id_buku'];
                                $stok_b = (int) $bk['stok'];
                                ?>
                                <option value="<?= $id_b ?>" data-stok="<?= $stok_b ?>" <?= ($id_buku_val === $id_b) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($bk['judul']) ?> [<?= $stok_b ?>]
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php $tampil_stok_habis = ($pesan_error === 'Gagal: stok buku habis'); ?>
                    <p class="error-text" id="errorText" style="<?= $tampil_stok_habis ? 'display: block;' : 'display: none;' ?>">Gagal: stok buku habis</p>

                    <div class="form-group">
                        <label for="tgl_pinjam">Tanggal Pinjam</label>
                        <input type="date" id="tgl_pinjam" name="tgl_pinjam" value="<?= htmlspecialchars($tgl_pinjam_val) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="tgl_tempo">Tanggal Jatuh Tempo (Otomatis)</label>
                        <input type="date" id="tgl_tempo" name="tgl_tempo" value="<?= htmlspecialchars($tgl_tempo_val) ?>" required>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn-save">Simpan</button>
                        <button type="button" class="btn-cancel" id="btnBatalPinjam">Batal</button>
                    </div>
                </form>
            </div>

            <!-- Tabel Pinjaman Aktif di Kanan -->
            <div class="table-section">
                <h3>Pinjaman Aktif</h3>
                <table>
                    <tr class="header-row">
                        <td><b>Nama</b></td>
                        <td><b>Buku</b></td>
                        <td><b>Jatuh Tempo</b></td>
                        <td><b>Aksi</b></td>
                    </tr>
                    <?php if (empty($pinjaman_aktif)): ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #777;">Tidak ada pinjaman aktif.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pinjaman_aktif as $p): ?>
                            <tr class="<?= $p['terlambat'] ? 'text-danger' : '' ?>">
                                <td><?= htmlspecialchars($p['nama']) ?></td>
                                <td><?= htmlspecialchars($p['buku']) ?></td>
                                <td><?= htmlspecialchars($p['jatuh_tempo']) ?></td>
                                <td>
                                    <form method="post" class="formKembali" style="display: inline; margin: 0;">
                                        <input type="hidden" name="aksi" value="kembali">
                                        <input type="hidden" name="id_pinjam" value="<?= $p['id_pinjam'] ?>">
                                        <button type="submit" class="btn-action">Tandai Kembali</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <script>
        function cekStok(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const stok = selectedOption ? selectedOption.getAttribute('data-stok') : null;
            const errorText = document.getElementById('errorText');

            if (errorText) {
                if (stok === "0") {
                    errorText.style.display = "block";
                } else {
                    errorText.style.display = "none";
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const selectNama    = document.getElementById('nama');
            const selectBuku    = document.getElementById('buku');
            const tglPinjam     = document.getElementById('tgl_pinjam');
            const tglJatuhTempo = document.getElementById('tgl_tempo');
            const formPinjam    = document.getElementById('formPeminjaman');
            const btnBatal      = document.getElementById('btnBatalPinjam');

            if (selectBuku && selectBuku.value) {
                cekStok(selectBuku);
            }

            if (tglPinjam && tglJatuhTempo) {
                tglPinjam.addEventListener('change', function () {
                    if (!tglPinjam.value) return;
                    const d = new Date(tglPinjam.value + 'T00:00:00');
                    d.setDate(d.getDate() + 7);
                    const yyyy = d.getFullYear();
                    const mm = String(d.getMonth() + 1).padStart(2, '0');
                    const dd = String(d.getDate()).padStart(2, '0');
                    tglJatuhTempo.value = `${yyyy}-${mm}-${dd}`;
                });
            }

            if (formPinjam) {
                formPinjam.addEventListener('submit', function (e) {
                    const opt = selectBuku ? selectBuku.options[selectBuku.selectedIndex] : null;
                    const stok = opt ? parseInt(opt.getAttribute('data-stok') || '0', 10) : 0;
                    if (selectBuku && selectBuku.value && stok <= 0) {
                        e.preventDefault();
                        const errorText = document.getElementById('errorText');
                        if (errorText) errorText.style.display = "block";
                    }
                });
            }

            if (btnBatal) {
                btnBatal.addEventListener('click', function () {
                    if (selectNama) selectNama.value = "";
                    if (selectBuku) selectBuku.value = "";
                    const errorText = document.getElementById('errorText');
                    if (errorText) errorText.style.display = "none";

                    const hariIni = new Date();
                    const y1 = hariIni.getFullYear();
                    const m1 = String(hariIni.getMonth() + 1).padStart(2, '0');
                    const d1 = String(hariIni.getDate()).padStart(2, '0');
                    if (tglPinjam) tglPinjam.value = `${y1}-${m1}-${d1}`;

                    const plus7 = new Date(hariIni);
                    plus7.setDate(plus7.getDate() + 7);
                    const y2 = plus7.getFullYear();
                    const m2 = String(plus7.getMonth() + 1).padStart(2, '0');
                    const d2 = String(plus7.getDate()).padStart(2, '0');
                    if (tglJatuhTempo) tglJatuhTempo.value = `${y2}-${m2}-${d2}`;
                });
            }

            document.querySelectorAll('.formKembali').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    if (!confirm("Tandai buku ini sudah dikembalikan?")) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>
