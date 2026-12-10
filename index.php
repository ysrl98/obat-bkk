<?php
declare(strict_types=1);

$pageTitle = 'Dashboard Ringkasan';
$activeMenu = 'dashboard';

require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in()) {
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Informasi Pengeluaran Obat — BKK Kelas I Banjarmasin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="login-body">
  <div class="login-wrapper" style="max-width: 560px;">
    <div class="login-card">
      <div class="login-accent-bar"></div>
      <div class="login-card-body">
        <div class="login-brand">
          <div class="login-logo-wrap">
            <img src="logo.png" alt="Logo Kemenkes BKK Kelas I Banjarmasin">
          </div>
          <p class="login-kementerian">Kementerian Kesehatan Republik Indonesia</p>
          <h1 class="login-title">Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</h1>
          <p class="login-subtitle">Silakan pilih portal akses sesuai peran Anda</p>
        </div>

        <div class="portal-choice-grid">
          <a href="user_login.php" class="portal-choice-card primary">
            <div class="portal-choice-icon">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
            </div>
            <div>
              <strong>Portal Pemohon / Pasien</strong>
              <span>Masuk dengan NIK &amp; Tanggal Lahir atau daftar akun baru untuk mengajukan obat.</span>
            </div>
          </a>

          <a href="login.php" class="portal-choice-card navy">
            <div class="portal-choice-icon">
              <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
            </div>
            <div>
              <strong>Portal Petugas &amp; Admin</strong>
              <span>Kelola pengeluaran obat, verifikasi pengajuan, dan laporan instansi.</span>
            </div>
          </a>
        </div>

        <div class="public-steps-box">
          <div class="public-steps-title">Alur Layanan Pemohon (3 Langkah Mudah)</div>
          <div class="public-steps-grid">
            <div class="public-step-item">
              <span class="public-step-num">1</span>
              <div><strong>Daftar / Masuk</strong><br>Gunakan NIK KTP &amp; Tanggal Lahir</div>
            </div>
            <div class="public-step-item">
              <span class="public-step-num">2</span>
              <div><strong>Isi Keluhan</strong><br>Pilih keluhan &amp; lokasi loket</div>
            </div>
            <div class="public-step-item">
              <span class="public-step-num">3</span>
              <div><strong>Ambil Obat</strong><br>Tunjukkan kode di layar HP</div>
            </div>
          </div>
        </div>

        <div class="login-footer-note">
          Layanan Digital Pengeluaran Obat &bull; BKK Kelas I Banjarmasin
        </div>
      </div>
    </div>
  </div>
</body>
</html>
    <?php
    exit;
}

if (!validate_active_session()) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        session_regenerate_id(true);
    }
    set_flash('error', 'Sesi Anda telah berakhir karena akun tidak lagi aktif.');
    header('Location: login.php');
    exit;
}

if (user_role() === 'user') {
    header('Location: user_dashboard.php');
    exit;
}

require_role(['admin', 'petugas']);
require_once __DIR__ . '/includes/header.php';

$pdo = get_db();

$totalHariIni = (int) $pdo->query("SELECT COUNT(*) FROM pengeluaran_obat WHERE tanggal_pengeluaran = CURDATE()")->fetchColumn();
$totalBulanIni = (int) $pdo->query("SELECT COUNT(*) FROM pengeluaran_obat WHERE YEAR(tanggal_pengeluaran) = YEAR(CURDATE()) AND MONTH(tanggal_pengeluaran) = MONTH(CURDATE())")->fetchColumn();
$totalUnitBulanIni = (int) $pdo->query("SELECT COALESCE(SUM(jumlah_obat), 0) FROM pengeluaran_obat WHERE YEAR(tanggal_pengeluaran) = YEAR(CURDATE()) AND MONTH(tanggal_pengeluaran) = MONTH(CURDATE())")->fetchColumn();
$totalSemua = (int) $pdo->query("SELECT COUNT(*) FROM pengeluaran_obat")->fetchColumn();
$pendingPengajuan = (int) $pdo->query("SELECT COUNT(*) FROM pengajuan_obat WHERE status = 'menunggu'")->fetchColumn();

