<?php
declare(strict_types=1);

define('KTP_UPLOAD_DIR', __DIR__ . '/../uploads/ktp');
define('KTP_MAX_SIZE', 5 * 1024 * 1024); // 5 MB

/**
 * Escape string untuk output HTML yang aman dari XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Menyamarkan sebagian digit NIK untuk privasi di tampilan portal user (contoh: 630104******0001).
 */
function mask_nik(?string $nik): string
{
    $clean = trim((string) ($nik ?? ''));
    if ($clean === '') {
        return '-';
    }
    $len = strlen($clean);
    if ($len <= 8) {
        return str_repeat('*', $len);
    }
    if ($len <= 10) {
        return substr($clean, 0, 3) . str_repeat('*', $len - 6) . substr($clean, -3);
    }
    return substr($clean, 0, 6) . str_repeat('*', $len - 10) . substr($clean, -4);
}

/**
 * Menghitung panjang karakter string secara aman (UTF-8).
 */
function str_len_utf8(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/**
 * Mendeteksi apakah request POST melampaui batas post_max_size PHP
 * sehingga $_POST dan $_FILES menjadi kosong.
 */
function is_post_size_exceeded(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return false;
    }
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    return $contentLength > 0 && empty($_POST) && empty($_FILES);
}

/**
 * Mencatat detail error server ke error_log dan mengembalikan pesan aman untuk pengguna.
 * Di mode production, detail pesan SQL/exception disembunyikan.
 */
function format_server_error(string $publicMessage, Throwable $t, string $context = 'BKK'): string
{
    error_log("[{$context}] " . $t->getMessage());
    if (defined('APP_ENV') && APP_ENV !== 'production') {
        return $publicMessage . ' (' . $t->getMessage() . ')';
    }
    return $publicMessage;
}

/**
 * Mencari ID akun user (role = 'user') berdasarkan nomor NIK 16 digit.
 * Mengembalikan null bila identitas bukan NIK 16 digit atau pasien belum terdaftar (walk-in).
 */
function find_user_id_by_nik(PDO $pdo, string $jenisIdentitas, ?string $nomorIdentitas): ?int
{
    $raw = trim((string) ($nomorIdentitas ?? ''));
    if ($raw === '') {
        return null;
    }
    $digits = preg_replace('/\D/', '', $raw) ?? '';
    if (!preg_match('/^\d{16}$/', $digits)) {
        return null;
    }
    if (strcasecmp(trim($jenisIdentitas), 'KTP') !== 0 && $raw !== $digits) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'user' AND nomor_identitas = :nik LIMIT 1");
    $stmt->execute([':nik' => $digits]);
    $foundId = $stmt->fetchColumn();

    return $foundId !== false ? (int) $foundId : null;
}

/**
 * Menautkan riwayat pengeluaran_obat lama (walk-in, user_id IS NULL) milik NIK yang baru mendaftar.
 */
function backfill_pengeluaran_user_by_nik(PDO $pdo, int $userId, string $nik): int
{
    $digits = preg_replace('/\D/', '', $nik) ?? '';
    if ($userId <= 0 || !preg_match('/^\d{16}$/', $digits)) {
        return 0;
    }

    $stmt = $pdo->prepare(
        "UPDATE pengeluaran_obat
         SET user_id = :uid
         WHERE user_id IS NULL
           AND (nomor_identitas = :nik1 OR REPLACE(REPLACE(TRIM(nomor_identitas), ' ', ''), '-', '') = :nik2)"
    );
    $stmt->execute([
        ':uid' => $userId,
        ':nik1' => $digits,
        ':nik2' => $digits,
    ]);

    return $stmt->rowCount();
}

/**
 * Mengembalikan path aset lokal dengan query versi berbasis filemtime agar cache browser selalu segar.
 */
function asset_url(string $relativePath): string
{
    $clean = ltrim($relativePath, '/');
    $fullPath = __DIR__ . '/../' . $clean;
    $mtime = @filemtime($fullPath);
    if ($mtime !== false) {
        return $clean . '?v=' . $mtime;
    }

    return $clean;
}

