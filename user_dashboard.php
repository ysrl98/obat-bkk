<?php
declare(strict_types=1);

$pageTitle = 'Beranda Pemohon';
$activeMenu = 'user_dashboard';

require_once __DIR__ . '/includes/user_header.php';

$pdo = get_db();
$uid = (int) ($user['id'] ?? 0);

$userInfoStmt = $pdo->prepare('SELECT nama_lengkap, nomor_identitas, no_hp, identitas_file FROM users WHERE id = :id LIMIT 1');
$userInfoStmt->execute([':id' => $uid]);
$userInfo = $userInfoStmt->fetch() ?: [];
$nikText = mask_nik((string) ($userInfo['nomor_identitas'] ?? $user['username'] ?? ''));

$countsStmt = $pdo->prepare(
    'SELECT status, COUNT(*) AS cnt FROM pengajuan_obat WHERE user_id = :uid GROUP BY status'
);
$countsStmt->execute([':uid' => $uid]);
$statusCounts = ['menunggu' => 0, 'disetujui' => 0, 'selesai' => 0, 'ditolak' => 0];
foreach ($countsStmt->fetchAll() as $c) {
    if (isset($statusCounts[$c['status']])) {
        $statusCounts[$c['status']] = (int) $c['cnt'];
    }
}

$listStmt = $pdo->prepare(
    'SELECT * FROM pengajuan_obat WHERE user_id = :uid ORDER BY tanggal_pengajuan DESC, id DESC LIMIT 30'
);
$listStmt->execute([':uid' => $uid]);
$rows = $listStmt->fetchAll();

$sigParts = [];
$readyRows = [];
foreach ($rows as $r) {
    $sigParts[] = $r['id'] . ':' . $r['status'] . ':' . $r['updated_at'];
    if ($r['status'] === 'disetujui') {
        $readyRows[] = $r;
    }
}
$statusSignature = sha1(implode('|', $sigParts));
$hasActive = ($statusCounts['menunggu'] > 0 || $statusCounts['disetujui'] > 0);
?>

<div id="userDashboardPoll" data-status-sig="<?= e($statusSignature) ?>" data-has-active="<?= $hasActive ? '1' : '0' ?>"></div>

<?php if (!empty($readyRows)): ?>
  <?php foreach ($readyRows as $rr): ?>
    <section class="ready-pickup-card">
      <div>
        <div class="ready-pickup-eyebrow">Obat Anda Siap Diambil</div>
        <div class="ready-pickup-code"><?= e($rr['kode_pengajuan']) ?></div>
        <div class="ready-pickup-meta">Lokasi: <strong><?= e($rr['lokasi_pelayanan']) ?></strong> &bull; Tunjukkan kode ini ke petugas loket BKK.</div>
      </div>
      <a href="pengajuan_bukti.php?id=<?= e((string) $rr['id']) ?>" target="_blank" rel="noopener" class="btn btn-white btn-sm">
        Tampilkan Kode di Layar
      </a>
    </section>
  <?php endforeach; ?>
<?php endif; ?>

<section class="hero-banner">
  <div>
    <h2>Halo, <?= e($userInfo['nama_lengkap'] ?? ($user['nama_lengkap'] ?? 'Pemohon')) ?></h2>
    <p>NIK: <strong><?= e($nikText) ?></strong> &bull; Ajukan permintaan obat cukup dengan menuliskan keluhan Anda dan pantau status pengambilannya di sini.</p>
  </div>
  <div>
    <a href="pengajuan_tambah.php" class="btn btn-white">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
      </svg>
      <span>Ajukan Permintaan Obat</span>
    </a>
  </div>
</section>

