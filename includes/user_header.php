<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/auth.php';

require_role(['user']);

$user = current_user();
$pageTitle = $pageTitle ?? 'Portal Pemohon Obat';
$activeMenu = $activeMenu ?? 'user_dashboard';
$flash = get_flash();
$todayIndo = format_tanggal_indonesia(date('Y-m-d'), true);
$initial = strtoupper(substr(trim($user['nama_lengkap'] ?? 'P'), 0, 1));
$nikDisplay = mask_nik((string) ($user['nomor_identitas'] ?? $user['username'] ?? ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — Portal Pemohon BKK Kelas I Banjarmasin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="user-portal-body">
  <header class="user-navbar" id="userNavbar">
    <div class="user-navbar-inner">
      <a href="user_dashboard.php" class="user-brand">
        <div class="user-brand-logo">
          <img src="logo.png" alt="Logo Kemenkes BKK Banjarmasin">
        </div>
        <div class="user-brand-text">
          <strong>Portal Pemohon Obat</strong>
          <span>BKK Kelas I Banjarmasin</span>
        </div>
      </a>

      <nav class="user-nav-links" aria-label="Navigasi Pemohon">
        <a href="user_dashboard.php" class="user-nav-link <?= $activeMenu === 'user_dashboard' ? 'active' : '' ?>">Beranda</a>
        <a href="pengajuan_tambah.php" class="user-nav-link <?= $activeMenu === 'pengajuan_tambah' ? 'active' : '' ?>">Ajukan Obat</a>
        <a href="user_riwayat.php" class="user-nav-link <?= $activeMenu === 'user_riwayat' ? 'active' : '' ?>">Riwayat Saya</a>
        <a href="user_profil.php" class="user-nav-link <?= $activeMenu === 'user_profil' ? 'active' : '' ?>">Profil &amp; KTP</a>
      </nav>

      <div class="user-nav-actions">
        <a href="user_profil.php" class="user-pill" style="text-decoration: none;" title="Profil &amp; KTP">
          <div class="user-avatar"><?= e($initial) ?></div>
          <div class="user-meta">
            <div class="user-meta-name"><?= e($user['nama_lengkap'] ?? '') ?></div>
            <div class="user-meta-role">NIK: <?= e($nikDisplay) ?></div>
          </div>
        </a>

        <form action="logout.php" method="post" style="margin: 0;">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-outline btn-sm">Keluar</button>
        </form>
      </div>

      <button
        type="button"
        class="user-menu-toggle"
        id="userMenuToggleBtn"
        aria-label="Buka Menu Navigasi"
        aria-expanded="false"
        aria-controls="userMobileMenu"
      >
        <svg class="icon-hamburger" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="3" y1="6" x2="21" y2="6"></line>
          <line x1="3" y1="12" x2="21" y2="12"></line>
          <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
        <svg class="icon-close hidden" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <line x1="18" y1="6" x2="6" y2="18"></line>
          <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
      </button>
    </div>

    <!-- Mobile Dropdown Panel -->
    <div class="user-mobile-menu" id="userMobileMenu" aria-label="Menu Mobile Pemohon">
      <div class="user-mobile-account">
        <div class="user-avatar"><?= e($initial) ?></div>
        <div class="user-mobile-account-info">
          <div class="user-mobile-account-name"><?= e($user['nama_lengkap'] ?? '') ?></div>
          <div class="user-mobile-account-nik">NIK: <?= e($nikDisplay) ?></div>
        </div>
      </div>

      <nav class="user-mobile-nav">
        <a href="user_dashboard.php" class="user-mobile-link <?= $activeMenu === 'user_dashboard' ? 'active' : '' ?>">Beranda</a>
        <a href="pengajuan_tambah.php" class="user-mobile-link <?= $activeMenu === 'pengajuan_tambah' ? 'active' : '' ?>">Ajukan Obat</a>
        <a href="user_riwayat.php" class="user-mobile-link <?= $activeMenu === 'user_riwayat' ? 'active' : '' ?>">Riwayat Saya</a>
        <a href="user_profil.php" class="user-mobile-link <?= $activeMenu === 'user_profil' ? 'active' : '' ?>">Profil &amp; KTP</a>
      </nav>

      <form action="logout.php" method="post" class="user-mobile-logout">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline btn-block">Keluar dari Akun</button>
      </form>
    </div>
  </header>

  <main class="user-container">
    <div class="user-page-heading">
      <div>
        <h1><?= e($pageTitle) ?></h1>
        <div class="topbar-date"><?= e($todayIndo) ?></div>
      </div>
    </div>

    <?php if ($flash !== null): ?>
      <?php $flashType = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info'; ?>
      <div class="alert alert-<?= e($flashType) ?>" data-auto-dismiss="true" role="alert">
        <div><?= e($flash['message']) ?></div>
        <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
      </div>
    <?php endif; ?>
