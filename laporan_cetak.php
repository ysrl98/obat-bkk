<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['admin', 'petugas']);

$user = current_user();
$pdo = get_db();

$filterData = build_riwayat_filters($_GET);
$whereSql = $filterData['whereSql'];
$params = $filterData['params'];
$filters = $filterData['filters'];

$stmt = $pdo->prepare(
    "SELECT tanggal_pengeluaran, nama_peminta, kategori_pemohon, lokasi_pelayanan, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file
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

$totalTransaksi = count($rows);
$totalKuantitas = 0;
foreach ($rows as $r) {
    $totalKuantitas += (int) $r['jumlah_obat'];
}

$periodeLabel = 'Semua Periode';
if ($filters['tanggal_mulai'] !== '' && $filters['tanggal_selesai'] !== '') {
    $periodeLabel = format_tanggal_indonesia($filters['tanggal_mulai'], false)
        . ' s.d. ' . format_tanggal_indonesia($filters['tanggal_selesai'], false);
} elseif ($filters['tanggal_mulai'] !== '') {
    $periodeLabel = 'Mulai ' . format_tanggal_indonesia($filters['tanggal_mulai'], false);
} elseif ($filters['tanggal_selesai'] !== '') {
    $periodeLabel = 'Sampai ' . format_tanggal_indonesia($filters['tanggal_selesai'], false);
}

$backQuery = http_build_query(array_filter([
    'q' => $filters['q'],
    'tanggal_mulai' => $filters['tanggal_mulai'],
    'tanggal_selesai' => $filters['tanggal_selesai'],
    'kategori' => $filters['kategori'],
    'lokasi' => $filters['lokasi'],
], static fn ($v) => $v !== ''));
$backUrl = 'pengeluaran_riwayat.php' . ($backQuery !== '' ? ('?' . $backQuery) : '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Pengeluaran Obat — BKK Kelas I Banjarmasin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body>
  <div class="print-toolbar no-print">
    <div>
      <strong>Pratinjau Cetak / Simpan PDF</strong>
      <span style="opacity: 0.85; margin-left: 8px; font-size: 0.88rem;">Gunakan tombol Cetak dan pilih "Save as PDF" untuk menyimpan berkas PDF.</span>
    </div>
    <div style="display: flex; gap: 8px;">
      <a href="<?= e($backUrl) ?>" class="btn btn-outline btn-sm" style="background: #FFFFFF;">Kembali ke Riwayat</a>
      <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
    </div>
  </div>

  <div class="print-page-sheet">
    <header class="kop-surat">
      <img src="logo.png" alt="Logo Kemenkes" class="kop-logo">
      <div class="kop-text">
        <p class="instansi-top">Kementerian Kesehatan Republik Indonesia</p>
        <p class="instansi-main">Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
        <p class="instansi-sub">Laporan Pencatatan Pengeluaran Obat Harian / Bulanan</p>
      </div>
    </header>

    <div class="print-report-title">
      <h2>Laporan Pengeluaran Obat</h2>
      <p>
        Periode: <strong><?= e($periodeLabel) ?></strong>
        <?php if ($filters['kategori'] !== ''): ?>
          &bull; Kategori: <strong><?= e($filters['kategori']) ?></strong>
        <?php endif; ?>
        <?php if ($filters['lokasi'] !== ''): ?>
          &bull; Lokasi: <strong><?= e($filters['lokasi']) ?></strong>
        <?php endif; ?>
        <?php if ($filters['q'] !== ''): ?>
          &bull; Kata Kunci: <strong>"<?= e($filters['q']) ?>"</strong>
        <?php endif; ?>
      </p>
    </div>

    <table class="print-table">
      <thead>
        <tr>
          <th style="width: 34px; text-align: center;">No</th>
          <th>Tanggal &amp; Lokasi</th>
          <th>Peminta &amp; Kategori</th>
          <th>Keluhan</th>
          <th>Nama Obat</th>
          <th style="text-align: center;">Jumlah</th>
          <th>Satuan</th>
          <th>Pemberi Obat</th>
          <th>Identitas</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="9" style="text-align: center; padding: 20px;">Tidak ada data pengeluaran obat untuk filter ini.</td>
          </tr>
        <?php else: ?>
          <?php $no = 1; ?>
          <?php foreach ($rows as $row): ?>
            <?php
            $jenisId = (string) ($row['jenis_identitas'] ?? 'KTP');
            $nomorId = (string) ($row['nomor_identitas'] ?? '');
            ?>
            <tr>
              <td style="text-align: center;"><?= $no++ ?></td>
              <td>
                <div style="white-space: nowrap;"><?= e(format_tanggal_indonesia($row['tanggal_pengeluaran'], true)) ?></div>
                <div style="font-size: 0.78rem; color: #475569;"><?= e((string) ($row['lokasi_pelayanan'] ?? 'Kantor Induk BKK Banjarmasin')) ?></div>
              </td>
              <td>
                <div><?= e($row['nama_peminta']) ?></div>
                <div style="font-size: 0.78rem; color: #475569;"><?= e((string) ($row['kategori_pemohon'] ?? 'Umum')) ?></div>
              </td>
              <td><?= e($row['keluhan']) ?></td>
              <td><?= e($row['nama_obat']) ?></td>
              <td style="text-align: center;"><?= e((string) $row['jumlah_obat']) ?></td>
              <td><?= e($row['satuan_obat']) ?></td>
              <td><?= e($row['nama_pemberi']) ?></td>
              <td>
                <div><?= e($jenisId) ?><?= !empty($row['ktp_file']) ? ' (Ada File)' : '' ?></div>
                <?php if ($nomorId !== ''): ?>
                  <div style="font-size: 0.78rem; color: #475569;"><?= e($nomorId) ?></div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="5" style="text-align: right;">Total Transaksi: <?= number_format($totalTransaksi, 0, ',', '.') ?> | Total Kuantitas Keluar:</th>
          <th style="text-align: center;"><?= number_format($totalKuantitas, 0, ',', '.') ?></th>
          <th colspan="3"></th>
        </tr>
      </tfoot>
    </table>

    <?php if (!empty($rekapRows)): ?>
      <h3 style="margin: 22px 0 10px; font-size: 0.96rem; color: #0F172A; text-transform: uppercase;">Ringkasan Rekapitulasi per Nama Obat</h3>
      <table class="print-table">
        <thead>
          <tr>
            <th style="width: 34px; text-align: center;">No</th>
            <th>Nama Obat</th>
            <th>Satuan</th>
            <th style="text-align: center;">Frekuensi Transaksi</th>
            <th style="text-align: center;">Total Jumlah Keluar</th>
          </tr>
        </thead>
        <tbody>
          <?php $rNo = 1; ?>
          <?php foreach ($rekapRows as $rk): ?>
            <tr>
              <td style="text-align: center;"><?= $rNo++ ?></td>
              <td><?= e($rk['nama_obat']) ?></td>
              <td><?= e($rk['satuan_obat']) ?></td>
              <td style="text-align: center;"><?= number_format((int) $rk['frekuensi'], 0, ',', '.') ?>x</td>
              <td style="text-align: center;"><strong><?= number_format((int) $rk['total_jumlah'], 0, ',', '.') ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <div class="print-signature">
      <div class="print-signature-box">
        <div>Banjarmasin, <?= e(format_tanggal_indonesia(date('Y-m-d'), false)) ?></div>
        <div>Petugas Pengelola Obat,</div>
        <div class="print-signature-space"></div>
        <div style="font-weight: 700; text-decoration: underline;"><?= e($user['nama_lengkap'] ?? 'Petugas Apotek') ?></div>
      </div>
    </div>
  </div>
</body>
</html>
