<?php
declare(strict_types=1);

$pageTitle = 'Profil & Kata Sandi';
$activeMenu = 'profil';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_login();
if (user_role() === 'user') {
    header('Location: user_profil.php');
    exit;
}
$user = current_user();

$pdo = get_db();
$currId = (int) ($user['id'] ?? 0);
$kategoriList = kategori_pemohon_options();
$jenisIdentitasList = jenis_identitas_options();

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $currId]);
$userRow = $stmt->fetch();

if (!$userRow) {
    set_flash('error', 'Data akun tidak ditemukan.');
    header('Location: logout.php');
    exit;
}

$rawJenis = (string) ($userRow['jenis_identitas'] ?? 'KTP');
$isCustomJenis = !in_array($rawJenis, $jenisIdentitasList, true);

$form = [
    'nama_lengkap' => (string) $userRow['nama_lengkap'],
    'no_hp' => (string) ($userRow['no_hp'] ?? ''),
    'kategori_pemohon' => (string) ($userRow['kategori_pemohon'] ?? 'Umum'),
    'jenis_identitas' => $isCustomJenis ? '__LAINNYA__' : $rawJenis,
    'jenis_identitas_custom' => $isCustomJenis ? $rawJenis : '',
    'nomor_identitas' => (string) ($userRow['nomor_identitas'] ?? ''),
];

