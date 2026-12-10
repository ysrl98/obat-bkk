<?php
declare(strict_types=1);

$pageTitle = 'Riwayat & Laporan Pengeluaran Obat';
$activeMenu = 'riwayat';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_role(['admin', 'petugas']);

require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$kategoriList = kategori_pemohon_options();
$lokasiList = lokasi_pelayanan_options();
$filterData = build_riwayat_filters($_GET);
$whereSql = $filterData['whereSql'];
$params = $filterData['params'];
$filters = $filterData['filters'];

$perPage = 15;
$page = max(1, (int) ($_GET['page'] ?? 1));

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM pengeluaran_obat {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$dataSql = "SELECT id, kode_kunjungan, tanggal_pengeluaran, nama_peminta, kategori_pemohon, lokasi_pelayanan, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file, ktp_original_name, ktp_mime, created_at
            FROM pengeluaran_obat
            {$whereSql}
            ORDER BY tanggal_pengeluaran DESC, id DESC
            LIMIT {$perPage} OFFSET {$offset}";
$dataStmt = $pdo->prepare($dataSql);
$dataStmt->execute($params);
$rows = $dataStmt->fetchAll();

// Rekapitulasi total per nama obat & satuan sesuai filter aktif
$rekapSql = "SELECT nama_obat, satuan_obat, COUNT(*) AS frekuensi, COALESCE(SUM(jumlah_obat), 0) AS total_jumlah
             FROM pengeluaran_obat
             {$whereSql}
             GROUP BY nama_obat, satuan_obat
             ORDER BY total_jumlah DESC, nama_obat ASC";
$rekapStmt = $pdo->prepare($rekapSql);
$rekapStmt->execute($params);
$rekapRows = $rekapStmt->fetchAll();

// Preset periode cepat
$todayStr = date('Y-m-d');
$sevenDaysAgoStr = date('Y-m-d', strtotime('-6 days'));
$monthStartStr = date('Y-m-01');
$monthEndStr = date('Y-m-t');
$prevMonthStartStr = date('Y-m-01', strtotime('first day of last month'));
$prevMonthEndStr = date('Y-m-t', strtotime('last day of last month'));

$buildPresetUrl = static function (string $mulai, string $selesai) use ($filters): string {
    $qParams = array_filter([
        'q' => $filters['q'],
        'tanggal_mulai' => $mulai,
        'tanggal_selesai' => $selesai,
        'kategori' => $filters['kategori'],
        'lokasi' => $filters['lokasi'],
    ], static fn ($v) => $v !== '');
    return 'pengeluaran_riwayat.php' . ($qParams ? ('?' . http_build_query($qParams)) : '');
};

$exportQuery = http_build_query(array_filter([
    'q' => $filters['q'],
    'tanggal_mulai' => $filters['tanggal_mulai'],
    'tanggal_selesai' => $filters['tanggal_selesai'],
    'kategori' => $filters['kategori'],
    'lokasi' => $filters['lokasi'],
], static fn ($v) => $v !== ''));
$exportSuffix = $exportQuery !== '' ? ('?' . $exportQuery) : '';
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Pencarian &amp; Filter Laporan</h2>
      <p class="card-subtitle">Cari berdasarkan nama peminta, nama obat, keluhan, pemberi, atau rentang tanggal.</p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
      <a href="pengeluaran_tambah.php" class="btn btn-primary btn-sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="12" y1="5" x2="12" y2="19"></line>
          <line x1="5" y1="12" x2="19" y2="12"></line>
        </svg>
        <span>Input Baru</span>
      </a>
      <a href="export_excel.php<?= e($exportSuffix) ?>" class="btn btn-success-outline btn-sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
          <polyline points="7 10 12 15 17 10"></polyline>
          <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        <span>Export Excel (.xlsx)</span>
      </a>
      <a href="laporan_cetak.php<?= e($exportSuffix) ?>" target="_blank" rel="noopener" class="btn btn-navy btn-sm">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <polyline points="6 9 6 2 18 2 18 9"></polyline>
          <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
          <rect x="6" y="14" width="12" height="8"></rect>
        </svg>
        <span>Cetak / PDF</span>
      </a>
    </div>
  </div>

  <div class="card-body">
    <div class="quick-filter-pills" style="margin-bottom: 14px;">
      <span style="font-size: 0.82rem; font-weight: 600; color: #64748B; align-self: center;">Periode Cepat:</span>
      <a href="<?= e($buildPresetUrl($todayStr, $todayStr)) ?>" class="filter-pill <?= ($filters['tanggal_mulai'] === $todayStr && $filters['tanggal_selesai'] === $todayStr) ? 'active' : '' ?>">Hari Ini</a>
      <a href="<?= e($buildPresetUrl($sevenDaysAgoStr, $todayStr)) ?>" class="filter-pill <?= ($filters['tanggal_mulai'] === $sevenDaysAgoStr && $filters['tanggal_selesai'] === $todayStr) ? 'active' : '' ?>">7 Hari Terakhir</a>
      <a href="<?= e($buildPresetUrl($monthStartStr, $monthEndStr)) ?>" class="filter-pill <?= ($filters['tanggal_mulai'] === $monthStartStr && $filters['tanggal_selesai'] === $monthEndStr) ? 'active' : '' ?>">Bulan Ini</a>
      <a href="<?= e($buildPresetUrl($prevMonthStartStr, $prevMonthEndStr)) ?>" class="filter-pill <?= ($filters['tanggal_mulai'] === $prevMonthStartStr && $filters['tanggal_selesai'] === $prevMonthEndStr) ? 'active' : '' ?>">Bulan Lalu</a>
      <a href="<?= e($buildPresetUrl('', '')) ?>" class="filter-pill <?= ($filters['tanggal_mulai'] === '' && $filters['tanggal_selesai'] === '') ? 'active' : '' ?>">Semua Periode</a>
    </div>

    <form action="pengeluaran_riwayat.php" method="get">
      <div class="filter-grid">
        <div>
          <label for="q" class="form-label">Kata Kunci Pencarian</label>
          <input
            type="text"
            id="q"
            name="q"
            class="form-control"
            placeholder="Cari kode kunjungan, nama, obat, keluhan, no. identitas..."
            value="<?= e($filters['q']) ?>"
          >
        </div>

        <div>
          <label for="tanggal_mulai" class="form-label">Dari Tanggal</label>
          <input
            type="date"
            id="tanggal_mulai"
            name="tanggal_mulai"
            class="form-control"
            value="<?= e($filters['tanggal_mulai']) ?>"
          >
        </div>

        <div>
          <label for="tanggal_selesai" class="form-label">Sampai Tanggal</label>
          <input
            type="date"
            id="tanggal_selesai"
            name="tanggal_selesai"
            class="form-control"
            value="<?= e($filters['tanggal_selesai']) ?>"
          >
        </div>

        <div>
          <label for="kategori" class="form-label">Kategori Pemohon</label>
          <select id="kategori" name="kategori" class="form-control">
            <option value="">Semua Kategori</option>
            <?php foreach ($kategoriList as $kat): ?>
              <option value="<?= e($kat) ?>" <?= $filters['kategori'] === $kat ? 'selected' : '' ?>>
                <?= e($kat) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div>
          <label for="lokasi" class="form-label">Lokasi Pelayanan</label>
          <select id="lokasi" name="lokasi" class="form-control">
            <option value="">Semua Lokasi</option>
            <?php foreach ($lokasiList as $lok): ?>
              <option value="<?= e($lok) ?>" <?= $filters['lokasi'] === $lok ? 'selected' : '' ?>>
                <?= e($lok) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div style="display: flex; gap: 8px;">
          <button type="submit" class="btn btn-primary">Cari Data</button>
          <?php if ($exportQuery !== ''): ?>
            <a href="pengeluaran_riwayat.php" class="btn btn-outline">Reset</a>
          <?php endif; ?>
        </div>
      </div>
    </form>
  </div>
</section>

<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Daftar Riwayat Pengeluaran Obat</h3>
      <p class="card-subtitle">
        Menampilkan <strong><?= number_format(count($rows), 0, ',', '.') ?></strong> dari
        <strong><?= number_format($totalRows, 0, ',', '.') ?></strong> transaksi ditemukan.
      </p>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <h3>Tidak Ada Data Ditemukan</h3>
      <p>Coba ubah kata kunci atau rentang tanggal pencarian, atau tambahkan data pengeluaran baru.</p>
      <a href="pengeluaran_tambah.php" class="btn btn-primary btn-sm" style="margin-top: 8px;">+ Input Pengeluaran Obat</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Tanggal &amp; Lokasi</th>
            <th>Peminta, Kategori &amp; Keluhan</th>
            <th>Nama Obat</th>
            <th>Jumlah</th>
            <th>Pemberi Obat</th>
            <th>Identitas Pasien</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = $offset + 1; ?>
          <?php foreach ($rows as $row): ?>
            <?php
            $tanggalIndo = format_tanggal_indonesia($row['tanggal_pengeluaran'], true);
            $hasKtp = !empty($row['ktp_file']);
            $jenisId = (string) ($row['jenis_identitas'] ?? 'KTP');
            $nomorId = (string) ($row['nomor_identitas'] ?? '');
            $kategoriPemohon = (string) ($row['kategori_pemohon'] ?? 'Umum');
            $lokasiPelayanan = (string) ($row['lokasi_pelayanan'] ?? 'Kantor Induk BKK Banjarmasin');
            $kodeKunj = !empty($row['kode_kunjungan']) ? (string) $row['kode_kunjungan'] : ('TRX-' . str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT));
            ?>
            <tr>
              <td><?= $no++ ?></td>
              <td style="white-space: nowrap;">
                <div style="font-size: 0.78rem; font-weight: 700; color: #0D3B66;"><?= e($kodeKunj) ?></div>
                <div><?= e($tanggalIndo) ?></div>
                <div style="font-size: 0.78rem; color: #64748B;"><?= e($lokasiPelayanan) ?></div>
              </td>
              <td>
                <strong><?= e($row['nama_peminta']) ?></strong>
                <span class="badge badge-navy" style="margin-left: 4px;"><?= e($kategoriPemohon) ?></span>
                <div class="cell-truncate" style="font-size: 0.82rem; color: #64748B;" title="<?= e($row['keluhan']) ?>">
                  <?= e($row['keluhan']) ?>
                </div>
              </td>
              <td><strong><?= e($row['nama_obat']) ?></strong></td>
              <td style="white-space: nowrap;">
                <span class="badge badge-tosca"><?= e((string) $row['jumlah_obat']) ?> <?= e($row['satuan_obat']) ?></span>
              </td>
              <td><?= e($row['nama_pemberi']) ?></td>
              <td>
                <div style="font-size: 0.82rem; font-weight: 600; color: #0D3B66; margin-bottom: 4px;">
                  <?= e($jenisId) ?>
                  <?php if ($nomorId !== ''): ?>
                    <span style="display: block; font-weight: 400; color: #64748B;"><?= e($nomorId) ?></span>
                  <?php endif; ?>
                </div>
                <?php if ($hasKtp): ?>
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-ktp-modal
                    data-id="<?= e((string) $row['id']) ?>"
                    data-nama="<?= e($row['nama_peminta']) ?>"
                    data-mime="<?= e((string) $row['ktp_mime']) ?>"
                    data-jenis="<?= e($jenisId) ?>"
                  >
                    Lihat Lampiran
                  </button>
                <?php else: ?>
                  <span class="badge badge-muted">Tanpa File</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="action-group">
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-detail-modal
                    data-id="<?= e((string) $row['id']) ?>"
                    data-kode="<?= e($kodeKunj) ?>"
                    data-tanggal="<?= e($tanggalIndo) ?>"
                    data-nama="<?= e($row['nama_peminta']) ?>"
                    data-kategori="<?= e($kategoriPemohon) ?>"
                    data-lokasi="<?= e($lokasiPelayanan) ?>"
                    data-keluhan="<?= e($row['keluhan']) ?>"
                    data-obat="<?= e($row['nama_obat']) ?>"
                    data-jumlah="<?= e((string) $row['jumlah_obat']) ?>"
                    data-satuan="<?= e($row['satuan_obat']) ?>"
                    data-pemberi="<?= e($row['nama_pemberi']) ?>"
                    data-jenis="<?= e($jenisId) ?>"
                    data-nomor="<?= e($nomorId) ?>"
                    data-has-ktp="<?= $hasKtp ? '1' : '0' ?>"
                    data-mime="<?= e((string) $row['ktp_mime']) ?>"
                    data-created="<?= e((string) $row['created_at']) ?>"
                  >
                    Detail
                  </button>
                  <a href="pengeluaran_bukti.php?id=<?= e((string) $row['id']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm" title="Cetak Bukti Penyerahan Obat">Bukti</a>
                  <a href="pengeluaran_edit.php?id=<?= e((string) $row['id']) ?>" class="btn btn-navy btn-sm">Edit</a>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    data-delete-id="<?= e((string) $row['id']) ?>"
                    data-delete-nama="<?= e($row['nama_peminta']) ?>"
                    data-delete-obat="<?= e($row['nama_obat']) ?>"
                  >
                    Hapus
                  </button>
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
          Halaman <?= $page ?> dari <?= $totalPages ?> (Total <?= number_format($totalRows, 0, ',', '.') ?> data)
        </div>
        <div class="pagination-links">
          <?php
          $buildPageUrl = static function (int $p) use ($filters): string {
              $qParams = array_filter([
                  'q' => $filters['q'],
                  'tanggal_mulai' => $filters['tanggal_mulai'],
                  'tanggal_selesai' => $filters['tanggal_selesai'],
                  'kategori' => $filters['kategori'],
                  'lokasi' => $filters['lokasi'],
                  'page' => $p,
              ], static fn ($v) => $v !== '');
              return 'pengeluaran_riwayat.php?' . http_build_query($qParams);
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

<?php if (!empty($rekapRows)): ?>
<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Rekapitulasi per Nama Obat (Sesuai Filter)</h3>
      <p class="card-subtitle">Total kuantitas masing-masing obat yang dikeluarkan pada hasil pencarian saat ini.</p>
    </div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 50px;">No</th>
          <th>Nama Obat</th>
          <th>Satuan</th>
          <th>Frekuensi Transaksi</th>
          <th>Total Jumlah Keluar</th>
        </tr>
      </thead>
      <tbody>
        <?php $rNo = 1; ?>
        <?php foreach ($rekapRows as $rk): ?>
          <tr>
            <td><?= $rNo++ ?></td>
            <td><strong><?= e($rk['nama_obat']) ?></strong></td>
            <td><?= e($rk['satuan_obat']) ?></td>
            <td><?= number_format((int) $rk['frekuensi'], 0, ',', '.') ?>x</td>
            <td><span class="badge badge-tosca"><?= number_format((int) $rk['total_jumlah'], 0, ',', '.') ?> <?= e($rk['satuan_obat']) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
