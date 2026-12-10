<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || !validate_active_session() || !is_staff()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'found' => false, 'message' => 'Akses ditolak.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawNik = trim((string) ($_GET['nik'] ?? ''));
$nik = preg_replace('/\D/', '', $rawNik) ?? '';

if (!preg_match('/^\d{16}$/', $nik)) {
    echo json_encode([
        'ok' => false,
        'found' => false,
        'message' => 'Masukkan 16 digit NIK KTP untuk mencari akun pemohon terdaftar.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT id, nama_lengkap, kategori_pemohon, jenis_identitas, nomor_identitas, no_hp
         FROM users
         WHERE role = 'user' AND nomor_identitas = :nik
         LIMIT 1"
    );
    $stmt->execute([':nik' => $nik]);
    $userRow = $stmt->fetch();

    if (!$userRow) {
        echo json_encode([
            'ok' => true,
            'found' => false,
            'message' => 'NIK ' . $nik . ' belum terdaftar di Portal Pemohon. Anda tetap aman melanjutkan input sebagai pasien walk-in (non-terdaftar).',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'found' => true,
        'user' => [
            'id' => (int) $userRow['id'],
            'nama_lengkap' => (string) $userRow['nama_lengkap'],
            'kategori_pemohon' => (string) ($userRow['kategori_pemohon'] ?: 'Umum'),
            'jenis_identitas' => (string) ($userRow['jenis_identitas'] ?: 'KTP'),
            'nomor_identitas' => (string) $userRow['nomor_identitas'],
            'no_hp' => (string) ($userRow['no_hp'] ?? ''),
        ],
        'message' => 'Akun terdaftar ditemukan: ' . $userRow['nama_lengkap'] . '. Transaksi akan otomatis ditautkan ke Riwayat Saya pemohon.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $t) {
    error_log('[BKK User Lookup Error] ' . $t->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'found' => false,
        'message' => 'Terjadi gangguan saat mencari data NIK.',
    ], JSON_UNESCAPED_UNICODE);
}
exit;
