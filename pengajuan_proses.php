<?php
declare(strict_types=1);

$pageTitle = 'Proses Pengajuan Obat';
$activeMenu = 'pengajuan_kelola';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_role(['admin', 'petugas']);
$user = current_user();

$pdo = get_db();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('error', 'Data pengajuan tidak ditemukan.');
    header('Location: pengajuan_kelola.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT p.*, u.no_hp AS pemohon_no_hp
     FROM pengajuan_obat p
     LEFT JOIN users u ON u.id = p.user_id
     WHERE p.id = :id LIMIT 1'
);
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('error', 'Pengajuan obat tidak ditemukan.');
    header('Location: pengajuan_kelola.php');
    exit;
}

$satuanList = satuan_options();
$obatSuggestions = $pdo->query('SELECT DISTINCT nama_obat FROM pengeluaran_obat ORDER BY nama_obat ASC LIMIT 200')->fetchAll(PDO::FETCH_COLUMN);

$existingObat = json_decode((string) ($row['obat_disetujui_json'] ?? ''), true);
$obatRows = (is_array($existingObat) && !empty($existingObat))
    ? $existingObat
    : [['nama_obat' => '', 'jumlah_obat' => '', 'satuan_obat' => 'Tablet', 'satuan_custom' => '']];

// Normalisasi satuan_custom bila ada satuan non-standar
foreach ($obatRows as &$or) {
    $satVal = (string) ($or['satuan_obat'] ?? 'Tablet');
    if (!in_array($satVal, $satuanList, true) && $satVal !== '__LAINNYA__') {
        $or['satuan_custom'] = $satVal;
        $or['satuan_obat'] = '__LAINNYA__';
    } else {
        $or['satuan_custom'] = (string) ($or['satuan_custom'] ?? '');
    }
}
unset($or);

