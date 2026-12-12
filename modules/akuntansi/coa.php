<?php
require_login();
$pageTitle = 'Daftar Akun (Chart of Accounts)';
$pdo = db();
$akunSaldo = get_saldo_akun_periode($pdo, date('Y-m-01'), date('Y-m-d'));

require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Chart of Accounts (COA) - TOKO EMAS KIA</h2>
    <?php if (is_admin()): ?>
      <a href="<?= e(page_url('master/akun')) ?>" class="btn btn-gold btn-sm">Kelola / Tambah Akun</a>
    <?php endif; ?>
  </div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr><th>Kode Akun</th><th>Nama Akun</th><th>Tipe Akun</th><th>Saldo Normal</th><th>Laporan</th><th class="text-right">Saldo Awal</th><th class="text-right">Saldo Saat Ini</th></tr>
        </thead>
        <tbody>
          <?php foreach ($akunSaldo as $a): ?>
            <tr>
              <td class="font-mono"><strong><?= e($a['kode_akun']) ?></strong></td>
              <td><?= e($a['nama_akun']) ?></td>
              <td><span class="badge badge-gold"><?= e($a['tipe_akun']) ?></span></td>
              <td><?= e($a['saldo_normal']) ?></td>
              <td><?= e($a['kategori_laporan']) ?></td>
              <td class="text-right"><?= rupiah($a['saldo_awal']) ?></td>
              <td class="text-right"><strong><?= rupiah($a['saldo_akhir']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
