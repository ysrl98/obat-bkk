<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in() || !validate_active_session() || !is_staff()) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([]);
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$pdo = get_db();

if ($q === '') {
    $stmt = $pdo->query('SELECT DISTINCT nama_obat FROM pengeluaran_obat ORDER BY nama_obat ASC LIMIT 20');
    $items = $stmt->fetchAll(PDO::FETCH_COLUMN);
} else {
    $stmt = $pdo->prepare('SELECT DISTINCT nama_obat FROM pengeluaran_obat WHERE nama_obat LIKE :q ORDER BY nama_obat ASC LIMIT 20');
    $stmt->execute([':q' => '%' . $q . '%']);
    $items = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($items, JSON_UNESCAPED_UNICODE);
exit;
