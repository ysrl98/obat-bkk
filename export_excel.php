<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/xlsx_builder.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['admin', 'petugas']);

$pdo = get_db();
$filterData = build_riwayat_filters($_GET);
$whereSql = $filterData['whereSql'];
$params = $filterData['params'];
$filters = $filterData['filters'];

$stmt = $pdo->prepare(
    "SELECT kode_kunjungan, tanggal_pengeluaran, lokasi_pelayanan, nama_peminta, kategori_pemohon, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file, created_at
     FROM pengeluaran_obat
     {$whereSql}
     ORDER BY tanggal_pengeluaran DESC, id DESC"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$rekapStmt = $pdo->prepare(
    "SELECT nama_obat, satuan_obat, COUNT(*) AS frekuensi, COALESCE(SUM(jumlah_obat), 0) AS total_jumlah
     FROM pengeluaran_obat
     {$whereSql}
     GROUP BY nama_obat, satuan_obat
     ORDER BY total_jumlah DESC, nama_obat ASC"
);
$rekapStmt->execute($params);
$rekapRows = $rekapStmt->fetchAll();

$periodeLabel = 'Semua Periode';
if ($filters['tanggal_mulai'] !== '' && $filters['tanggal_selesai'] !== '') {
    $periodeLabel = format_tanggal_indonesia($filters['tanggal_mulai'], false)
        . ' s.d. ' . format_tanggal_indonesia($filters['tanggal_selesai'], false);
} elseif ($filters['tanggal_mulai'] !== '') {
    $periodeLabel = 'Mulai ' . format_tanggal_indonesia($filters['tanggal_mulai'], false);
} elseif ($filters['tanggal_selesai'] !== '') {
    $periodeLabel = 'Sampai ' . format_tanggal_indonesia($filters['tanggal_selesai'], false);
}

$metaParts = ['Periode: ' . $periodeLabel];
if ($filters['kategori'] !== '') {
    $metaParts[] = 'Kategori: ' . $filters['kategori'];
}
if ($filters['lokasi'] !== '') {
    $metaParts[] = 'Lokasi: ' . $filters['lokasi'];
}
if ($filters['q'] !== '') {
    $metaParts[] = 'Kata Kunci: "' . $filters['q'] . '"';
}
$metaParts[] = 'Diunduh: ' . format_tanggal_indonesia(date('Y-m-d'), true) . ' ' . date('H:i') . ' WITA';
$subtitle = implode(' | ', $metaParts);

$dash = static fn (?string $val): string => ($val !== null && trim($val) !== '') ? trim($val) : '-';
$instansiTitle = 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN';

$sheet1Data = [];
$no = 1;
foreach ($rows as $r) {
    $sheet1Data[] = [
        $no++,
        $dash($r['kode_kunjungan'] ?? null),
        format_tanggal_indonesia($r['tanggal_pengeluaran'], true),
        $dash($r['lokasi_pelayanan'] ?? null),
        $dash($r['nama_peminta'] ?? null),
        $dash($r['kategori_pemohon'] ?? null),
        $dash($r['keluhan'] ?? null),
        $dash($r['nama_obat'] ?? null),
        (int) $r['jumlah_obat'],
        $dash($r['satuan_obat'] ?? null),
        $dash($r['nama_pemberi'] ?? null),
        $dash($r['jenis_identitas'] ?? null),
        $dash($r['nomor_identitas'] ?? null),
        !empty($r['ktp_file']) ? 'Ada Lampiran' : 'Tidak Ada',
    ];
}

$sheet2Data = [];
$no = 1;
foreach ($rekapRows as $rk) {
    $sheet2Data[] = [
        $no++,
        $dash($rk['nama_obat'] ?? null),
        $dash($rk['satuan_obat'] ?? null),
        (int) $rk['frekuensi'],
        (int) $rk['total_jumlah'],
    ];
}

$wb = new XlsxWorkbook();

$wb->addSheet(
    'Pengeluaran_Obat',
    $instansiTitle . ' — LAPORAN PENGELUARAN OBAT',
    $subtitle,
    ['No', 'Kode Kunjungan', 'Hari, Tanggal, Tahun', 'Lokasi Pelayanan', 'Nama Peminta Obat', 'Kategori', 'Keluhan', 'Nama Obat', 'Jumlah', 'Satuan', 'Nama Pemberi Obat', 'Jenis Identitas', 'Nomor Identitas / NIK', 'Lampiran Identitas'],
    $sheet1Data,
    [0, 1, 5, 8, 9, 13],
    [6 => 40.0]
);

$wb->addSheet(
    'Rekap_Per_Obat',
    $instansiTitle . ' — REKAPITULASI PER NAMA OBAT',
    $subtitle,
    ['No', 'Nama Obat', 'Satuan', 'Frekuensi Transaksi', 'Total Jumlah Keluar'],
    $sheet2Data,
    [0, 2, 3, 4]
);

try {
    $wb->download('laporan_pengeluaran_obat_bkk_' . date('Ymd_His') . '.xlsx');
    exit;
} catch (Throwable $t) {
    set_flash('error', format_server_error('Gagal membuat file laporan Excel (.xlsx). Pastikan ekstensi PHP ZipArchive aktif dan coba lagi.', $t, 'BKK Export Excel'));
    header('Location: pengeluaran_riwayat.php');
    exit;
}
