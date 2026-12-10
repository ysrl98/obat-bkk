<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Makassar');

$localCfg = [];
$localCfgPath = __DIR__ . '/config.local.php';
if (is_file($localCfgPath)) {
    $loaded = require $localCfgPath;
    if (is_array($loaded)) {
        $localCfg = $loaded;
    }
}

$cfgVal = static function (string $key, string $default) use ($localCfg): string {
    if (array_key_exists($key, $localCfg) && $localCfg[$key] !== null) {
        return (string) $localCfg[$key];
    }
    $env = getenv($key);
    if ($env !== false) {
        return (string) $env;
    }
    return $default;
};

define('APP_ENV', $cfgVal('APP_ENV', 'local'));
define('DB_HOST', $cfgVal('DB_HOST', '127.0.0.1'));
define('DB_PORT', $cfgVal('DB_PORT', '3306'));
define('DB_NAME', $cfgVal('DB_NAME', 'bkk_pengeluaran_obat'));
define('DB_USER', $cfgVal('DB_USER', 'root'));
define('DB_PASS', $cfgVal('DB_PASS', ''));

/**
 * Mengembalikan koneksi PDO singleton ke database MySQL.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        try {
            $pdo->exec("SET time_zone = '+08:00'");
        } catch (PDOException $tzEx) {
            error_log('[BKK DB Timezone] ' . $tzEx->getMessage());
        }
    } catch (PDOException $ex) {
        error_log('[BKK DB Error] ' . $ex->getMessage());
        http_response_code(503);
        $isProd = (APP_ENV === 'production');
        $detailBlock = '';
        if (!$isProd) {
            $errorDetail = htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8');
            $detailBlock = '<div class="detail"><strong>Detail Teknis (Mode Lokal):</strong> ' . $errorDetail . '</div>';
        }
        echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Layanan Sedang Gangguan — BKK Kelas I Banjarmasin</title>
  <style>
    body { font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: #F3F6FA; color: #1E293B; margin: 0; padding: 32px 16px; }
    .box { max-width: 600px; margin: 40px auto; background: #FFFFFF; border: 1px solid #DCE4EE; border-top: 5px solid #009B8D; border-radius: 14px; padding: 28px; box-shadow: 0 12px 30px rgba(13, 59, 66, 0.08); }
    h1 { margin: 0 0 12px; font-size: 1.3rem; color: #0D3B66; }
    p { line-height: 1.6; margin: 0 0 12px; }
    .detail { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; padding: 12px; border-radius: 8px; font-size: 0.85rem; word-break: break-word; margin-top: 14px; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Layanan Database Sedang Tidak Tersedia</h1>
    <p>Mohon maaf, sistem <strong>Pelayanan Pengeluaran Obat BKK Kelas I Banjarmasin</strong> saat ini belum dapat terhubung ke server database. Silakan coba beberapa saat lagi atau hubungi petugas.</p>
    {$detailBlock}
  </div>
</body>
</html>
HTML;
        exit;
    }

    return $pdo;
}
