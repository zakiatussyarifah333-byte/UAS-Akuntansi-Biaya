<?php
$currentPage = $_GET['page'] ?? 'dashboard';
$pdo = db();
$pendingCount = (int)$pdo->query("
    SELECT
      (SELECT COUNT(*) FROM transaksi_penjualan WHERE status_approval = 'pending') +
      (SELECT COUNT(*) FROM transaksi_pembelian WHERE status_approval = 'pending') +
      (SELECT COUNT(*) FROM transaksi_buyback WHERE status_approval = 'pending') +
      (SELECT COUNT(*) FROM transaksi_retur WHERE status_approval = 'pending') +
      (SELECT COUNT(*) FROM transaksi_kas WHERE status_approval = 'pending') +
      (SELECT COUNT(*) FROM penyesuaian_stok WHERE status_approval = 'pending')
")->fetchColumn();

$isActive = fn(string $p): string => $currentPage === $p ? 'active' : '';
?>
<aside class="sidebar" id="appSidebar">
  <div class="sidebar-brand">
    <div class="brand-logo-wrap" title="TOKO EMAS KIA">
      <svg width="26" height="26" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M8 10L16 4L24 10L28 16L16 28L4 16L8 10Z" fill="#FFFDF6" stroke="#7A570B" stroke-width="1.5"/>
        <path d="M8 10H24L16 28L8 10Z" fill="#F8ECC6" fill-opacity="0.7"/>
        <path d="M4 16H28" stroke="#9E7412" stroke-width="1.2"/>
        <circle cx="16" cy="14" r="2.3" fill="#9E7412"/>
      </svg>
    </div>
    <div>
      <div class="brand-title">TOKO EMAS KIA</div>
      <div class="brand-sub">Fine Gold &amp; Accounting</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section">Utama</div>
    <a href="<?= e(page_url('dashboard')) ?>" class="nav-link <?= $isActive('dashboard') ?>">
      <span class="nav-left">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
        Dashboard
      </span>
    </a>
    <a href="<?= e(page_url('transaksi/persetujuan')) ?>" class="nav-link <?= $isActive('transaksi/persetujuan') ?>">
      <span class="nav-left">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        Persetujuan Pemilik
      </span>
      <?php if ($pendingCount > 0): ?><span class="nav-badge"><?= $pendingCount ?></span><?php endif; ?>
    </a>

    <?php if (is_admin()): ?>
    <div class="nav-section">Master Data</div>
    <a href="<?= e(page_url('master/barang')) ?>" class="nav-link <?= $isActive('master/barang') ?>"><span class="nav-left">Data Barang Emas</span></a>
    <a href="<?= e(page_url('master/kategori')) ?>" class="nav-link <?= $isActive('master/kategori') ?>"><span class="nav-left">Kategori Emas</span></a>
    <a href="<?= e(page_url('master/pelanggan')) ?>" class="nav-link <?= $isActive('master/pelanggan') ?>"><span class="nav-left">Data Pelanggan</span></a>
    <a href="<?= e(page_url('master/supplier')) ?>" class="nav-link <?= $isActive('master/supplier') ?>"><span class="nav-left">Data Supplier</span></a>
    <a href="<?= e(page_url('master/karyawan')) ?>" class="nav-link <?= $isActive('master/karyawan') ?>"><span class="nav-left">Data Karyawan</span></a>
    <a href="<?= e(page_url('master/akun')) ?>" class="nav-link <?= $isActive('master/akun') ?>"><span class="nav-left">Akun Akuntansi</span></a>
    <?php endif; ?>

    <div class="nav-section">Transaksi</div>
    <a href="<?= e(page_url('transaksi/penjualan')) ?>" class="nav-link <?= $isActive('transaksi/penjualan') ?>"><span class="nav-left">Penjualan Emas</span></a>
    <a href="<?= e(page_url('transaksi/pembelian')) ?>" class="nav-link <?= $isActive('transaksi/pembelian') ?>"><span class="nav-left">Pembelian Supplier</span></a>
    <a href="<?= e(page_url('transaksi/buyback')) ?>" class="nav-link <?= $isActive('transaksi/buyback') ?>"><span class="nav-left">Buyback (Jual Kembali)</span></a>
    <a href="<?= e(page_url('transaksi/retur_penjualan')) ?>" class="nav-link <?= $isActive('transaksi/retur_penjualan') ?>"><span class="nav-left">Retur Penjualan</span></a>
    <a href="<?= e(page_url('transaksi/retur_pembelian')) ?>" class="nav-link <?= $isActive('transaksi/retur_pembelian') ?>"><span class="nav-left">Retur Pembelian</span></a>
    <a href="<?= e(page_url('transaksi/kas')) ?>" class="nav-link <?= $isActive('transaksi/kas') ?>"><span class="nav-left">Kas Masuk &amp; Keluar</span></a>

    <div class="nav-section">Akuntansi Biaya</div>
    <a href="<?= e(page_url('biaya/bahan_penolong')) ?>" class="nav-link <?= $isActive('biaya/bahan_penolong') ?>"><span class="nav-left">Biaya Bahan Penolong</span></a>
    <a href="<?= e(page_url('biaya/tenaga_kerja')) ?>" class="nav-link <?= $isActive('biaya/tenaga_kerja') ?>"><span class="nav-left">Biaya TKL Tidak Langsung</span></a>
    <a href="<?= e(page_url('biaya/overhead')) ?>" class="nav-link <?= $isActive('biaya/overhead') ?>"><span class="nav-left">Biaya Overhead Lainnya</span></a>
    <a href="<?= e(page_url('biaya/klasifikasi')) ?>" class="nav-link <?= $isActive('biaya/klasifikasi') ?>"><span class="nav-left">Penyesuaian Klasifikasi</span></a>

    <div class="nav-section">Persediaan &amp; HPP</div>
    <a href="<?= e(page_url('persediaan/index')) ?>" class="nav-link <?= $isActive('persediaan/index') ?>"><span class="nav-left">Stok Emas &amp; Kadar</span></a>
    <a href="<?= e(page_url('persediaan/kartu')) ?>" class="nav-link <?= $isActive('persediaan/kartu') ?>"><span class="nav-left">Kartu Persediaan</span></a>
    <a href="<?= e(page_url('persediaan/penyesuaian')) ?>" class="nav-link <?= $isActive('persediaan/penyesuaian') ?>"><span class="nav-left">Penyesuaian Stok</span></a>
    <a href="<?= e(page_url('persediaan/mutasi')) ?>" class="nav-link <?= $isActive('persediaan/mutasi') ?>"><span class="nav-left">Riwayat Mutasi Barang</span></a>
    <a href="<?= e(page_url('hpp/index')) ?>" class="nav-link <?= $isActive('hpp/index') ?>"><span class="nav-left">Perhitungan HPP</span></a>

    <div class="nav-section">Akuntansi &amp; Jurnal</div>
    <a href="<?= e(page_url('akuntansi/coa')) ?>" class="nav-link <?= $isActive('akuntansi/coa') ?>"><span class="nav-left">Chart of Accounts</span></a>
    <a href="<?= e(page_url('akuntansi/jurnal')) ?>" class="nav-link <?= $isActive('akuntansi/jurnal') ?>"><span class="nav-left">Jurnal &amp; Buku Pembantu</span></a>
    <a href="<?= e(page_url('akuntansi/buku_besar')) ?>" class="nav-link <?= $isActive('akuntansi/buku_besar') ?>"><span class="nav-left">Buku Besar</span></a>
    <a href="<?= e(page_url('akuntansi/neraca_saldo')) ?>" class="nav-link <?= $isActive('akuntansi/neraca_saldo') ?>"><span class="nav-left">Neraca Saldo</span></a>

    <div class="nav-section">Laporan Keuangan</div>
    <a href="<?= e(page_url('laporan/index')) ?>" class="nav-link <?= $isActive('laporan/index') ?>"><span class="nav-left">Pusat 12 Laporan</span></a>
  </nav>

  <div class="sidebar-footer">
    <div style="font-weight:700;color:var(--gold-700);">TOKO EMAS KIA v<?= e(APP_VERSION) ?></div>
    <div style="color:var(--ink-muted);">Akuntansi Penjualan &amp; Biaya</div>
  </div>
</aside>