$recentStmt = $pdo->query(
    "SELECT id, tanggal_pengeluaran, nama_peminta, kategori_pemohon, lokasi_pelayanan, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file, ktp_mime, created_at
     FROM pengeluaran_obat
     ORDER BY tanggal_pengeluaran DESC, id DESC
     LIMIT 5"
);
$recentRows = $recentStmt->fetchAll();

$topObatStmt = $pdo->query(
    "SELECT nama_obat, COUNT(*) AS frekuensi, COALESCE(SUM(jumlah_obat), 0) AS total_jumlah
     FROM pengeluaran_obat
     WHERE YEAR(tanggal_pengeluaran) = YEAR(CURDATE()) AND MONTH(tanggal_pengeluaran) = MONTH(CURDATE())
     GROUP BY nama_obat
     ORDER BY frekuensi DESC, total_jumlah DESC
     LIMIT 5"
);
$topObatRows = $topObatStmt->fetchAll();
$maxFreq = 1;
foreach ($topObatRows as $r) {
    if ((int) $r['frekuensi'] > $maxFreq) {
        $maxFreq = (int) $r['frekuensi'];
    }
}

// Data tren 14 hari terakhir (grafik offline SVG)
$trendStmt = $pdo->query(
    "SELECT DATE_FORMAT(tanggal_pengeluaran, '%Y-%m-%d') AS tgl, COUNT(*) AS jml_trx, COALESCE(SUM(jumlah_obat), 0) AS jml_unit
     FROM pengeluaran_obat
     WHERE tanggal_pengeluaran >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
     GROUP BY DATE_FORMAT(tanggal_pengeluaran, '%Y-%m-%d')
     ORDER BY tgl ASC"
);
$trendMap = [];
foreach ($trendStmt->fetchAll() as $tr) {
    $trendMap[$tr['tgl']] = (int) $tr['jml_trx'];
}

$chartDays = [];
$maxChartVal = 1;
for ($i = 13; $i >= 0; $i--) {
    $ts = strtotime("-{$i} days");
    $ymd = date('Y-m-d', $ts);
    $val = $trendMap[$ymd] ?? 0;
    if ($val > $maxChartVal) {
        $maxChartVal = $val;
    }
    $chartDays[] = [
        'ymd' => $ymd,
        'label' => date('d/m', $ts),
        'val' => $val,
    ];
}
?>

<section class="hero-banner">
  <div>
    <h2>Halo, <?= e($user['nama_lengkap'] ?? 'Petugas') ?></h2>
    <p>Catat setiap transaksi pengeluaran obat harian beserta identitas pasien di Balai Kekarantinaan Kesehatan Kelas I Banjarmasin secara cepat, tertib, dan terdokumentasi.</p>
  </div>
  <div style="display: flex; gap: 10px; flex-wrap: wrap;">
    <?php if ($pendingPengajuan > 0): ?>
      <a href="pengajuan_kelola.php?status=menunggu" class="btn btn-outline" style="background: rgba(255,255,255,0.16); color: #FFFFFF; border-color: rgba(255,255,255,0.5);">
        <span><?= $pendingPengajuan ?> Pengajuan Menunggu</span>
      </a>
    <?php endif; ?>
    <a href="pengeluaran_tambah.php" class="btn btn-white">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
      </svg>
      <span>Input Pengeluaran Obat</span>
    </a>
  </div>
</section>

