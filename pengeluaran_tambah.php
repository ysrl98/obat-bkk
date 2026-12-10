<?php
declare(strict_types=1);

$pageTitle = 'Input Pengeluaran Obat';
$activeMenu = 'tambah';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_role(['admin', 'petugas']);
$user = current_user();

$pdo = get_db();
$satuanList = satuan_options();
$jenisIdentitasList = jenis_identitas_options();
$kategoriList = kategori_pemohon_options();
$lokasiList = lokasi_pelayanan_options();

// Ambil daftar nama obat unik dari riwayat input sebelumnya untuk autocomplete
$obatSuggestions = $pdo->query('SELECT DISTINCT nama_obat FROM pengeluaran_obat ORDER BY nama_obat ASC LIMIT 200')->fetchAll(PDO::FETCH_COLUMN);

$form = [
    'tanggal_pengeluaran' => date('Y-m-d'),
    'nama_peminta' => '',
    'kategori_pemohon' => 'Umum',
    'lokasi_pelayanan' => 'Kantor Induk BKK Banjarmasin',
    'keluhan' => '',
    'nama_pemberi' => $user['nama_lengkap'] ?? '',
    'jenis_identitas' => 'KTP',
    'jenis_identitas_custom' => '',
    'nomor_identitas' => '',
];

