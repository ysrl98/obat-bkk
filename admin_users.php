<?php
declare(strict_types=1);

$pageTitle = 'Kelola Akun Pengguna';
$activeMenu = 'admin_users';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_role(['admin']);
$user = current_user();

$pdo = get_db();
$currAdminId = (int) ($user['id'] ?? 0);
$allowedRoles = ['admin', 'petugas', 'user'];
$createErrors = [];
$newForm = [
    'username' => '',
    'nama_lengkap' => '',
    'role' => 'petugas',
    'no_hp' => '',
    'tanggal_lahir' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf($token)) {
        set_flash('error', 'Token keamanan tidak valid.');
        header('Location: admin_users.php');
        exit;
    }

    if ($action === 'create_user') {
        $newForm['username'] = trim((string) ($_POST['username'] ?? ''));
        $newForm['nama_lengkap'] = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $newForm['role'] = trim((string) ($_POST['role'] ?? 'petugas'));
        $newForm['no_hp'] = trim((string) ($_POST['no_hp'] ?? ''));
        $newForm['tanggal_lahir'] = trim((string) ($_POST['tanggal_lahir'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');

        $namaLen = str_len_utf8($newForm['nama_lengkap']);
        if ($newForm['nama_lengkap'] === '' || $namaLen < 3 || $namaLen > 100) {
            $createErrors[] = 'Nama lengkap wajib diisi (3–100 karakter).';
        }
        if (!in_array($newForm['role'], $allowedRoles, true)) {
            $createErrors[] = 'Role pengguna tidak valid.';
        }
        if ($newForm['no_hp'] !== '' && str_len_utf8($newForm['no_hp']) > 30) {
            $createErrors[] = 'No. HP maksimal 30 karakter.';
        }

        $isUserRole = ($newForm['role'] === 'user');
        if ($isUserRole) {
            $nikClean = preg_replace('/\D/', '', $newForm['username']) ?? '';
            if (!preg_match('/^\d{16}$/', $nikClean)) {
                $createErrors[] = 'Untuk peran Pemohon/User, kolom Username / NIK harus diisi tepat 16 digit NIK KTP.';
            } else {
                $newForm['username'] = $nikClean;
            }
            $dtLahir = DateTimeImmutable::createFromFormat('Y-m-d', $newForm['tanggal_lahir']);
            if (!$dtLahir || $dtLahir->format('Y-m-d') !== $newForm['tanggal_lahir']) {
                $createErrors[] = 'Untuk peran Pemohon/User, Tanggal Lahir wajib diisi dengan format yang valid.';
            } elseif ($newForm['tanggal_lahir'] > date('Y-m-d')) {
                $createErrors[] = 'Tanggal Lahir tidak boleh melebihi tanggal hari ini.';
            }
        } else {
            if (!preg_match('/^[a-zA-Z0-9._-]{4,50}$/', $newForm['username'])) {
                $createErrors[] = 'Username harus 4–50 karakter tanpa spasi.';
            }
            if (strlen($pass) < 6) {
                $createErrors[] = 'Kata sandi minimal 6 karakter untuk akun Admin/Petugas.';
            }
            if ($newForm['tanggal_lahir'] !== '') {
                $dtLahir = DateTimeImmutable::createFromFormat('Y-m-d', $newForm['tanggal_lahir']);
                if (!$dtLahir || $dtLahir->format('Y-m-d') !== $newForm['tanggal_lahir'] || $newForm['tanggal_lahir'] > date('Y-m-d')) {
                    $createErrors[] = 'Format Tanggal Lahir tidak valid.';
                }
            }
        }

        if (empty($createErrors)) {
            $chk = $pdo->prepare('SELECT id FROM users WHERE username = :u OR (:is_u = 1 AND nomor_identitas = :nik) LIMIT 1');
            $chk->execute([
                ':u' => $newForm['username'],
                ':is_u' => $isUserRole ? 1 : 0,
                ':nik' => $newForm['username'],
            ]);
            if ($chk->fetch()) {
                $createErrors[] = ($isUserRole ? 'NIK' : 'Username') . ' "' . $newForm['username'] . '" sudah terdaftar.';
            } else {
                $finalPassHash = $isUserRole
                    ? password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT)
                    : password_hash($pass, PASSWORD_BCRYPT);

                $ins = $pdo->prepare(
                    'INSERT INTO users (username, password_hash, nama_lengkap, tanggal_lahir, role, no_hp, kategori_pemohon, jenis_identitas, nomor_identitas)
                     VALUES (:u, :h, :n, :tgl, :r, :hp, :kat, :jid, :nid)'
                );
                $ins->execute([
                    ':u' => $newForm['username'],
                    ':h' => $finalPassHash,
                    ':n' => $newForm['nama_lengkap'],
                    ':tgl' => $newForm['tanggal_lahir'] !== '' ? $newForm['tanggal_lahir'] : null,
                    ':r' => $newForm['role'],
                    ':hp' => $newForm['no_hp'] !== '' ? $newForm['no_hp'] : null,
                    ':kat' => $isUserRole ? 'Umum' : 'Pegawai',
                    ':jid' => $isUserRole ? 'KTP' : 'Kartu Pegawai / ID Card',
                    ':nid' => $isUserRole ? $newForm['username'] : null,
                ]);
                $newUserId = (int) $pdo->lastInsertId();
                $linkedCount = 0;
                if ($isUserRole) {
                    $linkedCount = backfill_pengeluaran_user_by_nik($pdo, $newUserId, $newForm['username']);
                }
                $msg = 'Akun "' . $newForm['username'] . '" berhasil dibuat.';
                if ($linkedCount > 0) {
                    $msg .= ' (' . $linkedCount . ' riwayat pengeluaran obat walk-in otomatis ditautkan.)';
                }
                set_flash('success', $msg);
                header('Location: admin_users.php');
                exit;
            }
        }
    } elseif ($action === 'change_role') {
        $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $targetRole = trim((string) ($_POST['role'] ?? ''));
        if (!$targetId || !in_array($targetRole, $allowedRoles, true)) {
            set_flash('error', 'Permintaan ubah role tidak valid.');
        } elseif ($targetId === $currAdminId && $targetRole !== 'admin') {
            set_flash('error', 'Anda tidak dapat menurunkan role akun Anda sendiri.');
        } else {
            $tStmt = $pdo->prepare('SELECT username, nomor_identitas, tanggal_lahir FROM users WHERE id = :id LIMIT 1');
            $tStmt->execute([':id' => $targetId]);
            $tRow = $tStmt->fetch();
            if (!$tRow) {
                set_flash('error', 'Akun tidak ditemukan.');
            } elseif ($targetRole === 'user') {
                $nikTarget = preg_replace('/\D/', '', (string) ($tRow['nomor_identitas'] ?? '')) ?? '';
                if (!preg_match('/^\d{16}$/', $nikTarget) || empty($tRow['tanggal_lahir'])) {
                    set_flash('error', 'Gagal mengubah peran ke User: akun tersebut wajib memiliki NIK KTP 16 digit dan Tanggal Lahir yang valid terlebih dahulu.');
                } else {
                    $upd = $pdo->prepare("UPDATE users SET role = :r, jenis_identitas = 'KTP', nomor_identitas = :nik WHERE id = :id");
                    $upd->execute([':r' => $targetRole, ':nik' => $nikTarget, ':id' => $targetId]);
                    $linkedCount = backfill_pengeluaran_user_by_nik($pdo, $targetId, $nikTarget);
                    $msg = 'Peran pengguna berhasil diperbarui.';
                    if ($linkedCount > 0) {
                        $msg .= ' (' . $linkedCount . ' riwayat pengeluaran obat walk-in otomatis ditautkan.)';
                    }
                    set_flash('success', $msg);
                }
            } else {
                $upd = $pdo->prepare('UPDATE users SET role = :r WHERE id = :id');
                $upd->execute([':r' => $targetRole, ':id' => $targetId]);
                set_flash('success', 'Peran pengguna berhasil diperbarui.');
            }
        }
        header('Location: admin_users.php');
        exit;
    } elseif ($action === 'update_tgl_lahir') {
        $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $tglBaru = trim((string) ($_POST['tanggal_lahir'] ?? ''));
        $dtLahir = DateTimeImmutable::createFromFormat('Y-m-d', $tglBaru);
        if (!$targetId || !$dtLahir || $dtLahir->format('Y-m-d') !== $tglBaru || $tglBaru > date('Y-m-d')) {
            set_flash('error', 'Tanggal lahir tidak valid atau melebihi hari ini.');
        } else {
            $upd = $pdo->prepare('UPDATE users SET tanggal_lahir = :tgl WHERE id = :id');
            $upd->execute([':tgl' => $tglBaru, ':id' => $targetId]);
            set_flash('success', 'Tanggal lahir pengguna berhasil diperbarui.');
        }
        header('Location: admin_users.php');
        exit;
    } elseif ($action === 'reset_password') {
        $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $newPass = (string) ($_POST['new_password'] ?? '');
        if (!$targetId || strlen($newPass) < 6) {
            set_flash('error', 'Kata sandi baru minimal 6 karakter.');
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
            $upd->execute([':h' => password_hash($newPass, PASSWORD_BCRYPT), ':id' => $targetId]);
            set_flash('success', 'Kata sandi pengguna berhasil direset.');
        }
        header('Location: admin_users.php');
        exit;
    } elseif ($action === 'delete_user') {
        $targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        if (!$targetId || $targetId === $currAdminId) {
            set_flash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        } else {
            $sel = $pdo->prepare('SELECT username, identitas_file FROM users WHERE id = :id LIMIT 1');
            $sel->execute([':id' => $targetId]);
            $targetRow = $sel->fetch();
            if ($targetRow) {
                $cntPengajuanStmt = $pdo->prepare('SELECT COUNT(*) FROM pengajuan_obat WHERE user_id = :id');
                $cntPengajuanStmt->execute([':id' => $targetId]);
                $cntPengajuan = (int) $cntPengajuanStmt->fetchColumn();

                $cntPengeluaranStmt = $pdo->prepare('SELECT COUNT(*) FROM pengeluaran_obat WHERE user_id = :id');
                $cntPengeluaranStmt->execute([':id' => $targetId]);
                $cntPengeluaran = (int) $cntPengeluaranStmt->fetchColumn();

                if ($cntPengajuan > 0 || $cntPengeluaran > 0) {
                    set_flash(
                        'error',
                        'Akun "' . $targetRow['username'] . '" tidak dapat dihapus karena masih memiliki '
                        . $cntPengajuan . ' riwayat pengajuan obat dan ' . $cntPengeluaran
                        . ' riwayat pengeluaran obat. Arsip instansi harus tetap terjaga.'
                    );
                } else {
                    $del = $pdo->prepare('DELETE FROM users WHERE id = :id');
                    $del->execute([':id' => $targetId]);
                    delete_ktp_file_if_unused($pdo, $targetRow['identitas_file'] ?? null);
                    set_flash('success', 'Akun "' . $targetRow['username'] . '" berhasil dihapus.');
                }
            }
        }
        header('Location: admin_users.php');
        exit;
    }
}

$usersList = $pdo->query(
    'SELECT u.id, u.username, u.nama_lengkap, u.tanggal_lahir, u.role, u.no_hp, u.kategori_pemohon, u.jenis_identitas, u.nomor_identitas, u.identitas_file, u.identitas_mime, u.created_at,
            (SELECT COUNT(*) FROM pengajuan_obat p WHERE p.user_id = u.id) AS cnt_pengajuan,
            (SELECT COUNT(*) FROM pengeluaran_obat o WHERE o.user_id = u.id) AS cnt_pengeluaran
     FROM users u
     ORDER BY FIELD(u.role, "admin", "petugas", "user"), u.id ASC'
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="card">
  <div class="card-header">
    <div>
      <h2 class="card-title">Tambah Akun Baru</h2>
      <p class="card-subtitle">Buat akun Administrator, Petugas Apotek, atau Pemohon (User) baru.</p>
    </div>
  </div>
  <div class="card-body">
    <?php if (!empty($createErrors)): ?>
      <div class="alert alert-error" role="alert">
        <div>
          <strong>Gagal membuat akun:</strong>
          <ul>
            <?php foreach ($createErrors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    <?php endif; ?>

    <form action="admin_users.php" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_user">
      <div class="filter-grid">
        <div>
          <label for="new_nama" class="form-label">Nama Lengkap <span class="required-star">*</span></label>
          <input type="text" id="new_nama" name="nama_lengkap" class="form-control" value="<?= e($newForm['nama_lengkap']) ?>" required>
        </div>
        <div>
          <label for="new_username" class="form-label">Username / NIK (16 digit utk User) <span class="required-star">*</span></label>
          <input type="text" id="new_username" name="username" class="form-control" pattern="[A-Za-z0-9._-]{4,50}" placeholder="Username petugas atau 16 digit NIK" value="<?= e($newForm['username']) ?>" required>
        </div>
        <div>
          <label for="new_role" class="form-label">Peran (Role) <span class="required-star">*</span></label>
          <select id="new_role" name="role" class="form-control" required>
            <option value="petugas" <?= $newForm['role'] === 'petugas' ? 'selected' : '' ?>>Petugas Apotek</option>
            <option value="admin" <?= $newForm['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
            <option value="user" <?= $newForm['role'] === 'user' ? 'selected' : '' ?>>Pemohon / User (NIK)</option>
          </select>
        </div>
        <div>
          <label for="new_hp" class="form-label">No. HP (Opsional)</label>
          <input type="text" id="new_hp" name="no_hp" class="form-control" value="<?= e($newForm['no_hp']) ?>">
        </div>
        <div>
          <label for="new_tgl_lahir" class="form-label">Tanggal Lahir (Wajib utk User)</label>
          <input type="date" id="new_tgl_lahir" name="tanggal_lahir" class="form-control" max="<?= e(date('Y-m-d')) ?>" value="<?= e($newForm['tanggal_lahir']) ?>">
        </div>
        <div>
          <label for="new_pass" class="form-label">Kata Sandi (Admin/Petugas)</label>
          <input type="password" id="new_pass" name="password" class="form-control" minlength="6" placeholder="Kosongkan bila role User">
        </div>
        <div>
          <button type="submit" class="btn btn-primary">+ Tambah Akun</button>
        </div>
      </div>
    </form>
  </div>
</section>

<section class="card">
  <div class="card-header">
    <div>
      <h3 class="card-title">Daftar Seluruh Akun Terdaftar (<?= count($usersList) ?>)</h3>
      <p class="card-subtitle">Kelola role, reset kata sandi, atau hapus akun pengguna.</p>
    </div>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th>No</th>
          <th>Nama &amp; Username</th>
          <th>Kontak &amp; Identitas</th>
          <th>Peran (Role)</th>
          <th>Verifikasi / Reset Sandi</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php $no = 1; ?>
        <?php foreach ($usersList as $u): ?>
          <?php $uid = (int) $u['id']; ?>
          <tr>
            <td><?= $no++ ?></td>
            <td>
              <strong><?= e($u['nama_lengkap']) ?></strong>
              <div style="font-size: 0.82rem; color: #64748B;">@<?= e($u['username']) ?></div>
            </td>
            <td>
              <div style="font-size: 0.84rem;">
                <?= e($u['no_hp'] ?: '-') ?> &bull; <?= e($u['kategori_pemohon']) ?>
              </div>
              <div style="font-size: 0.8rem; color: #64748B;">
                <?= e($u['jenis_identitas']) ?><?= !empty($u['nomor_identitas']) ? ': ' . e($u['nomor_identitas']) : '' ?>
              </div>
              <?php if (!empty($u['identitas_file'])): ?>
                <button
                  type="button"
                  class="btn btn-outline btn-sm"
                  style="margin-top: 4px;"
                  data-ktp-modal
                  data-url="ktp_view.php?type=user&id=<?= $uid ?>"
                  data-download-url="ktp_view.php?type=user&id=<?= $uid ?>&download=1"
                  data-nama="<?= e($u['nama_lengkap']) ?>"
                  data-mime="<?= e((string) ($u['identitas_mime'] ?? '')) ?>"
                  data-jenis="<?= e($u['jenis_identitas']) ?>"
                >
                  Lihat KTP
                </button>
              <?php endif; ?>
            </td>
            <td>
              <form action="admin_users.php" method="post" style="display: flex; gap: 6px; align-items: center;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_role">
                <input type="hidden" name="user_id" value="<?= $uid ?>">
                <select name="role" class="form-control" style="padding: 5px 8px; font-size: 0.84rem; min-width: 120px;">
                  <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                  <option value="petugas" <?= $u['role'] === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                  <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
              </form>
            </td>
            <td>
              <?php if ($u['role'] === 'user'): ?>
                <form action="admin_users.php" method="post" style="display: flex; gap: 6px; align-items: center;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_tgl_lahir">
                  <input type="hidden" name="user_id" value="<?= $uid ?>">
                  <input type="date" name="tanggal_lahir" class="form-control" style="padding: 5px 8px; font-size: 0.82rem; min-width: 135px;" max="<?= e(date('Y-m-d')) ?>" value="<?= e((string) ($u['tanggal_lahir'] ?? '')) ?>" title="Tanggal Lahir (untuk login pemohon)" required>
                  <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                </form>
              <?php else: ?>
                <form action="admin_users.php" method="post" style="display: flex; gap: 6px; align-items: center;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="reset_password">
                  <input type="hidden" name="user_id" value="<?= $uid ?>">
                  <input type="password" name="new_password" class="form-control" style="padding: 5px 8px; font-size: 0.84rem; min-width: 130px;" placeholder="Sandi baru" minlength="6" required>
                  <button type="submit" class="btn btn-navy btn-sm">Reset</button>
                </form>
              <?php endif; ?>
            </td>
            <td>
              <?php
              $hasHistory = ((int) ($u['cnt_pengajuan'] ?? 0) > 0) || ((int) ($u['cnt_pengeluaran'] ?? 0) > 0);
              ?>
              <?php if ($uid === $currAdminId): ?>
                <span class="badge badge-tosca">Akun Aktif</span>
              <?php elseif ($hasHistory): ?>
                <span class="badge badge-muted" title="Memiliki <?= (int) $u['cnt_pengajuan'] ?> pengajuan &amp; <?= (int) $u['cnt_pengeluaran'] ?> pengeluaran obat. Tidak dapat dihapus demi arsip.">Arsip Dilindungi</span>
              <?php else: ?>
                <form action="admin_users.php" method="post" onsubmit="return confirm('Hapus akun @<?= e($u['username']) ?> secara permanen?');" style="margin: 0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_user">
                  <input type="hidden" name="user_id" value="<?= $uid ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