<?php if ($pendingPengajuan > 0): ?>
  <div class="alert alert-info" role="alert">
    <div>
      Terdapat <strong><?= $pendingPengajuan ?> pengajuan permintaan obat</strong> dari pemohon yang menunggu verifikasi.
      <a href="pengajuan_kelola.php?status=menunggu" style="font-weight: 700; text-decoration: underline;">Buka Antrean Pengajuan</a>
    </div>
  </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Ringkasan Statistik">
  <article class="stat-card">
    <div>
      <div class="stat-label">Transaksi Hari Ini</div>
      <div class="stat-value"><?= number_format($totalHariIni, 0, ',', '.') ?></div>
      <div class="stat-hint"><?= e(format_tanggal_indonesia(date('Y-m-d'), false)) ?></div>
    </div>
    <div class="stat-icon tosca">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
        <line x1="16" y1="2" x2="16" y2="6"></line>
        <line x1="8" y1="2" x2="8" y2="6"></line>
        <line x1="3" y1="10" x2="21" y2="10"></line>
      </svg>
    </div>
  </article>

  <article class="stat-card">
    <div>
      <div class="stat-label">Transaksi Bulan Ini</div>
      <div class="stat-value"><?= number_format($totalBulanIni, 0, ',', '.') ?></div>
      <div class="stat-hint">Periode bulan berjalan</div>
    </div>
    <div class="stat-icon navy">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
        <line x1="16" y1="13" x2="8" y2="13"></line>
        <line x1="16" y1="17" x2="8" y2="17"></line>
      </svg>
    </div>
  </article>

  <article class="stat-card">
    <div>
      <div class="stat-label">Jumlah Obat Bulan Ini</div>
      <div class="stat-value"><?= number_format($totalUnitBulanIni, 0, ',', '.') ?></div>
      <div class="stat-hint">Akumulasi kuantitas keluar</div>
    </div>
    <div class="stat-icon green">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M10.5 20.5 19 12a4.95 4.95 0 1 0-7-7L3.5 13.5a4.95 4.95 0 1 0 7 7Z"></path>
        <line x1="8.5" y1="8.5" x2="15.5" y2="15.5"></line>
      </svg>
    </div>
  </article>

  <article class="stat-card">
    <div>
      <div class="stat-label">Total Seluruh Catatan</div>
      <div class="stat-value"><?= number_format($totalSemua, 0, ',', '.') ?></div>
      <div class="stat-hint">Semua riwayat pengeluaran</div>
    </div>
    <div class="stat-icon info">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
        <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
        <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
      </svg>
    </div>
  </article>
</section>

<!-- Grafik Tren Pengeluaran Obat 14 Hari Terakhir (100% Offline SVG) -->
<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Grafik Tren Pengeluaran Obat (14 Hari Terakhir)</h3>
      <p class="card-subtitle">Jumlah item pengeluaran obat yang tercatat per hari secara lokal</p>
    </div>
  </div>
  <div class="card-body">
    <div class="svg-chart-wrap">
      <?php
      $svgWidth = 760;
      $svgHeight = 210;
      $padLeft = 34;
      $padRight = 14;
      $padTop = 22;
      $padBottom = 34;
      $plotW = $svgWidth - $padLeft - $padRight;
      $plotH = $svgHeight - $padTop - $padBottom;
      $colW = $plotW / 14;
      $barW = min(30, $colW * 0.62);
      ?>
      <svg viewBox="0 0 <?= $svgWidth ?> <?= $svgHeight ?>" class="trend-svg" role="img" aria-label="Grafik Tren Pengeluaran Obat 14 Hari Terakhir">
        <defs>
          <linearGradient id="barGrad" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="#009B8D"/>
            <stop offset="100%" stop-color="#0D3B66"/>
          </linearGradient>
        </defs>
        <!-- Garis bantu horizontal -->
        <?php for ($g = 0; $g <= 4; $g++): ?>
          <?php
          $gy = $padTop + ($plotH * $g / 4);
          $gVal = (int) round($maxChartVal * (4 - $g) / 4);
          ?>
          <line x1="<?= $padLeft ?>" y1="<?= $gy ?>" x2="<?= $svgWidth - $padRight ?>" y2="<?= $gy ?>" stroke="#E2E8F0" stroke-dasharray="3,3"/>
          <text x="<?= $padLeft - 6 ?>" y="<?= $gy + 4 ?>" text-anchor="end" font-size="10" fill="#64748B"><?= $gVal ?></text>
        <?php endfor; ?>

        <?php foreach ($chartDays as $idx => $cd): ?>
          <?php
          $xCenter = $padLeft + ($idx + 0.5) * $colW;
          $barX = $xCenter - ($barW / 2);
          $barH = $cd['val'] > 0 ? max(6, ($cd['val'] / $maxChartVal) * $plotH) : 2;
          $barY = $padTop + $plotH - $barH;
          ?>
          <rect
            x="<?= round($barX, 1) ?>"
            y="<?= round($barY, 1) ?>"
            width="<?= round($barW, 1) ?>"
            height="<?= round($barH, 1) ?>"
            rx="4"
            fill="<?= $cd['val'] > 0 ? 'url(#barGrad)' : '#E2E8F0' ?>"
          >
            <title><?= e($cd['ymd']) ?>: <?= $cd['val'] ?> transaksi</title>
          </rect>
          <?php if ($cd['val'] > 0): ?>
            <text x="<?= round($xCenter, 1) ?>" y="<?= round($barY - 5, 1) ?>" text-anchor="middle" font-size="10.5" font-weight="700" fill="#0D3B66"><?= $cd['val'] ?></text>
          <?php endif; ?>
          <text x="<?= round($xCenter, 1) ?>" y="<?= $svgHeight - 10 ?>" text-anchor="middle" font-size="10" fill="#64748B"><?= e($cd['label']) ?></text>
        <?php endforeach; ?>
      </svg>
    </div>
  </div>
