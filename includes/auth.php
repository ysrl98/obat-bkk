<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Mengambil data user yang sedang login dari sesi.
 *
 * @return array{id: int, username: string, nama_lengkap: string, role: string, nomor_identitas: ?string}|null
 */
function current_user(): ?array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }

    return $_SESSION['user'];
}

/**
 * Mengecek apakah user sudah login.
 */
function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Mengembalikan role user aktif ('admin', 'petugas', atau 'user').
 */
function user_role(): string
{
    $u = current_user();
    return (string) ($u['role'] ?? '');
}

/**
 * Mengecek apakah user aktif merupakan staf (admin atau petugas).
 */
function is_staff(): bool
{
    return in_array(user_role(), ['admin', 'petugas'], true);
}

/**
 * Mengecek apakah user aktif merupakan administrator.
 */
function is_admin(): bool
{
    return user_role() === 'admin';
}

/**
 * Mengecek apakah role user aktif termasuk dalam daftar yang diizinkan.
 *
 * @param string[] $roles
 */
function has_role(array $roles): bool
{
    return in_array(user_role(), $roles, true);
}

/**
 * Memvalidasi sesi aktif terhadap database agar penghapusan akun atau perubahan role
 * langsung berlaku pada request berikutnya.
 */
function validate_active_session(): bool
{
    static $validated = false;
    $curr = current_user();
    if ($curr === null) {
        return false;
    }
    if ($validated) {
        return true;
    }

    try {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, username, nama_lengkap, role, nomor_identitas FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int) ($curr['id'] ?? 0)]);
        $row = $stmt->fetch();

        if (!$row) {
            logout_user();
            return false;
        }

        $_SESSION['user'] = [
            'id' => (int) $row['id'],
            'username' => (string) $row['username'],
            'nama_lengkap' => (string) $row['nama_lengkap'],
            'role' => (string) $row['role'],
            'nomor_identitas' => isset($row['nomor_identitas']) && $row['nomor_identitas'] !== '' ? (string) $row['nomor_identitas'] : null,
        ];
        $validated = true;
        return true;
    } catch (Throwable $t) {
        error_log('[BKK Session Sync Error] ' . $t->getMessage());
        return true;
    }
}

/**
 * Mewajibkan login; mengarahkan ke halaman login sesuai konteks jika belum terautentikasi.
 */
function require_login(string $loginPage = 'login.php'): void
{
    if (!is_logged_in()) {
        header('Location: ' . $loginPage);
        exit;
    }

    if (!validate_active_session()) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
            session_regenerate_id(true);
        }
        set_flash('error', 'Sesi Anda telah berakhir karena akun tidak lagi aktif.');
        header('Location: ' . $loginPage);
        exit;
    }
}

/**
 * Mewajibkan user memiliki salah satu role yang diizinkan.
 *
 * @param string[] $roles
 */
function require_role(array $roles): void
{
    $loginPage = $roles === ['user'] ? 'user_login.php' : 'login.php';
    require_login($loginPage);

    if (!has_role($roles)) {
        if (function_exists('set_flash')) {
            set_flash('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        }
        $target = user_role() === 'user' ? 'user_dashboard.php' : 'index.php';
        header('Location: ' . $target);
        exit;
    }
}

/**
 * Menyimpan data user ke dalam sesi setelah login berhasil.
 */
function login_user(array $userRow): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $userRow['id'],
        'username' => (string) $userRow['username'],
        'nama_lengkap' => (string) $userRow['nama_lengkap'],
        'role' => (string) $userRow['role'],
        'nomor_identitas' => isset($userRow['nomor_identitas']) && $userRow['nomor_identitas'] !== '' ? (string) $userRow['nomor_identitas'] : null,
    ];
}

/**
 * Menyegarkan data sesi user dari database setelah profil atau role diperbarui.
 */
function refresh_session_user(PDO $pdo): void
{
    $curr = current_user();
    if ($curr === null) {
        return;
    }

    $stmt = $pdo->prepare('SELECT id, username, nama_lengkap, role, nomor_identitas FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) $curr['id']]);
    $row = $stmt->fetch();

    if ($row) {
        $_SESSION['user'] = [
            'id' => (int) $row['id'],
            'username' => (string) $row['username'],
            'nama_lengkap' => (string) $row['nama_lengkap'],
            'role' => (string) $row['role'],
            'nomor_identitas' => isset($row['nomor_identitas']) && $row['nomor_identitas'] !== '' ? (string) $row['nomor_identitas'] : null,
        ];
    }
}

/**
 * Menghapus sesi login user secara menyeluruh.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}
