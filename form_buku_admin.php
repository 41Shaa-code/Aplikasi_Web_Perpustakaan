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

$kode_val     = "";
$judul_val    = "";
$penulis_val  = "";
$kategori_val = "";
$tahun_val    = "";
$stok_val     = "";
$sinopsis_val = "";
$gambar_lama  = "";

$daftar_kategori = [];
$res_kat = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori_buku ORDER BY nama_kategori ASC");
if ($res_kat) {
    while ($row = mysqli_fetch_assoc($res_kat)) {
        $daftar_kategori[] = $row;
    }
}

if ($mode_edit) {
    $stmt_ambil = mysqli_prepare($koneksi, "SELECT id_buku, id_kategori, kode_buku, judul, penulis, tahun, stok, sinopsis, gambar FROM buku WHERE id_buku = ? LIMIT 1");
    if ($stmt_ambil) {
        mysqli_stmt_bind_param($stmt_ambil, "i", $id_edit);
        mysqli_stmt_execute($stmt_ambil);
        $res_ambil = mysqli_stmt_get_result($stmt_ambil);
        $data_lama = mysqli_fetch_assoc($res_ambil);
        mysqli_stmt_close($stmt_ambil);

        if ($data_lama) {
            $kode_val     = (string) ($data_lama['kode_buku'] ?? '');
            $judul_val    = (string) ($data_lama['judul'] ?? '');
            $penulis_val  = (string) ($data_lama['penulis'] ?? '');
            $kategori_val = (string) ($data_lama['id_kategori'] ?? '');
            $tahun_val    = (string) ($data_lama['tahun'] ?? '');
            $stok_val     = (string) ($data_lama['stok'] ?? '0');
            $sinopsis_val = (string) ($data_lama['sinopsis'] ?? '');
            $gambar_lama  = (string) ($data_lama['gambar'] ?? '');
        } else {
            $mode_edit = false;
            $id_edit   = 0;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    if ($aksi === 'hapus') {
        $id_hapus = (int) ($_POST['id_buku'] ?? 0);
        if ($id_hapus > 0) {
            $cover_dihapus = "";
            $stmt_img = mysqli_prepare($koneksi, "SELECT gambar FROM buku WHERE id_buku = ? LIMIT 1");
            if ($stmt_img) {
                mysqli_stmt_bind_param($stmt_img, "i", $id_hapus);
                mysqli_stmt_execute($stmt_img);
                $res_img = mysqli_stmt_get_result($stmt_img);
                if ($res_img && ($row_img = mysqli_fetch_assoc($res_img))) {
                    $cover_dihapus = trim((string) ($row_img['gambar'] ?? ''));
                }
                mysqli_stmt_close($stmt_img);
            }

            try {
                $stmt_del = mysqli_prepare($koneksi, "DELETE FROM buku WHERE id_buku = ?");
                if ($stmt_del) {
                    mysqli_stmt_bind_param($stmt_del, "i", $id_hapus);
                    mysqli_stmt_execute($stmt_del);
                    mysqli_stmt_close($stmt_del);

                    if ($cover_dihapus !== "") {
                        $path_hapus = (strpos($cover_dihapus, "/") === false) ? "uploads/" . $cover_dihapus : $cover_dihapus;
                        if (strpos($path_hapus, "uploads/") === 0 && is_file($path_hapus)) {
                            @unlink($path_hapus);
                        }
                    }

                    $_SESSION['flash_sukses'] = "Data berhasil dihapus";
                    header("Location: kelola_buku_admin.php");
                    exit;
                }
            } catch (mysqli_sql_exception $e) {
                if ($e->getCode() == 1451) {
                    $pesan_error = "Buku tidak bisa dihapus karena masih tercatat di peminjaman.";
                } else {
                    $pesan_error = "Gagal menghapus data buku.";
                }
            }
        }
    } else {
        $id_buku_post = (int) ($_POST['id_buku'] ?? 0);
        $mode_edit    = ($id_buku_post > 0);
        $id_edit      = $id_buku_post;

        $kode_val     = trim($_POST['kode'] ?? '');
        $judul_val    = trim($_POST['judul'] ?? '');
        $penulis_val  = trim($_POST['penulis'] ?? '');
        $kategori_val = trim($_POST['kategori'] ?? '');
        $tahun_val    = trim($_POST['tahun'] ?? '');
        $stok_val     = trim($_POST['stok'] ?? '');
        $sinopsis_val = trim($_POST['sinopsis'] ?? '');

        if ($mode_edit && $gambar_lama === "") {
            $stmt_lama = mysqli_prepare($koneksi, "SELECT gambar FROM buku WHERE id_buku = ? LIMIT 1");
            if ($stmt_lama) {
                mysqli_stmt_bind_param($stmt_lama, "i", $id_buku_post);
                mysqli_stmt_execute($stmt_lama);
                $res_lama = mysqli_stmt_get_result($stmt_lama);
                if ($res_lama && ($row_lama = mysqli_fetch_assoc($res_lama))) {
                    $gambar_lama = (string) ($row_lama['gambar'] ?? '');
                }
                mysqli_stmt_close($stmt_lama);
            }
        }

        $id_kat_int = (int) $kategori_val;
        $tahun_int  = (int) $tahun_val;
        $stok_int   = (int) $stok_val;

        if (
            $kode_val === '' ||
            $judul_val === '' ||
            $penulis_val === '' ||
            $id_kat_int <= 0 ||
            $tahun_val === '' ||
            $stok_val === '' ||
            $stok_int < 0
        ) {
            $pesan_error = "Semua kolom wajib diisi dengan benar.";
        } else {
            if ($mode_edit) {
                $stmt_cek = mysqli_prepare($koneksi, "SELECT id_buku FROM buku WHERE kode_buku = ? AND id_buku != ? LIMIT 1");
                mysqli_stmt_bind_param($stmt_cek, "si", $kode_val, $id_buku_post);
            } else {
                $stmt_cek = mysqli_prepare($koneksi, "SELECT id_buku FROM buku WHERE kode_buku = ? LIMIT 1");
                mysqli_stmt_bind_param($stmt_cek, "s", $kode_val);
            }

            mysqli_stmt_execute($stmt_cek);
            $res_cek = mysqli_stmt_get_result($stmt_cek);
            $duplikat = mysqli_fetch_assoc($res_cek);
            mysqli_stmt_close($stmt_cek);

            if ($duplikat) {
                $pesan_error = "Kode buku sudah terdaftar.";
            } else {
                $gambar_db = ($gambar_lama !== "") ? $gambar_lama : null;

                if (isset($_FILES['cover']) && ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    if (($_FILES['cover']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                        $pesan_error = "Gagal mengunggah file cover.";
                    } else {
                        $tmp_name  = (string) ($_FILES['cover']['tmp_name'] ?? '');
                        $ukuran    = (int) ($_FILES['cover']['size'] ?? 0);
                        $nama_asli = (string) ($_FILES['cover']['name'] ?? '');
                        $ext       = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));
                        $boleh_ext = ['jpg', 'jpeg', 'png', 'webp'];

                        if (!in_array($ext, $boleh_ext, true)) {
                            $pesan_error = "Format cover harus JPG, JPEG, PNG, atau WEBP.";
                        } elseif ($ukuran > 2 * 1024 * 1024) {
                            $pesan_error = "Ukuran cover maksimal 2 MB.";
                        } elseif (@getimagesize($tmp_name) === false) {
                            $pesan_error = "File cover bukan gambar yang valid.";
                        } else {
                            if (!is_dir("uploads")) {
                                mkdir("uploads", 0777, true);
                            }
                            $nama_baru = "cover_" . time() . "_" . random_int(1000, 9999) . "." . $ext;
                            $tujuan    = "uploads/" . $nama_baru;

                            if (move_uploaded_file($tmp_name, $tujuan)) {
                                if ($gambar_lama !== "") {
                                    $path_lama = (strpos($gambar_lama, "/") === false) ? "uploads/" . $gambar_lama : $gambar_lama;
                                    if (strpos($path_lama, "uploads/") === 0 && is_file($path_lama)) {
                                        @unlink($path_lama);
                                    }
                                }
                                $gambar_db = $tujuan;
                                $gambar_lama = $tujuan;
                            } else {
                                $pesan_error = "Gagal memindahkan file cover ke folder uploads.";
                            }
                        }
                    }
                }

                if ($pesan_error === "") {
                    $sinopsis_db = ($sinopsis_val === '') ? null : $sinopsis_val;

                    if ($mode_edit) {
                        $stmt_save = mysqli_prepare($koneksi, "UPDATE buku SET id_kategori = ?, kode_buku = ?, judul = ?, penulis = ?, tahun = ?, stok = ?, sinopsis = ?, gambar = ? WHERE id_buku = ?");
                        mysqli_stmt_bind_param($stmt_save, "isssiissi", $id_kat_int, $kode_val, $judul_val, $penulis_val, $tahun_int, $stok_int, $sinopsis_db, $gambar_db, $id_buku_post);
                    } else {
                        $stmt_save = mysqli_prepare($koneksi, "INSERT INTO buku (id_kategori, kode_buku, judul, penulis, tahun, stok, sinopsis, gambar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        mysqli_stmt_bind_param($stmt_save, "isssiiss", $id_kat_int, $kode_val, $judul_val, $penulis_val, $tahun_int, $stok_int, $sinopsis_db, $gambar_db);
                    }

                    if (mysqli_stmt_execute($stmt_save)) {
                        mysqli_stmt_close($stmt_save);
                        $_SESSION['flash_sukses'] = "Data berhasil disimpan";
                        header("Location: kelola_buku_admin.php");
                        exit;
                    } else {
                        mysqli_stmt_close($stmt_save);
                        $pesan_error = "Gagal menyimpan data buku.";
                    }
                }
            }
        }
    }
}

$preview_cover = "";
if ($gambar_lama !== "") {
    $preview_cover = (preg_match('#^https?://#i', $gambar_lama) || strpos($gambar_lama, "/") !== false)
        ? $gambar_lama
        : "uploads/" . $gambar_lama;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Tambah / Edit Buku</title>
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
            font-size: 20px;
            margin: 0 0 10px 0;
            font-family: Georgia, "Times New Roman", serif !important;
            font-weight: 700 !important;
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
            max-width: 500px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .form-card h2 {
            color: #122b39;
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            font-weight: bold;
            color: #333;
        }

        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .file-input {
            font-size: 14px;
        }

        .pesan-error {
            background-color: #fde8e8;
            color: #9b1c1c;
            padding: 10px 12px;
            border-radius: 6px;
            font-size: 14px;
            margin-bottom: 15px;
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
            background-color: #e0e0e0;
            color: #333;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            display: inline-block;
        }

        .btn-cancel:hover {
            background-color: #d0d0d0;
        }

        .btn-delete {
            background-color: #d9534f;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .btn-delete:hover {
            background-color: #c9302c;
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

        <div class="form-card">
            <h2><?= $mode_edit ? 'Form Edit Buku' : 'Form Tambah Buku' ?></h2>

            <div id="boxErrorForm" class="pesan-error <?= $pesan_error !== '' ? '' : 'd-none' ?>">
                <?= htmlspecialchars($pesan_error) ?>
            </div>

            <form id="formBuku" action="form_buku_admin.php<?= $mode_edit ? '?id=' . $id_edit : '' ?>" method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id_buku" value="<?= $id_edit ?>">

                <div class="form-group">
                    <label for="kode">Kode Buku</label>
                    <input type="text" id="kode" name="kode" placeholder="Masukkan kode buku" value="<?= htmlspecialchars($kode_val) ?>" required>
                </div>

                <div class="form-group">
                    <label for="judul">Judul</label>
                    <input type="text" id="judul" name="judul" placeholder="Masukkan judul buku" value="<?= htmlspecialchars($judul_val) ?>" required>
                </div>

                <div class="form-group">
                    <label for="penulis">Penulis</label>
                    <input type="text" id="penulis" name="penulis" placeholder="Masukkan nama penulis" value="<?= htmlspecialchars($penulis_val) ?>" required>
                </div>

                <div class="form-group">
                    <label for="kategori">Kategori</label>
                    <select id="kategori" name="kategori" required>
                        <option value="">Pilih Kategori</option>
                        <?php foreach ($daftar_kategori as $kat): ?>
                            <?php $id_kat = (string) $kat['id_kategori']; ?>
                            <option value="<?= htmlspecialchars($id_kat) ?>" <?= ($kategori_val === $id_kat) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kat['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tahun">Tahun</label>
                    <input type="number" id="tahun" name="tahun" placeholder="Masukkan Tahun Penerbit Buku" value="<?= htmlspecialchars($tahun_val) ?>" required>
                </div>

                <div class="form-group">
                    <label for="stok">Stok</label>
                    <input type="number" id="stok" name="stok" min="0" placeholder="Masukkan jumlah stok" value="<?= htmlspecialchars($stok_val) ?>" required>
                </div>

                <div class="form-group">
                    <label for="sinopsis">Sinopsis</label>
                    <textarea id="sinopsis" name="sinopsis" rows="3" placeholder="Masukkan sinopsis buku"><?= htmlspecialchars($sinopsis_val) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="cover">Cover Buku</label>
                    <input type="file" id="cover" name="cover" class="file-input" accept=".jpg,.jpeg,.png,.webp,image/*">
                    <?php if ($preview_cover !== ""): ?>
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <img src="<?= htmlspecialchars($preview_cover) ?>" alt="Cover saat ini" style="width: 44px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;">
                            <small class="text-muted"><?= htmlspecialchars($gambar_lama) ?></small>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn-save">Simpan</button>
                    <a href="kelola_buku_admin.php" class="btn-cancel">Batal</a>
                    <?php if ($mode_edit): ?>
                        <button type="button" id="btnHapusForm" class="btn-delete">Hapus</button>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($mode_edit): ?>
                <form id="formHapusBuku" action="form_buku_admin.php?id=<?= $id_edit ?>" method="post" class="d-none">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_buku" value="<?= $id_edit ?>">
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const formBuku     = document.getElementById("formBuku");
        const boxErrorForm = document.getElementById("boxErrorForm");
        const btnHapusForm = document.getElementById("btnHapusForm");
        const formHapusBk  = document.getElementById("formHapusBuku");

        if (formBuku) {
            formBuku.addEventListener("submit", function (e) {
                const kode     = document.getElementById("kode").value.trim();
                const judul    = document.getElementById("judul").value.trim();
                const penulis  = document.getElementById("penulis").value.trim();
                const kategori = document.getElementById("kategori").value;
                const tahun    = document.getElementById("tahun").value.trim();
                const stok     = document.getElementById("stok").value.trim();

                if (!kode || !judul || !penulis || !kategori || !tahun || stok === "") {
                    e.preventDefault();
                    boxErrorForm.textContent = "Semua kolom wajib diisi.";
                    boxErrorForm.classList.remove("d-none");
                }
            });
        }

        if (btnHapusForm && formHapusBk) {
            btnHapusForm.addEventListener("click", function () {
                if (confirm("Yakin ingin menghapus data buku ini?")) {
                    formHapusBk.submit();
                }
            });
        }
    </script>
</body>
</html>