</section>

<div class="dashboard-grid">
  <section class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">5 Pengeluaran Obat Terbaru</h3>
        <p class="card-subtitle">Transaksi pengeluaran obat yang paling baru tercatat</p>
      </div>
      <a href="pengeluaran_riwayat.php" class="btn btn-outline btn-sm">Lihat Semua Riwayat</a>
    </div>

    <?php if (empty($recentRows)): ?>
      <div class="empty-state">
        <h3>Belum Ada Data Pengeluaran Obat</h3>
        <p>Silakan mulai mencatat pengeluaran obat melalui tombol Input Pengeluaran Obat.</p>
        <a href="pengeluaran_tambah.php" class="btn btn-primary btn-sm" style="margin-top: 8px;">+ Input Data Pertama</a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Peminta Obat</th>
              <th>Nama Obat</th>
              <th>Jumlah</th>
              <th>Pemberi</th>
              <th>Identitas</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentRows as $row): ?>
              <?php $jenisId = (string) ($row['jenis_identitas'] ?? 'KTP'); ?>
              <tr>
                <td style="white-space: nowrap;"><?= e(format_tanggal_indonesia($row['tanggal_pengeluaran'], false)) ?></td>
                <td>
                  <strong><?= e($row['nama_peminta']) ?></strong>
                  <span class="badge badge-navy" style="margin-left: 4px;"><?= e((string) ($row['kategori_pemohon'] ?? 'Umum')) ?></span>
                  <div class="cell-truncate" style="font-size: 0.8rem; color: #64748B;" title="<?= e($row['keluhan']) ?>">
                    <?= e($row['keluhan']) ?>
                  </div>
                </td>
                <td><?= e($row['nama_obat']) ?></td>
                <td style="white-space: nowrap;">
                  <span class="badge badge-tosca"><?= e((string) $row['jumlah_obat']) ?> <?= e($row['satuan_obat']) ?></span>
                </td>
                <td><?= e($row['nama_pemberi']) ?></td>
                <td>
                  <?php if (!empty($row['ktp_file'])): ?>
                    <button
                      type="button"
                      class="btn btn-outline btn-sm"
                      data-ktp-modal
                      data-id="<?= e((string) $row['id']) ?>"
                      data-nama="<?= e($row['nama_peminta']) ?>"
                      data-mime="<?= e((string) $row['ktp_mime']) ?>"
                      data-jenis="<?= e($jenisId) ?>"
                    >
                      Lihat <?= e($jenisId) ?>
                    </button>
                  <?php else: ?>
                    <span class="badge badge-muted"><?= e($jenisId) ?> (Tanpa File)</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Obat Sering Dikeluarkan</h3>
        <p class="card-subtitle">Top 5 obat pada bulan berjalan</p>
      </div>
    </div>
    <div class="card-body">
      <?php if (empty($topObatRows)): ?>
        <p style="margin: 0; color: #64748B; font-size: 0.9rem;">Belum ada transaksi pada bulan ini.</p>
      <?php else: ?>
        <div class="top-obat-list">
          <?php foreach ($topObatRows as $item): ?>
            <?php
            $freq = (int) $item['frekuensi'];
            $pct = max(10, (int) round(($freq / $maxFreq) * 100));
            ?>
            <div>
              <div class="top-obat-item-head">
                <span class="top-obat-name"><?= e($item['nama_obat']) ?></span>
                <span class="top-obat-count"><?= $freq ?>x transaksi</span>
              </div>
              <div class="progress-track">
                <div class="progress-bar" style="width: <?= $pct ?>%;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
