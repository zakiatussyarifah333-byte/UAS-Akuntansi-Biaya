<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$user = current_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> - <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>
<div class="app-shell">
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="main-wrap">
  <header class="topbar">
    <div class="topbar-left">
      <button type="button" class="mobile-menu-btn" onclick="toggleSidebar()" aria-label="Menu">☰</button>
      <h1 class="page-heading"><?= e($pageTitle) ?></h1>
    </div>
    <div class="topbar-right">
      <span class="badge badge-gold">Metode HPP: <?= e(get_setting(db(), 'metode_hpp', 'FIFO')) ?></span>
      <div class="user-pill">
        <div class="user-avatar"><?= e(strtoupper(substr($user['nama_lengkap'] ?? 'U', 0, 1))) ?></div>
        <div>
          <div style="font-weight:700;font-size:12.5px;line-height:1.1;"><?= e($user['nama_lengkap'] ?? '') ?></div>
          <div style="font-size:11px;color:var(--gold-600);text-transform:uppercase;font-weight:700;">
            <?= e($user['role'] === 'pemilik' ? 'Pemilik Toko' : 'Administrator') ?>
          </div>
        </div>
      </div>
      <a href="<?= e(page_url('logout')) ?>" class="btn btn-outline btn-sm" onclick="return confirm('Keluar dari sistem?')">Keluar</a>
    </div>
  </header>
  <main class="content-area">
    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'warning' ? 'warning' : 'success') ?>">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>
