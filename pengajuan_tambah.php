<?php
declare(strict_types=1);

$pageTitle = 'Ajukan Permintaan Obat';
$activeMenu = 'pengajuan_tambah';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

require_role(['user']);
$user = current_user();

$pdo = get_db();
$uid = (int) ($user['id'] ?? 0);
$lokasiList = lokasi_pelayanan_options();

$uStmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$uStmt->execute([':id' => $uid]);
$profile = $uStmt->fetch();

if (!$profile) {
    set_flash('error', 'Profil akun tidak ditemukan.');
    header('Location: user_dashboard.php');
    exit;
}

$form = [
    'lokasi_pelayanan' => 'Kantor Induk BKK Banjarmasin',
    'keluhan' => '',
    'catatan_obat_user' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $form['lokasi_pelayanan'] = trim((string) ($_POST['lokasi_pelayanan'] ?? ''));
    $form['keluhan'] = trim((string) ($_POST['keluhan'] ?? ''));
    $form['catatan_obat_user'] = trim((string) ($_POST['catatan_obat_user'] ?? ''));

    if (!verify_csrf($token)) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    }

    if (!in_array($form['lokasi_pelayanan'], $lokasiList, true)) {
        $errors[] = 'Lokasi pengambilan obat tidak valid.';
    }

    if ($form['keluhan'] === '') {
        $errors[] = 'Keluhan medis wajib diisi.';
    } elseif (str_len_utf8($form['keluhan']) > 2000) {
        $errors[] = 'Keluhan medis maksimal 2.000 karakter.';
    }

    if ($form['catatan_obat_user'] !== '' && str_len_utf8($form['catatan_obat_user']) > 255) {
        $errors[] = 'Catatan obat yang dibutuhkan maksimal 255 karakter.';
    }

    if (empty($errors)) {
        $ins = $pdo->prepare(
            'INSERT INTO pengajuan_obat
              (kode_pengajuan, user_id, tanggal_pengajuan, nama_peminta, kategori_pemohon, lokasi_pelayanan, keluhan, catatan_obat_user, jenis_identitas, nomor_identitas, ktp_file, ktp_original_name, ktp_mime, status)
             VALUES
              (:kode, :uid, :tgl, :nama, :kat, :lok, :keluhan, :catatan, :jenis, :nomor, :file, :ori, :mime, :status)'
        );

        $jenisIdentitasProfil = trim((string) ($profile['jenis_identitas'] ?? ''));
        if ($jenisIdentitasProfil === '') {
            $jenisIdentitasProfil = 'KTP';
        }

        $savedKode = null;
        $lastEx = null;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $kode = generate_kode('REQ');
            try {
                $ins->execute([
                    ':kode' => $kode,
                    ':uid' => $uid,
                    ':tgl' => date('Y-m-d'),
                    ':nama' => $profile['nama_lengkap'],
                    ':kat' => $profile['kategori_pemohon'] ?: 'Umum',
                    ':lok' => $form['lokasi_pelayanan'],
                    ':keluhan' => $form['keluhan'],
                    ':catatan' => $form['catatan_obat_user'] !== '' ? $form['catatan_obat_user'] : null,
                    ':jenis' => $jenisIdentitasProfil,
                    ':nomor' => $profile['nomor_identitas'] ?: null,
                    ':file' => $profile['identitas_file'] ?? null,
                    ':ori' => $profile['identitas_original_name'] ?? null,
                    ':mime' => $profile['identitas_mime'] ?? null,
                    ':status' => 'menunggu',
                ]);
                $savedKode = $kode;
                break;
            } catch (PDOException $ex) {
                $lastEx = $ex;
                if ((string) $ex->getCode() !== '23000') {
                    break;
                }
            }
        }

        if ($savedKode !== null) {
            set_flash('success', 'Pengajuan obat (' . $savedKode . ') berhasil dikirim dan menunggu verifikasi petugas.');
            header('Location: user_dashboard.php');
            exit;
        }

        if ($lastEx !== null) {
            $errors[] = format_server_error('Gagal mengirim pengajuan obat. Silakan coba lagi.', $lastEx, 'BKK Pengajuan');
        }
    }
}

