# JasaKampus

Direktori jasa mahasiswa sesuai MVP blueprint. Pengunjung bisa mencari jasa, membandingkan harga awal, menyimpan favorit di browser, membuka profil dan menghubungi penyedia melalui WhatsApp. Harga akhir dan pembayaran disepakati langsung oleh kedua pihak.

## Mulai di Windows

1. Ekstrak seluruh ZIP ke folder yang bisa ditulisi. Gunakan PHP 8.2+ dengan PDO SQLite, GD dengan WebP, dan mbstring di PATH. Komputer pengembangan sudah memiliki PHP 8.4.
2. Klik dua kali **Mulai-JasaKampus.cmd**. Biarkan jendela itu terbuka dan buka [katalog lokal](http://127.0.0.1:8173/). Bila server sudah aktif, cukup buka alamat tersebut. Tekan Ctrl+C di jendela server untuk menghentikannya.
3. Klik **Buka Jasa** untuk mendaftar. Isi data sendiri. Profil publik menampilkan nama, angkatan, jurusan, foto, dan bio. Nomor WhatsApp tampak dalam tautan kontak jasa yang tersedia. Email tidak ditampilkan.
4. Untuk moderasi lokal, daftarkan akun milikmu lalu jalankan **Admin-Lokal.cmd** dan ketik alamat email akun itu. Muat ulang dashboard, lalu buka **Moderasi**. Tidak ada akun atau kata sandi admin bawaan.
5. Dari dashboard, tambahkan jasa dengan minimal satu gambar atau satu tautan HTTPS. Setujui di halaman moderasi agar jasa muncul di katalog. Edit isi jasa mengembalikannya ke antrean. Tombol **Tandai penuh** menonaktifkan kontak tanpa menghapus jasa. Coba dengan jendela privat untuk melihat tampilan klien.

Sembilan jasa, profil, dan ilustrasi contoh memakai data fiktif dan gambar buatan AI. Tidak ada nomor kontak contoh. Hapus hanya data contoh dengan perintah berikut dari folder proyek. Jasa nyata tetap tersimpan.

```powershell
php bin/manage.php clear-demo
```

Launcher Windows menggunakan SQLite di var/kampus.sqlite. Data tersimpan di disk. Menjalankan ulang launcher tidak menimpa data. Jika port 8173 dipakai proses lain, jalankan server pada port lain dari folder proyek dengan perintah di bawah.

```sh
php bin/manage.php init
php -S 127.0.0.1:8174 -t public public/index.php
```

## Operasional

- **Klien** dapat menjelajahi beranda tanpa akun, memilih kategori, harga awal minimum dan maksimum, mengurutkan harga, menyaring ketersediaan dan melapor dari detail jasa. Ikon hati menyimpan maksimal 100 ID jasa di cookie browser selama satu tahun.
- **Penyedia** dapat membagikan /profil/ID dan /jasa/ID. Gambar pertama menjadi sampul. Unggahan menerima JPG, PNG, atau WebP hingga 2 MB per gambar, 13 MP, maksimal 6.000 piksel per sisi. Gunakan tautan karya yang boleh dibuka publik.
- **Admin** dapat menyetujui atau menyembunyikan jasa, menyelesaikan laporan, menambah, mengubah dan menghapus kategori yang tidak dipakai. Tinjau tautan pihak ketiga dan identitas penyedia secara manual. Pendaftaran tidak memverifikasi kepemilikan email atau status mahasiswa. Pastikan identitas pemilik akun sebelum menaikkan haknya.
- **Admin** juga dapat membuka /pengguna untuk melihat dan mencari akun, lalu memblokir atau membuka blokirnya. Akun yang diblokir langsung keluar, tidak bisa masuk, dan jasanya tidak tampil ke publik. Data tidak dihapus. Akun admin dan contoh tidak bisa diblokir. Pada MySQL atau MariaDB, jalankan `php bin/manage.php init` lagi setelah pembaruan ini.
- Halaman utama, detail, profil dan dashboard dirender server. JavaScript dipakai untuk dialog, favorit, galeri, berbagi dan konfirmasi. CSS dan ikon lokal tanpa CDN. Tidak ada dependensi Composer atau npm untuk menjalankan web.

## Hosting dengan MySQL atau MariaDB

Pakai opsi B dari blueprint. Gunakan PHP-FPM dengan PDO MySQL, mbstring dan GD WebP. Siapkan database kosong ber-charset utf8mb4 dan akun khusus. Atur variabel lingkungan untuk CLI dan PHP-FPM melalui konfigurasi server. Contoh PowerShell berikut hanya menunjukkan formatnya. Sediakan DB_PASSWORD lewat pengelola rahasia server. Tidak ada pembaca file .env.

```powershell
$env:APP_ENV = 'production'
$env:DB_DSN = 'mysql:host=127.0.0.1;port=3306;dbname=jasakampus;charset=utf8mb4'
$env:DB_USER = 'jasakampus'
php bin/manage.php init
```

- Jalankan init untuk membuat tabel dan indeks. Gunakan akun migrasi dengan hak DDL saat inisialisasi. Batasi akun runtime ke SELECT, INSERT, UPDATE, DELETE pada database aplikasi.
- Arahkan document root **hanya** ke public/. Untuk Apache aktifkan mod_rewrite dan izinkan aturan .htaccess di direktori tersebut. Untuk Nginx, gunakan try_files $uri /index.php?$query_string dan arahkan hanya index.php ke PHP-FPM. Jangan publikasikan folder var, bin, app, tests, ZIP, atau blueprint.
- Aktifkan TLS, redirect HTTP ke HTTPS, dan pastikan PHP menerima HTTPS=on dari server tepercaya. Mode produksi menolak HTTP dan memerlukan DB_DSN. Bila memakai reverse proxy, konfigurasi alamat IP asli hanya dari proxy tepercaya agar pembatasan per IP berfungsi.
- Pastikan upload_tmp_dir, session.save_path dan log privat dapat ditulis PHP, upload_max_filesize minimal 2M, post_max_size minimal 8M dan memory_limit minimal 128M. Aktifkan OPcache dan kompresi teks. Server bawaan PHP hanya untuk lokal.
- Setelah mendaftar, tetapkan admin dari CLI server dengan `php bin/manage.php admin email-akun`. Gunakan akun terpisah dari penyedia harian. Jangan jalankan launcher lokal untuk mengubah database hosting.
- Cadangkan database dan uji pemulihan. Media unggahan tersimpan di tabel media, termasuk versi pratinjau. Untuk SQLite gunakan fasilitas backup SQLite atau hentikan penulisan sebelum menyalin seluruh database beserta file WAL. Hindari menyalin sesi ke mesin lain.

## Keamanan dan performa

- PDO memakai parameter terikat. Kata sandi memakai password_hash dan password_verify. ID sesi dirotasi saat autentikasi, cookie sesi HttpOnly dan SameSite=Lax, Secure pada HTTPS. Sesi berakhir setelah dua jam tanpa aktivitas.
- Operasi tulis memerlukan POST dan token CSRF. Server memeriksa peran, pemilik jasa, status publik, dan versi saat edit atau moderasi. Batas per IP setiap 15 menit mencakup 15 login, 6 pendaftaran, 5 laporan, dan 60 perubahan oleh penyedia.
- Gambar didekode dan dikodekan ulang ke WebP dengan nama acak. Versi kecil untuk kartu hingga 640 piksel. Gambar jasa nonpublik dibatasi ke pemilik dan admin. Tautan portofolio eksternal mengikuti pengaturan akses pemilik tautan.
- Indeks katalog, paginasi 12 jasa, lazy loading, cache aset lokal, pengecekan ETag gambar. Pencarian menggunakan LIKE untuk skala awal. Ukur ulang query dan pertimbangkan indeks full-text saat katalog besar.
- Referensi [OWASP untuk unggahan](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html), [CSRF](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html), [sesi](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html).

## Tes

Jalankan `node tests/browser.cjs` dari root proyek dengan Node.js, Playwright, Google Chrome, PHP CLI dan php-cgi tersedia. Jika baru diekstrak, jalankan init lebih dahulu untuk membuat var. Tes memakai database SQLite sementara. Untuk menjalankan tes MariaDB, set QA_DSN ke **database uji kosong khusus** dan berikan DB_USER dan DB_PASSWORD. Tes akan membuat akun dan data contoh di database tersebut. Jangan gunakan database operasional.

Tes Chrome meneruskan request ke PHP-CGI tanpa membutuhkan port jaringan. Cakupan meliputi lima ukuran layar, pencarian, harga, favorit, login, registrasi, profil, unggahan, moderasi, hak akses, ketersediaan, laporan, kategori, dan tautan WhatsApp. Pengujian tidak mengirim pesan dan tidak menggantikan pengujian server hosting.

Fitur tahap lanjutan dalam blueprint seperti verifikasi kampus, ulasan, iklan unggulan, statistik klik, serta pengiriman email pemulihan akun belum diaktifkan.
"# platform-freelance" 
