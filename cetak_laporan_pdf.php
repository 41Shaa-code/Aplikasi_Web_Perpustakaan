<?php
session_start();
require_once 'koneksi.php';
require_once 'fpdf/fpdf.php';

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

$data_laporan = [];
$total_ringkasan = 0;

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
                'kode'       => (string) ($row['kode_buku'] ?? '-'),
                'judul'      => (string) ($row['judul'] ?? '-'),
                'peminjam'   => (string) ($row['nama_peminjam'] ?? '-'),
                'tglPinjam'  => (string) ($row['tgl_pinjam'] ?? '-'),
                'tglTempo'   => (string) ($row['tgl_jatuh_tempo'] ?? '-'),
                'tglKembali' => !empty($row['tgl_kembali']) ? (string) $row['tgl_kembali'] : '-',
                'status'     => $status_db,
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

function pdf_text(string $teks): string
{
    $hasil = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $teks);
    return $hasil !== false ? $hasil : $teks;
}

class LaporanPDF extends FPDF
{
    public string $infoJenis = '';
    public string $infoPeriode = '';

    public function Header()
    {
        $this->SetFillColor(18, 43, 57);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, pdf_text('LAPORAN PEMINJAMAN - PERPUSTAKAAN KELAS'), 0, 1, 'L', true);

        $this->SetTextColor(60, 60, 60);
        $this->SetFont('Arial', '', 9);
        $this->Ln(2);
        $this->Cell(0, 5, pdf_text('Jenis Laporan: ' . $this->infoJenis . '   |   Periode: ' . $this->infoPeriode), 0, 1, 'L');
        $this->Cell(0, 5, pdf_text('Tanggal Cetak: ' . date('Y-m-d H:i')), 0, 1, 'L');
        $this->Ln(3);
    }

    public function Footer()
    {
        $this->SetY(-12);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(110, 110, 110);
        $this->Cell(0, 8, pdf_text('Halaman ' . $this->PageNo() . '/{nb}'), 0, 0, 'R');
    }
}

$pdf = new LaporanPDF('L', 'mm', 'A4');
$pdf->infoJenis = $label_jenis;
$pdf->infoPeriode = $label_periode;
$pdf->AliasNbPages();
$pdf->SetMargins(12, 12, 12);
$pdf->SetAutoPageBreak(true, 16);
$pdf->AddPage();

// Lebar total area A4 landscape dengan margin 12 kiri-kanan = 297 - 24 = 273 mm
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(232, 241, 245);
$pdf->SetTextColor(18, 43, 57);
$pdf->SetDrawColor(200, 210, 215);

if ($jenis_val === 'buku') {
    $w = [26, 98, 47, 34, 34, 34];
    $headers = ['Kode', 'Judul Buku', 'Kategori', 'Sedang Dipinjam', 'Sudah Kembali', 'Total Dipinjam'];

    foreach ($headers as $idx => $col) {
        $align = ($idx >= 3) ? 'R' : 'L';
        $pdf->Cell($w[$idx], 8, pdf_text($col), 1, 0, $align, true);
    }
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(30, 30, 30);

    if (empty($data_laporan)) {
        $pdf->Cell(array_sum($w), 10, pdf_text('Data tidak ditemukan'), 1, 1, 'C');
    } else {
        foreach ($data_laporan as $row) {
            $pdf->Cell($w[0], 7.5, pdf_text($row['kode']), 1, 0, 'L');
            $pdf->Cell($w[1], 7.5, pdf_text($row['judul']), 1, 0, 'L');
            $pdf->Cell($w[2], 7.5, pdf_text($row['kategori']), 1, 0, 'L');
            $pdf->Cell($w[3], 7.5, pdf_text((string) $row['sedang_dipinjam']), 1, 0, 'R');
            $pdf->Cell($w[4], 7.5, pdf_text((string) $row['sudah_kembali']), 1, 0, 'R');
            $pdf->Cell($w[5], 7.5, pdf_text((string) $row['total_dipinjam']), 1, 0, 'R');
            $pdf->Ln();
        }

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(232, 241, 245);
        $pdf->SetTextColor(18, 43, 57);
        $pdf->Cell(array_sum(array_slice($w, 0, 5)), 8, pdf_text($label_total), 1, 0, 'L', true);
        $pdf->Cell($w[5], 8, pdf_text((string) $total_ringkasan), 1, 1, 'R', true);
    }
} else {
    $w = [24, 76, 52, 30, 30, 32, 25];
    $headers = ['Kode', 'Judul', 'Peminjam', 'Tgl Pinjam', 'Jatuh Tempo', 'Tgl Kembali', 'Status'];

    foreach ($headers as $idx => $col) {
        $pdf->Cell($w[$idx], 8, pdf_text($col), 1, 0, 'L', true);
    }
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(30, 30, 30);

    if (empty($data_laporan)) {
        $pdf->Cell(array_sum($w), 10, pdf_text('Data tidak ditemukan'), 1, 1, 'C');
    } else {
        foreach ($data_laporan as $row) {
            $pdf->Cell($w[0], 7.5, pdf_text($row['kode']), 1, 0, 'L');
            $pdf->Cell($w[1], 7.5, pdf_text($row['judul']), 1, 0, 'L');
            $pdf->Cell($w[2], 7.5, pdf_text($row['peminjam']), 1, 0, 'L');
            $pdf->Cell($w[3], 7.5, pdf_text($row['tglPinjam']), 1, 0, 'L');
            $pdf->Cell($w[4], 7.5, pdf_text($row['tglTempo']), 1, 0, 'L');
            $pdf->Cell($w[5], 7.5, pdf_text($row['tglKembali']), 1, 0, 'L');
            $pdf->Cell($w[6], 7.5, pdf_text($row['status']), 1, 0, 'L');
            $pdf->Ln();
        }

        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor(232, 241, 245);
        $pdf->SetTextColor(18, 43, 57);
        $pdf->Cell(array_sum(array_slice($w, 0, 6)), 8, pdf_text($label_total), 1, 0, 'L', true);
        $pdf->Cell($w[6], 8, pdf_text((string) $total_ringkasan), 1, 1, 'R', true);
    }
}

$nama_file = 'laporan_peminjaman_' . date('Ymd_His') . '.pdf';
$pdf->Output('D', $nama_file);
exit;