/**
 * Daftar pilihan standar satuan obat.
 *
 * @return string[]
 */
function satuan_options(): array
{
    return [
        'Tablet',
        'Kapsul',
        'Strip',
        'Botol',
        'Tube',
        'Sachet',
        'Ampul',
        'Vial',
        'Box',
        'Pcs',
    ];
}

/**
 * Daftar pilihan jenis identitas pasien/pemohon di BKK.
 *
 * @return string[]
 */
function jenis_identitas_options(): array
{
    return [
        'KTP',
        'Paspor',
        'Buku Pelaut (Seaman Book)',
        'SIM',
        'Kartu Pegawai / ID Card',
        'KIA / Kartu Pelajar',
        'Kartu Keluarga (KK)',
    ];
}

/**
 * Daftar pilihan kategori pemohon obat.
 *
 * @return string[]
 */
function kategori_pemohon_options(): array
{
    return [
        'Penumpang',
        'ABK / Pelaut',
        'Pegawai',
        'Umum',
    ];
}

/**
 * Daftar pilihan lokasi pelayanan / wilayah kerja (wilker) BKK Banjarmasin.
 *
 * @return string[]
 */
function lokasi_pelayanan_options(): array
{
    return [
        'Kantor Induk BKK Banjarmasin',
        'Pelabuhan Trisakti',
        'Bandara Syamsudin Noor',
        'Wilayah Kerja Lainnya',
    ];
}

/**
 * Format tanggal YYYY-MM-DD ke format Bahasa Indonesia (contoh: Kamis, 03 Desember 2026).
 */
function format_tanggal_indonesia(?string $dateYmd, bool $withDay = true): string
{
    if ($dateYmd === null || trim($dateYmd) === '') {
        return '-';
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr(trim($dateYmd), 0, 10));
    if (!$dt) {
        return e($dateYmd);
    }

    $hariMap = [
        'Sun' => 'Minggu',
        'Mon' => 'Senin',
        'Tue' => 'Selasa',
        'Wed' => 'Rabu',
        'Thu' => 'Kamis',
        'Fri' => 'Jumat',
        'Sat' => 'Sabtu',
    ];

    $bulanMap = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $hari = $hariMap[$dt->format('D')] ?? '';
    $tanggal = $dt->format('d');
    $bulan = $bulanMap[(int) $dt->format('n')] ?? $dt->format('m');
    $tahun = $dt->format('Y');

    if ($withDay && $hari !== '') {
        return "{$hari}, {$tanggal} {$bulan} {$tahun}";
    }

    return "{$tanggal} {$bulan} {$tahun}";
}

/**
 * Mengambil atau membuat token CSRF pada sesi aktif.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan tag input hidden CSRF siap pakai di dalam form.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memvalidasi token CSRF dari request POST.
 */
function verify_csrf(?string $token): bool
{
    if (!isset($_SESSION['csrf_token']) || $token === null || $token === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Menyimpan pesan flash untuk ditampilkan setelah redirect.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan flash dari sesi.
 *
 * @return array{type: string, message: string}|null
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Mendeteksi MIME type file upload secara aman dengan fallback jika fileinfo tidak aktif.
 */
function detect_uploaded_mime(string $tmpPath, string $ext): ?string
{
    $finfoMime = null;
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $tmpPath);
            finfo_close($finfo);
            if (is_string($mime) && $mime !== '') {
                $finfoMime = strtolower(trim($mime));
                if (!in_array($finfoMime, ['application/octet-stream', 'application/x-empty', 'binary/octet-stream'], true)) {
                    return $finfoMime;
                }
            }
        }
    }

    if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        $info = @getimagesize($tmpPath);
        if (is_array($info) && !empty($info['mime'])) {
            return strtolower(trim((string) $info['mime']));
        }
    }

    if ($ext === 'pdf') {
        $fh = @fopen($tmpPath, 'rb');
        if ($fh !== false) {
            $header = fread($fh, 5);
            fclose($fh);
            if ($header === '%PDF-') {
                return 'application/pdf';
            }
        }
    }

    return null;
}

