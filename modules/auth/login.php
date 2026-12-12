<?php
if (is_logged_in()) {
    redirect_to(page_url('dashboard'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $res = attempt_login(db(), $username, $password);
        if ($res['ok']) {
            set_flash('success', 'Selamat datang di Sistem Informasi Akuntansi TOKO EMAS KIA.');
            redirect_to(page_url('dashboard'));
        } else {
            $error = $res['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-logo-center">
      <div class="brand-logo-wrap" style="width:64px;height:64px;border-radius:18px;margin-bottom:14px;">
        <svg width="38" height="38" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M8 10L16 4L24 10L28 16L16 28L4 16L8 10Z" fill="#FFFDF6" stroke="#7A570B" stroke-width="1.5"/>
          <path d="M8 10H24L16 28L8 10Z" fill="#F8ECC6" fill-opacity="0.7"/>
          <path d="M4 16H28" stroke="#9E7412" stroke-width="1.2"/>
          <circle cx="16" cy="14" r="2.3" fill="#9E7412"/>
        </svg>
      </div>
      <h1 style="margin:0;font-size:24px;letter-spacing:0.06em;color:var(--ink);">TOKO EMAS KIA</h1>
      <div style="font-size:12.5px;color:var(--gold-600);font-weight:600;margin-top:4px;">
        Sistem Informasi Akuntansi Penjualan &amp; Akuntansi Biaya
      </div>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(page_url('login')) ?>">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label" for="username">Username</label>
        <input class="form-control" type="text" id="username" name="username" placeholder="Masukkan username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" type="password" id="password" name="password" placeholder="Masukkan password" required>
      </div>
      <button type="submit" class="btn btn-gold" style="width:100%;padding:11px 16px;font-size:14.5px;margin-top:6px;">
        Masuk ke Sistem
      </button>
    </form>

    <div class="demo-box">
      <div style="font-weight:700;color:var(--gold-700);margin-bottom:4px;">Akun Pengujian Hak Akses:</div>
      <div><strong>Admin:</strong> <code>admin</code> / <code>admin123</code> (Kelola semua data &amp; transaksi)</div>
      <div><strong>Pemilik:</strong> <code>pemilik</code> / <code>pemilik123</code> (Dashboard, laporan &amp; persetujuan)</div>
    </div>
  </div>
</body>
</html>
