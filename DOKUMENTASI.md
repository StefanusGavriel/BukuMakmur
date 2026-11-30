# Dokumentasi Singkat – Fase 4 (Aplikasi Web CRUD)
**Proyek:** Sistem Informasi Manajemen Stok dan Penjualan – Toko Makmur Klender
**Kelompok 13** · PHP native + PostgreSQL (ekstensi `pgsql`)

## 1. Proses Bisnis Utama
**Penjualan Barang** – kasir mencatat nota penjualan (pembeli, kasir, daftar barang & jumlah). Stok barang berkurang otomatis dan total dihitung dari harga jual × jumlah.

Entitas: `Barang` (+ subclass `Bahan_Kue`, `Plastik_Kemasan`), `Pembeli`, `Transaksi_Penjualan`, `Detail_Penjualan` (`Karyawan` dipakai sebagai pilihan kasir).

## 2. Fitur CRUD
| Modul | Create | Read | Update | Delete |
|---|---|---|---|---|
| Barang | Form tambah (superclass + subclass dalam satu transaksi DB) | Tabel + pencarian, penanda hari menuju kedaluwarsa | Edit data barang & subclass | Hapus (dikonfirmasi; ditolak bila punya riwayat) |
| Pelanggan (tabel `pembeli`) | Form tambah | Tabel + pencarian | Edit | Hapus (dikonfirmasi; ditolak bila punya riwayat) |
| Supplier (tabel `pemasok`) | Form tambah (telepon 10-13 digit) | Tabel + pencarian | Edit | Hapus (dikonfirmasi; ditolak bila punya riwayat pembelian) |
| Pembelian (restock) | Nota baru dengan banyak item dari satu supplier, stok bertambah | Daftar nota + detail | - | Hapus nota, stok dikurangi kembali (ditolak bila stok sudah terpakai) |
| Analisis | - | Total penjualan (hanya nota berstatus Selesai) per rentang bulan/tahun, grafik garis, Top 5 barang paling sering/jarang dibeli | - | - |
| Penjualan | Nota baru dengan banyak item, cek stok, stok dikurangi | Daftar nota + halaman detail | Edit pembeli/kasir/status | Hapus nota, stok dikembalikan |

Validasi: field wajib, angka tidak negatif, stok cukup, serta pesan error dari constraint/trigger basis data (mis. tanggal kedaluwarsa harus > hari ini). Semua query memakai prepared statement (`pg_query_params`); output di-escape dengan `htmlspecialchars`.

## 3. Cara Menjalankan
1. Pasang PHP 8+ dengan ekstensi `pgsql` aktif (`extension=pgsql` di php.ini) dan PostgreSQL.
2. Jalankan script CREATE dan INSERT Fase 3 pada database `Toko_Makmur_Klender` (atau import file .sql hasil export).
3. Sesuaikan koneksi di `config/db.php` (host, port, dbname, user, password) atau lewat environment variable `DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS`.
4. Dari folder proyek jalankan: `php -S localhost:8000`, lalu buka http://localhost:8000
   (atau taruh folder di `htdocs` XAMPP/Laragon).

## 4. Struktur Folder
```
config/db.php, helpers.php   koneksi & fungsi bantu
layout/header.php, footer.php
assets/style.css, app.js     tampilan, sidebar yang bisa dikecilkan, konfirmasi hapus
assets/chart.js              grafik garis SVG untuk halaman Analisis
barang/    index, create, edit, delete, _form
pembeli/   index, show, create, edit, delete, _form
pemasok/   index, show, create, edit, delete, _form
pembelian/ index, create, show, delete
penjualan/ index, create, show, edit, delete
analisis/  index (rentang bulan, grafik, Top 5 barang)
index.php                    menu utama
```

## 5. Catatan / Asumsi
- Nilai `Status_Pesanan` di aplikasi: `Diproses`, `Selesai`, `Dibatalkan`. Jika CHECK di skema Fase 3 berbeda, ubah array `$STATUS` di `penjualan/create.php` dan `penjualan/edit.php`.
- Input `Jenis_Plastik` berupa teks bebas; isi sesuai nilai yang diizinkan CHECK di skema.
- Nama tabel/kolom diasumsikan huruf kecil (default PostgreSQL bila tidak diberi tanda kutip) sesuai dokumen Fase 3.
- Kolom suhu di tabel `bahan_kue` bernama `suhu_simpan_celcius` (diisi angka, °C).
- Password database pada `config/db.php` sebaiknya tidak diunggah ke repositori publik.

## 5. Fitur Tambahan
- Tombol **WhatsApp** (`wa.me`, tanpa API) dan **Cari di Google Maps** untuk alamat di daftar dan detail Pelanggan/Supplier. Nomor 08xx diubah otomatis ke format 62xx oleh `wa_nomor()` di `config/helpers.php`.
- Halaman detail Pelanggan (total belanja nota Selesai, jumlah nota, riwayat) dan Supplier (total pembelian, barang yang dipasok, riwayat).