$obatRows = [
    ['nama_obat' => '', 'jumlah_obat' => '', 'satuan_obat' => 'Tablet', 'satuan_custom' => ''],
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
        $form['nama_pemberi'] = trim((string) ($_POST['nama_pemberi'] ?? ''));
        $form['jenis_identitas'] = trim((string) ($_POST['jenis_identitas'] ?? ''));
        $form['jenis_identitas_custom'] = trim((string) ($_POST['jenis_identitas_custom'] ?? ''));
        $form['nomor_identitas'] = trim((string) ($_POST['nomor_identitas'] ?? ''));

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

        // Validasi baris multi-obat
        $namaObatArr = $_POST['nama_obat'] ?? [];
        $jumlahArr = $_POST['jumlah_obat'] ?? [];
        $satuanArr = $_POST['satuan_obat'] ?? [];
        $satuanCustomArr = $_POST['satuan_custom'] ?? [];

        $obatRows = [];
        $validatedObat = [];
        $rowCount = max(count($namaObatArr), count($jumlahArr), count($satuanArr));

        for ($i = 0; $i < $rowCount; $i++) {
            $nm = trim((string) ($namaObatArr[$i] ?? ''));
            $jmlRaw = trim((string) ($jumlahArr[$i] ?? ''));
            $sat = trim((string) ($satuanArr[$i] ?? 'Tablet'));
            $satCustom = trim((string) ($satuanCustomArr[$i] ?? ''));

            $obatRows[] = [
                'nama_obat' => $nm,
                'jumlah_obat' => $jmlRaw,
                'satuan_obat' => $sat,
                'satuan_custom' => $satCustom,
            ];

            if ($nm === '') {
                $errors[] = 'Obat #' . ($i + 1) . ': Nama Obat wajib diisi.';
            } elseif (str_len_utf8($nm) > 150) {
                $errors[] = 'Obat #' . ($i + 1) . ': Nama Obat maksimal 150 karakter.';
            }

            $jmlInt = filter_var($jmlRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
            if ($jmlInt === false) {
                $errors[] = 'Obat #' . ($i + 1) . ': Jumlah Obat harus berupa bilangan bulat antara 1 sampai 100.000.';
            }

            $satFinal = $sat === '__LAINNYA__' ? $satCustom : $sat;
            if ($satFinal === '') {
                $errors[] = 'Obat #' . ($i + 1) . ': Satuan Obat wajib dipilih atau diisi.';
            } elseif (str_len_utf8($satFinal) > 50) {
                $errors[] = 'Obat #' . ($i + 1) . ': Satuan Obat maksimal 50 karakter.';
            }

            if ($nm !== '' && str_len_utf8($nm) <= 150 && $jmlInt !== false && $satFinal !== '' && str_len_utf8($satFinal) <= 50) {
                $validatedObat[] = [
                    'nama_obat' => $nm,
                    'jumlah_obat' => (int) $jmlInt,
                    'satuan_obat' => $satFinal,
                ];
            }
        }

        if (empty($obatRows)) {
            $obatRows[] = ['nama_obat' => '', 'jumlah_obat' => '', 'satuan_obat' => 'Tablet', 'satuan_custom' => ''];
            $errors[] = 'Minimal 1 data obat wajib diisi.';
        }

        $ktpResult = ['ok' => true, 'error' => null, 'filename' => null, 'original_name' => null, 'mime' => null];
        if (empty($errors) && isset($_FILES['ktp_file'])) {
            $ktpResult = handle_ktp_upload($_FILES['ktp_file']);
            if (!$ktpResult['ok']) {
                $errors[] = (string) $ktpResult['error'];
            }
        }

        if (empty($errors)) {
            // Normalisasi NIK 16 digit jika jenis identitas KTP agar auto-link & backfill akurat
            $nomorIdToSave = $form['nomor_identitas'];
            if (strcasecmp($jenisIdentitasFinal, 'KTP') === 0 && $nomorIdToSave !== '') {
                $digitsOnly = preg_replace('/\D/', '', $nomorIdToSave) ?? '';
                if (preg_match('/^\d{16}$/', $digitsOnly)) {
                    $nomorIdToSave = $digitsOnly;
                }
            }
            $linkedUserId = find_user_id_by_nik($pdo, $jenisIdentitasFinal, $nomorIdToSave);

            try {
                $pdo->beginTransaction();
                $kodeKunjungan = generate_kode('BKK');

                $stmt = $pdo->prepare(
                    'INSERT INTO pengeluaran_obat
                      (kode_kunjungan, tanggal_pengeluaran, nama_peminta, kategori_pemohon, lokasi_pelayanan, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file, ktp_original_name, ktp_mime, created_by, user_id)
                     VALUES
                      (:kode, :tanggal, :peminta, :kategori, :lokasi, :keluhan, :obat, :jumlah, :satuan, :pemberi, :jenis_id, :nomor_id, :ktp_file, :ktp_ori, :ktp_mime, :created_by, :user_id)'
                );

                foreach ($validatedObat as $ob) {
                    $stmt->execute([
                        ':kode' => $kodeKunjungan,
                        ':tanggal' => $form['tanggal_pengeluaran'],
                        ':peminta' => $form['nama_peminta'],
                        ':kategori' => $form['kategori_pemohon'],
                        ':lokasi' => $form['lokasi_pelayanan'],
                        ':keluhan' => $form['keluhan'],
                        ':obat' => $ob['nama_obat'],
                        ':jumlah' => $ob['jumlah_obat'],
                        ':satuan' => $ob['satuan_obat'],
                        ':pemberi' => $form['nama_pemberi'],
                        ':jenis_id' => $jenisIdentitasFinal,
                        ':nomor_id' => $nomorIdToSave !== '' ? $nomorIdToSave : null,
                        ':ktp_file' => $ktpResult['filename'],
                        ':ktp_ori' => $ktpResult['original_name'],
                        ':ktp_mime' => $ktpResult['mime'],
                        ':created_by' => $user['id'] ?? null,
                        ':user_id' => $linkedUserId,
                    ]);
                }

                $pdo->commit();
                $jmlJenis = count($validatedObat);
                $linkNote = $linkedUserId !== null
                    ? ' Transaksi otomatis ditautkan ke akun pemohon terdaftar.'
                    : ' (Pasien walk-in / non-terdaftar).';
                set_flash(
                    'success',
                    'Berhasil menyimpan ' . $jmlJenis . ' item pengeluaran obat untuk "' . $form['nama_peminta'] . '" (' . $kodeKunjungan . ').' . $linkNote
                );
                header('Location: pengeluaran_riwayat.php');
                exit;
            } catch (Throwable $t) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (!empty($ktpResult['filename'])) {
                    delete_ktp_file($ktpResult['filename']);
                }
                $errors[] = format_server_error('Gagal menyimpan transaksi ke database. Silakan coba lagi.', $t, 'BKK Pengeluaran Tambah');
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Formulir Pencatatan Pengeluaran Obat</h2>
      <p class="card-subtitle">Dapat mencatat satu atau lebih jenis obat dalam satu kali kunjungan pasien.</p>
    </div>
    <a href="pengeluaran_riwayat.php" class="btn btn-outline btn-sm">Lihat Riwayat</a>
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

    <div class="alert alert-info" style="margin-bottom: 18px;">
      <div>
        <strong>SOP Input Langsung (Walk-in):</strong> Pasien yang <strong>belum terdaftar</strong> di aplikasi tetap 100% aman dicatat langsung di sini. Jika NIK KTP 16 digit yang dimasukkan cocok dengan akun terdaftar, sistem otomatis menautkan transaksi ke <em>Riwayat Saya</em> pemohon.
      </div>
    </div>

    <div style="background: #F8FAFC; border: 1px solid #DCE4EE; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px;">
      <label for="lookup_nik_input" class="form-label" style="margin-bottom: 6px;">
        Cari NIK Terdaftar (Opsional — Auto-Fill Data Pemohon)
      </label>
      <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
        <input
          type="text"
          id="lookup_nik_input"
          class="form-control"
          style="max-width: 280px;"
          inputmode="numeric"
          maxlength="25"
          data-nik-input
          placeholder="Ketik / tempel 16 digit NIK KTP..."
        >
        <button type="button" id="lookupNikBtn" class="btn btn-navy btn-sm">Cari NIK Terdaftar</button>
      </div>
      <div id="lookupNikResult" class="hidden" style="margin-top: 8px; font-size: 0.85rem;"></div>
    </div>

    <form action="pengeluaran_tambah.php" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>

      <div class="form-grid">
        <!-- 1. Hari, Tanggal, Tahun -->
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

        <!-- 2. Nama Peminta Obat -->
        <div class="form-group">
          <label for="nama_peminta" class="form-label">
            2. Nama Peminta Obat <span class="required-star">*</span>
          </label>
          <input
            type="text"
            id="nama_peminta"
            name="nama_peminta"
            class="form-control"
            placeholder="Nama lengkap pasien atau pemohon obat"
            value="<?= e($form['nama_peminta']) ?>"
            maxlength="150"
            required
          >
        </div>

        <!-- Kategori Pemohon -->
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

        <!-- Lokasi Pelayanan / Wilker -->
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

        <!-- 3. Keluhan -->
        <div class="form-group full-width">
          <label for="keluhan" class="form-label">
            3. Keluhan <span class="required-star">*</span>
          </label>
          <textarea
            id="keluhan"
            name="keluhan"
            class="form-control"
            placeholder="Tuliskan keluhan medis yang dialami peminta obat..."
            required
          ><?= e($form['keluhan']) ?></textarea>
        </div>

        <!-- 4, 5, 6. Daftar Obat (Multi-Baris dalam 1 Kunjungan) -->
        <div class="form-group full-width">
          <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; flex-wrap: wrap; gap: 8px;">
            <label class="form-label" style="margin: 0;">
              4–6. Daftar Obat, Jumlah &amp; Satuan <span class="required-star">*</span>
            </label>
            <button type="button" id="addObatRowBtn" class="btn btn-outline btn-sm">+ Tambah Obat Lain</button>
          </div>

          <datalist id="daftar-obat">
            <?php foreach ($obatSuggestions as $obatName): ?>
              <option value="<?= e($obatName) ?>"></option>
            <?php endforeach; ?>
          </datalist>

          <div id="obatRowsContainer" class="obat-rows-container">
            <?php foreach ($obatRows as $ob): ?>
              <div class="obat-row">
                <div class="obat-row-grid">
                  <div>
                    <label class="form-label" style="font-size: 0.8rem;">Nama Obat <span class="required-star">*</span></label>
                    <input
                      type="text"
                      name="nama_obat[]"
                      class="form-control obat-name-input"
                      list="daftar-obat"
                      placeholder="Ketik nama obat (misal: Paracetamol 500 mg)"
                      value="<?= e((string) ($ob['nama_obat'] ?? '')) ?>"
                      maxlength="150"
                      autocomplete="off"
                      required
                    >
                  </div>
                  <div>
                    <label class="form-label" style="font-size: 0.8rem;">Jumlah Obat <span class="required-star">*</span></label>
                    <input
                      type="number"
                      name="jumlah_obat[]"
                      class="form-control"
                      min="1"
                      max="100000"
                      step="1"
                      placeholder="Contoh: 10"
                      value="<?= e((string) ($ob['jumlah_obat'] ?? '')) ?>"
                      required
                    >
                  </div>
                  <div>
                    <label class="form-label" style="font-size: 0.8rem;">Satuan Obat <span class="required-star">*</span></label>
                    <select name="satuan_obat[]" class="form-control satuan-row-select" required>
                      <?php foreach ($satuanList as $sat): ?>
                        <option value="<?= e($sat) ?>" <?= ($ob['satuan_obat'] ?? 'Tablet') === $sat ? 'selected' : '' ?>>
                          <?= e($sat) ?>
                        </option>
                      <?php endforeach; ?>
                      <option value="__LAINNYA__" <?= ($ob['satuan_obat'] ?? '') === '__LAINNYA__' ? 'selected' : '' ?>>
                        Lainnya (Tulis Manual)
                      </option>
                    </select>
                    <input
                      type="text"
                      name="satuan_custom[]"
                      class="form-control satuan-row-custom <?= ($ob['satuan_obat'] ?? '') === '__LAINNYA__' ? '' : 'hidden' ?>"
                      style="margin-top: 6px;"
                      placeholder="Satuan lainnya"
                      value="<?= e((string) ($ob['satuan_custom'] ?? '')) ?>"
                      maxlength="50"
                    >
                  </div>
                  <div class="obat-row-remove-wrap">
                    <button
                      type="button"
                      class="btn btn-danger btn-sm remove-obat-row-btn <?= count($obatRows) <= 1 ? 'hidden' : '' ?>"
                      title="Hapus baris obat ini"
                    >&times;</button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="form-help">Klik <strong>+ Tambah Obat Lain</strong> jika pasien menerima lebih dari satu jenis obat dalam kunjungan yang sama.</div>
        </div>

        <!-- 7. Nama Pemberi Obat -->
        <div class="form-group full-width">
          <label for="nama_pemberi" class="form-label">
            7. Nama Pemberi Obat <span class="required-star">*</span>
          </label>
          <input
            type="text"
            id="nama_pemberi"
            name="nama_pemberi"
            class="form-control"
            placeholder="Nama petugas yang menyerahkan obat"
            value="<?= e($form['nama_pemberi']) ?>"
            maxlength="150"
            required
          >
          <div class="form-help">Otomatis terisi nama petugas yang login dan dapat disesuaikan jika perlu.</div>
        </div>

        <!-- 8. Identitas Pasien -->
        <div class="form-group full-width">
          <label class="form-label">
            8. Identitas Pasien <span class="required-star">*</span>
          </label>

          <div class="identity-subgrid">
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
                  placeholder="Tuliskan jenis identitas (misal: Surat Tugas)"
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

          <label for="ktp_file" class="form-label" style="font-size: 0.82rem; color: #475569; margin-top: 14px;">
            Upload Foto / Scan Identitas Pasien (Opsional)
          </label>

          <input
            type="file"
            id="ktp_file"
            name="ktp_file"
            class="hidden"
            accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
          >

          <div class="ktp-dropzone" id="ktpDropzone" tabindex="0" role="button" aria-label="Pilih atau seret file identitas pasien">
            <div class="ktp-dropzone-icon">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
              </svg>
            </div>
            <div style="font-weight: 600; color: #0D3B66;">Klik untuk memilih foto/scan identitas (KTP, Paspor, Buku Pelaut, SIM, dll.) atau seret file ke sini</div>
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
            <img id="ktpPreviewImg" class="ktp-preview-image hidden" src="" alt="Preview Identitas Sebelum Disimpan">
            <iframe id="ktpPreviewPdf" class="ktp-preview-pdf hidden" src="about:blank" title="Preview PDF Identitas Sebelum Disimpan"></iframe>
          </div>
        </div>
      </div>

      <div class="form-actions">
        <a href="index.php" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
            <polyline points="17 21 17 13 7 13 7 21"></polyline>
            <polyline points="7 3 7 8 15 8"></polyline>
          </svg>
          <span>Simpan Pengeluaran Obat</span>
        </button>
      </div>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
