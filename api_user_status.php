<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in() || !validate_active_session() || user_role() !== 'user') {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

$uid = (int) (current_user()['id'] ?? 0);
$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, status, updated_at FROM pengajuan_obat WHERE user_id = :uid ORDER BY tanggal_pengajuan DESC, id DESC LIMIT 30');
$stmt->execute([':uid' => $uid]);
$rows = $stmt->fetchAll();

$parts = [];
foreach ($rows as $r) {
    $parts[] = $r['id'] . ':' . $r['status'] . ':' . $r['updated_at'];
}
$sig = sha1(implode('|', $parts));

echo json_encode([
    'ok' => true,
    'signature' => $sig,
    'count' => count($rows),
]);
exit;
