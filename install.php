<?php
declare(strict_types=1);
/**
 * Wizard Instalasi Cepat Database TOKO EMAS KIA (untuk Hosting / Lokal).
 * Setelah berhasil, hapus atau amankan file ini di server produksi.
 */
require_once __DIR__ . '/config/app.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['host'] ?? '127.0.0.1');
    $port = trim($_POST['port'] ?? '3306');
    $dbname = trim($_POST['dbname'] ?? 'toko_emas_kia');
    $user = trim($_POST['user'] ?? 'root');
    $pass = (string)($_POST['pass'] ?? '');
    $createDb = !empty($_POST['create_db']);

    try {
        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        $sqlFile = __DIR__ . '/database/toko_emas_kia.sql';
        if (!file_exists($sqlFile)) {
            throw new RuntimeException('File database/toko_emas_kia.sql tidak ditemukan.');
        }

        $sql = file_get_contents($sqlFile);
        if (!$createDb) {
            // Pada shared hosting (InfinityFree/cPanel), database sudah dibuat dari panel dan nama DB berbeda
            $sql = preg_replace('/CREATE DATABASE IF NOT EXISTS.*?;/is', '', $sql);
            $sql = preg_replace('/USE\s+`?toko_emas_kia`?\s*;/i', '', $sql);
            $pdo->exec("USE `{$dbname}`");
        }

        // Pecah statement secara aman
        $statements = array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sql)));
        foreach ($statements as $stmt) {
            if ($stmt === '' || str_starts_with($stmt, '--')) continue;
            $pdo->exec($stmt);
        }

        $localCfg = "<?php\nreturn " . var_export([
            'host' => $host,
            'port' => $port,
            'dbname' => $dbname,
            'user' => $user,
            'pass' => $pass,
            'charset' => 'utf8mb4',
        ], true) . ";\n";
        file_put_contents(__DIR__ . '/config/config.local.php', $localCfg);

        $message = "Instalasi berhasil! Database '{$dbname}' telah diimpor dan config/config.local.php tersimpan.";
    } catch (Throwable $e) {
        $error = 'Instalasi gagal: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Instalasi Database - TOKO EMAS KIA</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
  <div class="login-card" style="max-width:520px;">
    <h1 style="margin-top:0;font-size:22px;">Wizard Instalasi TOKO EMAS KIA</h1>
    <p style="color:var(--ink-muted);font-size:13px;">Gunakan form ini untuk menghubungkan aplikasi ke MySQL hosting/lokal dan mengimpor skema + data awal secara otomatis.</p>
    <?php if ($message): ?>
      <div class="alert alert-success"><?= htmlspecialchars($message) ?><br><br><a href="index.php" class="btn btn-gold btn-sm">Buka Aplikasi Login</a></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post">
      <div class="form-grid">
        <div class="form-group"><label class="form-label">MySQL Host</label><input class="form-control" name="host" value="<?= htmlspecialchars($_POST['host'] ?? '127.0.0.1') ?>" required></div>
        <div class="form-group"><label class="form-label">Port</label><input class="form-control" name="port" value="<?= htmlspecialchars($_POST['port'] ?? '3306') ?>" required></div>
      </div>
      <div class="form-group"><label class="form-label">Nama Database</label><input class="form-control" name="dbname" value="<?= htmlspecialchars($_POST['dbname'] ?? 'toko_emas_kia') ?>" required></div>
      <div class="form-grid">
        <div class="form-group"><label class="form-label">Username MySQL</label><input class="form-control" name="user" value="<?= htmlspecialchars($_POST['user'] ?? 'root') ?>" required></div>
        <div class="form-group"><label class="form-label">Password MySQL</label><input class="form-control" type="password" name="pass" value=""></div>
      </div>
      <div class="form-group">
        <label><input type="checkbox" name="create_db" value="1" checked> Buat database otomatis (centang untuk lokal/VPS; hilangkan centang di shared hosting cPanel/InfinityFree jika DB sudah dibuat dari panel)</label>
      </div>
      <button type="submit" class="btn btn-gold" style="width:100%;">Konfigurasi &amp; Impor Database</button>
    </form>
  </div>
</body>
</html>
