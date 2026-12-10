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
$notRegisteredNik = '';
$nikVal = '';
$tglLahirVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $rawNik = trim((string) ($_POST['nik'] ?? ''));
    $nikVal = preg_replace('/\D/', '', $rawNik) ?? '';
    $tglLahirVal = trim((string) ($_POST['tanggal_lahir'] ?? ''));

    $rl = check_login_rate_limit('user_login', 5, 600);

    if (!verify_csrf($token)) {
        $error = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($rl['blocked']) {
        $error = 'Terlalu banyak percobaan masuk yang gagal. Silakan coba lagi dalam ' . $rl['wait_minutes'] . ' menit.';
    } elseif (!preg_match('/^\d{16}$/', $nikVal)) {
        $error = 'NIK harus terdiri dari tepat 16 digit angka.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglLahirVal)) {
        $error = 'Tanggal lahir sesuai KTP wajib diisi.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare(
            "SELECT id, username, nama_lengkap, role, nomor_identitas, tanggal_lahir
             FROM users
             WHERE role = 'user' AND nomor_identitas = :nik
             LIMIT 1"
        );
        $stmt->execute([':nik' => $nikVal]);
        $userRow = $stmt->fetch();

        if (!$userRow) {
            record_login_failure('user_login', 600);
            $notRegisteredNik = $nikVal;
            $error = 'NIK tersebut belum terdaftar di Portal Pemohon.';
        } elseif (empty($userRow['tanggal_lahir'])) {
            record_login_failure('user_login', 600);
            $error = 'Data tanggal lahir akun belum lengkap. Silakan hubungi petugas BKK untuk melengkapi data akun Anda.';
        } elseif ((string) $userRow['tanggal_lahir'] !== $tglLahirVal) {
            record_login_failure('user_login', 600);
            $error = 'NIK atau Tanggal Lahir tidak sesuai. Periksa kembali sesuai KTP Anda.';
        } else {
            clear_login_failures('user_login');
            login_user($userRow);
            set_flash('success', 'Selamat datang, ' . $userRow['nama_lengkap'] . '.');
            header('Location: user_dashboard.php');
            exit;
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
  <title>Login Pemohon (NIK) — BKK Kelas I Banjarmasin</title>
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
          <h1 class="login-title">Portal Pemohon Obat</h1>
          <p class="login-subtitle">Balai Kekarantinaan Kesehatan Kelas I Banjarmasin</p>
        </div>

        <?php if ($flash !== null): ?>
          <?php $flashType = in_array($flash['type'], ['success', 'error', 'info'], true) ? $flash['type'] : 'info'; ?>
          <div class="alert alert-<?= e($flashType) ?>" role="alert">
            <div><?= e($flash['message']) ?></div>
          </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
          <div class="alert alert-error" role="alert">
            <div>
              <?= e($error) ?>
              <?php if ($notRegisteredNik !== ''): ?>
                <div style="margin-top: 6px;">
                  <a href="user_register.php?nik=<?= e($notRegisteredNik) ?>" style="font-weight: 700; text-decoration: underline; color: inherit;">
                    Daftar Akun Sekarang &rarr;
                  </a>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <form action="user_login.php" method="post" autocomplete="off">
          <?= csrf_field() ?>

          <div class="form-group">
            <label for="nik" class="form-label">NIK KTP (16 Digit Angka)</label>
            <input
              type="text"
              id="nik"
              name="nik"
              class="form-control"
              inputmode="numeric"
              maxlength="25"
              pattern="[0-9]{16}"
              data-nik-input
              placeholder="Masukkan 16 digit NIK KTP Anda"
              value="<?= e($nikVal) ?>"
              required
              autofocus
            >
          </div>

          <div class="form-group">
            <label for="tanggal_lahir" class="form-label">Tanggal Lahir (Sesuai KTP)</label>
            <input
              type="date"
              id="tanggal_lahir"
              name="tanggal_lahir"
              class="form-control"
              max="<?= e(date('Y-m-d')) ?>"
              value="<?= e($tglLahirVal) ?>"
              required
            >
            <div class="form-help">Verifikasi tanggal lahir melindungi privasi riwayat medis Anda tanpa perlu menghafal kata sandi.</div>
          </div>

          <button type="submit" class="btn btn-primary btn-block" style="padding: 11px 16px; margin-top: 8px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
              <polyline points="10 17 15 12 10 7"></polyline>
              <line x1="15" y1="12" x2="3" y2="12"></line>
            </svg>
            <span>Masuk ke Portal Pemohon</span>
          </button>
        </form>

        <div class="auth-switch-link">
          Belum punya akun? <a href="user_register.php">Daftar dengan Data Pribadi &amp; KTP</a>
        </div>

        <div class="login-footer-note">
          <a href="index.php" style="font-weight: 600;">&larr; Halaman Utama</a>
          &bull;
          Petugas BKK? <a href="login.php" style="font-weight: 600;">Portal Petugas</a>
        </div>
      </div>
    </div>
  </div>
  <script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
