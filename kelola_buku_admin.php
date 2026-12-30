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
        $id_buku = (int) ($_POST['id_buku'] ?? 0);
        if ($id_buku > 0) {
            $cover_dihapus = "";
            $stmt_img = mysqli_prepare($koneksi, "SELECT gambar FROM buku WHERE id_buku = ? LIMIT 1");
            if ($stmt_img) {
                mysqli_stmt_bind_param($stmt_img, "i", $id_buku);
                mysqli_stmt_execute($stmt_img);
                $res_img = mysqli_stmt_get_result($stmt_img);
                if ($res_img && ($row_img = mysqli_fetch_assoc($res_img))) {
                    $cover_dihapus = trim((string) ($row_img['gambar'] ?? ''));
                }
                mysqli_stmt_close($stmt_img);
            }

            try {
                $stmt = mysqli_prepare($koneksi, "DELETE FROM buku WHERE id_buku = ?");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $id_buku);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    if ($cover_dihapus !== "") {
                        $path_hapus = (strpos($cover_dihapus, "/") === false) ? "uploads/" . $cover_dihapus : $cover_dihapus;
                        if (strpos($path_hapus, "uploads/") === 0 && is_file($path_hapus)) {
                            @unlink($path_hapus);
                        }
                    }

                    $_SESSION['flash_sukses'] = "Data berhasil dihapus!";
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1451) {
                    $_SESSION['flash_error'] = "Buku tidak bisa dihapus karena masih ada di data peminjaman.";
                } else {
                    $_SESSION['flash_error'] = "Gagal menghapus data buku.";
                }
            }
            header("Location: kelola_buku_admin.php");
            exit;
        }
    }
}

$daftar_kategori = [];
$res_kat = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori_buku ORDER BY nama_kategori ASC");
if ($res_kat) {
    while ($row = mysqli_fetch_assoc($res_kat)) {
        $daftar_kategori[] = $row;
    }
}

$daftar_buku = [];
$query_buku = "
    SELECT
        b.id_buku,
        b.id_kategori,
        b.kode_buku,
        b.judul,
        b.penulis,
        b.tahun,
        b.stok,
        b.sinopsis,
        b.gambar,
        k.nama_kategori
    FROM buku b
    LEFT JOIN kategori_buku k ON b.id_kategori = k.id_kategori
    ORDER BY b.kode_buku ASC
";
$res_buku = mysqli_query($koneksi, $query_buku);
if ($res_buku) {
    while ($row = mysqli_fetch_assoc($res_buku)) {
        $daftar_buku[] = $row;
    }
}

