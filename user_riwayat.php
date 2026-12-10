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
    $where .= ' AND (nama_obat LIKE :q1 OR keluhan LIKE :q2 OR kode_kunjungan LIKE :q3 OR lokasi_pelayanan LIKE :q4 OR nama_pemberi LIKE :q5)';
    $likeVal = '%' . $q . '%';
    $params[':q1'] = $likeVal;
    $params[':q2'] = $likeVal;
    $params[':q3'] = $likeVal;
    $params[':q4'] = $likeVal;
    $params[':q5'] = $likeVal;
}

$perPage = 15;
$page = max(1, (int) ($_GET['page'] ?? 1));

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM pengeluaran_obat {$where}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT id, kode_kunjungan, tanggal_pengeluaran, nama_peminta, kategori_pemohon, lokasi_pelayanan, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file, ktp_mime, created_at
     FROM pengeluaran_obat
     {$where}
     ORDER BY tanggal_pengeluaran DESC, id DESC
     LIMIT {$perPage} OFFSET {$offset}"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Riwayat Pengambilan Obat Pribadi</h2>
      <p class="card-subtitle">
        Hanya menampilkan catatan pengambilan obat milik akun Anda sendiri
        (<strong><?= number_format($totalRows, 0, ',', '.') ?></strong> transaksi).
      </p>
    </div>
    <form action="user_riwayat.php" method="get" style="display: flex; gap: 8px; flex-wrap: wrap;">
      <input type="text" name="q" class="form-control" style="width: 260px; padding: 7px 12px;" placeholder="Cari kode, obat, keluhan, lokasi..." value="<?= e($q) ?>">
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
            <th>Kode &amp; Tanggal</th>
            <th>Lokasi &amp; Keluhan</th>
            <th>Obat Diterima</th>
            <th>Jumlah</th>
            <th>Petugas Pemberi</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = $offset + 1; ?>
          <?php foreach ($rows as $row): ?>
            <?php
            $tglIndo = format_tanggal_indonesia($row['tanggal_pengeluaran'], true);
            $kodeKunj = !empty($row['kode_kunjungan']) ? (string) $row['kode_kunjungan'] : ('TRX-' . str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT));
            $lokasiPel = (string) ($row['lokasi_pelayanan'] ?? 'Kantor Induk BKK Banjarmasin');
            $kategoriPem = (string) ($row['kategori_pemohon'] ?? 'Umum');
            ?>
            <tr>
              <td><?= $no++ ?></td>
              <td style="white-space: nowrap;">
                <strong><?= e($kodeKunj) ?></strong>
                <div style="font-size: 0.8rem; color: #64748B;"><?= e($tglIndo) ?></div>
              </td>
              <td>
                <div style="font-size: 0.82rem; font-weight: 600; color: #0D3B66;">
                  <?= e($lokasiPel) ?>
                  <span class="badge badge-navy" style="margin-left: 4px;"><?= e($kategoriPem) ?></span>
                </div>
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
                    data-kode="<?= e($kodeKunj) ?>"
                    data-tanggal="<?= e($tglIndo) ?>"
                    data-nama="<?= e($row['nama_peminta']) ?>"
                    data-kategori="<?= e($kategoriPem) ?>"
                    data-lokasi="<?= e($lokasiPel) ?>"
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

    <?php if ($totalPages > 1): ?>
      <div class="pagination">
        <div class="pagination-info">
          Halaman <?= $page ?> dari <?= $totalPages ?> (Total <?= number_format($totalRows, 0, ',', '.') ?> riwayat)
        </div>
        <div class="pagination-links">
          <?php
          $buildPageUrl = static function (int $p) use ($q): string {
              $qParams = array_filter(['q' => $q, 'page' => $p], static fn ($v) => $v !== '');
              return 'user_riwayat.php?' . http_build_query($qParams);
          };
          ?>
          <?php if ($page > 1): ?>
            <a href="<?= e($buildPageUrl($page - 1)) ?>" class="page-link">&laquo; Sebelumnya</a>
          <?php endif; ?>
          <?php
          $startPage = max(1, $page - 2);
          $endPage = min($totalPages, $page + 2);
          for ($p = $startPage; $p <= $endPage; $p++):
          ?>
            <a href="<?= e($buildPageUrl($p)) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
          <?php endfor; ?>
          <?php if ($page < $totalPages): ?>
            <a href="<?= e($buildPageUrl($page + 1)) ?>" class="page-link">Berikutnya &raquo;</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/user_footer.php'; ?>
