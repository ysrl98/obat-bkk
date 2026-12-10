<?php
declare(strict_types=1);

$pageTitle = 'Profil & KTP Saya';
$activeMenu = 'user_profil';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['user']);
$user = current_user();

$pdo = get_db();
$currId = (int) ($user['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $currId]);
$userRow = $stmt->fetch();

if (!$userRow) {
    set_flash('error', 'Data akun tidak ditemukan.');
    header('Location: logout.php');
    exit;
}

$form = [
    'nama_lengkap' => (string) $userRow['nama_lengkap'],
    'tempat_lahir' => (string) ($userRow['tempat_lahir'] ?? ''),
    'tanggal_lahir' => (string) ($userRow['tanggal_lahir'] ?? ''),
    'alamat' => (string) ($userRow['alamat'] ?? ''),
    'no_hp' => (string) ($userRow['no_hp'] ?? ''),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (is_post_size_exceeded()) {
        $errors[] = 'Ukuran file yang diunggah melebihi batas maksimum server. Silakan pilih file foto/scan KTP maksimal 5 MB.';
    } else {
        $token = $_POST['csrf_token'] ?? null;

        if (!verify_csrf($token)) {
            $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
        } else {
            $form['nama_lengkap'] = trim((string) ($_POST['nama_lengkap'] ?? ''));
            $form['tempat_lahir'] = trim((string) ($_POST['tempat_lahir'] ?? ''));
            $form['tanggal_lahir'] = trim((string) ($_POST['tanggal_lahir'] ?? ''));
            $form['alamat'] = trim((string) ($_POST['alamat'] ?? ''));
            $form['no_hp'] = trim((string) ($_POST['no_hp'] ?? ''));

            $namaLen = str_len_utf8($form['nama_lengkap']);
            if ($form['nama_lengkap'] === '' || $namaLen < 3 || $namaLen > 100) {
                $errors[] = 'Nama lengkap wajib diisi (3–100 karakter).';
            }

            if ($form['tempat_lahir'] !== '' && str_len_utf8($form['tempat_lahir']) > 100) {
                $errors[] = 'Tempat lahir maksimal 100 karakter.';
            }

            if ($form['tanggal_lahir'] === '') {
                $errors[] = 'Tanggal lahir wajib diisi karena digunakan untuk verifikasi masuk portal.';
            } else {
                $dtLahir = DateTimeImmutable::createFromFormat('Y-m-d', $form['tanggal_lahir']);
                if (!$dtLahir || $dtLahir->format('Y-m-d') !== $form['tanggal_lahir']) {
                    $errors[] = 'Format tanggal lahir tidak valid.';
                } elseif ($form['tanggal_lahir'] > date('Y-m-d')) {
                    $errors[] = 'Tanggal lahir tidak boleh melebihi tanggal hari ini.';
                }
            }

            if ($form['alamat'] !== '' && str_len_utf8($form['alamat']) > 500) {
                $errors[] = 'Alamat maksimal 500 karakter.';
            }

            if ($form['no_hp'] !== '' && (strlen($form['no_hp']) < 8 || strlen($form['no_hp']) > 20)) {
                $errors[] = 'No. HP / WhatsApp harus 8–20 karakter.';
            }

            $upload = ['ok' => true, 'error' => null, 'filename' => null, 'original_name' => null, 'mime' => null];
            if (empty($errors) && isset($_FILES['ktp_file'])) {
                $upload = handle_ktp_upload($_FILES['ktp_file']);
                if (!$upload['ok']) {
                    $errors[] = (string) $upload['error'];
                }
            }

            if (empty($errors)) {
                $oldFile = $userRow['identitas_file'] ?? null;
                $newFile = $upload['filename'] !== null ? $upload['filename'] : $oldFile;
                $newOriginal = $upload['filename'] !== null ? $upload['original_name'] : ($userRow['identitas_original_name'] ?? null);
                $newMime = $upload['filename'] !== null ? $upload['mime'] : ($userRow['identitas_mime'] ?? null);

                $upd = $pdo->prepare(
                    'UPDATE users SET
                      nama_lengkap = :nama,
                      tempat_lahir = :tempat,
                      tanggal_lahir = :tgl_lahir,
                      alamat = :alamat,
                      no_hp = :hp,
                      identitas_file = :file,
                      identitas_original_name = :ori,
                      identitas_mime = :mime
                     WHERE id = :id'
                );
                $upd->execute([
                    ':nama' => $form['nama_lengkap'],
                    ':tempat' => $form['tempat_lahir'] !== '' ? $form['tempat_lahir'] : null,
                    ':tgl_lahir' => $form['tanggal_lahir'],
                    ':alamat' => $form['alamat'] !== '' ? $form['alamat'] : null,
                    ':hp' => $form['no_hp'] !== '' ? $form['no_hp'] : null,
                    ':file' => $newFile,
                    ':ori' => $newOriginal,
                    ':mime' => $newMime,
                    ':id' => $currId,
                ]);

                if ($upload['filename'] !== null && !empty($oldFile) && $oldFile !== $newFile) {
                    delete_ktp_file_if_unused($pdo, (string) $oldFile);
                }

                refresh_session_user($pdo);
                set_flash('success', 'Data pribadi dan KTP Anda berhasil diperbarui.');
                header('Location: user_profil.php');
                exit;
            }
        }
    }
}

require_once __DIR__ . '/includes/user_header.php';
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Data Pribadi &amp; KTP</h2>
      <p class="card-subtitle">NIK dan Tanggal Lahir digunakan untuk masuk ke portal tanpa kata sandi.</p>
    </div>
  </div>

  <div class="card-body">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">
        <div>
          <strong>Gagal memperbarui profil:</strong>
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <form action="user_profil.php" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="form-grid">
        <div class="form-group">
          <label class="form-label">NIK KTP (Untuk Login)</label>
          <input
            type="text"
            class="form-control"
            value="<?= e(mask_nik((string) ($userRow['nomor_identitas'] ?: $userRow['username']))) ?>"
            readonly
            style="background: #F1F5F9; font-weight: 700;"
          >
        </div>

        <div class="form-group">
          <label for="nama_lengkap" class="form-label">Nama Lengkap (Sesuai KTP) <span class="required-star">*</span></label>
          <input
            type="text"
            id="nama_lengkap"
            name="nama_lengkap"
            class="form-control"
            value="<?= e($form['nama_lengkap']) ?>"
            minlength="3"
            maxlength="100"
            required
          >
        </div>

        <div class="form-group">
          <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
          <input
            type="text"
            id="tempat_lahir"
            name="tempat_lahir"
            class="form-control"
            placeholder="Contoh: Banjarmasin"
            value="<?= e($form['tempat_lahir']) ?>"
            maxlength="100"
          >
        </div>

        <div class="form-group">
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

        <div class="form-group">
          <label for="no_hp" class="form-label">No. HP / WhatsApp</label>
          <input
            type="text"
            id="no_hp"
            name="no_hp"
            class="form-control"
            placeholder="Contoh: 081250001234"
            value="<?= e($form['no_hp']) ?>"
            maxlength="20"
          >
        </div>

        <div class="form-group">
          <label for="alamat" class="form-label">Alamat (Sesuai KTP)</label>
          <input
            type="text"
            id="alamat"
            name="alamat"
            class="form-control"
            placeholder="Contoh: Jl. Contoh No. 10, Banjarmasin"
            value="<?= e($form['alamat']) ?>"
            maxlength="255"
          >
        </div>

        <div class="form-group full-width">
          <label class="form-label">Foto / Scan KTP</label>

          <?php if (!empty($userRow['identitas_file'])): ?>
            <div class="ktp-preview-box" style="margin-top: 0; margin-bottom: 14px; background: #F8FAFC;">
              <div class="ktp-preview-header" style="margin-bottom: 0;">
                <div class="ktp-preview-meta">
                  Status KTP: <span class="badge badge-success" style="display: inline-flex; margin-left: 4px;">KTP Tersimpan &amp; Terlindungi</span>
                  <span style="margin-top: 4px;">Demi keamanan privasi, file KTP tersimpan hanya dapat diperiksa oleh Petugas/Admin BKK. Anda tetap dapat mengunggah file baru di bawah jika ingin menggantinya.</span>
                </div>
              </div>
            </div>
          <?php endif; ?>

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
            <span style="font-size: 0.8rem; color: #64748B;">Foto kamera besar dikompresi otomatis.</span>
          </div>

          <div class="ktp-dropzone" id="ktpDropzone" tabindex="0" role="button" aria-label="Unggah KTP baru">
            <div class="ktp-dropzone-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
              </svg>
            </div>
            <div style="font-weight: 600; color: #0D3B66;">
              <?= !empty($userRow['identitas_file']) ? 'Klik atau seret file untuk mengganti foto/scan KTP' : 'Klik atau seret foto/scan KTP ke sini' ?>
            </div>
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
            <img id="ktpPreviewImg" class="ktp-preview-image hidden" src="" alt="Preview KTP Baru">
            <iframe id="ktpPreviewPdf" class="ktp-preview-pdf hidden" src="about:blank" title="Preview PDF KTP Baru"></iframe>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/user_footer.php'; ?>
