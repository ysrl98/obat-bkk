<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . (user_role() === 'user' ? 'user_dashboard.php' : 'index.php'));
    exit;
}

$errors = [];
$prefillNik = preg_replace('/\D/', '', (string) ($_GET['nik'] ?? '')) ?? '';
$form = [
    'nik' => strlen($prefillNik) <= 16 ? $prefillNik : '',
    'nama_lengkap' => '',
    'tempat_lahir' => '',
    'tanggal_lahir' => '',
    'alamat' => '',
    'no_hp' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (is_post_size_exceeded()) {
        $errors[] = 'Ukuran file yang diunggah melebihi batas maksimum server. Silakan pilih file foto/scan KTP maksimal 5 MB.';
    } else {
        $token = $_POST['csrf_token'] ?? null;
        $rawNik = trim((string) ($_POST['nik'] ?? ''));
        $form['nik'] = preg_replace('/\D/', '', $rawNik) ?? '';
        $form['nama_lengkap'] = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $form['tempat_lahir'] = trim((string) ($_POST['tempat_lahir'] ?? ''));
        $form['tanggal_lahir'] = trim((string) ($_POST['tanggal_lahir'] ?? ''));
        $form['alamat'] = trim((string) ($_POST['alamat'] ?? ''));
        $form['no_hp'] = trim((string) ($_POST['no_hp'] ?? ''));

        $rl = check_login_rate_limit('user_register', 10, 600);

        if (!verify_csrf($token)) {
            $errors[] = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
        } elseif ($rl['blocked']) {
            $errors[] = 'Terlalu banyak percobaan pendaftaran dari perangkat Anda. Silakan coba lagi dalam ' . $rl['wait_minutes'] . ' menit.';
        }

        if (!preg_match('/^\d{16}$/', $form['nik'])) {
            $errors[] = 'NIK wajib diisi tepat 16 digit angka.';
        }

        $namaLen = str_len_utf8($form['nama_lengkap']);
        if ($form['nama_lengkap'] === '' || $namaLen < 3 || $namaLen > 100) {
            $errors[] = 'Nama lengkap sesuai KTP wajib diisi (3–100 karakter).';
        }

        $tempatLen = str_len_utf8($form['tempat_lahir']);
        if ($form['tempat_lahir'] === '' || $tempatLen < 2 || $tempatLen > 100) {
            $errors[] = 'Tempat lahir sesuai KTP wajib diisi (2–100 karakter).';
        }

        $dtLahir = DateTimeImmutable::createFromFormat('Y-m-d', $form['tanggal_lahir']);
        if (!$dtLahir || $dtLahir->format('Y-m-d') !== $form['tanggal_lahir']) {
            $errors[] = 'Tanggal lahir wajib diisi dengan format yang valid.';
        } elseif ($form['tanggal_lahir'] > date('Y-m-d')) {
            $errors[] = 'Tanggal lahir tidak boleh melebihi tanggal hari ini.';
        }

        $alamatLen = str_len_utf8($form['alamat']);
        if ($form['alamat'] === '' || $alamatLen > 500) {
            $errors[] = 'Alamat sesuai KTP wajib diisi (maksimal 500 karakter).';
        }

        if ($form['no_hp'] !== '' && (strlen($form['no_hp']) < 8 || strlen($form['no_hp']) > 20)) {
            $errors[] = 'No. HP / WhatsApp harus 8–20 karakter.';
        }

        $upload = ['ok' => false, 'error' => 'Foto/scan KTP wajib diunggah.', 'filename' => null, 'original_name' => null, 'mime' => null];
        if (empty($errors)) {
            if (!isset($_FILES['ktp_file']) || ($_FILES['ktp_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                $errors[] = 'Foto/scan KTP wajib diunggah.';
            } else {
                $upload = handle_ktp_upload($_FILES['ktp_file']);
                if (!$upload['ok'] || empty($upload['filename'])) {
                    $errors[] = (string) ($upload['error'] ?: 'Foto/scan KTP wajib diunggah.');
                }
            }
        }

        if (empty($errors)) {
            $pdo = get_db();
            $checkStmt = $pdo->prepare('SELECT id FROM users WHERE nomor_identitas = :nik OR username = :uname LIMIT 1');
            $checkStmt->execute([
                ':nik' => $form['nik'],
                ':uname' => $form['nik'],
            ]);

            if ($checkStmt->fetch()) {
                delete_ktp_file($upload['filename']);
                record_login_failure('user_register', 600);
                $errors[] = 'NIK ' . $form['nik'] . ' sudah terdaftar. Silakan langsung masuk menggunakan NIK dan Tanggal Lahir Anda.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $randomHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT);
                    $ins = $pdo->prepare(
                        'INSERT INTO users
                          (username, password_hash, nama_lengkap, tempat_lahir, tanggal_lahir, alamat, role, no_hp, kategori_pemohon, jenis_identitas, nomor_identitas, identitas_file, identitas_original_name, identitas_mime)
                         VALUES
                          (:username, :password_hash, :nama_lengkap, :tempat, :tgl_lahir, :alamat, :role, :no_hp, :kategori, :jenis_id, :nomor_id, :file, :ori, :mime)'
                    );
                    $ins->execute([
                        ':username' => $form['nik'],
                        ':password_hash' => $randomHash,
                        ':nama_lengkap' => $form['nama_lengkap'],
                        ':tempat' => $form['tempat_lahir'],
                        ':tgl_lahir' => $form['tanggal_lahir'],
                        ':alamat' => $form['alamat'],
                        ':role' => 'user',
                        ':no_hp' => $form['no_hp'] !== '' ? $form['no_hp'] : null,
                        ':kategori' => 'Umum',
                        ':jenis_id' => 'KTP',
                        ':nomor_id' => $form['nik'],
                        ':file' => $upload['filename'],
                        ':ori' => $upload['original_name'],
                        ':mime' => $upload['mime'],
                    ]);

                    $newId = (int) $pdo->lastInsertId();
                    $linkedCount = backfill_pengeluaran_user_by_nik($pdo, $newId, $form['nik']);
                    $pdo->commit();

                    record_login_failure('user_register', 600);
                    login_user([
                        'id' => $newId,
                        'username' => $form['nik'],
                        'nama_lengkap' => $form['nama_lengkap'],
                        'role' => 'user',
                        'nomor_identitas' => $form['nik'],
                    ]);

                    $flashMsg = 'Pendaftaran berhasil! Anda dapat masuk kembali kapan saja menggunakan NIK ' . $form['nik'] . ' dan Tanggal Lahir Anda.';
                    if ($linkedCount > 0) {
                        $flashMsg .= ' Sebanyak ' . $linkedCount . ' riwayat pengambilan obat sebelumnya berhasil ditautkan ke akun Anda.';
                    }
                    set_flash('success', $flashMsg);
                    header('Location: user_dashboard.php');
                    exit;
                } catch (Throwable $t) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    delete_ktp_file($upload['filename']);
                    $errors[] = format_server_error('Gagal menyimpan pendaftaran akun. Silakan coba lagi.', $t, 'BKK Register');
                }
            }
        } elseif (!empty($upload['filename'])) {
            delete_ktp_file($upload['filename']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Akun Pemohon — BKK Kelas I Banjarmasin</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body class="login-body">
  <div class="login-wrapper" style="max-width: 540px;">
    <div class="login-card">
      <div class="login-accent-bar"></div>
      <div class="login-card-body">
        <div class="login-brand">
          <div class="login-logo-wrap">
            <img src="logo.png" alt="Logo Kemenkes BKK Kelas I Banjarmasin">
          </div>
          <p class="login-kementerian">Kementerian Kesehatan Republik Indonesia</p>
          <h1 class="login-title">Daftar Akun Pemohon</h1>
          <p class="login-subtitle">Isi data pribadi sesuai KTP dan unggah foto/scan KTP</p>
        </div>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error" role="alert">
            <div>
              <strong>Pendaftaran belum dapat diproses:</strong>
              <ul>
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <form action="user_register.php" method="post" enctype="multipart/form-data" autocomplete="off">
          <?= csrf_field() ?>

          <div class="form-group">
            <label for="nik" class="form-label">NIK (16 Digit Angka) <span class="required-star">*</span></label>
            <input
              type="text"
              id="nik"
              name="nik"
              class="form-control"
              inputmode="numeric"
              maxlength="25"
              pattern="[0-9]{16}"
              data-nik-input
              placeholder="Contoh: 6371011205920001"
              value="<?= e($form['nik']) ?>"
              required
              autofocus
            >
            <div class="form-help">NIK dan Tanggal Lahir digunakan untuk masuk kembali ke akun Anda.</div>
          </div>

          <div class="form-group">
            <label for="nama_lengkap" class="form-label">Nama Lengkap (Sesuai KTP) <span class="required-star">*</span></label>
            <input
              type="text"
              id="nama_lengkap"
              name="nama_lengkap"
              class="form-control"
              placeholder="Contoh: Budi Santoso"
              value="<?= e($form['nama_lengkap']) ?>"
              minlength="3"
              maxlength="100"
              required
            >
          </div>

          <div class="identity-subgrid" style="margin-bottom: 16px;">
            <div>
              <label for="tempat_lahir" class="form-label">Tempat Lahir <span class="required-star">*</span></label>
              <input
                type="text"
                id="tempat_lahir"
                name="tempat_lahir"
                class="form-control"
                placeholder="Contoh: Banjarmasin"
                value="<?= e($form['tempat_lahir']) ?>"
                maxlength="100"
                required
              >
            </div>
            <div>
              <label for="tanggal_lahir" class="form-label">Tanggal Lahir <span class="required-star">*</span></label>
              <input
                type="date"
                id="tanggal_lahir"
                name="tanggal_lahir"
                class="form-control"
                max="<?= e(date('Y-m-d')) ?>"
                value="<?= e($form['tanggal_lahir']) ?>"
                required
              >
            </div>
          </div>

          <div class="identity-subgrid" style="margin-bottom: 16px;">
            <div>
              <label for="alamat" class="form-label">Alamat (Sesuai KTP) <span class="required-star">*</span></label>
              <input
                type="text"
                id="alamat"
                name="alamat"
                class="form-control"
                placeholder="Contoh: Jl. Contoh No. 10, Banjarmasin"
                value="<?= e($form['alamat']) ?>"
                maxlength="255"
                required
              >
            </div>
            <div>
              <label for="no_hp" class="form-label">No. HP / WhatsApp (Opsional)</label>
              <input
                type="text"
                id="no_hp"
                name="no_hp"
                class="form-control"
                placeholder="08xxxxxxxxxx"
                value="<?= e($form['no_hp']) ?>"
                maxlength="20"
              >
            </div>
          </div>

          <div class="form-group">
            <label for="ktp_file" class="form-label">Upload Foto / Scan KTP <span class="required-star">*</span></label>
            <input
              type="file"
              id="ktp_file"
              name="ktp_file"
              class="hidden"
              accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
            >
            <input
              type="file"
              id="ktp_camera_input"
              class="hidden"
              accept="image/*"
              capture="environment"
            >

            <div class="ktp-upload-actions">
              <button type="button" id="ktpCameraBtn" class="btn btn-navy btn-sm">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                  <circle cx="12" cy="13" r="4"></circle>
                </svg>
                <span>Ambil Foto KTP (Kamera)</span>
              </button>
              <span style="font-size: 0.8rem; color: #64748B;">Foto kamera besar akan dikompresi otomatis.</span>
            </div>

            <div class="ktp-dropzone" id="ktpDropzone" tabindex="0" role="button" aria-label="Pilih atau seret file KTP">
              <div class="ktp-dropzone-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="17 8 12 3 7 8"></polyline>
                  <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
              </div>
              <div style="font-weight: 600; color: #0D3B66;">Klik atau seret foto/scan KTP ke sini</div>
              <div style="font-size: 0.82rem; color: #64748B; margin-top: 4px;">
                Format: <strong>.jpg, .jpeg, .png, .pdf</strong> (Maks 5 MB)
              </div>
            </div>

            <div id="ktpErrorMsg" class="alert alert-error hidden" style="margin-top: 10px; margin-bottom: 0;"></div>

            <div id="ktpPreviewBox" class="ktp-preview-box hidden">
              <div class="ktp-preview-header">
                <div class="ktp-preview-meta">
                  <div id="ktpPreviewName">Nama file</div>
                  <span id="ktpPreviewSize">Ukuran file</span>
                </div>
                <button type="button" id="ktpClearBtn" class="btn btn-outline btn-sm">Batalkan File</button>
              </div>
              <img id="ktpPreviewImg" class="ktp-preview-image hidden" src="" alt="Preview KTP">
              <iframe id="ktpPreviewPdf" class="ktp-preview-pdf hidden" src="about:blank" title="Preview PDF KTP"></iframe>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block" style="padding: 11px 16px; margin-top: 8px;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="8.5" cy="7" r="4"></circle>
              <line x1="20" y1="8" x2="20" y2="14"></line>
              <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
            <span>Daftar &amp; Masuk</span>
          </button>
        </form>

        <div class="auth-switch-link">
          Sudah terdaftar? <a href="user_login.php">Masuk menggunakan NIK &amp; Tanggal Lahir</a>
        </div>

        <div class="login-footer-note">
          Petugas / Admin BKK? <a href="login.php" style="font-weight: 600;">Masuk ke Portal Petugas</a>
        </div>
      </div>
    </div>
  </div>
  <script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
