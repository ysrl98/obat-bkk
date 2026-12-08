<?php
declare(strict_types=1);

$pageTitle = 'Riwayat Pengambilan Obat Saya';
$activeMenu = 'user_riwayat';

require_once __DIR__ . '/includes/user_header.php';

$pdo = get_db();
$uid = (int) ($user['id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));

$where = 'WHERE user_id = :uid';
$params = [':uid' => $uid];

if ($q !== '') {
    $where .= ' AND (nama_obat LIKE :q1 OR keluhan LIKE :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}

$stmt = $pdo->prepare(
    "SELECT id, kode_kunjungan, tanggal_pengeluaran, nama_peminta, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file, ktp_mime, created_at
     FROM pengeluaran_obat
     {$where}
     ORDER BY tanggal_pengeluaran DESC, id DESC"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Riwayat Pengambilan Obat Pribadi</h2>
      <p class="card-subtitle">Hanya menampilkan catatan pengambilan obat milik akun Anda sendiri.</p>
    </div>
    <form action="user_riwayat.php" method="get" style="display: flex; gap: 8px; flex-wrap: wrap;">
      <input type="text" name="q" class="form-control" style="width: 240px; padding: 7px 12px;" placeholder="Cari obat atau keluhan..." value="<?= e($q) ?>">
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
      <?php if ($q !== ''): ?>
        <a href="user_riwayat.php" class="btn btn-outline btn-sm">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <h3>Belum Ada Riwayat Pengambilan Obat</h3>
      <p>Riwayat pengambilan obat Anda akan muncul otomatis setelah obat diserahkan oleh petugas.</p>
      <a href="pengajuan_tambah.php" class="btn btn-primary btn-sm" style="margin-top: 8px;">+ Ajukan Permintaan Obat</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Keluhan</th>
            <th>Obat Diterima</th>
            <th>Jumlah</th>
            <th>Petugas Pemberi</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = 1; ?>
          <?php foreach ($rows as $row): ?>
            <?php $tglIndo = format_tanggal_indonesia($row['tanggal_pengeluaran'], true); ?>
            <tr>
              <td><?= $no++ ?></td>
              <td style="white-space: nowrap;"><?= e($tglIndo) ?></td>
              <td>
                <div class="cell-truncate" title="<?= e($row['keluhan']) ?>"><?= e($row['keluhan']) ?></div>
              </td>
              <td><strong><?= e($row['nama_obat']) ?></strong></td>
              <td style="white-space: nowrap;">
                <span class="badge badge-tosca"><?= e((string) $row['jumlah_obat']) ?> <?= e($row['satuan_obat']) ?></span>
              </td>
              <td><?= e($row['nama_pemberi']) ?></td>
              <td>
                <div class="action-group">
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-detail-modal
                    data-id="<?= e((string) $row['id']) ?>"
                    data-tanggal="<?= e($tglIndo) ?>"
                    data-nama="<?= e($row['nama_peminta']) ?>"
                    data-keluhan="<?= e($row['keluhan']) ?>"
                    data-obat="<?= e($row['nama_obat']) ?>"
                    data-jumlah="<?= e((string) $row['jumlah_obat']) ?>"
                    data-satuan="<?= e($row['satuan_obat']) ?>"
                    data-pemberi="<?= e($row['nama_pemberi']) ?>"
                    data-jenis="<?= e($row['jenis_identitas']) ?>"
                    data-nomor="<?= e(mask_nik((string) ($row['nomor_identitas'] ?? ''))) ?>"
                    data-has-ktp="0"
                    data-mime="<?= e((string) ($row['ktp_mime'] ?? '')) ?>"
                    data-created="<?= e((string) $row['created_at']) ?>"
                  >
                    Detail
                  </button>
                  <a href="pengeluaran_bukti.php?id=<?= e((string) $row['id']) ?>" target="_blank" rel="noopener" class="btn btn-navy btn-sm">
                    Cetak Bukti
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/user_footer.php'; ?>
