<?php
declare(strict_types=1);

$pageTitle = 'Edit Pengeluaran Obat';
$activeMenu = 'riwayat';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_role(['admin', 'petugas']);
$user = current_user();

$pdo = get_db();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('error', 'Data pengeluaran obat tidak ditemukan.');
    header('Location: pengeluaran_riwayat.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM pengeluaran_obat WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    set_flash('error', 'Data pengeluaran obat dengan ID tersebut tidak ditemukan.');
    header('Location: pengeluaran_riwayat.php');
    exit;
}

$satuanList = satuan_options();
$jenisIdentitasList = jenis_identitas_options();
$kategoriList = kategori_pemohon_options();
$lokasiList = lokasi_pelayanan_options();

$obatSuggestions = $pdo->query('SELECT DISTINCT nama_obat FROM pengeluaran_obat ORDER BY nama_obat ASC LIMIT 200')->fetchAll(PDO::FETCH_COLUMN);

$isCustomSatuan = !in_array($record['satuan_obat'], $satuanList, true);
$recordJenisId = (string) ($record['jenis_identitas'] ?? 'KTP');
$isCustomJenisId = !in_array($recordJenisId, $jenisIdentitasList, true);

$form = [
    'tanggal_pengeluaran' => $record['tanggal_pengeluaran'],
    'nama_peminta' => $record['nama_peminta'],
    'kategori_pemohon' => (string) ($record['kategori_pemohon'] ?? 'Umum'),
    'lokasi_pelayanan' => (string) ($record['lokasi_pelayanan'] ?? 'Kantor Induk BKK Banjarmasin'),
    'keluhan' => $record['keluhan'],
    'nama_obat' => $record['nama_obat'],
    'jumlah_obat' => (string) $record['jumlah_obat'],
    'satuan_obat' => $isCustomSatuan ? '__LAINNYA__' : $record['satuan_obat'],
    'satuan_custom' => $isCustomSatuan ? $record['satuan_obat'] : '',
    'nama_pemberi' => $record['nama_pemberi'],
    'jenis_identitas' => $isCustomJenisId ? '__LAINNYA__' : $recordJenisId,
    'jenis_identitas_custom' => $isCustomJenisId ? $recordJenisId : '',
    'nomor_identitas' => (string) ($record['nomor_identitas'] ?? ''),
    'hapus_ktp' => false,
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (is_post_size_exceeded()) {
        $errors[] = 'Ukuran file yang diunggah melebihi batas maksimum server. Silakan pilih file maksimal 5 MB.';
    } else {
        $token = $_POST['csrf_token'] ?? null;

        $form['tanggal_pengeluaran'] = trim((string) ($_POST['tanggal_pengeluaran'] ?? ''));
        $form['nama_peminta'] = trim((string) ($_POST['nama_peminta'] ?? ''));
        $form['kategori_pemohon'] = trim((string) ($_POST['kategori_pemohon'] ?? ''));
        $form['lokasi_pelayanan'] = trim((string) ($_POST['lokasi_pelayanan'] ?? ''));
        $form['keluhan'] = trim((string) ($_POST['keluhan'] ?? ''));
        $form['nama_obat'] = trim((string) ($_POST['nama_obat'] ?? ''));
        $form['jumlah_obat'] = trim((string) ($_POST['jumlah_obat'] ?? ''));
        $form['satuan_obat'] = trim((string) ($_POST['satuan_obat'] ?? ''));
        $form['satuan_custom'] = trim((string) ($_POST['satuan_custom'] ?? ''));
        $form['nama_pemberi'] = trim((string) ($_POST['nama_pemberi'] ?? ''));
        $form['jenis_identitas'] = trim((string) ($_POST['jenis_identitas'] ?? ''));
        $form['jenis_identitas_custom'] = trim((string) ($_POST['jenis_identitas_custom'] ?? ''));
        $form['nomor_identitas'] = trim((string) ($_POST['nomor_identitas'] ?? ''));
        $form['hapus_ktp'] = isset($_POST['hapus_ktp']) && $_POST['hapus_ktp'] === '1';

        if (!verify_csrf($token)) {
            $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
        }

        $dtValid = DateTimeImmutable::createFromFormat('Y-m-d', $form['tanggal_pengeluaran']);
        if (!$dtValid || $dtValid->format('Y-m-d') !== $form['tanggal_pengeluaran']) {
            $errors[] = 'Hari, Tanggal, Tahun wajib diisi dengan format tanggal yang valid.';
        }

        if ($form['nama_peminta'] === '') {
            $errors[] = 'Nama Peminta Obat wajib diisi.';
        } elseif (str_len_utf8($form['nama_peminta']) > 150) {
            $errors[] = 'Nama Peminta Obat maksimal 150 karakter.';
        }

        if (!in_array($form['kategori_pemohon'], $kategoriList, true)) {
            $errors[] = 'Kategori Pemohon tidak valid.';
        }

        if (!in_array($form['lokasi_pelayanan'], $lokasiList, true)) {
            $errors[] = 'Lokasi Pelayanan / Wilker tidak valid.';
        }

        if ($form['keluhan'] === '') {
            $errors[] = 'Keluhan wajib diisi.';
        } elseif (str_len_utf8($form['keluhan']) > 2000) {
            $errors[] = 'Keluhan maksimal 2.000 karakter.';
        }

        if ($form['nama_obat'] === '') {
            $errors[] = 'Nama Obat wajib diisi.';
        } elseif (str_len_utf8($form['nama_obat']) > 150) {
            $errors[] = 'Nama Obat maksimal 150 karakter.';
        }

        $jumlahInt = filter_var($form['jumlah_obat'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if ($jumlahInt === false) {
            $errors[] = 'Jumlah Obat harus berupa bilangan bulat antara 1 sampai 100.000.';
        }

        $satuanFinal = $form['satuan_obat'] === '__LAINNYA__' ? $form['satuan_custom'] : $form['satuan_obat'];
        if ($satuanFinal === '') {
            $errors[] = 'Satuan Obat wajib dipilih atau diisi.';
        } elseif (str_len_utf8($satuanFinal) > 50) {
            $errors[] = 'Satuan Obat maksimal 50 karakter.';
        }

        if ($form['nama_pemberi'] === '') {
            $errors[] = 'Nama Pemberi Obat wajib diisi.';
        } elseif (str_len_utf8($form['nama_pemberi']) > 150) {
            $errors[] = 'Nama Pemberi Obat maksimal 150 karakter.';
        }

        $jenisIdentitasFinal = $form['jenis_identitas'] === '__LAINNYA__'
            ? $form['jenis_identitas_custom']
            : $form['jenis_identitas'];
        if ($jenisIdentitasFinal === '') {
            $errors[] = 'Jenis Identitas Pasien wajib dipilih atau diisi.';
        } elseif (str_len_utf8($jenisIdentitasFinal) > 50) {
            $errors[] = 'Jenis Identitas maksimal 50 karakter.';
        }

        if ($form['nomor_identitas'] !== '' && str_len_utf8($form['nomor_identitas']) > 100) {
            $errors[] = 'Nomor Identitas maksimal 100 karakter.';
        }

        $newKtp = ['ok' => true, 'error' => null, 'filename' => null, 'original_name' => null, 'mime' => null];
        if (empty($errors) && isset($_FILES['ktp_file'])) {
            $newKtp = handle_ktp_upload($_FILES['ktp_file']);
            if (!$newKtp['ok']) {
                $errors[] = (string) $newKtp['error'];
            }
        }

        if (empty($errors)) {
            $oldKtpFile = $record['ktp_file'];
            $ktpFile = $oldKtpFile;
            $ktpOriginal = $record['ktp_original_name'];
            $ktpMime = $record['ktp_mime'];

            if ($newKtp['filename'] !== null) {
                $ktpFile = $newKtp['filename'];
                $ktpOriginal = $newKtp['original_name'];
                $ktpMime = $newKtp['mime'];
            } elseif ($form['hapus_ktp']) {
                $ktpFile = null;
                $ktpOriginal = null;
                $ktpMime = null;
            }

            $nomorIdToSave = $form['nomor_identitas'];
            if (strcasecmp($jenisIdentitasFinal, 'KTP') === 0 && $nomorIdToSave !== '') {
                $digitsOnly = preg_replace('/\D/', '', $nomorIdToSave) ?? '';
                if (preg_match('/^\d{16}$/', $digitsOnly)) {
                    $nomorIdToSave = $digitsOnly;
                }
            }

            // Sinkronisasi ulang user_id khusus transaksi walk-in (pengajuan_id IS NULL)
            $updatedUserId = $record['user_id'] !== null ? (int) $record['user_id'] : null;
            if ($record['pengajuan_id'] === null) {
                $updatedUserId = find_user_id_by_nik($pdo, $jenisIdentitasFinal, $nomorIdToSave);
            }

            try {
                $upd = $pdo->prepare(
                    'UPDATE pengeluaran_obat SET
                      tanggal_pengeluaran = :tanggal,
                      nama_peminta = :peminta,
                      kategori_pemohon = :kategori,
                      lokasi_pelayanan = :lokasi,
                      keluhan = :keluhan,
                      nama_obat = :obat,
                      jumlah_obat = :jumlah,
                      satuan_obat = :satuan,
                      nama_pemberi = :pemberi,
                      jenis_identitas = :jenis_id,
                      nomor_identitas = :nomor_id,
                      ktp_file = :ktp_file,
                      ktp_original_name = :ktp_ori,
                      ktp_mime = :ktp_mime,
                      user_id = :user_id
                     WHERE id = :id'
                );
                $upd->execute([
                    ':tanggal' => $form['tanggal_pengeluaran'],
                    ':peminta' => $form['nama_peminta'],
                    ':kategori' => $form['kategori_pemohon'],
                    ':lokasi' => $form['lokasi_pelayanan'],
                    ':keluhan' => $form['keluhan'],
                    ':obat' => $form['nama_obat'],
                    ':jumlah' => (int) $jumlahInt,
                    ':satuan' => $satuanFinal,
                    ':pemberi' => $form['nama_pemberi'],
                    ':jenis_id' => $jenisIdentitasFinal,
                    ':nomor_id' => $nomorIdToSave !== '' ? $nomorIdToSave : null,
                    ':ktp_file' => $ktpFile,
                    ':ktp_ori' => $ktpOriginal,
                    ':ktp_mime' => $ktpMime,
                    ':user_id' => $updatedUserId,
                    ':id' => $id,
                ]);

                if (($newKtp['filename'] !== null || $form['hapus_ktp']) && !empty($oldKtpFile) && $oldKtpFile !== $ktpFile) {
                    delete_ktp_file_if_unused($pdo, $oldKtpFile);
                }

                set_flash('success', 'Perubahan data pengeluaran obat berhasil disimpan.');
                header('Location: pengeluaran_riwayat.php');
                exit;
            } catch (Throwable $t) {
                if (!empty($newKtp['filename'])) {
                    delete_ktp_file($newKtp['filename']);
                }
                $errors[] = format_server_error('Gagal menyimpan perubahan data pengeluaran obat. Silakan coba lagi.', $t, 'BKK Pengeluaran Edit');
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Edit Data Pengeluaran Obat</h2>
      <p class="card-subtitle">Perbarui informasi transaksi jika terdapat kesalahan penginputan.</p>
    </div>
    <a href="pengeluaran_riwayat.php" class="btn btn-outline btn-sm">Kembali ke Riwayat</a>
  </div>

  <div class="card-body">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">
        <div>
          <strong>Mohon periksa kembali isian formulir:</strong>
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <form action="pengeluaran_edit.php?id=<?= e((string) $id) ?>" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="form-grid">
        <div class="form-group">
          <label for="tanggal_pengeluaran" class="form-label">
            1. Hari, Tanggal, Tahun <span class="required-star">*</span>
          </label>
          <input
            type="date"
            id="tanggal_pengeluaran"
            name="tanggal_pengeluaran"
            class="form-control"
            value="<?= e($form['tanggal_pengeluaran']) ?>"
            required
          >
          <div id="tanggal_indo_preview" class="date-indo-preview">
            <?= e(format_tanggal_indonesia($form['tanggal_pengeluaran'], true)) ?>
          </div>
        </div>

        <div class="form-group">
          <label for="nama_peminta" class="form-label">
            2. Nama Peminta Obat <span class="required-star">*</span>
          </label>
          <input
            type="text"
            id="nama_peminta"
            name="nama_peminta"
            class="form-control"
            value="<?= e($form['nama_peminta']) ?>"
            maxlength="150"
            required
          >
        </div>

        <div class="form-group">
          <label for="kategori_pemohon" class="form-label">
            Kategori Pemohon <span class="required-star">*</span>
          </label>
          <select id="kategori_pemohon" name="kategori_pemohon" class="form-control" required>
            <?php foreach ($kategoriList as $kat): ?>
              <option value="<?= e($kat) ?>" <?= $form['kategori_pemohon'] === $kat ? 'selected' : '' ?>>
                <?= e($kat) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="lokasi_pelayanan" class="form-label">
            Lokasi Pelayanan / Wilker <span class="required-star">*</span>
          </label>
          <select id="lokasi_pelayanan" name="lokasi_pelayanan" class="form-control" required>
            <?php foreach ($lokasiList as $lok): ?>
              <option value="<?= e($lok) ?>" <?= $form['lokasi_pelayanan'] === $lok ? 'selected' : '' ?>>
                <?= e($lok) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group full-width">
          <label for="keluhan" class="form-label">
            3. Keluhan <span class="required-star">*</span>
          </label>
          <textarea
            id="keluhan"
            name="keluhan"
            class="form-control"
            required
          ><?= e($form['keluhan']) ?></textarea>
        </div>

        <div class="form-group">
          <label for="nama_obat" class="form-label">
            4. Nama Obat <span class="required-star">*</span>
          </label>
          <input
            type="text"
            id="nama_obat"
            name="nama_obat"
            class="form-control"
            list="daftar-obat"
            value="<?= e($form['nama_obat']) ?>"
            maxlength="150"
            autocomplete="off"
            required
          >
          <datalist id="daftar-obat">
            <?php foreach ($obatSuggestions as $obatName): ?>
              <option value="<?= e($obatName) ?>"></option>
            <?php endforeach; ?>
          </datalist>
        </div>

        <div class="form-group">
          <label for="jumlah_obat" class="form-label">
            5. Jumlah Obat <span class="required-star">*</span>
          </label>
          <input
            type="number"
            id="jumlah_obat"
            name="jumlah_obat"
            class="form-control"
            min="1"
            max="100000"
            step="1"
            value="<?= e($form['jumlah_obat']) ?>"
            required
          >
        </div>

        <div class="form-group">
          <label for="satuan_obat" class="form-label">
            6. Satuan Obat <span class="required-star">*</span>
          </label>
          <select id="satuan_obat" name="satuan_obat" class="form-control" required>
            <?php foreach ($satuanList as $sat): ?>
              <option value="<?= e($sat) ?>" <?= $form['satuan_obat'] === $sat ? 'selected' : '' ?>>
                <?= e($sat) ?>
              </option>
            <?php endforeach; ?>
            <option value="__LAINNYA__" <?= $form['satuan_obat'] === '__LAINNYA__' ? 'selected' : '' ?>>
              Lainnya (Tulis Manual)
            </option>
          </select>

          <div id="satuan_custom_wrap" class="hidden" style="margin-top: 10px;">
            <input
              type="text"
              id="satuan_custom"
              name="satuan_custom"
              class="form-control"
              placeholder="Tuliskan satuan obat lainnya"
              value="<?= e($form['satuan_custom']) ?>"
              maxlength="50"
            >
          </div>
        </div>

        <div class="form-group">
          <label for="nama_pemberi" class="form-label">
            7. Nama Pemberi Obat <span class="required-star">*</span>
          </label>
          <input
            type="text"
            id="nama_pemberi"
            name="nama_pemberi"
            class="form-control"
            value="<?= e($form['nama_pemberi']) ?>"
            maxlength="150"
            required
          >
        </div>

        <div class="form-group full-width">
          <label class="form-label">
            8. Identitas Pasien <span class="required-star">*</span>
          </label>

          <div class="identity-subgrid" style="margin-bottom: 14px;">
            <div>
              <label for="jenis_identitas" class="form-label" style="font-size: 0.82rem; color: #475569;">
                Jenis Identitas <span class="required-star">*</span>
              </label>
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

            <div>
              <label for="nomor_identitas" class="form-label" style="font-size: 0.82rem; color: #475569;">
                Nomor Identitas (Opsional)
              </label>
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
          </div>

          <?php if (!empty($record['ktp_file'])): ?>
            <div class="ktp-preview-box" style="margin-top: 0; margin-bottom: 14px; background: #F8FAFC;">
              <div class="ktp-preview-header">
                <div class="ktp-preview-meta">
                  Lampiran Identitas Saat Ini (<?= e($recordJenisId) ?>): <?= e($record['ktp_original_name'] ?: $record['ktp_file']) ?>
                  <span>Jika Anda mengunggah file baru di bawah, file lama akan diganti otomatis.</span>
                </div>
                <button
                  type="button"
                  class="btn btn-outline btn-sm"
                  data-ktp-modal
                  data-id="<?= e((string) $id) ?>"
                  data-nama="<?= e($record['nama_peminta']) ?>"
                  data-mime="<?= e((string) $record['ktp_mime']) ?>"
                  data-jenis="<?= e($recordJenisId) ?>"
                >
                  Preview Identitas Tersimpan
                </button>
              </div>
              <?php if (strpos((string) $record['ktp_mime'], 'image/') === 0): ?>
                <img src="ktp_view.php?id=<?= e((string) $id) ?>" alt="Identitas Tersimpan" class="ktp-preview-image" style="max-height: 180px;">
              <?php else: ?>
                <div class="badge badge-tosca">Dokumen PDF Identitas Tersimpan</div>
              <?php endif; ?>

              <label style="display: inline-flex; align-items: center; gap: 8px; margin-top: 12px; font-size: 0.85rem; color: #991B1B; cursor: pointer;">
                <input type="checkbox" name="hapus_ktp" value="1" <?= $form['hapus_ktp'] ? 'checked' : '' ?>>
                <span>Hapus lampiran identitas saat ini tanpa mengganti</span>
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

          <div class="ktp-dropzone" id="ktpDropzone" tabindex="0" role="button" aria-label="Pilih file identitas baru">
            <div class="ktp-dropzone-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
              </svg>
            </div>
            <div style="font-weight: 600; color: #0D3B66;">
              <?= !empty($record['ktp_file']) ? 'Klik atau seret file untuk mengganti lampiran identitas' : 'Klik untuk memilih foto/scan identitas (KTP, Paspor, Buku Pelaut, SIM, dll.) atau seret file ke sini' ?>
            </div>
            <div style="font-size: 0.82rem; color: #64748B; margin-top: 4px;">
              Format didukung: <strong>.jpg, .jpeg, .png, .pdf</strong> (Maksimal 5 MB)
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
            <img id="ktpPreviewImg" class="ktp-preview-image hidden" src="" alt="Preview Identitas Baru">
            <iframe id="ktpPreviewPdf" class="ktp-preview-pdf hidden" src="about:blank" title="Preview PDF Identitas Baru"></iframe>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <a href="pengeluaran_riwayat.php" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
            <polyline points="17 21 17 13 7 13 7 21"></polyline>
            <polyline points="7 3 7 8 15 8"></polyline>
          </svg>
          <span>Simpan Perubahan</span>
        </button>
      </div>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