function url_cover_buku_admin(string $gambar): string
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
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
            font-size: 19px;
            line-height: 1.25;
            margin: 0 0 10px 0;
            font-family: Georgia, "Times New Roman", serif !important;
            font-weight: 700 !important;
            white-space: nowrap;
        }

        .badge-admin {
            background-color: white;
            color: #122b39;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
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
            line-height: 1.2;
            font-family: Georgia, "Times New Roman", serif !important;
            font-weight: 700 !important;
        }

        /* Action Bar */
        .action-bar {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-input {
            flex: 1;
            min-width: 220px;
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            background-color: white;
        }

        .category-select {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            background-color: white;
            cursor: pointer;
        }

        .btn-add {
            background-color: #136f56;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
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
            background-color: #f8f9fa;
        }

        .out-of-stock td {
            color: #a94442;
        }

        .cover-thumb {
            width: 38px;
            height: 52px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #ddd;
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
            <li><a href="kelola_buku_admin.php" class="active">Kelola Buku</a></li>
            <li><a href="kelola_anggota_admin.php">Kelola Anggota</a></li>
            <li><a href="kelola_peminjaman_admin.php">Kelola Peminjaman</a></li>
            <li><a href="laporan_admin.php">Laporan</a></li>
            <li><a href="dashboard_admin.php?aksi=keluar" class="btn-keluar">Keluar</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h1>Kelola Buku</h1>

        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert alert-success py-2 small"><?= htmlspecialchars($pesan_sukses) ?></div>
        <?php endif; ?>

        <?php if ($pesan_error !== ''): ?>
            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($pesan_error) ?></div>
        <?php endif; ?>

        <!-- Action Bar -->
        <div class="action-bar">
            <input type="text" id="searchInput" class="search-input" placeholder="Cari judul, penulis, kategori, atau kode" onkeyup="filterTable()">

            <select id="categorySelect" class="category-select" onchange="filterTable()">
                <option value="">Semua Kategori</option>
                <?php foreach ($daftar_kategori as $kat): ?>
                    <option value="<?= htmlspecialchars($kat['nama_kategori']) ?>">
                        <?= htmlspecialchars($kat['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <a href="form_buku_admin.php" style="text-decoration: none;">
                <button type="button" class="btn-add">Tambah Buku</button>
            </a>
        </div>

        <!-- Table Section -->
        <div class="table-container">
            <table id="bookTable">
                <tr class="header-row">
                    <td><b>Cover</b></td>
                    <td><b>Kode</b></td>
                    <td><b>Judul</b></td>
                    <td><b>Penulis</b></td>
                    <td><b>Kategori</b></td>
                    <td><b>Tahun</b></td>
                    <td><b>Stok</b></td>
                    <td><b>Aksi</b></td>
                </tr>
                <?php if (empty($daftar_buku)): ?>
                    <tr class="empty-row">
                        <td colspan="8" style="color: #777;">Belum ada data buku.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftar_buku as $b): ?>
                        <?php
                        $stok_val   = (int) ($b['stok'] ?? 0);
                        $kat_nama   = (string) ($b['nama_kategori'] ?? '');
                        $url_cover  = url_cover_buku_admin((string) ($b['gambar'] ?? ''));
                        ?>
                        <tr class="data-row <?= $stok_val <= 0 ? 'out-of-stock' : '' ?>" data-category="<?= htmlspecialchars($kat_nama) ?>">
                            <td>
                                <?php if ($url_cover !== ""): ?>
                                    <img src="<?= htmlspecialchars($url_cover) ?>" alt="Cover" class="cover-thumb" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';">
                                    <span style="display:none; color:#999;">-</span>
                                <?php else: ?>
                                    <span style="color:#999;">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($b['kode_buku']) ?></td>
                            <td><?= htmlspecialchars($b['judul']) ?></td>
                            <td><?= htmlspecialchars($b['penulis']) ?></td>
                            <td><?= htmlspecialchars($kat_nama) ?></td>
                            <td><?= htmlspecialchars((string) $b['tahun']) ?></td>
                            <td><?= $stok_val ?></td>
                            <td>
                                <div class="aksi-group">
                                    <a href="form_buku_admin.php?id=<?= (int) $b['id_buku'] ?>" style="text-decoration: none;">
                                        <button type="button" class="btn-edit">Edit</button>
                                    </a>

                                    <form method="post" class="d-inline formHapusBuku">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_buku" value="<?= (int) $b['id_buku'] ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr id="rowTidakDitemukan" class="empty-row" style="display: none;">
                    <td colspan="8" style="color: #a94442; font-weight: bold;">Data tidak ditemukan</td>
                </tr>
            </table>
        </div>
    </div>

    <script>
        const rowKosongCari = document.getElementById("rowTidakDitemukan");

        document.querySelectorAll(".formHapusBuku").forEach(function (form) {
            form.addEventListener("submit", function (e) {
                if (!confirm("Yakin ingin menghapus buku ini?")) {
                    e.preventDefault();
                }
            });
        });

        function filterTable() {
            let input = document.getElementById("searchInput").value.toLowerCase();
            let filterCategory = document.getElementById("categorySelect").value;
            let rows = document.querySelectorAll("#bookTable tr.data-row");
            let jumlahTampil = 0;

            rows.forEach(function (tr) {
                let tdCategory = tr.getAttribute("data-category") || "";
                let rowText = tr.textContent.toLowerCase();

                let matchesCategory = (filterCategory === "" || tdCategory === filterCategory);
                let matchesSearch = (rowText.indexOf(input) > -1);

                if (matchesCategory && matchesSearch) {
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
