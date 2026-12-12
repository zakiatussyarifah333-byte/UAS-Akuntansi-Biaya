<?php
declare(strict_types=1);

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), (string)$token)) {
        http_response_code(403);
        die('Permintaan tidak valid (CSRF token mismatch). Silakan kembali dan muat ulang halaman.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}

function is_admin(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

function is_pemilik(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'pemilik';
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect_to(page_url('login'));
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('error', 'Akses ditolak. Fitur pengelolaan data ini hanya tersedia untuk peran Admin.');
        redirect_to(page_url('dashboard'));
    }
}

function require_pemilik(): void
{
    require_login();
    if (!is_pemilik()) {
        set_flash('error', 'Akses ditolak. Tindakan persetujuan ini hanya tersedia untuk Pemilik.');
        redirect_to(page_url('dashboard'));
    }
}

function attempt_login(PDO $pdo, string $username, string $password): array
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([trim($username)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'message' => 'Username atau password salah.'];
    }
    if ($user['status'] !== 'aktif') {
        return ['ok' => false, 'message' => 'Akun ini sedang dinonaktifkan.'];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'           => (int)$user['id'],
        'username'     => $user['username'],
        'nama_lengkap' => $user['nama_lengkap'],
        'role'         => $user['role'],
    ];

    $upd = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $upd->execute([$user['id']]);

    return ['ok' => true];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
