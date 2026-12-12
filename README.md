# TOKO EMAS KIA — Sistem Informasi Akuntansi Penjualan & Akuntansi Biaya

Aplikasi web sistem informasi akuntansi penjualan dan akuntansi biaya berbasis **PHP Native**, **MySQL**, **HTML**, **CSS**, dan **JavaScript** untuk usaha perdagangan & workshop perhiasan **TOKO EMAS KIA**.

## Akun Pengujian (Default)
| Peran | Username | Password | Hak Akses |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` | Mengelola seluruh master data, input transaksi, akuntansi biaya, stok, & jurnal |
| **Pemilik** | `pemilik` | `pemilik123` | Melihat dashboard eksekutif, seluruh 12 laporan, & menyetujui/menolak transaksi tertentu |

## Fitur Utama
1. **Desain Premium Gold, Putih & Krem**: Sidebar navigasi kiri dengan logo SVG TOKO EMAS KIA, responsif untuk desktop & mobile.
2. **Dashboard Eksekutif**: Total penjualan, pembelian, keuntungan bersih, persediaan (unit, gram, nilai buku), total biaya operasional, grafik Chart.js penjualan & pengeluaran, transaksi terbaru, serta ringkasan keuangan.
3. **Master Data Lengkap**: CRUD Barang Emas, Kategori Emas, Pelanggan, Supplier, Karyawan, dan Akun Akuntansi (COA).
4. **Modul Transaksi Terintegrasi**: Penjualan Emas (POS hitung otomatis subtotal, ongkos, diskon, tunai/transfer/QRIS, kembalian, dan Nota Cetak), Pembelian Supplier, Buyback, Retur Penjualan, Retur Pembelian, Kas Masuk/Keluar, serta Pusat Persetujuan Pemilik.
5. **Modul Akuntansi Biaya**: Biaya Bahan Penolong, Biaya Tenaga Kerja Tidak Langsung, Biaya Overhead Lainnya (Listrik, Air, Penyusutan Peralatan, Pemeliharaan, Sewa, Keamanan, Lainnya), serta Penyesuaian Klasifikasi Biaya Usaha Toko Emas.
6. **Modul Persediaan & HPP**: Stok per jenis/kadar/berat gram, Kartu Persediaan, Stok Minimum, Penyesuaian Stok (Stock Opname), Riwayat Mutasi, dan perhitungan HPP metode **FIFO** & **Rata-Rata Tertimbang (Weighted Average)**.
7. **Modul Akuntansi & 12 Laporan**: Chart of Accounts, Jurnal Umum/Pembelian/Penjualan/Penerimaan Kas/Pengeluaran Kas (otomatis & selalu seimbang Debit = Kredit), Buku Besar, Neraca Saldo, serta 12 Laporan Keuangan dengan filter tanggal/bulan/tahun, Cetak, Ekspor PDF, dan Ekspor Excel (`.xls`).

## Cara Menjalankan Secara Lokal (Laragon / XAMPP)
1. Salin folder proyek ke `C:\laragon\www\toko-emas-kia` (atau `C:\xampp\htdocs\toko-emas-kia`).
2. Jalankan Apache dan MySQL.
3. Impor file `database/toko_emas_kia.sql` melalui phpMyAdmin, **atau** buka `http://localhost/toko-emas-kia/install.php` untuk instalasi otomatis.
4. Buka `http://localhost/toko-emas-kia/` dan login menggunakan akun di atas.

## Cara Mengelola Source Code di GitHub
```bash
git remote add origin https://github.com/USERNAME_ANDA/toko-emas-kia.git
git branch -M main
git push -u origin main
```

## Cara Deploy Online (Agar Dosen Dapat Mengakses Melalui Tautan)

### Opsi 1: Shared Hosting PHP & MySQL (InfinityFree / Hostinger / cPanel)
1. Buat akun hosting (misal di InfinityFree / cPanel) dan buat database MySQL baru di panel hosting.
2. Upload seluruh file proyek (via File Manager atau FTP/Git) ke folder `htdocs` atau `public_html`.
3. Buka `https://domain-anda.com/install.php`:
   - Isi **MySQL Host**, **Nama Database**, **Username**, dan **Password** sesuai panel hosting.
   - **Hilangkan centang** pada *"Buat database otomatis"* (karena database sudah dibuat dari panel hosting).
   - Klik **Konfigurasi & Impor Database**.
4. Setelah berhasil, hapus `install.php` dari server demi keamanan dan bagikan tautan website kepada dosen.

### Opsi 2: Deploy dengan Environment Variables (Railway / Render / VPS)
Aplikasi membaca environment variables berikut secara otomatis (`config/database.php`):
- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`