/**
 * Memproses upload file identitas pasien (KTP, Paspor, Buku Pelaut, SIM, dll): jpg, jpeg, png, atau pdf (maks 5 MB).
 *
 * @return array{ok: bool, error: ?string, filename: ?string, original_name: ?string, mime: ?string}
 */
function handle_ktp_upload(array $file): array
{
    $errorCode = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return [
            'ok' => true,
            'error' => null,
            'filename' => null,
            'original_name' => null,
            'mime' => null,
        ];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Ukuran file identitas pasien melebihi batas konfigurasi server PHP.',
            UPLOAD_ERR_FORM_SIZE => 'Ukuran file identitas pasien melebihi batas yang diperbolehkan.',
            UPLOAD_ERR_PARTIAL => 'File identitas pasien hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara upload tidak ditemukan di server.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file identitas pasien ke disk server.',
            UPLOAD_ERR_EXTENSION => 'Proses upload dihentikan oleh ekstensi PHP.',
        ];
        return [
            'ok' => false,
            'error' => $messages[$errorCode] ?? 'Terjadi kesalahan saat mengunggah file identitas pasien.',
            'filename' => null,
            'original_name' => null,
            'mime' => null,
        ];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    $originalName = basename((string) ($file['name'] ?? ''));
    $size = (int) ($file['size'] ?? 0);

    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return [
            'ok' => false,
            'error' => 'File identitas pasien tidak valid.',
            'filename' => null,
            'original_name' => null,
            'mime' => null,
        ];
    }

    if ($size <= 0 || $size > KTP_MAX_SIZE) {
        return [
            'ok' => false,
            'error' => 'Ukuran file identitas pasien maksimal 5 MB.',
            'filename' => null,
            'original_name' => null,
            'mime' => null,
        ];
    }

    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($ext, $allowedExts, true)) {
        return [
            'ok' => false,
            'error' => 'Format file identitas pasien harus berupa .jpg, .jpeg, .png, atau .pdf.',
            'filename' => null,
            'original_name' => null,
            'mime' => null,
        ];
    }

    $mime = detect_uploaded_mime($tmpPath, $ext);
    $allowedMimes = [
        'image/jpeg',
        'image/jpg',
        'image/pjpeg',
        'image/png',
        'image/x-png',
        'application/pdf',
        'application/x-pdf',
    ];
    if ($mime === null || !in_array($mime, $allowedMimes, true)) {
        return [
            'ok' => false,
            'error' => 'Isi file identitas pasien tidak sesuai dengan format gambar (JPG/PNG) atau PDF yang valid.',
            'filename' => null,
            'original_name' => null,
            'mime' => null,
        ];
    }

    if ($mime === 'image/pjpeg' || $mime === 'image/jpg') {
        $mime = 'image/jpeg';
    } elseif ($mime === 'image/x-png') {
        $mime = 'image/png';
    } elseif ($mime === 'application/x-pdf') {
        $mime = 'application/pdf';
    }

    if (!is_dir(KTP_UPLOAD_DIR)) {
        @mkdir(KTP_UPLOAD_DIR, 0755, true);
    }

    $newFilename = sprintf('identitas_%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(4)), $ext);
    $destPath = KTP_UPLOAD_DIR . DIRECTORY_SEPARATOR . $newFilename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return [
            'ok' => false,
            'error' => 'Gagal menyimpan file identitas pasien ke folder uploads/ktp.',
            'filename' => null,
            'original_name' => null,
            'mime' => null,
        ];
    }

    return [
        'ok' => true,
        'error' => null,
        'filename' => $newFilename,
        'original_name' => $originalName,
        'mime' => $mime,
    ];
}

