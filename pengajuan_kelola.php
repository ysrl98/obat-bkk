<?php
declare(strict_types=1);

$pageTitle = 'Antrean Pengajuan Obat';
$activeMenu = 'pengajuan_kelola';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_role(['admin', 'petugas']);

require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$statusFilter = trim((string) ($_GET['status'] ?? 'semua'));
$q = trim((string) ($_GET['q'] ?? ''));

$allowedStatus = ['semua', 'menunggu', 'disetujui', 'selesai', 'ditolak'];
if (!in_array($statusFilter, $allowedStatus, true)) {
    $statusFilter = 'semua';
}

$countRows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM pengajuan_obat GROUP BY status')->fetchAll();
$counts = ['semua' => 0, 'menunggu' => 0, 'disetujui' => 0, 'selesai' => 0, 'ditolak' => 0];
foreach ($countRows as $c) {
    $st = (string) $c['status'];
    if (isset($counts[$st])) {
        $counts[$st] = (int) $c['cnt'];
        $counts['semua'] += (int) $c['cnt'];
    }
}

$conditions = [];
$params = [];
if ($statusFilter !== 'semua') {
    $conditions[] = 'status = :status';
    $params[':status'] = $statusFilter;
}
if ($q !== '') {
    $conditions[] = '(kode_pengajuan LIKE :q1 OR nama_peminta LIKE :q2 OR keluhan LIKE :q3 OR lokasi_pelayanan LIKE :q4)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
    $params[':q4'] = '%' . $q . '%';
}

$whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$perPage = 15;
$page = max(1, (int) ($_GET['page'] ?? 1));

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM pengajuan_obat {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT * FROM pengajuan_obat {$whereSql} ORDER BY FIELD(status, 'menunggu', 'disetujui', 'selesai', 'ditolak'), id DESC LIMIT {$perPage} OFFSET {$offset}"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Daftar Pengajuan Permintaan Obat</h2>
      <p class="card-subtitle">Verifikasi pengajuan dari pemohon, tentukan obat yang diberikan, dan catat penyerahannya.</p>
    </div>
    <form action="pengajuan_kelola.php" method="get" style="display: flex; gap: 8px; flex-wrap: wrap;">
      <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
      <input type="text" name="q" class="form-control" style="width: 230px; padding: 7px 12px;" placeholder="Cari kode, nama, keluhan..." value="<?= e($q) ?>">
      <button type="submit" class="btn btn-primary btn-sm">Cari</button>
      <?php if ($q !== ''): ?>
        <a href="pengajuan_kelola.php?status=<?= e($statusFilter) ?>" class="btn btn-outline btn-sm">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="card-body" style="padding-bottom: 12px; border-bottom: 1px solid #DCE4EE;">
    <div class="quick-filter-pills">
      <?php
      $tabLabels = [
          'semua' => 'Semua',
          'menunggu' => 'Menunggu',
          'disetujui' => 'Disetujui / Siap Diambil',
          'selesai' => 'Selesai',
          'ditolak' => 'Ditolak',
      ];
      foreach ($tabLabels as $key => $label):
          $url = 'pengajuan_kelola.php?status=' . $key . ($q !== '' ? '&q=' . urlencode($q) : '');
      ?>
        <a href="<?= e($url) ?>" class="filter-pill <?= $statusFilter === $key ? 'active' : '' ?>">
          <?= e($label) ?> (<?= $counts[$key] ?>)
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <h3>Tidak Ada Pengajuan</h3>
      <p>Belum ada pengajuan permintaan obat pada status ini.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode &amp; Tanggal</th>
            <th>Pemohon &amp; Lokasi</th>
            <th>Keluhan</th>
            <th>Identitas</th>
            <th>Obat / Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row): ?>
            <?php
            $meta = status_pengajuan_meta((string) $row['status']);
            $obatList = json_decode((string) ($row['obat_disetujui_json'] ?? ''), true);
            ?>
            <tr>
              <td style="white-space: nowrap;">
                <strong><?= e($row['kode_pengajuan']) ?></strong>
                <div style="font-size: 0.8rem; color: #64748B;">
                  <?= e(format_tanggal_indonesia($row['tanggal_pengajuan'], false)) ?>
                </div>
              </td>
              <td>
                <strong><?= e($row['nama_peminta']) ?></strong>
                <span class="badge badge-navy" style="margin-left: 4px;"><?= e($row['kategori_pemohon']) ?></span>
                <div style="font-size: 0.78rem; color: #64748B;"><?= e($row['lokasi_pelayanan']) ?></div>
              </td>
              <td>
                <div class="cell-truncate" title="<?= e($row['keluhan']) ?>"><?= e($row['keluhan']) ?></div>
                <?php if (!empty($row['catatan_obat_user'])): ?>
                  <div style="font-size: 0.78rem; color: #64748B;">Permintaan: <?= e($row['catatan_obat_user']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div style="font-size: 0.82rem; font-weight: 600; color: #0D3B66;">
                  <?= e($row['jenis_identitas']) ?>
                  <?php if (!empty($row['nomor_identitas'])): ?>
                    <span style="display: block; font-weight: 400; color: #64748B;"><?= e($row['nomor_identitas']) ?></span>
                  <?php endif; ?>
                </div>
                <?php if (!empty($row['ktp_file'])): ?>
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    style="margin-top: 4px;"
                    data-ktp-modal
                    data-url="ktp_view.php?type=pengajuan&id=<?= e((string) $row['id']) ?>"
                    data-download-url="ktp_view.php?type=pengajuan&id=<?= e((string) $row['id']) ?>&download=1"
                    data-nama="<?= e($row['nama_peminta']) ?>"
                    data-mime="<?= e((string) $row['ktp_mime']) ?>"
                    data-jenis="<?= e($row['jenis_identitas']) ?>"
                  >
                    Lihat Lampiran
                  </button>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= e($meta['badgeClass']) ?>"><?= e($meta['label']) ?></span>
                <?php if (is_array($obatList) && !empty($obatList)): ?>
                  <div style="margin-top: 5px; font-size: 0.8rem; color: #334155;">
                    <?php foreach ($obatList as $ob): ?>
                      <div>&bull; <?= e((string) ($ob['nama_obat'] ?? '')) ?> (<?= e((string) ($ob['jumlah_obat'] ?? '')) ?> <?= e((string) ($ob['satuan_obat'] ?? '')) ?>)</div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-group">
                  <a href="pengajuan_proses.php?id=<?= e((string) $row['id']) ?>" class="btn btn-primary btn-sm">
                    <?= in_array($row['status'], ['menunggu', 'disetujui'], true) ? 'Proses' : 'Lihat' ?>
                  </a>
                  <?php if (in_array($row['status'], ['disetujui', 'selesai'], true)): ?>
                    <a href="pengajuan_bukti.php?id=<?= e((string) $row['id']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                      Bukti
                    </a>
                  <?php endif; ?>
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
          Halaman <?= $page ?> dari <?= $totalPages ?> (Total <?= number_format($totalRows, 0, ',', '.') ?> pengajuan)
        </div>
        <div class="pagination-links">
          <?php
          $buildPageUrl = static function (int $p) use ($statusFilter, $q): string {
              $qParams = array_filter([
                  'status' => $statusFilter,
                  'q' => $q,
                  'page' => $p,
              ], static fn ($v) => $v !== '');
              return 'pengajuan_kelola.php?' . http_build_query($qParams);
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
