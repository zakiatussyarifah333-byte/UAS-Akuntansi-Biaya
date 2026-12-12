<?php
$currentPage = $_GET['page'] ?? 'dashboard';
$currentTab = $_GET['tab'] ?? '';
$currentJenis = $_GET['jenis'] ?? '';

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

$isGroupOpen = function (string $prefix) use ($currentPage): bool {
    return str_starts_with($currentPage, $prefix);
};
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
    <!-- 1. Dashboard -->
    <a href="<?= e(page_url('dashboard')) ?>" class="nav-link <?= $isActive('dashboard') ?>">
      <span class="nav-left">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
        Dashboard
      </span>
    </a>

    <!-- 2. Master Data -->
    <?php if (is_admin()): ?>
    <div class="nav-group <?= $isGroupOpen('master/') ? 'open' : '' ?>">
      <button type="button" class="nav-group-toggle" onclick="toggleNavGroup(this)">
        <span class="nav-left" style="display:flex;align-items:center;gap:10px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
          Master Data
        </span>
        <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
      </button>
      <div class="nav-submenu">
        <a href="<?= e(page_url('master/barang')) ?>" class="nav-link <?= $isActive('master/barang') ?>">Data Barang Emas</a>
        <a href="<?= e(page_url('master/pelanggan')) ?>" class="nav-link <?= $isActive('master/pelanggan') ?>">Data Pelanggan</a>
        <a href="<?= e(page_url('master/supplier')) ?>" class="nav-link <?= $isActive('master/supplier') ?>">Data Supplier</a>
        <a href="<?= e(page_url('master/karyawan')) ?>" class="nav-link <?= $isActive('master/karyawan') ?>">Data Karyawan</a>
        <a href="<?= e(page_url('master/kategori')) ?>" class="nav-link <?= $isActive('master/kategori') ?>">Kategori Emas</a>
        <a href="<?= e(page_url('master/akun')) ?>" class="nav-link <?= $isActive('master/akun') ?>">Akun Akuntansi</a>
      </div>
    </div>
    <?php endif; ?>

    <!-- 3. Transaksi -->
    <div class="nav-group <?= $isGroupOpen('transaksi/') ? 'open' : '' ?>">
      <button type="button" class="nav-group-toggle" onclick="toggleNavGroup(this)">
        <span class="nav-left" style="display:flex;align-items:center;gap:10px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
          Transaksi
          <?php if ($pendingCount > 0): ?><span class="nav-badge"><?= $pendingCount ?></span><?php endif; ?>
        </span>
        <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
      </button>
      <div class="nav-submenu">
        <a href="<?= e(page_url('transaksi/penjualan')) ?>" class="nav-link <?= $isActive('transaksi/penjualan') ?>">Transaksi Penjualan</a>
        <a href="<?= e(page_url('transaksi/pembelian')) ?>" class="nav-link <?= $isActive('transaksi/pembelian') ?>">Transaksi Pembelian</a>
        <a href="<?= e(page_url('transaksi/buyback')) ?>" class="nav-link <?= $isActive('transaksi/buyback') ?>">Transaksi Buyback</a>
        <a href="<?= e(page_url('transaksi/retur_penjualan')) ?>" class="nav-link <?= $isActive('transaksi/retur_penjualan') ?>">Retur Penjualan</a>
        <a href="<?= e(page_url('transaksi/retur_pembelian')) ?>" class="nav-link <?= $isActive('transaksi/retur_pembelian') ?>">Retur Pembelian</a>
        <a href="<?= e(page_url('transaksi/kas')) ?>" class="nav-link <?= $isActive('transaksi/kas') ?>">Penerimaan &amp; Pengeluaran Kas</a>
        <a href="<?= e(page_url('transaksi/persetujuan')) ?>" class="nav-link <?= $isActive('transaksi/persetujuan') ?>">
          <span>Persetujuan Pemilik</span>
          <?php if ($pendingCount > 0): ?><span class="nav-badge"><?= $pendingCount ?></span><?php endif; ?>
        </a>
      </div>
    </div>

    <!-- 4. Persediaan -->
    <div class="nav-group <?= $isGroupOpen('persediaan/') ? 'open' : '' ?>">
      <button type="button" class="nav-group-toggle" onclick="toggleNavGroup(this)">
        <span class="nav-left" style="display:flex;align-items:center;gap:10px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
          Persediaan
        </span>
        <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
      </button>
      <div class="nav-submenu">
        <a href="<?= e(page_url('persediaan/index')) ?>" class="nav-link <?= $isActive('persediaan/index') ?>">Stok Barang</a>
        <a href="<?= e(page_url('persediaan/masuk')) ?>" class="nav-link <?= $isActive('persediaan/masuk') ?>">Barang Masuk</a>
        <a href="<?= e(page_url('persediaan/keluar')) ?>" class="nav-link <?= $isActive('persediaan/keluar') ?>">Barang Keluar</a>
        <a href="<?= e(page_url('persediaan/kartu')) ?>" class="nav-link <?= $isActive('persediaan/kartu') ?>">Kartu Persediaan</a>
        <a href="<?= e(page_url('persediaan/penyesuaian')) ?>" class="nav-link <?= $isActive('persediaan/penyesuaian') ?>">Penyesuaian Stok</a>
        <a href="<?= e(page_url('persediaan/mutasi')) ?>" class="nav-link <?= $isActive('persediaan/mutasi') ?>">Riwayat Mutasi</a>
      </div>
    </div>

    <!-- 5. Akuntansi Biaya -->
    <div class="nav-group <?= $isGroupOpen('biaya/') ? 'open' : '' ?>">
      <button type="button" class="nav-group-toggle" onclick="toggleNavGroup(this)">
        <span class="nav-left" style="display:flex;align-items:center;gap:10px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.5h4a1.5 1.5 0 0 1 0 3h-3a1.5 1.5 0 0 0 0 3h4"/></svg>
          Akuntansi Biaya
        </span>
        <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
      </button>
      <div class="nav-submenu">
        <a href="<?= e(page_url('biaya/bahan_penolong')) ?>" class="nav-link <?= $isActive('biaya/bahan_penolong') ?>">Biaya Bahan Penolong</a>
        <a href="<?= e(page_url('biaya/tenaga_kerja')) ?>" class="nav-link <?= $isActive('biaya/tenaga_kerja') ?>">Biaya TKL Tidak Langsung</a>
        <a href="<?= e(page_url('biaya/overhead')) ?>" class="nav-link <?= $isActive('biaya/overhead') ?>">Biaya Overhead Lainnya</a>
        <a href="<?= e(page_url('biaya/klasifikasi')) ?>" class="nav-link <?= $isActive('biaya/klasifikasi') ?>">Rekapitulasi Biaya</a>
      </div>
    </div>

    <!-- 6. Perhitungan HPP -->
    <div class="nav-group <?= $isGroupOpen('hpp/') ? 'open' : '' ?>">
      <button type="button" class="nav-group-toggle" onclick="toggleNavGroup(this)">
        <span class="nav-left" style="display:flex;align-items:center;gap:10px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 3 5-6"/></svg>
          Perhitungan HPP
        </span>
        <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
      </button>
      <div class="nav-submenu">
        <a href="<?= e(page_url('hpp/index')) ?>" class="nav-link <?= $isActive('hpp/index') ?>">Perhitungan HPP</a>
        <a href="<?= e(page_url('hpp/persediaan_awal')) ?>" class="nav-link <?= $isActive('hpp/persediaan_awal') ?>">Persediaan Awal</a>
        <a href="<?= e(page_url('hpp/pembelian_bersih')) ?>" class="nav-link <?= $isActive('hpp/pembelian_bersih') ?>">Pembelian Bersih</a>
        <a href="<?= e(page_url('hpp/persediaan_akhir')) ?>" class="nav-link <?= $isActive('hpp/persediaan_akhir') ?>">Persediaan Akhir</a>
        <a href="<?= e(page_url('hpp/riwayat')) ?>" class="nav-link <?= $isActive('hpp/riwayat') ?>">Riwayat Perhitungan</a>
      </div>
    </div>

    <!-- 7. Akuntansi -->
    <div class="nav-group <?= $isGroupOpen('akuntansi/') ? 'open' : '' ?>">
      <button type="button" class="nav-group-toggle" onclick="toggleNavGroup(this)">
        <span class="nav-left" style="display:flex;align-items:center;gap:10px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
          Akuntansi
        </span>
        <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
      </button>
      <div class="nav-submenu">
        <a href="<?= e(page_url('akuntansi/jurnal', ['tab' => 'semua'])) ?>" class="nav-link <?= ($currentPage === 'akuntansi/jurnal' && ($currentTab === '' || $currentTab === 'semua' || $currentTab === 'umum')) ? 'active' : '' ?>">Jurnal Umum</a>
        <a href="<?= e(page_url('akuntansi/jurnal', ['tab' => 'pembelian'])) ?>" class="nav-link <?= ($currentPage === 'akuntansi/jurnal' && $currentTab === 'pembelian') ? 'active' : '' ?>">Jurnal Pembelian</a>
        <a href="<?= e(page_url('akuntansi/jurnal', ['tab' => 'penjualan'])) ?>" class="nav-link <?= ($currentPage === 'akuntansi/jurnal' && $currentTab === 'penjualan') ? 'active' : '' ?>">Jurnal Penjualan</a>
        <a href="<?= e(page_url('akuntansi/jurnal', ['tab' => 'penerimaan_kas'])) ?>" class="nav-link <?= ($currentPage === 'akuntansi/jurnal' && $currentTab === 'penerimaan_kas') ? 'active' : '' ?>">Jurnal Penerimaan Kas</a>
        <a href="<?= e(page_url('akuntansi/jurnal', ['tab' => 'pengeluaran_kas'])) ?>" class="nav-link <?= ($currentPage === 'akuntansi/jurnal' && $currentTab === 'pengeluaran_kas') ? 'active' : '' ?>">Jurnal Pengeluaran Kas</a>
        <a href="<?= e(page_url('akuntansi/buku_besar')) ?>" class="nav-link <?= $isActive('akuntansi/buku_besar') ?>">Buku Besar</a>
        <a href="<?= e(page_url('akuntansi/neraca_saldo')) ?>" class="nav-link <?= $isActive('akuntansi/neraca_saldo') ?>">Neraca Saldo</a>
        <a href="<?= e(page_url('akuntansi/coa')) ?>" class="nav-link <?= $isActive('akuntansi/coa') ?>">Daftar Akun (COA)</a>
      </div>
    </div>

    <!-- 8. Laporan -->
    <div class="nav-group <?= $isGroupOpen('laporan/') ? 'open' : '' ?>">
      <button type="button" class="nav-group-toggle" onclick="toggleNavGroup(this)">
        <span class="nav-left" style="display:flex;align-items:center;gap:10px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          Laporan
        </span>
        <svg class="nav-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
      </button>
      <div class="nav-submenu">
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'penjualan'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && ($currentJenis === '' || $currentJenis === 'penjualan')) ? 'active' : '' ?>">Laporan Penjualan</a>
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'pembelian'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && $currentJenis === 'pembelian') ? 'active' : '' ?>">Laporan Pembelian</a>
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'persediaan'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && in_array($currentJenis, ['persediaan','kartu_persediaan'], true)) ? 'active' : '' ?>">Laporan Persediaan</a>
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'hpp'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && $currentJenis === 'hpp') ? 'active' : '' ?>">Laporan HPP</a>
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'biaya'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && in_array($currentJenis, ['biaya','bahan_penolong','tenaga_kerja','overhead'], true)) ? 'active' : '' ?>">Laporan Biaya</a>
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'laba_rugi'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && $currentJenis === 'laba_rugi') ? 'active' : '' ?>">Laporan Laba Rugi</a>
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'posisi_keuangan'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && $currentJenis === 'posisi_keuangan') ? 'active' : '' ?>">Laporan Posisi Keuangan</a>
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'arus_kas'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && $currentJenis === 'arus_kas') ? 'active' : '' ?>">Laporan Arus Kas</a>
        <a href="<?= e(page_url('laporan/index', ['jenis' => 'keuntungan'])) ?>" class="nav-link <?= ($currentPage === 'laporan/index' && $currentJenis === 'keuntungan') ? 'active' : '' ?>">Laporan Keuntungan Emas</a>
      </div>
    </div>
  </nav>

  <div class="sidebar-footer">
    <div style="font-weight:700;color:var(--gold-700);">TOKO EMAS KIA v<?= e(APP_VERSION) ?></div>
    <div style="color:var(--ink-muted);">Akuntansi Penjualan &amp; Biaya</div>
  </div>
</aside>