/**
 * Menghapus file KTP dari folder penyimpanan secara aman.
 */
function delete_ktp_file(?string $filename): void
{
    if ($filename === null || trim($filename) === '') {
        return;
    }

    $safeName = basename($filename);
    $path = KTP_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Menghapus file lampiran identitas hanya jika tidak lagi dipakai oleh tabel users, pengajuan_obat, maupun pengeluaran_obat.
 */
function delete_ktp_file_if_unused(PDO $pdo, ?string $filename): void
{
    if ($filename === null || trim($filename) === '') {
        return;
    }

    $safeName = basename($filename);
    $stmt1 = $pdo->prepare('SELECT COUNT(*) FROM pengeluaran_obat WHERE ktp_file = :f');
    $stmt1->execute([':f' => $safeName]);
    $c1 = (int) $stmt1->fetchColumn();

    $stmt2 = $pdo->prepare('SELECT COUNT(*) FROM pengajuan_obat WHERE ktp_file = :f');
    $stmt2->execute([':f' => $safeName]);
    $c2 = (int) $stmt2->fetchColumn();

    $stmt3 = $pdo->prepare('SELECT COUNT(*) FROM users WHERE identitas_file = :f');
    $stmt3->execute([':f' => $safeName]);
    $c3 = (int) $stmt3->fetchColumn();

    if ($c1 === 0 && $c2 === 0 && $c3 === 0) {
        delete_ktp_file($safeName);
    }
}

/**
 * Menghasilkan kode transaksi/pengajuan unik (contoh: REQ-20261204-A1B2).
 */
function generate_kode(string $prefix): string
{
    return strtoupper($prefix) . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Mengembalikan label & kelas badge CSS untuk status pengajuan obat.
 *
 * @return array{label: string, badgeClass: string}
 */
function status_pengajuan_meta(string $status): array
{
    $map = [
        'menunggu' => ['label' => 'Menunggu Verifikasi', 'badgeClass' => 'badge-warning'],
        'disetujui' => ['label' => 'Disetujui / Siap Diambil', 'badgeClass' => 'badge-info'],
        'selesai' => ['label' => 'Selesai (Diserahkan)', 'badgeClass' => 'badge-success'],
        'ditolak' => ['label' => 'Ditolak', 'badgeClass' => 'badge-danger'],
    ];

    return $map[$status] ?? ['label' => ucfirst($status), 'badgeClass' => 'badge-muted'];
}

/**
 * Mengonversi nomor HP Indonesia menjadi format WhatsApp internasional (628...).
 */
function format_wa_phone(?string $phone): ?string
{
    $digits = preg_replace('/\D/', '', (string) ($phone ?? '')) ?? '';
    if (strlen($digits) < 8) {
        return null;
    }
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    } elseif (strpos($digits, '8') === 0) {
        $digits = '62' . $digits;
    }
    return $digits;
}

/**
 * Membangun tautan WhatsApp (wa.me) untuk memberi tahu pemohon mengenai status pengajuannya.
 */
function build_wa_notify_url(?string $phone, string $message): ?string
{
    $waPhone = format_wa_phone($phone);
    if ($waPhone === null) {
        return null;
    }
    return 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($message);
}

/**
 * Rate limiting login berbasis file sementara per IP & scope (maks 5x gagal / 10 menit).
 *
 * @return array{blocked: bool, wait_minutes: int}
 */
function check_login_rate_limit(string $scope, int $maxAttempts = 5, int $windowSeconds = 600): array
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bkk_rl_' . md5($scope . '|' . $ip) . '.json';
    if (!is_file($file)) {
        return ['blocked' => false, 'wait_minutes' => 0];
    }

    $data = json_decode((string) @file_get_contents($file), true);
    if (!is_array($data)) {
        return ['blocked' => false, 'wait_minutes' => 0];
    }

    $now = time();
    $attempts = array_values(array_filter(
        (array) ($data['attempts'] ?? []),
        static fn ($ts) => is_int($ts) && ($now - $ts) < $windowSeconds
    ));

    if (count($attempts) >= $maxAttempts) {
        $oldest = (int) min($attempts);
        $remainSec = max(1, $windowSeconds - ($now - $oldest));
        return ['blocked' => true, 'wait_minutes' => (int) ceil($remainSec / 60)];
    }

    return ['blocked' => false, 'wait_minutes' => 0];
}

