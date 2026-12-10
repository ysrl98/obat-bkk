<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/xlsx_builder.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Permintaan backup Excel tidak valid.');
    header('Location: admin_backup.php');
    exit;
}

$pdo = get_db();

$pengeluaranRows = $pdo->query(
    'SELECT kode_kunjungan, tanggal_pengeluaran, lokasi_pelayanan, nama_peminta, kategori_pemohon, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file, created_at
     FROM pengeluaran_obat
     ORDER BY tanggal_pengeluaran DESC, id DESC'
)->fetchAll();

$rekapRows = $pdo->query(
    'SELECT nama_obat, satuan_obat, COUNT(*) AS frekuensi, COALESCE(SUM(jumlah_obat), 0) AS total_jumlah
     FROM pengeluaran_obat
     GROUP BY nama_obat, satuan_obat
     ORDER BY total_jumlah DESC, nama_obat ASC'
)->fetchAll();

$pengajuanRows = $pdo->query(
    'SELECT kode_pengajuan, tanggal_pengajuan, nama_peminta, kategori_pemohon, lokasi_pelayanan, keluhan, catatan_obat_user, jenis_identitas, nomor_identitas, status, obat_disetujui_json, catatan_petugas, nama_petugas, created_at
     FROM pengajuan_obat
     ORDER BY id DESC'
)->fetchAll();

$userRows = $pdo->query(
    'SELECT username, nama_lengkap, tempat_lahir, tanggal_lahir, alamat, role, no_hp, kategori_pemohon, jenis_identitas, nomor_identitas, created_at
     FROM users
     ORDER BY FIELD(role, "admin", "petugas", "user"), id ASC'
)->fetchAll();

$dash = static fn (?string $val): string => ($val !== null && trim($val) !== '') ? trim($val) : '-';
$downloadedAt = format_tanggal_indonesia(date('Y-m-d'), true) . ' pukul ' . date('H:i') . ' WITA';
$instansiTitle = 'BALAI KEKARANTINAAN KESEHATAN KELAS I BANJARMASIN';

// Sheet 1: Pengeluaran Obat
$sheet1Data = [];
$no = 1;
foreach ($pengeluaranRows as $r) {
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
        $dash($r['created_at'] ?? null),
    ];
}

// Sheet 2: Rekap Per Obat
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

// Sheet 3: Pengajuan Obat
$sheet3Data = [];
$no = 1;
foreach ($pengajuanRows as $pj) {
    $obatArr = json_decode((string) ($pj['obat_disetujui_json'] ?? ''), true);
    $obatRingkas = '-';
    if (is_array($obatArr) && !empty($obatArr)) {
        $parts = [];
        foreach ($obatArr as $ob) {
            $parts[] = ($ob['nama_obat'] ?? '') . ' (' . ($ob['jumlah_obat'] ?? '') . ' ' . ($ob['satuan_obat'] ?? '') . ')';
        }
        $obatRingkas = implode(', ', $parts);
    }
    $meta = status_pengajuan_meta((string) $pj['status']);
    $sheet3Data[] = [
        $no++,
        $dash($pj['kode_pengajuan'] ?? null),
        format_tanggal_indonesia($pj['tanggal_pengajuan'], true),
        $dash($pj['nama_peminta'] ?? null),
        $dash($pj['kategori_pemohon'] ?? null),
        $dash($pj['lokasi_pelayanan'] ?? null),
        $dash($pj['keluhan'] ?? null),
        $dash($pj['catatan_obat_user'] ?? null),
        $dash($pj['jenis_identitas'] ?? null),
        $dash($pj['nomor_identitas'] ?? null),
        $meta['label'],
        $obatRingkas,
        $dash($pj['catatan_petugas'] ?? null),
        $dash($pj['nama_petugas'] ?? null),
        $dash($pj['created_at'] ?? null),
    ];
}

