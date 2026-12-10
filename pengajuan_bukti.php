<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
$fallbackLogin = (strpos($referer, 'user_') !== false || strpos($referer, 'pengajuan_tambah') !== false)
    ? 'user_login.php'
    : (strpos($referer, 'pengajuan_kelola') !== false || strpos($referer, 'pengajuan_proses') !== false ? 'login.php' : 'index.php');
require_login($fallbackLogin);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(404);
    exit('Bukti pengajuan tidak ditemukan.');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT * FROM pengajuan_obat WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    exit('Data pengajuan tidak ditemukan.');
}

$curr = current_user();
if (!is_staff() && (int) $row['user_id'] !== (int) ($curr['id'] ?? 0)) {
    http_response_code(403);
    exit('Anda tidak memiliki izin mengakses bukti pengajuan ini.');
}

$meta = status_pengajuan_meta((string) $row['status']);
$obatList = json_decode((string) ($row['obat_disetujui_json'] ?? ''), true);
if (!is_array($obatList)) {
    $obatList = [];
}
$backUrl = is_staff() ? 'pengajuan_kelola.php' : 'user_dashboard.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bukti Pengajuan Obat <?= e($row['kode_pengajuan']) ?> — BKK Kelas I Banjarmasin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body>
  <div class="print-toolbar no-print">
    <div>
      <strong>Bukti Pengajuan / Pengambilan Obat</strong>
      <span style="opacity: 0.85; margin-left: 8px; font-size: 0.88rem;">Tunjukkan kode pengajuan ini kepada petugas saat pengambilan obat.</span>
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
        <p class="instansi-sub">Kartu / Bukti Pengambilan Obat</p>
      </div>
    </header>

    <div class="receipt-code-box mobile-pickup-banner">
      <div>
        <div style="font-size: 0.82rem; color: #007A6E; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Tunjukkan Kode Ini ke Petugas Loket (Tidak Perlu Dicetak)</div>
        <div style="font-size: 1.85rem; font-weight: 800; color: #0D3B66; letter-spacing: 0.06em; margin-top: 4px;"><?= e($row['kode_pengajuan']) ?></div>
        <div style="font-size: 0.85rem; color: #475569; margin-top: 2px;">Lokasi Pengambilan: <strong><?= e($row['lokasi_pelayanan']) ?></strong></div>
      </div>
      <div>
        <span class="badge <?= e($meta['badgeClass']) ?>" style="font-size: 0.9rem; padding: 7px 15px;"><?= e($meta['label']) ?></span>
      </div>
    </div>

    <div class="detail-list" style="margin: 18px 0;">
      <div class="detail-label">Tanggal Pengajuan</div>
      <div class="detail-val"><?= e(format_tanggal_indonesia($row['tanggal_pengajuan'], true)) ?></div>

      <div class="detail-label">Nama Pemohon</div>
      <div class="detail-val"><strong><?= e($row['nama_peminta']) ?></strong> (<?= e($row['kategori_pemohon']) ?>)</div>

      <div class="detail-label">Identitas</div>
      <div class="detail-val"><?= e($row['jenis_identitas']) ?><?= !empty($row['nomor_identitas']) ? ' — ' . e($row['nomor_identitas']) : '' ?></div>

      <div class="detail-label">Lokasi Pelayanan</div>
      <div class="detail-val"><?= e($row['lokasi_pelayanan']) ?></div>

      <div class="detail-label">Keluhan</div>
      <div class="detail-val"><?= e($row['keluhan']) ?></div>

      <div class="detail-label">Petugas Pemeriksa</div>
      <div class="detail-val"><?= e($row['nama_petugas'] ?: '-') ?></div>

      <?php if (!empty($row['catatan_petugas'])): ?>
        <div class="detail-label">Catatan Petugas</div>
        <div class="detail-val"><?= e($row['catatan_petugas']) ?></div>
      <?php endif; ?>
    </div>

    <h3 style="margin: 18px 0 10px; font-size: 1rem; color: #0D3B66;">Daftar Obat yang Disetujui</h3>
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
        <?php if (empty($obatList)): ?>
          <tr>
            <td colspan="4" style="text-align: center;">Belum ada rincian obat.</td>
          </tr>
        <?php else: ?>
          <?php $no = 1; ?>
          <?php foreach ($obatList as $ob): ?>
            <tr>
              <td style="text-align: center;"><?= $no++ ?></td>
              <td><?= e((string) ($ob['nama_obat'] ?? '')) ?></td>
              <td style="text-align: center;"><?= e((string) ($ob['jumlah_obat'] ?? '')) ?></td>
              <td><?= e((string) ($ob['satuan_obat'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <div class="receipt-signatures">
      <div class="print-signature-box">
        <div>Penerima Obat,</div>
        <div class="print-signature-space"></div>
        <div style="font-weight: 700; text-decoration: underline;"><?= e($row['nama_peminta']) ?></div>
      </div>
      <div class="print-signature-box">
        <div>Banjarmasin, <?= e(format_tanggal_indonesia(date('Y-m-d'), false)) ?></div>
        <div>Petugas Pemberi Obat,</div>
        <div class="print-signature-space"></div>
        <div style="font-weight: 700; text-decoration: underline;"><?= e($row['nama_petugas'] ?: 'Petugas BKK') ?></div>
      </div>
    </div>
  </div>
</body>
</html>