<?php if (empty($userInfo['identitas_file'])): ?>
  <div class="alert alert-info" role="alert">
    <div>
      <strong>Informasi KTP:</strong> Foto/scan KTP Anda belum terunggah. Anda tetap dapat mengajukan permintaan obat dan <strong>menunjukkan KTP fisik di loket</strong> saat pengambilan, atau
      <a href="user_profil.php" style="font-weight: 700; text-decoration: underline;">unggah KTP di Profil &amp; KTP</a>
      agar verifikasi petugas lebih cepat.
    </div>
  </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Status Pengajuan Saya">
  <article class="stat-card">
    <div>
      <div class="stat-label">Menunggu Verifikasi</div>
      <div class="stat-value"><?= $statusCounts['menunggu'] ?></div>
      <div class="stat-hint">Dalam antrean petugas</div>
    </div>
    <div class="stat-icon info">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="10"></circle>
        <polyline points="12 6 12 12 16 14"></polyline>
      </svg>
    </div>
  </article>

  <article class="stat-card">
    <div>
      <div class="stat-label">Siap Diambil</div>
      <div class="stat-value"><?= $statusCounts['disetujui'] ?></div>
      <div class="stat-hint">Sudah disetujui petugas</div>
    </div>
    <div class="stat-icon tosca">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <polyline points="20 6 9 17 4 12"></polyline>
      </svg>
    </div>
  </article>

  <article class="stat-card">
    <div>
      <div class="stat-label">Selesai Diserahkan</div>
      <div class="stat-value"><?= $statusCounts['selesai'] ?></div>
      <div class="stat-hint">Tercatat di riwayat</div>
    </div>
    <div class="stat-icon green">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
        <polyline points="22 4 12 14.01 9 11.01"></polyline>
      </svg>
    </div>
  </article>

  <article class="stat-card">
    <div>
      <div class="stat-label">Ditolak</div>
      <div class="stat-value"><?= $statusCounts['ditolak'] ?></div>
      <div class="stat-hint">Periksa catatan petugas</div>
    </div>
    <div class="stat-icon navy">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="15" y1="9" x2="9" y2="15"></line>
        <line x1="9" y1="9" x2="15" y2="15"></line>
      </svg>
    </div>
  </article>
</section>

<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Daftar Pengajuan Permintaan Obat Saya</h3>
      <p class="card-subtitle">Pantau perkembangan pengajuan dan cetak bukti pengambilan saat status disetujui.</p>
    </div>
    <a href="pengajuan_tambah.php" class="btn btn-primary btn-sm">+ Ajukan Obat</a>
  </div>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <h3>Belum Ada Pengajuan Obat</h3>
      <p>Anda belum pernah mengajukan permintaan obat. Klik tombol di bawah untuk membuat pengajuan baru.</p>
      <a href="pengajuan_tambah.php" class="btn btn-primary btn-sm" style="margin-top: 8px;">+ Ajukan Permintaan Obat</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>Kode &amp; Tanggal</th>
            <th>Keluhan</th>
            <th>Obat Diberikan</th>
            <th>Status</th>
            <th>Catatan Petugas</th>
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
                <div class="cell-truncate" title="<?= e($row['keluhan']) ?>"><?= e($row['keluhan']) ?></div>
                <?php if (!empty($row['catatan_obat_user'])): ?>
                  <div style="font-size: 0.78rem; color: #64748B;">Permintaan: <?= e($row['catatan_obat_user']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if (is_array($obatList) && !empty($obatList)): ?>
                  <?php foreach ($obatList as $ob): ?>
                    <div style="font-size: 0.85rem;">
                      <strong><?= e((string) ($ob['nama_obat'] ?? '')) ?></strong>
                      <span class="badge badge-tosca"><?= e((string) ($ob['jumlah_obat'] ?? '')) ?> <?= e((string) ($ob['satuan_obat'] ?? '')) ?></span>
                    </div>
                  <?php endforeach; ?>
                <?php else: ?>
                  <span style="color: #94A3B8; font-size: 0.84rem;">Menunggu petugas</span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= e($meta['badgeClass']) ?>"><?= e($meta['label']) ?></span>
              </td>
              <td>
                <?= !empty($row['catatan_petugas']) ? e($row['catatan_petugas']) : '<span style="color:#94A3B8;">-</span>' ?>
              </td>
              <td>
                <?php if (in_array($row['status'], ['disetujui', 'selesai'], true)): ?>
                  <a href="pengajuan_bukti.php?id=<?= e((string) $row['id']) ?>" target="_blank" rel="noopener" class="btn btn-navy btn-sm">
                    Bukti Pengambilan
                  </a>
                <?php else: ?>
                  <span style="color: #94A3B8; font-size: 0.82rem;">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/user_footer.php'; ?>
