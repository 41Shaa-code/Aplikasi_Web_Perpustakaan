<?php
session_start();
require_once 'koneksi.php';

if (empty($_SESSION['id_admin']) || empty($_SESSION['username_admin'])) {
    header("Location: login_admin.php");
    exit;
}

$id_edit     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$mode_edit   = ($id_edit > 0);
$pesan_error = "";

$nim_val   = "";
$nama_val  = "";
$kelas_val = "";
$nohp_val  = "";

if ($mode_edit) {
    $stmt_ambil = mysqli_prepare($koneksi, "SELECT id_anggota, nim, nama, kelas, no_hp FROM anggota WHERE id_anggota = ? LIMIT 1");
    if ($stmt_ambil) {
        mysqli_stmt_bind_param($stmt_ambil, "i", $id_edit);
        mysqli_stmt_execute($stmt_ambil);
        $res_ambil = mysqli_stmt_get_result($stmt_ambil);
        $data_lama = mysqli_fetch_assoc($res_ambil);
        mysqli_stmt_close($stmt_ambil);

        if ($data_lama) {
            $nim_val   = (string) ($data_lama['nim'] ?? '');
            $nama_val  = (string) ($data_lama['nama'] ?? '');
            $kelas_val = (string) ($data_lama['kelas'] ?? '');
            $nohp_val  = (string) ($data_lama['no_hp'] ?? '');
        } else {
            $mode_edit = false;
            $id_edit   = 0;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        $id_hapus = (int) ($_POST['id_anggota'] ?? 0);
        if ($id_hapus > 0) {
            try {
                $stmt_del = mysqli_prepare($koneksi, "DELETE FROM anggota WHERE id_anggota = ?");
                if ($stmt_del) {
                    mysqli_stmt_bind_param($stmt_del, "i", $id_hapus);
                    mysqli_stmt_execute($stmt_del);
                    mysqli_stmt_close($stmt_del);
                    $_SESSION['flash_sukses'] = "Data berhasil dihapus";
                    header("Location: kelola_anggota_admin.php");
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1451) {
                    $pesan_error = "Anggota tidak bisa dihapus karena masih tercatat di peminjaman.";
                } else {
                    $pesan_error = "Gagal menghapus data anggota.";
                }
            }
        }
    } else {
        $id_post   = (int) ($_POST['id_anggota'] ?? 0);
        $mode_edit = ($id_post > 0);
        $id_edit   = $id_post;

        $nim_val   = trim($_POST['nim'] ?? '');
        $nama_val  = trim($_POST['nama'] ?? '');
        $kelas_val = trim($_POST['kelas'] ?? '');
        $nohp_val  = trim($_POST['nohp'] ?? '');

        if ($nim_val === '' || $nama_val === '' || $kelas_val === '' || $nohp_val === '') {
            $pesan_error = "NIM, Nama, Kelas, dan No HP wajib diisi.";
        } else {
            if ($mode_edit) {
                $stmt_cek = mysqli_prepare($koneksi, "SELECT id_anggota FROM anggota WHERE nim = ? AND id_anggota != ? LIMIT 1");
                mysqli_stmt_bind_param($stmt_cek, "si", $nim_val, $id_post);
            } else {
                $stmt_cek = mysqli_prepare($koneksi, "SELECT id_anggota FROM anggota WHERE nim = ? LIMIT 1");
                mysqli_stmt_bind_param($stmt_cek, "s", $nim_val);
            }

            mysqli_stmt_execute($stmt_cek);
            $res_cek = mysqli_stmt_get_result($stmt_cek);
            $duplikat = mysqli_fetch_assoc($res_cek);
            mysqli_stmt_close($stmt_cek);

            if ($duplikat) {
                $pesan_error = "NIM sudah terdaftar.";
            } else {
                if ($mode_edit) {
                    $stmt_save = mysqli_prepare($koneksi, "UPDATE anggota SET nim = ?, nama = ?, kelas = ?, no_hp = ? WHERE id_anggota = ?");
                    mysqli_stmt_bind_param($stmt_save, "ssssi", $nim_val, $nama_val, $kelas_val, $nohp_val, $id_post);
                } else {
                    $hash_default = password_hash("123456", PASSWORD_DEFAULT);
                    $stmt_save = mysqli_prepare($koneksi, "INSERT INTO anggota (nim, nama, kelas, no_hp, password) VALUES (?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_save, "sssss", $nim_val, $nama_val, $kelas_val, $nohp_val, $hash_default);
                }

                if (mysqli_stmt_execute($stmt_save)) {
                    mysqli_stmt_close($stmt_save);
                    $_SESSION['flash_sukses'] = "Data berhasil disimpan";
                    header("Location: kelola_anggota_admin.php");
                    exit;
                } else {
                    mysqli_stmt_close($stmt_save);
                    $pesan_error = "Gagal menyimpan data anggota.";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Tambah / Edit Anggota</title>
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

        /* Form Card */
        .form-card {
            background: white;
            padding: 25px 30px;
            border-radius: 12px;
            max-width: 450px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .form-card h2 {
            color: #122b39;
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 20px;
        }

        .pesan-error {
            background-color: #fde8e8;
            color: #a94442;
            border: 1px solid #f5c2c2;
            padding: 10px 12px;
            border-radius: 6px;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background-color: #f8f9fa;
            box-sizing: border-box;
            font-size: 14px;
        }

        .info-password {
            font-size: 12px;
            color: #5b6d68;
            margin-top: -6px;
            margin-bottom: 14px;
        }

        /* Action Buttons */
        .button-group {
            display: flex;
            gap: 10px;
            align-items: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .btn-save {
            background-color: #136f56;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-save:hover {
            background-color: #0f5844;
        }

        .btn-cancel {
            background-color: transparent;
            color: #333;
            border: 1px solid #ccc;
            text-decoration: none;
            padding: 9px 20px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            display: inline-block;
        }

        .btn-cancel:hover {
            background-color: #eee;
        }

        .btn-delete {
            background-color: transparent;
            color: #a94442;
            border: 1px solid #a94442;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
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

        <div class="form-card">
            <h2><?= $mode_edit ? 'Form Edit Anggota' : 'Form Tambah Anggota' ?></h2>

            <div id="boxErrorAnggota" class="pesan-error" style="<?= $pesan_error !== '' ? '' : 'display: none;' ?>">
                <?= htmlspecialchars($pesan_error) ?>
            </div>

            <form id="formAnggota" action="form_anggota_admin.php<?= $mode_edit ? '?id=' . $id_edit : '' ?>" method="post" novalidate>
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id_anggota" value="<?= $id_edit ?>">

                <div class="form-group">
                    <label for="nim">NIM</label>
                    <input type="text" id="nim" name="nim" value="<?= htmlspecialchars($nim_val) ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama">Nama</label>
                    <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama_val) ?>" required>
                </div>

                <div class="form-group">
                    <label for="kelas">Kelas</label>
                    <input type="text" id="kelas" name="kelas" value="<?= htmlspecialchars($kelas_val) ?>" required>
                </div>

                <div class="form-group">
                    <label for="nohp">No HP</label>
                    <input type="text" id="nohp" name="nohp" value="<?= htmlspecialchars($nohp_val) ?>" required>
                </div>

                <?php if (!$mode_edit): ?>
                    <div class="info-password">Password awal otomatis: <b>123456</b></div>
                <?php endif; ?>

                <div class="button-group">
                    <button type="submit" class="btn-save">Simpan</button>
                    <a href="kelola_anggota_admin.php" class="btn-cancel">Batal</a>
                    <?php if ($mode_edit): ?>
                        <button type="button" id="btnHapusAnggota" class="btn-delete">Hapus</button>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($mode_edit): ?>
                <form id="formHapusAnggota" action="form_anggota_admin.php?id=<?= $id_edit ?>" method="post" style="display: none;">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_anggota" value="<?= $id_edit ?>">
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const formAnggota    = document.getElementById("formAnggota");
        const boxErrorAgt    = document.getElementById("boxErrorAnggota");
        const btnHapusAgt    = document.getElementById("btnHapusAnggota");
        const formHapusAgt   = document.getElementById("formHapusAnggota");

        if (formAnggota) {
            formAnggota.addEventListener("submit", function (e) {
                const nim   = document.getElementById("nim").value.trim();
                const nama  = document.getElementById("nama").value.trim();
                const kelas = document.getElementById("kelas").value.trim();
                const nohp  = document.getElementById("nohp").value.trim();

                if (!nim || !nama || !kelas || !nohp) {
                    e.preventDefault();
                    boxErrorAgt.textContent = "NIM, Nama, Kelas, dan No HP wajib diisi.";
                    boxErrorAgt.style.display = "";
                }
            });
        }

        if (btnHapusAgt && formHapusAgt) {
            btnHapusAgt.addEventListener("click", function () {
                if (confirm("Yakin ingin menghapus data anggota ini?")) {
                    formHapusAgt.submit();
                }
            });
        }
    </script>
</body>
</html>
