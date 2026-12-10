<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . (user_role() === 'user' ? 'user_dashboard.php' : 'index.php'));
    exit;
}

$error = '';
$usernameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $usernameVal = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $rl = check_login_rate_limit('staff_login', 5, 600);

    if (!verify_csrf($token)) {
        $error = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($rl['blocked']) {
        $error = 'Terlalu banyak percobaan login gagal. Silakan coba lagi dalam ' . $rl['wait_minutes'] . ' menit.';
    } elseif ($usernameVal === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, username, password_hash, nama_lengkap, role, nomor_identitas FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $usernameVal]);
        $user = $stmt->fetch();

        if ($user && $user['role'] === 'user') {
            $error = 'Akun pemohon/pasien masuk menggunakan NIK & Tanggal Lahir melalui Portal Pemohon.';
        } elseif ($user && password_verify($password, $user['password_hash'])) {
            clear_login_failures('staff_login');
            login_user($user);
            set_flash('success', 'Selamat datang, ' . $user['nama_lengkap'] . '.');
            header('Location: index.php');
            exit;
        } else {
            record_login_failure('staff_login', 600);
            $error = 'Username atau kata sandi salah. Silakan periksa kembali.';
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Petugas — Sistem Informasi Pengeluaran Obat BKK Kelas I Banjarmasin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="login-body">
  <div class="login-wrapper">
    <div class="login-card">
      <div class="login-accent-bar"></div>
      <div class="login-card-body">
        <div class="login-brand">
          <div class="login-logo-wrap">
            <img src="logo.png" alt="Logo Kemenkes BKK Kelas I Banjarmasin">
          </div>
          <p class="login-kementerian">Kementerian Kesehatan Republik Indonesia</p>
          <h1 class="login-title">Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</h1>
          <p class="login-subtitle">Portal Petugas &amp; Admin Pengeluaran Obat</p>
        </div>

        <?php if ($flash !== null): ?>
          <?php $flashType = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info'; ?>
          <div class="alert alert-<?= e($flashType) ?>" role="alert">
            <div><?= e($flash['message']) ?></div>
          </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
          <div class="alert alert-error" role="alert">
            <div><?= e($error) ?></div>
          </div>
        <?php endif; ?>

        <form action="login.php" method="post" autocomplete="off">
          <?= csrf_field() ?>

          <div class="form-group">
            <label for="username" class="form-label">Username Petugas</label>
            <input
              type="text"
              id="username"
              name="username"
              class="form-control"
              placeholder="Masukkan username (admin / petugas)"
              value="<?= e($usernameVal) ?>"
              required
              autofocus
            >
          </div>

          <div class="form-group">
            <label for="password" class="form-label">Kata Sandi</label>
            <div class="password-field-wrap">
              <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                placeholder="Masukkan kata sandi"
                required
              >
              <button
                type="button"
                class="password-toggle-btn"
                data-toggle-password="password"
                aria-label="Tampilkan atau sembunyikan kata sandi"
                title="Tampilkan / Sembunyikan Kata Sandi"
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block" style="padding: 11px 16px; margin-top: 8px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
              <polyline points="10 17 15 12 10 7"></polyline>
              <line x1="15" y1="12" x2="3" y2="12"></line>
            </svg>
            <span>Masuk ke Portal Petugas</span>
          </button>
        </form>

        <div class="auth-switch-link">
          Pemohon / Pasien? <a href="user_login.php">Masuk pakai NIK &amp; Tanggal Lahir di Portal User</a>
        </div>

        <div class="login-footer-note">
          <a href="index.php" style="font-weight: 600;">&larr; Halaman Utama</a>
          &bull;
          Layanan Publik BKK Kelas I Banjarmasin
        </div>
      </div>
    </div>
  </div>
  <script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