$catatanPetugas = (string) ($row['catatan_petugas'] ?? '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $action = (string) ($_POST['action'] ?? '');
    $catatanPetugas = trim((string) ($_POST['catatan_petugas'] ?? ''));

    if (!verify_csrf($token)) {
        $errors[] = 'Token keamanan tidak valid.';
    } elseif (!in_array($row['status'], ['menunggu', 'disetujui'], true)) {
        $errors[] = 'Pengajuan ini sudah berstatus "' . $row['status'] . '" dan tidak dapat diproses ulang.';
    } elseif ($catatanPetugas !== '' && str_len_utf8($catatanPetugas) > 2000) {
        $errors[] = 'Catatan petugas maksimal 2.000 karakter.';
    } elseif ($action === 'tolak') {
        if ($catatanPetugas === '') {
            $errors[] = 'Harap tuliskan alasan penolakan pada kolom Catatan Petugas.';
        } else {
            try {
                $upd = $pdo->prepare(
                    'UPDATE pengajuan_obat SET
                      status = :st,
                      catatan_petugas = :cat,
                      diproses_oleh = :uid,
                      nama_petugas = :nama,
                      diproses_at = NOW()
                     WHERE id = :id'
                );
                $upd->execute([
                    ':st' => 'ditolak',
                    ':cat' => $catatanPetugas,
                    ':uid' => $user['id'] ?? null,
                    ':nama' => $user['nama_lengkap'] ?? '',
                    ':id' => $id,
                ]);
                set_flash('info', 'Pengajuan ' . $row['kode_pengajuan'] . ' telah ditolak.');
                header('Location: pengajuan_kelola.php');
                exit;
            } catch (Throwable $t) {
                $errors[] = format_server_error('Gagal menolak pengajuan. Silakan coba lagi.', $t, 'BKK Pengajuan Tolak');
            }
        }
    } elseif (in_array($action, ['setujui', 'serahkan'], true)) {
        $namaObatArr = $_POST['nama_obat'] ?? [];
        $jumlahArr = $_POST['jumlah_obat'] ?? [];
        $satuanArr = $_POST['satuan_obat'] ?? [];
        $satuanCustomArr = $_POST['satuan_custom'] ?? [];

        $obatRows = [];
        $validatedObat = [];
        $count = max(count($namaObatArr), count($jumlahArr), count($satuanArr));

        for ($i = 0; $i < $count; $i++) {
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
                $errors[] = 'Baris obat #' . ($i + 1) . ': Nama Obat wajib diisi.';
            } elseif (str_len_utf8($nm) > 150) {
                $errors[] = 'Baris obat #' . ($i + 1) . ': Nama Obat maksimal 150 karakter.';
            }
            $jmlInt = filter_var($jmlRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
            if ($jmlInt === false) {
                $errors[] = 'Baris obat #' . ($i + 1) . ': Jumlah Obat harus bilangan bulat antara 1 sampai 100.000.';
            }
            $satFinal = $sat === '__LAINNYA__' ? $satCustom : $sat;
            if ($satFinal === '') {
                $errors[] = 'Baris obat #' . ($i + 1) . ': Satuan Obat wajib diisi.';
            } elseif (str_len_utf8($satFinal) > 50) {
                $errors[] = 'Baris obat #' . ($i + 1) . ': Satuan Obat maksimal 50 karakter.';
            }
            if ($nm !== '' && str_len_utf8($nm) <= 150 && $jmlInt !== false && $satFinal !== '' && str_len_utf8($satFinal) <= 50) {
                $validatedObat[] = [
                    'nama_obat' => $nm,
                    'jumlah_obat' => (int) $jmlInt,
                    'satuan_obat' => $satFinal,
                ];
            }
        }

        if (empty($validatedObat) && empty($errors)) {
            $errors[] = 'Minimal 1 obat harus dimasukkan.';
        }

        if (empty($errors)) {
            $jsonObat = json_encode($validatedObat, JSON_UNESCAPED_UNICODE);

            if ($action === 'setujui') {
                try {
                    $upd = $pdo->prepare(
                        'UPDATE pengajuan_obat SET
                          status = :st,
                          obat_disetujui_json = :obat,
                          catatan_petugas = :cat,
                          diproses_oleh = :uid,
                          nama_petugas = :nama,
                          diproses_at = NOW()
                         WHERE id = :id'
                    );
                    $upd->execute([
                        ':st' => 'disetujui',
                        ':obat' => $jsonObat,
                        ':cat' => $catatanPetugas !== '' ? $catatanPetugas : null,
                        ':uid' => $user['id'] ?? null,
                        ':nama' => $user['nama_lengkap'] ?? '',
                        ':id' => $id,
                    ]);
                    set_flash('success', 'Pengajuan ' . $row['kode_pengajuan'] . ' disetujui dan siap diambil pemohon.');
                    header('Location: pengajuan_kelola.php');
                    exit;
                } catch (Throwable $t) {
                    $errors[] = format_server_error('Gagal menyetujui pengajuan. Silakan coba lagi.', $t, 'BKK Pengajuan Setujui');
                }
            } else {
                // Aksi 'serahkan': catat seluruh obat ke pengeluaran_obat dan tandai selesai (dengan penguncian FOR UPDATE)
                try {
                $pdo->beginTransaction();

                $lockStmt = $pdo->prepare('SELECT status FROM pengajuan_obat WHERE id = :id FOR UPDATE');
                $lockStmt->execute([':id' => $id]);
                $lockedStatus = (string) $lockStmt->fetchColumn();
                if (!in_array($lockedStatus, ['menunggu', 'disetujui'], true)) {
                    $pdo->rollBack();
                    set_flash('info', 'Pengajuan ' . $row['kode_pengajuan'] . ' sudah diproses sebelumnya.');
                    header('Location: pengajuan_kelola.php');
                    exit;
                }

                $kodeKunjungan = generate_kode('BKK');
                $insOut = $pdo->prepare(
                    'INSERT INTO pengeluaran_obat
                      (kode_kunjungan, tanggal_pengeluaran, nama_peminta, kategori_pemohon, lokasi_pelayanan, keluhan, nama_obat, jumlah_obat, satuan_obat, nama_pemberi, jenis_identitas, nomor_identitas, ktp_file, ktp_original_name, ktp_mime, created_by, user_id, pengajuan_id)
                     VALUES
                      (:kode, :tgl, :peminta, :kat, :lok, :keluhan, :obat, :jml, :sat, :pemberi, :jenis, :nomor, :file, :ori, :mime, :cby, :uid, :pid)'
                );

                foreach ($validatedObat as $ob) {
                    $insOut->execute([
                        ':kode' => $kodeKunjungan,
                        ':tgl' => date('Y-m-d'),
                        ':peminta' => $row['nama_peminta'],
                        ':kat' => $row['kategori_pemohon'],
                        ':lok' => $row['lokasi_pelayanan'],
                        ':keluhan' => $row['keluhan'],
                        ':obat' => $ob['nama_obat'],
                        ':jml' => $ob['jumlah_obat'],
                        ':sat' => $ob['satuan_obat'],
                        ':pemberi' => $user['nama_lengkap'] ?? '',
                        ':jenis' => $row['jenis_identitas'],
                        ':nomor' => $row['nomor_identitas'] ?: null,
                        ':file' => $row['ktp_file'],
                        ':ori' => $row['ktp_original_name'],
                        ':mime' => $row['ktp_mime'],
                        ':cby' => $user['id'] ?? null,
                        ':uid' => $row['user_id'],
                        ':pid' => $id,
                    ]);
                }

                $upd = $pdo->prepare(
                    'UPDATE pengajuan_obat SET
                      status = :st,
                      obat_disetujui_json = :obat,
                      catatan_petugas = :cat,
                      diproses_oleh = :uid,
                      nama_petugas = :nama,
                      diproses_at = COALESCE(diproses_at, NOW()),
                      diserahkan_at = NOW()
                     WHERE id = :id'
                );
                $upd->execute([
                    ':st' => 'selesai',
                    ':obat' => $jsonObat,
                    ':cat' => $catatanPetugas !== '' ? $catatanPetugas : null,
                    ':uid' => $user['id'] ?? null,
                    ':nama' => $user['nama_lengkap'] ?? '',
                    ':id' => $id,
                ]);

                $pdo->commit();
                set_flash('success', 'Obat untuk pengajuan ' . $row['kode_pengajuan'] . ' telah diserahkan dan tercatat ke riwayat pengeluaran.');
                header('Location: pengajuan_kelola.php');
                exit;
            } catch (Throwable $t) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = format_server_error('Gagal memproses penyerahan obat. Silakan coba lagi.', $t, 'BKK Pengajuan Serahkan');
                }
            }
        }
    }
}

