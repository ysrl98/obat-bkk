<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

// Demi privasi dokumen identitas (karena pemohon login hanya dengan NIK),
// file mentah KTP hanya dapat dilihat/diunduh oleh Petugas & Admin.
require_role(['admin', 'petugas']);

$type = (string) ($_GET['type'] ?? 'pengeluaran');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0 || !in_array($type, ['pengeluaran', 'pengajuan', 'user'], true)) {
    http_response_code(404);
    exit('Lampiran identitas pasien tidak ditemukan.');
}

$pdo = get_db();

$file = null;
$originalName = null;
$mime = null;

if ($type === 'pengeluaran') {
    $stmt = $pdo->prepare('SELECT ktp_file, ktp_original_name, ktp_mime FROM pengeluaran_obat WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if ($row) {
        $file = $row['ktp_file'];
        $originalName = $row['ktp_original_name'];
        $mime = $row['ktp_mime'];
    }
} elseif ($type === 'pengajuan') {
    $stmt = $pdo->prepare('SELECT ktp_file, ktp_original_name, ktp_mime FROM pengajuan_obat WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if ($row) {
        $file = $row['ktp_file'];
        $originalName = $row['ktp_original_name'];
        $mime = $row['ktp_mime'];
    }
} else {
    $stmt = $pdo->prepare('SELECT identitas_file, identitas_original_name, identitas_mime FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if ($row) {
        $file = $row['identitas_file'];
        $originalName = $row['identitas_original_name'];
        $mime = $row['identitas_mime'];
    }
}

if (empty($file)) {
    http_response_code(404);
    exit('Data ini tidak memiliki lampiran identitas pasien.');
}

$safeFile = basename((string) $file);
$fullPath = KTP_UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeFile;

if (!is_file($fullPath)) {
    http_response_code(404);
    exit('File lampiran identitas pasien tidak ditemukan di server.');
}

$mimeStr = (string) ($mime ?? '');
$allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
if (!in_array($mimeStr, $allowedMimes, true)) {
    $ext = strtolower(pathinfo($safeFile, PATHINFO_EXTENSION));
    $mimeMap = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
    ];
    $mimeStr = $mimeMap[$ext] ?? 'application/octet-stream';
}

$downloadName = basename((string) ($originalName ?: $safeFile));
$downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName) ?: $safeFile;
$disposition = isset($_GET['download']) && $_GET['download'] === '1' ? 'attachment' : 'inline';

header('Content-Type: ' . $mimeStr);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: ' . $disposition . '; filename="' . $downloadName . '"');
readfile($fullPath);
exit;