/**
 * Mencatat 1 kegagalan login untuk rate limiting.
 */
function record_login_failure(string $scope, int $windowSeconds = 600): void
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bkk_rl_' . md5($scope . '|' . $ip) . '.json';
    $now = time();
    $attempts = [];

    if (is_file($file)) {
        $data = json_decode((string) @file_get_contents($file), true);
        if (is_array($data) && isset($data['attempts']) && is_array($data['attempts'])) {
            $attempts = array_values(array_filter(
                $data['attempts'],
                static fn ($ts) => is_int($ts) && ($now - $ts) < $windowSeconds
            ));
        }
    }

    $attempts[] = $now;
    @file_put_contents($file, json_encode(['attempts' => $attempts]), LOCK_EX);
}

/**
 * Menghapus catatan kegagalan login setelah berhasil masuk.
 */
function clear_login_failures(string $scope): void
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bkk_rl_' . md5($scope . '|' . $ip) . '.json';
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Membangun kondisi WHERE dan parameter PDO untuk filter pencarian riwayat & laporan.
 *
 * @return array{whereSql: string, params: array<string, string>, filters: array<string, string>}
 */
function build_riwayat_filters(array $query): array
{
    $q = trim((string) ($query['q'] ?? ''));
    $tanggalMulai = trim((string) ($query['tanggal_mulai'] ?? ''));
    $tanggalSelesai = trim((string) ($query['tanggal_selesai'] ?? ''));
    $kategori = trim((string) ($query['kategori'] ?? ''));
    $lokasi = trim((string) ($query['lokasi'] ?? ''));

    $conditions = [];
    $params = [];

    if ($q !== '') {
        $conditions[] = '(kode_kunjungan LIKE :q7 OR nama_peminta LIKE :q1 OR nama_obat LIKE :q2 OR keluhan LIKE :q3 OR nama_pemberi LIKE :q4 OR nomor_identitas LIKE :q5 OR jenis_identitas LIKE :q6)';
        $likeVal = '%' . $q . '%';
        $params[':q1'] = $likeVal;
        $params[':q2'] = $likeVal;
        $params[':q3'] = $likeVal;
        $params[':q4'] = $likeVal;
        $params[':q5'] = $likeVal;
        $params[':q6'] = $likeVal;
        $params[':q7'] = $likeVal;
    }

    if ($tanggalMulai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) {
        $conditions[] = 'tanggal_pengeluaran >= :tgl_mulai';
        $params[':tgl_mulai'] = $tanggalMulai;
    } else {
        $tanggalMulai = '';
    }

    if ($tanggalSelesai !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
        $conditions[] = 'tanggal_pengeluaran <= :tgl_selesai';
        $params[':tgl_selesai'] = $tanggalSelesai;
    } else {
        $tanggalSelesai = '';
    }

    if ($kategori !== '' && in_array($kategori, kategori_pemohon_options(), true)) {
        $conditions[] = 'kategori_pemohon = :kategori';
        $params[':kategori'] = $kategori;
    } else {
        $kategori = '';
    }

    if ($lokasi !== '' && in_array($lokasi, lokasi_pelayanan_options(), true)) {
        $conditions[] = 'lokasi_pelayanan = :lokasi';
        $params[':lokasi'] = $lokasi;
    } else {
        $lokasi = '';
    }

    $whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

    return [
        'whereSql' => $whereSql,
        'params' => $params,
        'filters' => [
            'q' => $q,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'kategori' => $kategori,
            'lokasi' => $lokasi,
        ],
    ];
}
