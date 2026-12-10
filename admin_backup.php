<?php
declare(strict_types=1);

$pageTitle = 'Backup Database ke Excel';
$activeMenu = 'admin_backup';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_role(['admin']);

require_once __DIR__ . '/includes/header.php';

$pdo = get_db();
$cntPengeluaran = (int) $pdo->query('SELECT COUNT(*) FROM pengeluaran_obat')->fetchColumn();
$cntObatUnik = (int) $pdo->query('SELECT COUNT(DISTINCT nama_obat) FROM pengeluaran_obat')->fetchColumn();
$cntPengajuan = (int) $pdo->query('SELECT COUNT(*) FROM pengajuan_obat')->fetchColumn();
$cntUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Export / Backup Seluruh Data Database ke Excel</h2>
      <p class="card-subtitle">Unduh cadangan lengkap seluruh tabel aplikasi ke dalam 1 file workbook Excel asli (<code>.xlsx</code>) berisi 4 sheet rapi tanpa peringatan format.</p>
    </div>
  </div>

  <div class="card-body">
    <section class="stats-grid" style="margin-bottom: 20px;">
      <article class="stat-card">
        <div>
          <div class="stat-label">Sheet 1: Pengeluaran Obat</div>
          <div class="stat-value"><?= number_format($cntPengeluaran, 0, ',', '.') ?></div>
          <div class="stat-hint">Seluruh baris transaksi</div>
        </div>
      </article>
      <article class="stat-card">
        <div>
          <div class="stat-label">Sheet 2: Rekap Per Obat</div>
          <div class="stat-value"><?= number_format($cntObatUnik, 0, ',', '.') ?></div>
          <div class="stat-hint">Jenis obat tercatat</div>
        </div>
      </article>
      <article class="stat-card">
        <div>
          <div class="stat-label">Sheet 3: Pengajuan Obat</div>
          <div class="stat-value"><?= number_format($cntPengajuan, 0, ',', '.') ?></div>
          <div class="stat-hint">Riwayat permintaan user</div>
        </div>
      </article>
      <article class="stat-card">
        <div>
          <div class="stat-label">Sheet 4: Daftar Akun</div>
          <div class="stat-value"><?= number_format($cntUsers, 0, ',', '.') ?></div>
          <div class="stat-hint">Admin, petugas &amp; user</div>
        </div>
      </article>
    </section>

    <div class="alert alert-info" style="margin-bottom: 20px;">
      <div>
        <strong>Catatan Keamanan:</strong> File Excel cadangan tidak menyertakan hash kata sandi akun, dan seluruh teks telah dilindungi dari <em>formula injection</em>.
      </div>
    </div>

    <form action="admin_backup_excel.php" method="post">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-primary" style="padding: 12px 20px;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
          <polyline points="7 10 12 15 17 10"></polyline>
          <line x1="12" y1="15" x2="12" y2="3"></line>
        </svg>
        <span>Unduh Backup Database Excel (.xlsx)</span>
      </button>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
