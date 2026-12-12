<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'TOKO EMAS KIA');
define('APP_TAGLINE', 'Sistem Informasi Akuntansi Penjualan & Akuntansi Biaya');
define('APP_VERSION', '1.0.0');
define('ROOT_PATH', dirname(__DIR__));

// Auto-detect base URL for local & shared hosting compatibility
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$baseDir = rtrim(dirname($scriptName), '/');
if ($baseDir === '.' || $baseDir === '/') {
    $baseDir = '';
}
define('BASE_URL', $baseDir);
