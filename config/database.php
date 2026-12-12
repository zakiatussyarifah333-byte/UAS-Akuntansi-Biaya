<?php
declare(strict_types=1);

/**
 * Konfigurasi Database MySQL TOKO EMAS KIA.
 * Mendukung environment variables (Railway/Render/Cloud) maupun file config.local.php (cPanel/InfinityFree/Laragon/XAMPP).
 */
function get_db_config(): array
{
    $config = [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('DB_PORT') ?: '3306',
        'dbname'  => getenv('DB_NAME') ?: 'toko_emas_kia',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ];

    $localFile = __DIR__ . '/config.local.php';
    if (file_exists($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            $config = array_merge($config, $local);
        }
    }

    return $config;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = get_db_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['dbname'],
        $cfg['charset']
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
    } catch (PDOException $e) {
        http_response_code(500);
        $installUrl = (defined('BASE_URL') ? BASE_URL : '') . '/install.php';
        die('
            <div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:28px;border:1px solid #d4af37;border-radius:12px;background:#faf6ee;color:#2c2416;">
                <h2 style="margin-top:0;color:#996515;">Koneksi Database Belum Tersedia</h2>
                <p>Sistem <strong>TOKO EMAS KIA</strong> tidak dapat terhubung ke database MySQL (<code>' . htmlspecialchars($cfg['dbname']) . '</code>).</p>
                <p style="font-size:14px;color:#6b5b3e;">Detail: ' . htmlspecialchars($e->getMessage()) . '</p>
                <p>Pastikan layanan MySQL aktif dan database sudah diimpor dari <code>database/toko_emas_kia.sql</code>, atau jalankan <a href="' . htmlspecialchars($installUrl) . '" style="color:#996515;font-weight:bold;">Wizard Instalasi Database</a>.</p>
            </div>
        ');
    }

    return $pdo;
}