require_once __DIR__ . '/includes/user_header.php';
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Formulir Permintaan Obat</h2>
      <p class="card-subtitle">Cukup tuliskan keluhan Anda. Data diri dan KTP diambil otomatis dari akun Anda.</p>
    </div>
    <a href="user_dashboard.php" class="btn btn-outline btn-sm">Kembali</a>
  </div>

  <div class="card-body">
    <div style="background: #F8FAFC; border: 1px solid #DCE4EE; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
      <div style="font-size: 0.9rem; color: #334155;">
        <strong><?= e($profile['nama_lengkap']) ?></strong>
        &bull; NIK: <strong><?= e(mask_nik((string) ($profile['nomor_identitas'] ?? ''))) ?></strong>
        &bull; HP: <?= e($profile['no_hp'] ?: '-') ?>
      </div>
      <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
        <?php if (!empty($profile['identitas_file'])): ?>
          <span class="badge badge-success">KTP Tersimpan &amp; Terlindungi</span>
        <?php else: ?>
          <a href="user_profil.php" class="badge badge-warning">KTP Belum Diunggah &rarr;</a>
        <?php endif; ?>
      </div>
    </div>

    <?php if (empty($profile['identitas_file'])): ?>
      <div class="alert alert-info" role="alert">
        <div>
          <strong>Catatan SOP Identitas:</strong> Anda tetap dapat mengirim pengajuan obat meskipun foto KTP belum diunggah. Mohon <strong>bawa dan tunjukkan KTP fisik</strong> kepada petugas loket saat pengambilan obat (atau <a href="user_profil.php" style="font-weight: 700; text-decoration: underline;">unggah di Profil &amp; KTP</a>).
        </div>
      </div>
    <?php endif; ?>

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

    <form action="pengajuan_tambah.php" method="post">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="lokasi_pelayanan" class="form-label">Lokasi Pengambilan Obat / Wilker <span class="required-star">*</span></label>
        <select id="lokasi_pelayanan" name="lokasi_pelayanan" class="form-control" required>
          <?php foreach ($lokasiList as $lok): ?>
            <option value="<?= e($lok) ?>" <?= $form['lokasi_pelayanan'] === $lok ? 'selected' : '' ?>>
              <?= e($lok) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="keluhan" class="form-label">Keluhan Medis yang Dialami <span class="required-star">*</span></label>
        <div class="keluhan-chips" aria-label="Pilihan keluhan cepat">
          <?php
          $quickChips = ['Demam', 'Sakit Kepala', 'Mual / Maag', 'Diare', 'Flu / Batuk', 'Gatal / Alergi', 'Pegal / Nyeri Otot', 'Luka Ringan', 'Mabuk Perjalanan'];
          foreach ($quickChips as $chip):
          ?>
            <button type="button" class="keluhan-chip" data-keluhan-chip="<?= e($chip) ?>">+ <?= e($chip) ?></button>
          <?php endforeach; ?>
        </div>
        <textarea
          id="keluhan"
          name="keluhan"
          class="form-control"
          placeholder="Klik pilihan cepat di atas atau tuliskan keluhan yang sedang Anda rasakan..."
          required
          autofocus
        ><?= e($form['keluhan']) ?></textarea>
      </div>

      <div class="form-group">
        <label for="catatan_obat_user" class="form-label">Obat yang Dibutuhkan (Opsional)</label>
        <input
          type="text"
          id="catatan_obat_user"
          name="catatan_obat_user"
          class="form-control"
          placeholder="Contoh: Paracetamol / obat maag (boleh dikosongkan)"
          value="<?= e($form['catatan_obat_user']) ?>"
          maxlength="255"
        >
      </div>

      <div class="form-actions">
        <a href="user_dashboard.php" class="btn btn-outline">Batal</a>
        <button type="submit" class="btn btn-primary">Kirim Pengajuan Obat</button>
      </div>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/user_footer.php'; ?>
