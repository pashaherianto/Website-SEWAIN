<<<<<<< HEAD
# Website-Sewain
=======
# SEWAIN: Website Penyewaan Barang

Sistem informasi penyewaan barang dengan reservasi dan pengelolaan ketersediaan stok.
Mata kuliah Pemrograman Web Lanjut, D4 Manajemen Informatika, Fakultas Vokasi, Universitas Negeri Surabaya.

Teknologi: HTML, CSS, Bootstrap 5 (lokal), JavaScript, PHP native (tanpa framework), MySQL. Class PHP memakai Composer (autoload PSR-4).

## Cara menjalankan (XAMPP)
1. Salin folder `sewain` ke `C:\xampp\htdocs\` lalu nyalakan Apache dan MySQL.
2. Buka phpMyAdmin dan import `database/sewain.sql` (database `sewain` otomatis dibuat).
3. Folder `vendor/` sudah disertakan. Jika belum ada, jalankan `composer install` di folder proyek.
4. Buka http://localhost/sewain/

Jika nama folder bukan `sewain`, ubah `BASE_URL` di `includes/bootstrap.php`. Pengaturan database ada di `src/Database.php` (default user `root`, tanpa password).

## Akun uji (password semua: `password123`)
| Peran | Email |
|---|---|
| Admin | admin@sewain.com |
| Penyedia (terverifikasi) | rental@sewain.com, outdoor@sewain.com |
| Penyedia (menunggu verifikasi) | andi@gmail.com |
| Pelanggan | budi@gmail.com |

## Alur utama
Penyedia mengirim data toko, lalu admin menyetujui. Penyedia menambah barang (total unit saja). Pelanggan memilih tanggal, sistem menghitung unit kosong dan menahannya 30 menit (hold). Pelanggan mengirim permintaan, penyedia menerima atau menolak, lalu pembayaran dikonfirmasi, barang diserahkan, dikembalikan, dan pesanan selesai. Unit kosong tidak disimpan, melainkan dihitung dari `pesanan`, `hold_stok`, dan `blokir_ketersediaan`.

## Struktur
- `src/` class PHP (namespace `App`): Database, Auth, Helper, Log, Upload, Toko, Barang, Ketersediaan, Pesanan, Laporan
- `includes/` bootstrap, header, footer, guard penyedia
- `api/` endpoint JSON cek ketersediaan
- `penyedia/`, `admin/` halaman per peran
- `assets/` CSS, JS, logo, Bootstrap lokal
- `uploads/` file unggahan (PHP dilarang berjalan di sini)
- `database/sewain.sql` hasil export 12 tabel dan data awal
- `docs/` laporan dan bagan (use case, activity, sequence, class, ERD)
>>>>>>> feature/backend-database
