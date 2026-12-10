<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
$fallbackLogin = (strpos($referer, 'user_') !== false)
    ? 'user_login.php'
    : (strpos($referer, 'pengeluaran_') !== false ? 'login.php' : 'index.php');
require_login($fallbackLogin);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(404);
    exit('Data pengeluaran obat tidak ditemukan.');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT * FROM pengeluaran_obat WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    exit('Data pengeluaran obat tidak ditemukan.');
}

$curr = current_user();
if (!is_staff() && (int) ($row['user_id'] ?? 0) !== (int) ($curr['id'] ?? 0)) {
    http_response_code(403);
    exit('Anda tidak memiliki izin mengakses bukti transaksi ini.');
}

if (!empty($row['kode_kunjungan'])) {
    $itemsStmt = $pdo->prepare(
        'SELECT id, nama_obat, jumlah_obat, satuan_obat FROM pengeluaran_obat WHERE kode_kunjungan = :kode ORDER BY id ASC'
    );
    $itemsStmt->execute([':kode' => $row['kode_kunjungan']]);
    $items = $itemsStmt->fetchAll();
} else {
    $items = [[
        'id' => $row['id'],
        'nama_obat' => $row['nama_obat'],
        'jumlah_obat' => $row['jumlah_obat'],
        'satuan_obat' => $row['satuan_obat'],
    ]];
}

$kodeTampil = !empty($row['kode_kunjungan']) ? $row['kode_kunjungan'] : ('TRX-' . str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT));
$backUrl = is_staff() ? 'pengeluaran_riwayat.php' : 'user_riwayat.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bukti Penyerahan Obat <?= e($kodeTampil) ?> — BKK Kelas I Banjarmasin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body>
  <div class="print-toolbar no-print">
    <div>
      <strong>Bukti Penyerahan Obat</strong>
      <span style="opacity: 0.85; margin-left: 8px; font-size: 0.88rem;">Pilih "Save as PDF" pada dialog cetak bila ingin menyimpan salinan digital.</span>
    </div>
    <div style="display: flex; gap: 8px;">
      <a href="<?= e($backUrl) ?>" class="btn btn-outline btn-sm" style="background: #FFFFFF;">Kembali</a>
      <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
    </div>
  </div>

  <div class="print-page-sheet" style="max-width: 820px;">
    <header class="kop-surat">
      <img src="logo.png" alt="Logo Kemenkes" class="kop-logo">
      <div class="kop-text">
        <p class="instansi-top">Kementerian Kesehatan Republik Indonesia</p>
        <p class="instansi-main">Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
        <p class="instansi-sub">Bukti Penyerahan Obat Pasien / Pemohon</p>
      </div>
    </header>

    <div class="receipt-code-box">
      <div>
        <div style="font-size: 0.8rem; color: #64748B;">Nomor / Kode Transaksi</div>
        <div style="font-size: 1.35rem; font-weight: 800; color: #0D3B66; letter-spacing: 0.04em;"><?= e($kodeTampil) ?></div>
      </div>
      <div style="text-align: right; font-size: 0.88rem; color: #475569;">
        <div><strong><?= e(format_tanggal_indonesia($row['tanggal_pengeluaran'], true)) ?></strong></div>
        <div><?= e($row['lokasi_pelayanan']) ?></div>
      </div>
    </div>

    <div class="detail-list" style="margin: 18px 0;">
      <div class="detail-label">Nama Peminta Obat</div>
      <div class="detail-val"><strong><?= e($row['nama_peminta']) ?></strong> (<?= e($row['kategori_pemohon']) ?>)</div>

      <div class="detail-label">Identitas Pasien</div>
      <div class="detail-val"><?= e($row['jenis_identitas']) ?><?= !empty($row['nomor_identitas']) ? ' — ' . e($row['nomor_identitas']) : '' ?></div>

      <div class="detail-label">Keluhan Medis</div>
      <div class="detail-val"><?= e($row['keluhan']) ?></div>

      <div class="detail-label">Nama Pemberi Obat</div>
      <div class="detail-val"><?= e($row['nama_pemberi']) ?></div>
    </div>

    <h3 style="margin: 18px 0 10px; font-size: 1rem; color: #0D3B66;">Rincian Obat yang Diserahkan</h3>
    <table class="print-table">
      <thead>
        <tr>
          <th style="width: 40px; text-align: center;">No</th>
          <th>Nama Obat</th>
          <th style="width: 110px; text-align: center;">Jumlah</th>
          <th style="width: 140px;">Satuan</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = 1; ?>
        <?php foreach ($items as $item): ?>
          <tr>
            <td style="text-align: center;"><?= $no++ ?></td>
            <td><?= e($item['nama_obat']) ?></td>
            <td style="text-align: center;"><?= e((string) $item['jumlah_obat']) ?></td>
            <td><?= e($item['satuan_obat']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="receipt-signatures">
      <div class="print-signature-box">
        <div>Yang Menerima,</div>
        <div class="print-signature-space"></div>
        <div style="font-weight: 700; text-decoration: underline;"><?= e($row['nama_peminta']) ?></div>
      </div>
      <div class="print-signature-box">
        <div>Banjarmasin, <?= e(format_tanggal_indonesia($row['tanggal_pengeluaran'], false)) ?></div>
        <div>Petugas Pemberi Obat,</div>
        <div class="print-signature-space"></div>
        <div style="font-weight: 700; text-decoration: underline;"><?= e($row['nama_pemberi']) ?></div>
      </div>
    </div>
  </div>
</body>
</html>
