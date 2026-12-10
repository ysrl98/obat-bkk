<?php
declare(strict_types=1);

require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$wasUser = (user_role() === 'user');
$fallbackHome = $wasUser ? 'user_dashboard.php' : 'index.php';
$loginTarget = $wasUser ? 'user_login.php' : 'login.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    if (!verify_csrf($token)) {
        set_flash('error', 'Permintaan keluar tidak valid.');
        header('Location: ' . $fallbackHome);
        exit;
    }
}

logout_user();
session_start();
session_regenerate_id(true);
set_flash('info', 'Anda telah keluar dari sistem.');
header('Location: ' . $loginTarget);
exit;
