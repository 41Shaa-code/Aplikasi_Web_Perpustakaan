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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id_anggota = (int) ($_POST['id_anggota'] ?? 0);
        if ($id_anggota > 0) {
            try {
                $stmt = mysqli_prepare($koneksi, "DELETE FROM anggota WHERE id_anggota = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $id_anggota);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $_SESSION['flash_sukses'] = "Data berhasil dihapus";
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1451) {
                    $_SESSION['flash_error'] = "Anggota tidak bisa dihapus karena masih tercatat di transaksi peminjaman.";
                } else {
                    $_SESSION['flash_error'] = "Gagal menghapus data anggota.";
                }
            }
            header("Location: kelola_anggota_admin.php");
            exit;
        }
    }
}

$daftar_anggota = [];
$query_anggota = "SELECT id_anggota, nim, nama, kelas, no_hp FROM anggota ORDER BY nim ASC, id_anggota ASC";
$res_anggota = mysqli_query($koneksi, $query_anggota);
if ($res_anggota) {
    while ($row = mysqli_fetch_assoc($res_anggota)) {
        $daftar_anggota[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Anggota</title>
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

        /* Action Bar */
        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            width: 100%;
            gap: 15px;
        }

        .search-input {
            flex: 1;
            min-width: 0;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            background-color: white;
            outline: none;
        }

        .btn-add {
            background-color: #136f56;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            white-space: nowrap;
        }

        .btn-add:hover {
            background-color: #0f5844;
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
            text-align: center;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            white-space: nowrap;
        }

        .header-row td {
            color: #333;
            background-color: #e8f1f5;
        }

        tr.data-row:hover {
            background-color: #f9f9f9;
        }

        .aksi-group {
            display: inline-flex;
            gap: 6px;
            align-items: center;
            justify-content: center;
        }

        .btn-edit {
            background-color: transparent;
            color: #136f56;
            border: 1px solid #136f56;
            padding: 4px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
        }

        .btn-edit:hover {
            background-color: #136f56;
            color: white;
        }

        .btn-delete {
            background-color: transparent;
            color: #a94442;
            border: 1px solid #a94442;
            padding: 4px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
        }

        .btn-delete:hover {
            background-color: #a94442;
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
            <li><a href="kelola_anggota_admin.php" class="active">Kelola Anggota</a></li>
            <li><a href="kelola_peminjaman_admin.php">Kelola Peminjaman</a></li>
            <li><a href="laporan_admin.php">Laporan</a></li>
            <li><a href="dashboard_admin.php?aksi=keluar" class="btn-keluar">Keluar</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Kelola Anggota</h1>

        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert-box alert-sukses"><?= htmlspecialchars($pesan_sukses) ?></div>
        <?php endif; ?>

        <?php if ($pesan_error !== ''): ?>
            <div class="alert-box alert-error"><?= htmlspecialchars($pesan_error) ?></div>
        <?php endif; ?>

        <!-- Action Bar -->
        <div class="action-bar">
            <input type="text" id="searchAnggota" class="search-input" placeholder="Cari nama atau NIM" onkeyup="filterAnggota()">
            <a href="form_anggota_admin.php" style="text-decoration: none;">
                <button type="button" class="btn-add">Tambah Anggota</button>
            </a>
        </div>

        <!-- Table Section -->
        <div class="table-container">
            <table id="tabelAnggota">
                <tr class="header-row">
                    <td><b>NIM</b></td>
                    <td><b>Nama</b></td>
                    <td><b>Kelas</b></td>
                    <td><b>No HP</b></td>
                    <td><b>Aksi</b></td>
                </tr>
                <?php if (empty($daftar_anggota)): ?>
                    <tr class="empty-row">
                        <td colspan="5" style="color: #777;">Belum ada data anggota.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftar_anggota as $agt): ?>
                        <tr class="data-row">
                            <td><?= htmlspecialchars($agt['nim']) ?></td>
                            <td><?= htmlspecialchars($agt['nama']) ?></td>
                            <td><?= htmlspecialchars($agt['kelas']) ?></td>
                            <td><?= htmlspecialchars($agt['no_hp']) ?></td>
                            <td>
                                <div class="aksi-group">
                                    <a href="form_anggota_admin.php?id=<?= (int) $agt['id_anggota'] ?>" style="text-decoration: none;">
                                        <button type="button" class="btn-edit">Edit</button>
                                    </a>
                                    <form method="post" class="formHapusAnggota" style="display: inline; margin: 0;">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_anggota" value="<?= (int) $agt['id_anggota'] ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr id="rowTidakDitemukan" class="empty-row" style="display: none;">
                    <td colspan="5" style="color: #a94442; font-weight: bold;">Data tidak ditemukan</td>
                </tr>
            </table>
        </div>
    </div>

    <script>
        const rowKosongCari = document.getElementById("rowTidakDitemukan");

        document.querySelectorAll(".formHapusAnggota").forEach(function (form) {
            form.addEventListener("submit", function (e) {
                if (!confirm("Yakin ingin menghapus data anggota ini?")) {
                    e.preventDefault();
                }
            });
        });

        function filterAnggota() {
            let input = document.getElementById("searchAnggota").value.toLowerCase();
            let rows = document.querySelectorAll("#tabelAnggota tr.data-row");
            let jumlahTampil = 0;

            rows.forEach(function (tr) {
                let rowText = tr.textContent.toLowerCase();

                if (rowText.indexOf(input) > -1) {
                    tr.style.display = "";
                    jumlahTampil++;
                } else {
                    tr.style.display = "none";
                }
            });

            if (rowKosongCari) {
                if (rows.length > 0 && jumlahTampil === 0) {
                    rowKosongCari.style.display = "";
                } else {
                    rowKosongCari.style.display = "none";
                }
            }
        }
    </script>
</body>
</html>