$profileErrors = [];
$passwordErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (is_post_size_exceeded()) {
        $profileErrors[] = 'Ukuran file yang diunggah melebihi batas maksimum server. Silakan pilih file maksimal 5 MB.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $token = $_POST['csrf_token'] ?? null;

        if (!verify_csrf($token)) {
        $profileErrors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif ($action === 'update_profile') {
        $form['nama_lengkap'] = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $form['no_hp'] = trim((string) ($_POST['no_hp'] ?? ''));
        $form['kategori_pemohon'] = trim((string) ($_POST['kategori_pemohon'] ?? 'Umum'));
        $form['jenis_identitas'] = trim((string) ($_POST['jenis_identitas'] ?? 'KTP'));
        $form['jenis_identitas_custom'] = trim((string) ($_POST['jenis_identitas_custom'] ?? ''));
        $form['nomor_identitas'] = trim((string) ($_POST['nomor_identitas'] ?? ''));
        $hapusFile = isset($_POST['hapus_identitas']) && $_POST['hapus_identitas'] === '1';

        $namaLen = str_len_utf8($form['nama_lengkap']);
        if ($form['nama_lengkap'] === '' || $namaLen < 3 || $namaLen > 100) {
            $profileErrors[] = 'Nama lengkap wajib diisi (3–100 karakter).';
        }

        if ($form['no_hp'] !== '' && str_len_utf8($form['no_hp']) > 30) {
            $profileErrors[] = 'No. HP / WhatsApp maksimal 30 karakter.';
        }

        if (!in_array($form['kategori_pemohon'], $kategoriList, true)) {
            $profileErrors[] = 'Kategori pemohon tidak valid.';
        }

        $jenisFinal = $form['jenis_identitas'] === '__LAINNYA__'
            ? $form['jenis_identitas_custom']
            : $form['jenis_identitas'];
        if ($jenisFinal === '') {
            $profileErrors[] = 'Jenis identitas wajib dipilih atau diisi.';
        } elseif (str_len_utf8($jenisFinal) > 50) {
            $profileErrors[] = 'Jenis identitas maksimal 50 karakter.';
        }

        if ($form['nomor_identitas'] !== '' && str_len_utf8($form['nomor_identitas']) > 100) {
            $profileErrors[] = 'Nomor identitas maksimal 100 karakter.';
        }

        $upload = ['ok' => true, 'error' => null, 'filename' => null, 'original_name' => null, 'mime' => null];
        if (empty($profileErrors) && isset($_FILES['ktp_file'])) {
            $upload = handle_ktp_upload($_FILES['ktp_file']);
            if (!$upload['ok']) {
                $profileErrors[] = (string) $upload['error'];
            }
        }

        if (empty($profileErrors)) {
            $oldFile = $userRow['identitas_file'] ?? null;
            $newFile = $oldFile;
            $newOriginal = $userRow['identitas_original_name'] ?? null;
            $newMime = $userRow['identitas_mime'] ?? null;

            if ($upload['filename'] !== null) {
                $newFile = $upload['filename'];
                $newOriginal = $upload['original_name'];
                $newMime = $upload['mime'];
            } elseif ($hapusFile) {
                $newFile = null;
                $newOriginal = null;
                $newMime = null;
            }

            $upd = $pdo->prepare(
                'UPDATE users SET
                  nama_lengkap = :nama,
                  no_hp = :hp,
                  kategori_pemohon = :kat,
                  jenis_identitas = :jenis,
                  nomor_identitas = :nomor,
                  identitas_file = :file,
                  identitas_original_name = :ori,
                  identitas_mime = :mime
                 WHERE id = :id'
            );
            $upd->execute([
                ':nama' => $form['nama_lengkap'],
                ':hp' => $form['no_hp'] !== '' ? $form['no_hp'] : null,
                ':kat' => $form['kategori_pemohon'],
                ':jenis' => $jenisFinal,
                ':nomor' => $form['nomor_identitas'] !== '' ? $form['nomor_identitas'] : null,
                ':file' => $newFile,
                ':ori' => $newOriginal,
                ':mime' => $newMime,
                ':id' => $currId,
            ]);

            if (($upload['filename'] !== null || $hapusFile) && !empty($oldFile) && $oldFile !== $newFile) {
                delete_ktp_file_if_unused($pdo, (string) $oldFile);
            }

            refresh_session_user($pdo);
            set_flash('success', 'Profil dan data identitas berhasil diperbarui.');
            header('Location: profil.php');
            exit;
        }
    } elseif ($action === 'change_password') {
        $passLama = (string) ($_POST['password_lama'] ?? '');
        $passBaru = (string) ($_POST['password_baru'] ?? '');
        $passKonf = (string) ($_POST['password_konfirmasi'] ?? '');

        if (!password_verify($passLama, (string) $userRow['password_hash'])) {
            $passwordErrors[] = 'Kata sandi saat ini tidak sesuai.';
        }
        if (strlen($passBaru) < 6) {
            $passwordErrors[] = 'Kata sandi baru minimal 6 karakter.';
        }
        if ($passBaru !== $passKonf) {
            $passwordErrors[] = 'Konfirmasi kata sandi baru tidak cocok.';
        }

        if (empty($passwordErrors)) {
            $updPass = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $updPass->execute([
                ':hash' => password_hash($passBaru, PASSWORD_BCRYPT),
                ':id' => $currId,
            ]);
            set_flash('success', 'Kata sandi berhasil diperbarui.');
            header('Location: profil.php');
            exit;
        }
    }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="dashboard-grid">
  <section class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Data Profil &amp; Identitas Pribadi</h2>
        <p class="card-subtitle">
          Username: <strong><?= e($userRow['username']) ?></strong> &bull; Peran: <strong><?= e($roleBadgeText) ?></strong>
        </p>
      </div>
    </div>

    <div class="card-body">
      <?php if (!empty($profileErrors)): ?>
        <div class="alert alert-error" role="alert">
          <div>
            <strong>Gagal memperbarui profil:</strong>
            <ul>
              <?php foreach ($profileErrors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?>

      <form action="profil.php" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="form-grid">
          <div class="form-group">
            <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="required-star">*</span></label>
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
            <label for="no_hp" class="form-label">No. HP / WhatsApp</label>
            <input
              type="text"
              id="no_hp"
              name="no_hp"
              class="form-control"
              placeholder="08xxxxxxxxxx"
              value="<?= e($form['no_hp']) ?>"
              maxlength="30"
            >
          </div>

          <div class="form-group">
            <label for="kategori_pemohon" class="form-label">Kategori Pemohon <span class="required-star">*</span></label>
            <select id="kategori_pemohon" name="kategori_pemohon" class="form-control" required>
              <?php foreach ($kategoriList as $kat): ?>
                <option value="<?= e($kat) ?>" <?= $form['kategori_pemohon'] === $kat ? 'selected' : '' ?>>
                  <?= e($kat) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="jenis_identitas" class="form-label">Jenis Identitas <span class="required-star">*</span></label>
            <select id="jenis_identitas" name="jenis_identitas" class="form-control" required>
              <?php foreach ($jenisIdentitasList as $jenis): ?>
                <option value="<?= e($jenis) ?>" <?= $form['jenis_identitas'] === $jenis ? 'selected' : '' ?>>
                  <?= e($jenis) ?>
                </option>
              <?php endforeach; ?>
              <option value="__LAINNYA__" <?= $form['jenis_identitas'] === '__LAINNYA__' ? 'selected' : '' ?>>
                Lainnya (Tulis Manual)
              </option>
            </select>
            <div id="jenis_identitas_custom_wrap" class="hidden" style="margin-top: 10px;">
              <input
                type="text"
                id="jenis_identitas_custom"
                name="jenis_identitas_custom"
                class="form-control"
                placeholder="Tuliskan jenis identitas"
                value="<?= e($form['jenis_identitas_custom']) ?>"
                maxlength="50"
              >
            </div>
          </div>

          <div class="form-group full-width">
            <label for="nomor_identitas" class="form-label">Nomor Identitas</label>
            <input
              type="text"
              id="nomor_identitas"
              name="nomor_identitas"
              class="form-control"
              placeholder="NIK / No. Paspor / No. Buku Pelaut / No. SIM"
              value="<?= e($form['nomor_identitas']) ?>"
              maxlength="100"
            >
          </div>

          <div class="form-group full-width">
            <label class="form-label">Lampiran Foto / Scan Identitas Tersimpan</label>
            <div class="form-help" style="margin-top: 0; margin-bottom: 10px;">
              Jika Anda mengunggah identitas di sini, lampiran akan otomatis digunakan saat mengajukan permintaan obat.
            </div>

            <?php if (!empty($userRow['identitas_file'])): ?>
              <div class="ktp-preview-box" style="margin-top: 0; margin-bottom: 14px; background: #F8FAFC;">
                <div class="ktp-preview-header">
                  <div class="ktp-preview-meta">
                    File Tersimpan (<?= e($rawJenis) ?>): <?= e($userRow['identitas_original_name'] ?: $userRow['identitas_file']) ?>
                  </div>
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-ktp-modal
                    data-url="ktp_view.php?type=user&id=<?= e((string) $currId) ?>"
                    data-download-url="ktp_view.php?type=user&id=<?= e((string) $currId) ?>&download=1"
                    data-nama="<?= e($userRow['nama_lengkap']) ?>"
                    data-mime="<?= e((string) $userRow['identitas_mime']) ?>"
                    data-jenis="<?= e($rawJenis) ?>"
                  >
                    Lihat Lampiran
                  </button>
                </div>
                <?php if (strpos((string) $userRow['identitas_mime'], 'image/') === 0): ?>
                  <img src="ktp_view.php?type=user&id=<?= e((string) $currId) ?>" alt="Identitas Tersimpan" class="ktp-preview-image" style="max-height: 170px;">
                <?php else: ?>
                  <div class="badge badge-tosca">Dokumen PDF Identitas Tersimpan</div>
                <?php endif; ?>

                <label style="display: inline-flex; align-items: center; gap: 8px; margin-top: 12px; font-size: 0.85rem; color: #991B1B; cursor: pointer;">
                  <input type="checkbox" name="hapus_identitas" value="1">
                  <span>Hapus lampiran identitas dari profil</span>
                </label>
              </div>
            <?php endif; ?>

            <input
              type="file"
              id="ktp_file"
              name="ktp_file"
              class="hidden"
              accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
            >

            <div class="ktp-dropzone" id="ktpDropzone" tabindex="0" role="button" aria-label="Unggah identitas profil">
              <div class="ktp-dropzone-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                  <polyline points="17 8 12 3 7 8"></polyline>
                  <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
              </div>
              <div style="font-weight: 600; color: #0D3B66;">
                <?= !empty($userRow['identitas_file']) ? 'Klik atau seret file untuk mengganti lampiran identitas' : 'Klik untuk mengunggah foto/scan identitas (.jpg, .jpeg, .png, .pdf)' ?>
              </div>
              <div style="font-size: 0.82rem; color: #64748B; margin-top: 4px;">Maksimal 5 MB</div>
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
              <img id="ktpPreviewImg" class="ktp-preview-image hidden" src="" alt="Preview Identitas Baru">
              <iframe id="ktpPreviewPdf" class="ktp-preview-pdf hidden" src="about:blank" title="Preview PDF Identitas Baru"></iframe>
            </div>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
        </div>
      </form>
    </div>
  </section>

  <section class="card">
    <div class="card-header">
      <div>
        <h3 class="card-title">Ubah Kata Sandi</h3>
        <p class="card-subtitle">Ganti kata sandi akun Anda secara berkala demi keamanan.</p>
      </div>
    </div>
    <div class="card-body">
      <?php if (!empty($passwordErrors)): ?>
        <div class="alert alert-error" role="alert">
          <div>
            <strong>Gagal mengubah kata sandi:</strong>
            <ul>
              <?php foreach ($passwordErrors as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?>

      <form action="profil.php" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">

        <div class="form-group">
          <label for="password_lama" class="form-label">Kata Sandi Saat Ini <span class="required-star">*</span></label>
          <input type="password" id="password_lama" name="password_lama" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="password_baru" class="form-label">Kata Sandi Baru <span class="required-star">*</span></label>
          <input type="password" id="password_baru" name="password_baru" class="form-control" minlength="6" placeholder="Minimal 6 karakter" required>
        </div>

        <div class="form-group">
          <label for="password_konfirmasi" class="form-label">Konfirmasi Kata Sandi Baru <span class="required-star">*</span></label>
          <input type="password" id="password_konfirmasi" name="password_konfirmasi" class="form-control" minlength="6" required>
        </div>

        <button type="submit" class="btn btn-navy btn-block">Perbarui Kata Sandi</button>
      </form>
    </div>
  </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
