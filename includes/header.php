<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/auth.php';

require_login();

$user = current_user();
$role = user_role();
$pageTitle = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? 'dashboard';
$flash = get_flash();
$todayIndo = format_tanggal_indonesia(date('Y-m-d'), true);
$initial = strtoupper(substr(trim($user['nama_lengkap'] ?? 'P'), 0, 1));

$pendingCount = 0;
if (is_staff()) {
    try {
        $pendingCount = (int) get_db()->query("SELECT COUNT(*) FROM pengajuan_obat WHERE status = 'menunggu'")->fetchColumn();
    } catch (Throwable $t) {
        $pendingCount = 0;
    }
}

$roleLabelMap = [
    'admin' => 'Administrator',
    'petugas' => 'Petugas Apotek',
    'user' => 'Pemohon / User',
];
$roleBadgeText = $roleLabelMap[$role] ?? ucfirst($role);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Pengeluaran Obat BKK Kelas I Banjarmasin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="appSidebar" aria-label="Menu Utama">
    <div class="sidebar-brand">
      <div class="sidebar-brand-logo">
        <img src="logo.png" alt="Logo Kemenkes BKK Banjarmasin">
      </div>
      <div class="sidebar-brand-text">
        <h2>BKK Kelas I Banjarmasin</h2>
        <span>Pengeluaran Obat</span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <?php if ($role === 'user'): ?>
        <div class="sidebar-section-label">Menu Pemohon</div>

        <a href="user_dashboard.php" class="nav-item <?= $activeMenu === 'user_dashboard' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="3" width="7" height="9" rx="1"></rect>
            <rect x="14" y="3" width="7" height="5" rx="1"></rect>
            <rect x="14" y="12" width="7" height="9" rx="1"></rect>
            <rect x="3" y="16" width="7" height="5" rx="1"></rect>
          </svg>
          <span>Beranda &amp; Status</span>
        </a>

        <a href="pengajuan_tambah.php" class="nav-item <?= $activeMenu === 'pengajuan_tambah' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 5v14"></path>
            <path d="M5 12h14"></path>
            <rect x="3" y="3" width="18" height="18" rx="3"></rect>
          </svg>
          <span>Ajukan Permintaan Obat</span>
        </a>

        <a href="user_riwayat.php" class="nav-item <?= $activeMenu === 'user_riwayat' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
          </svg>
          <span>Riwayat Pengambilan</span>
        </a>

        <a href="profil.php" class="nav-item <?= $activeMenu === 'profil' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
          <span>Profil &amp; Identitas</span>
        </a>
      <?php else: ?>
        <div class="sidebar-section-label">Menu Operasional</div>

        <a href="index.php" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="3" width="7" height="9" rx="1"></rect>
            <rect x="14" y="3" width="7" height="5" rx="1"></rect>
            <rect x="14" y="12" width="7" height="9" rx="1"></rect>
            <rect x="3" y="16" width="7" height="5" rx="1"></rect>
          </svg>
          <span>Dashboard Ringkasan</span>
        </a>

        <a href="pengajuan_kelola.php" class="nav-item <?= $activeMenu === 'pengajuan_kelola' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 11l3 3L22 4"></path>
            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
          </svg>
          <span style="flex: 1;">Antrean Pengajuan</span>
          <?php if ($pendingCount > 0): ?>
            <span class="nav-badge"><?= $pendingCount ?></span>
          <?php endif; ?>
        </a>

        <a href="pengeluaran_tambah.php" class="nav-item <?= $activeMenu === 'tambah' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 5v14"></path>
            <path d="M5 12h14"></path>
            <rect x="3" y="3" width="18" height="18" rx="3"></rect>
          </svg>
          <span>Input Pengeluaran Obat</span>
        </a>

        <a href="pengeluaran_riwayat.php" class="nav-item <?= $activeMenu === 'riwayat' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <polyline points="14 2 14 8 20 8"></polyline>
            <line x1="16" y1="13" x2="8" y2="13"></line>
            <line x1="16" y1="17" x2="8" y2="17"></line>
          </svg>
          <span>Riwayat &amp; Laporan</span>
        </a>

        <a href="profil.php" class="nav-item <?= $activeMenu === 'profil' ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
            <circle cx="12" cy="7" r="4"></circle>
          </svg>
          <span>Profil &amp; Kata Sandi</span>
        </a>

        <?php if (is_admin()): ?>
          <div class="sidebar-section-label" style="margin-top: 14px;">Administrasi</div>

          <a href="admin_users.php" class="nav-item <?= $activeMenu === 'admin_users' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            <span>Kelola Akun</span>
          </a>

          <a href="admin_backup.php" class="nav-item <?= $activeMenu === 'admin_backup' ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
              <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
              <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
            </svg>
            <span>Backup Database Excel</span>
          </a>
        <?php endif; ?>
      <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
      <strong>Kementerian Kesehatan RI</strong>
      Balai Kekarantinaan Kesehatan Kelas I Banjarmasin
    </div>
  </aside>

  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <div class="main-wrapper">
    <header class="topbar">
      <div class="topbar-left">
        <button type="button" class="menu-toggle-btn" id="menuToggleBtn" aria-label="Buka Menu">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
          </svg>
        </button>
        <div class="topbar-title-group">
          <h1><?= e($pageTitle) ?></h1>
          <div class="topbar-date"><?= e($todayIndo) ?></div>
        </div>
      </div>

      <div class="topbar-right">
        <a href="profil.php" class="user-pill" style="text-decoration: none;" title="Buka Profil Saya">
          <div class="user-avatar"><?= e($initial) ?></div>
          <div class="user-meta">
            <div class="user-meta-name"><?= e($user['nama_lengkap'] ?? '') ?></div>
            <div class="user-meta-role"><?= e($roleBadgeText) ?></div>
          </div>
        </a>

        <form action="logout.php" method="post" style="margin: 0;">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-outline btn-sm" title="Keluar dari aplikasi">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </header>

    <main class="main-content">
      <?php if ($flash !== null): ?>
        <?php
        $flashType = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info';
        ?>
        <div class="alert alert-<?= e($flashType) ?>" data-auto-dismiss="true" role="alert">
          <div><?= e($flash['message']) ?></div>
          <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
        </div>
      <?php endif; ?>