$meta = status_pengajuan_meta((string) $row['status']);
$canEdit = in_array($row['status'], ['menunggu', 'disetujui'], true);

$waNotifyUrl = null;
if (in_array($row['status'], ['disetujui', 'ditolak'], true) && !empty($row['pemohon_no_hp'])) {
    if ($row['status'] === 'disetujui') {
        $waMsg = "Halo {$row['nama_peminta']}, pengajuan obat Anda ({$row['kode_pengajuan']}) di BKK Kelas I Banjarmasin telah DISETUJUI dan siap diambil di {$row['lokasi_pelayanan']}. Silakan tunjukkan kode {$row['kode_pengajuan']} kepada petugas loket.";
    } else {
        $alasan = !empty($row['catatan_petugas']) ? $row['catatan_petugas'] : 'Silakan konsultasikan langsung ke petugas/fasilitas kesehatan terdekat.';
        $waMsg = "Halo {$row['nama_peminta']}, mohon maaf pengajuan obat Anda ({$row['kode_pengajuan']}) di BKK Kelas I Banjarmasin belum dapat disetujui. Catatan petugas: {$alasan}";
    }
    $waNotifyUrl = build_wa_notify_url((string) $row['pemohon_no_hp'], $waMsg);
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Tinjau Pengajuan <?= e($row['kode_pengajuan']) ?></h2>
      <p class="card-subtitle">Status saat ini: <span class="badge <?= e($meta['badgeClass']) ?>"><?= e($meta['label']) ?></span></p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
      <?php if ($waNotifyUrl !== null): ?>
        <a href="<?= e($waNotifyUrl) ?>" target="_blank" rel="noopener" class="btn btn-success-outline btn-sm">
          Kabari via WhatsApp
        </a>
      <?php endif; ?>
      <?php if (in_array($row['status'], ['disetujui', 'selesai'], true)): ?>
        <a href="pengajuan_bukti.php?id=<?= e((string) $id) ?>" target="_blank" rel="noopener" class="btn btn-navy btn-sm">Cetak Bukti</a>
      <?php endif; ?>
      <a href="pengajuan_kelola.php" class="btn btn-outline btn-sm">Kembali ke Antrean</a>
    </div>
  </div>

  <div class="card-body">
    <div class="detail-list" style="background: #F8FAFC; border: 1px solid #DCE4EE; border-radius: 10px; padding: 16px; margin-bottom: 22px;">
      <div class="detail-label">Tanggal Pengajuan</div>
      <div class="detail-val"><?= e(format_tanggal_indonesia($row['tanggal_pengajuan'], true)) ?></div>

      <div class="detail-label">Pemohon</div>
      <div class="detail-val"><strong><?= e($row['nama_peminta']) ?></strong> (<?= e($row['kategori_pemohon']) ?>)</div>

      <div class="detail-label">Lokasi Pelayanan</div>
      <div class="detail-val"><?= e($row['lokasi_pelayanan']) ?></div>

      <div class="detail-label">Identitas</div>
      <div class="detail-val">
        <?= e($row['jenis_identitas']) ?><?= !empty($row['nomor_identitas']) ? ' — ' . e($row['nomor_identitas']) : '' ?>
        <?php if (!empty($row['ktp_file'])): ?>
          <button
            type="button"
            class="btn btn-outline btn-sm"
            style="margin-left: 8px;"
            data-ktp-modal
            data-url="ktp_view.php?type=pengajuan&id=<?= e((string) $id) ?>"
            data-download-url="ktp_view.php?type=pengajuan&id=<?= e((string) $id) ?>&download=1"
            data-nama="<?= e($row['nama_peminta']) ?>"
            data-mime="<?= e((string) $row['ktp_mime']) ?>"
            data-jenis="<?= e($row['jenis_identitas']) ?>"
          >
            Lihat Lampiran Identitas
          </button>
        <?php endif; ?>
      </div>

      <div class="detail-label">Keluhan Medis</div>
      <div class="detail-val"><?= e($row['keluhan']) ?></div>

      <?php if (!empty($row['catatan_obat_user'])): ?>
        <div class="detail-label">Permintaan Pemohon</div>
        <div class="detail-val"><?= e($row['catatan_obat_user']) ?></div>
      <?php endif; ?>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error" role="alert">
        <div>
          <strong>Gagal memproses pengajuan:</strong>
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($canEdit): ?>
      <form action="pengajuan_proses.php?id=<?= e((string) $id) ?>" method="post">
        <?= csrf_field() ?>

        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
          <label class="form-label" style="margin: 0;">Daftar Obat yang Diberikan <span class="required-star">*</span></label>
          <button type="button" id="addObatRowBtn" class="btn btn-outline btn-sm">+ Tambah Obat Lain</button>
        </div>

        <datalist id="daftar-obat">
          <?php foreach ($obatSuggestions as $obatName): ?>
            <option value="<?= e($obatName) ?>"></option>
          <?php endforeach; ?>
        </datalist>

        <div id="obatRowsContainer" class="obat-rows-container">
          <?php foreach ($obatRows as $idx => $ob): ?>
            <div class="obat-row">
              <div class="obat-row-grid">
                <div>
                  <label class="form-label" style="font-size: 0.8rem;">Nama Obat <span class="required-star">*</span></label>
                  <input type="text" name="nama_obat[]" class="form-control obat-name-input" list="daftar-obat" value="<?= e((string) ($ob['nama_obat'] ?? '')) ?>" placeholder="Ketik nama obat..." autocomplete="off">
                </div>
                <div>
                  <label class="form-label" style="font-size: 0.8rem;">Jumlah <span class="required-star">*</span></label>
                  <input type="number" name="jumlah_obat[]" class="form-control" min="1" max="100000" step="1" value="<?= e((string) ($ob['jumlah_obat'] ?? '')) ?>" placeholder="10">
                </div>
                <div>
                  <label class="form-label" style="font-size: 0.8rem;">Satuan <span class="required-star">*</span></label>
                  <select name="satuan_obat[]" class="form-control satuan-row-select">
                    <?php foreach ($satuanList as $sat): ?>
                      <option value="<?= e($sat) ?>" <?= ($ob['satuan_obat'] ?? 'Tablet') === $sat ? 'selected' : '' ?>><?= e($sat) ?></option>
                    <?php endforeach; ?>
                    <option value="__LAINNYA__" <?= ($ob['satuan_obat'] ?? '') === '__LAINNYA__' ? 'selected' : '' ?>>Lainnya</option>
                  </select>
                  <input type="text" name="satuan_custom[]" class="form-control satuan-row-custom <?= ($ob['satuan_obat'] ?? '') === '__LAINNYA__' ? '' : 'hidden' ?>" style="margin-top: 6px;" value="<?= e((string) ($ob['satuan_custom'] ?? '')) ?>" placeholder="Satuan lainnya">
                </div>
                <div class="obat-row-remove-wrap">
                  <button type="button" class="btn btn-danger btn-sm remove-obat-row-btn <?= count($obatRows) <= 1 ? 'hidden' : '' ?>" title="Hapus baris">&times;</button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="form-group" style="margin-top: 16px;">
          <label for="catatan_petugas" class="form-label">Catatan Petugas (Wajib jika menolak pengajuan)</label>
          <textarea id="catatan_petugas" name="catatan_petugas" class="form-control" placeholder="Dosis pemakaian, catatan pengambilan di loket, atau alasan penolakan..."><?= e($catatanPetugas) ?></textarea>
        </div>

        <div class="form-actions" style="justify-content: space-between;">
          <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <?php if ($row['status'] === 'menunggu'): ?>
              <button type="submit" name="action" value="setujui" class="btn btn-navy">Setujui (Siap Diambil)</button>
            <?php endif; ?>
            <button type="submit" name="action" value="serahkan" class="btn btn-primary">Serahkan Obat &amp; Catat Pengeluaran</button>
          </div>
          <button type="submit" name="action" value="tolak" class="btn btn-danger" style="order: -1;" formnovalidate onclick="return confirm('Yakin ingin menolak pengajuan ini?');">Tolak Pengajuan</button>
        </div>
      </form>
    <?php else: ?>
      <div class="alert alert-info" style="margin-bottom: 0;">
        <div>
          Pengajuan ini sudah berstatus <strong><?= e($meta['label']) ?></strong>.
          <?php if (!empty($row['catatan_petugas'])): ?>
            <div style="margin-top: 4px;">Catatan petugas: <?= e($row['catatan_petugas']) ?></div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