// Sheet 4: Daftar Akun
$sheet4Data = [];
$no = 1;
foreach ($userRows as $u) {
    $tglLahirFmt = !empty($u['tanggal_lahir']) ? format_tanggal_indonesia((string) $u['tanggal_lahir'], false) : '-';
    $sheet4Data[] = [
        $no++,
        $dash($u['username'] ?? null),
        $dash($u['nama_lengkap'] ?? null),
        $dash($u['tempat_lahir'] ?? null),
        $tglLahirFmt,
        $dash($u['alamat'] ?? null),
        strtoupper((string) $u['role']),
        $dash($u['no_hp'] ?? null),
        $dash($u['kategori_pemohon'] ?? null),
        $dash($u['jenis_identitas'] ?? null),
        $dash($u['nomor_identitas'] ?? null),
        $dash($u['created_at'] ?? null),
    ];
}

$wb = new XlsxWorkbook();

$wb->addSheet(
    'Pengeluaran_Obat',
    $instansiTitle . ' — BACKUP DATA PENGELUARAN OBAT',
    'Kementerian Kesehatan RI | Diunduh pada: ' . $downloadedAt . ' | Total Data: ' . count($sheet1Data) . ' baris',
    ['No', 'Kode Kunjungan', 'Hari, Tanggal, Tahun', 'Lokasi Pelayanan', 'Nama Peminta', 'Kategori', 'Keluhan', 'Nama Obat', 'Jumlah', 'Satuan', 'Pemberi Obat', 'Jenis Identitas', 'Nomor Identitas / NIK', 'Lampiran', 'Waktu Input'],
    $sheet1Data,
    [0, 1, 5, 8, 9, 13],
    [6 => 40.0, 14 => 22.0]
);

$wb->addSheet(
    'Rekap_Per_Obat',
    $instansiTitle . ' — REKAPITULASI PER NAMA OBAT',
    'Kementerian Kesehatan RI | Diunduh pada: ' . $downloadedAt . ' | Total Jenis Obat: ' . count($sheet2Data),
    ['No', 'Nama Obat', 'Satuan', 'Frekuensi Transaksi', 'Total Jumlah Keluar'],
    $sheet2Data,
    [0, 2, 3, 4]
);

$wb->addSheet(
    'Pengajuan_Obat',
    $instansiTitle . ' — DATA PENGAJUAN OBAT PEMOHON',
    'Kementerian Kesehatan RI | Diunduh pada: ' . $downloadedAt . ' | Total Pengajuan: ' . count($sheet3Data),
    ['No', 'Kode Pengajuan', 'Tanggal', 'Pemohon', 'Kategori', 'Lokasi', 'Keluhan', 'Permintaan User', 'Jenis Identitas', 'Nomor Identitas / NIK', 'Status', 'Obat Disetujui', 'Catatan Petugas', 'Petugas Pemeriksa', 'Waktu Input'],
    $sheet3Data,
    [0, 1, 4, 10],
    [6 => 38.0, 11 => 36.0, 12 => 32.0]
);

$wb->addSheet(
    'Daftar_Akun',
    $instansiTitle . ' — DAFTAR AKUN PENGGUNA',
    'Kementerian Kesehatan RI | Diunduh pada: ' . $downloadedAt . ' | Total Akun: ' . count($sheet4Data),
    ['No', 'Username / NIK', 'Nama Lengkap', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat', 'Role', 'No. HP', 'Kategori', 'Jenis Identitas', 'Nomor Identitas / NIK', 'Terdaftar Pada'],
    $sheet4Data,
    [0, 6, 8],
    [5 => 36.0]
);

try {
    $wb->download('backup_database_bkk_obat_' . date('Ymd_His') . '.xlsx');
    exit;
} catch (Throwable $t) {
    set_flash('error', format_server_error('Gagal membuat file backup Excel (.xlsx). Pastikan ekstensi PHP ZipArchive aktif dan coba lagi.', $t, 'BKK Backup Excel'));
    header('Location: admin_backup.php');
    exit;
}
