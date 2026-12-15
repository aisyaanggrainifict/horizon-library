# Checklist Deployment Horizon Library

Panduan ini merangkum persiapan lokal dan tahapan deployment ke shared hosting.
Materi Modul 14 tidak ditemukan di folder project saat pemeriksaan; panduan ini
mengikuti catatan hosting yang sudah ada di README dan konfigurasi Laravel
project. Cocokkan lagi dengan modul/ketentuan dosen jika ada materi terpisah.

## Status pemeriksaan lokal

| Pemeriksaan | Hasil |
| --- | --- |
| Struktur Laravel | Folder utama seperti `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `storage`, dan `tests` tersedia. `public/index.php` tersedia. |
| Versi lokal | Laravel 12.69.2, PHP 8.2.12, Composer 2.10.3, Node.js 26.13.1, npm 12.2.2. |
| Kebutuhan Composer | `composer check-platform-reqs` berhasil. Ekstensi `pdo_mysql` tersedia di PHP lokal. |
| Koneksi MySQL lokal | Berhasil dengan query baca-saja `SELECT 1`; tidak menjalankan migration atau seeder. |
| Environment lokal | `APP_ENV=local`, debug aktif, URL menggunakan alamat LAN, dan `APP_KEY` sudah terpasang. Ini konfigurasi lokal; jangan salin begitu saja ke production. |
| Folder writable lokal | `storage/framework` dan `bootstrap/cache` berhasil diuji bisa ditulis oleh akun lokal. Permission di server tetap harus diperiksa ulang. |
| Build Vite | `npm run build` berhasil. Manifest dan aset tersedia di `public/build`. File `public/hot` tidak ada. |
| Automated test | `php artisan test`: **74 lulus, 728 assertions**, exit code 0. Test memakai SQLite in-memory; tidak mengubah database MySQL lokal. |
| QR absensi | Test fitur QR lulus. Production QR mensyaratkan `APP_URL` domain publik HTTPS yang valid. URL publik belum diuji karena hosting/domain belum tersedia. |
| Status migration MySQL lokal | `php artisan migrate:status` menunjukkan satu migration pending: `2026_12_01_000000_add_fine_reminder_sent_at_to_borrowings_table`. Isinya menambah kolom nullable `fine_reminder_sent_at` beserta index pada `borrowings`; belum dijalankan. Method `down()` menghapus kolom tersebut. |
| Database | Koneksi dibuktikan dengan query baca-saja. Tidak ada migration perubahan skema atau perintah seeder yang dijalankan. Tidak ada perubahan pada `.env` lokal. |

### Perhatian keamanan sebelum go-live

Route API buku saat ini menyediakan operasi tambah, ubah, dan hapus tanpa
middleware login. Test `ApiTest` juga menegaskan operasi tersebut dapat
dilakukan tanpa autentikasi. Jangan membuka API ini ke internet sebelum pemilik
memutuskan bahwa akses publik memang diinginkan atau aturan aksesnya diperbaiki
dan diuji. Kode tidak diubah dalam persiapan ini.

## A. Sebelum membeli/mengatur hosting

- [ ] Pilih hosting yang mendukung PHP **8.2 atau lebih baru**, ekstensi PHP yang
  diperlukan Laravel, PDO MySQL (`pdo_mysql`), dan MySQL/MariaDB.
- [ ] Pastikan tersedia SSL/HTTPS dan document root domain dapat diarahkan ke
  folder `public` Laravel.
- [ ] Pastikan ada akses File Manager/FTP dan, bila tersedia, SSH/Terminal serta
  Composer. Node.js hanya diperlukan di komputer/CI untuk membangun Vite.
- [ ] Pastikan kapasitas penyimpanan cukup untuk project, database, PDF/foto,
  backup, dan log.
- [ ] Putuskan domain/subdomain, metode backup, dan rencana pemulihan sebelum
  memindahkan data.
- [ ] Tinjau perhatian keamanan API di atas sebelum situs dibuka untuk umum.

## B. Siapkan database online

- [ ] Dari panel hosting, buat database MySQL dan user database khusus aplikasi.
- [ ] Berikan user hanya hak yang diperlukan pada database aplikasi; catat host,
  port, nama database, username, dan password secara privat.
- [ ] Jangan kirim kredensial melalui chat/screenshot/laporan.
- [ ] Tentukan apakah database masih kosong atau akan diisi data yang dipindahkan.
- [ ] Jika memindahkan data, buat backup database sumber dan pastikan backup
  dapat dipulihkan sebelum mengubah database tujuan.
- [ ] Jangan impor data ke database yang berisi data lama tanpa memastikan
  dampak duplikasi/penimpaan terlebih dahulu.

## C. Upload project dengan aman

- [ ] Simpan kode Laravel di folder yang tidak dapat diakses langsung dari web.
  Atur document root domain/subdomain ke folder `public` project.
- [ ] Jangan letakkan seluruh folder aplikasi, file `.env`, `storage`, atau
  `vendor` di dalam document root yang terbuka ke publik.
- [ ] Jika hosting tidak mengizinkan document root ke folder `public`, minta
  petunjuk provider terlebih dahulu. Jangan menyalin seluruh project ke
  `public_html` atau mengubah path `index.php` tanpa rencana yang aman.
- [ ] Upload source project dan file lock Composer. Jangan upload `.env` lokal,
  `.git`, `node_modules`, file test, atau log.
- [ ] Sertakan hasil build `public/build` dari proses Vite yang berhasil.
  Folder ini mungkin diabaikan Git; pastikan tetap ikut saat upload.
- [ ] Jika Composer tersedia di hosting, jalankan dari root project:

  ```sh
  composer install --no-dev --optimize-autoloader
  ```

- [ ] Jika Composer tidak tersedia, siapkan dependency di lingkungan Linux/PHP
  yang kompatibel dengan hosting. Jangan mengandalkan folder `vendor` lokal
  Windows tanpa memeriksa kompatibilitasnya.
- [ ] Jangan mengunggah `node_modules`; build Vite dilakukan sebelum upload:

  ```sh
  npm ci
  npm run build
  ```

## D. Konfigurasi `.env` di hosting

Buat `.env` baru di root project pada server; jangan mengubah atau mengunggah
`.env` lokal. Isi nilai rahasia langsung melalui panel/file manager yang aman.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=host-mysql-dari-provider
DB_PORT=3306
DB_DATABASE=nama-database-dari-provider
DB_USERNAME=user-database-dari-provider
DB_PASSWORD=password-database-dari-provider

SESSION_SECURE_COOKIE=true
```

- [ ] Ganti contoh domain dan database dengan nilai dari provider.
- [ ] Pastikan `APP_DEBUG=false` dan `APP_URL` memakai domain final dengan HTTPS.
- [ ] `APP_KEY` harus ada. Untuk pemasangan baru, buat key unik di server sebelum
  aplikasi digunakan. Jika server/database sudah pernah digunakan, jangan
  mengganti key tanpa memahami dampaknya pada sesi dan data terenkripsi.
- [ ] Jangan menyalin kredensial atau `APP_KEY` ke dokumentasi/screenshot.
- [ ] Atur email hanya jika pengiriman email memang akan dipakai, lalu uji dulu
  pada lingkungan staging/test agar email tidak terkirim ke pengguna sungguhan.

## E. Permission dan storage

- [ ] Pastikan proses PHP milik hosting dapat menulis ke `storage` dan
  `bootstrap/cache`. Permission Windows lokal tidak membuktikan permission
  server.
- [ ] Gunakan owner/group dan permission yang disarankan provider. Jangan
  menggunakan `chmod 777`.
- [ ] Jalankan dari root project jika symlink diizinkan:

  ```sh
  php artisan storage:link
  ```

- [ ] Pastikan foto dan dokumen yang perlu dipertahankan berada di storage
  persisten dan masuk dalam rencana backup.
- [ ] Jika provider melarang symlink, ikuti solusi resmi provider; jangan
  menaruh file privat di folder publik.

## F. Migrasi dan seeder dengan aman

Migration dan seeder dapat mengubah data. Jangan jalankan langkah perubahan
database sampai pemilik menyetujui rencana, backup, dan target database.

- [ ] Pastikan konfigurasi server menunjuk ke database online yang benar.
- [ ] Buat backup database tujuan sebelum perubahan apa pun.
- [ ] Tinjau status migration dan migration yang belum dijalankan:

  ```sh
  php artisan migrate:status
  ```

- [ ] Baca isi setiap migration yang tertunda dan pastikan dampaknya pada data
  yang sudah ada dapat diterima.
- [ ] Pada database lokal yang diperiksa, migration pengingat denda di atas
  masih pending. Fitur pengingat memerlukan kolom yang ditambahkannya; tinjau
  dan rencanakan penerapannya dengan backup sebelum mengaktifkan command/jadwal
  pengingat denda di server.
- [ ] Jangan rollback migration ini untuk membatalkannya tanpa rencana backup:
  method `down()` menghapus kolom `fine_reminder_sent_at`.
- [ ] Setelah backup diverifikasi dan ada persetujuan eksplisit, jalankan:

  ```sh
  php artisan migrate --force
  ```

- [ ] Jangan gunakan `migrate:fresh`, `migrate:refresh`, atau `migrate:reset`
  terhadap database yang berisi data penting.
- [ ] Jangan menjalankan `php artisan db:seed` secara umum pada production.
  Seeder demo dapat menambah/mengubah data. Jalankan hanya seeder tertentu
  setelah isi dan dampaknya ditinjau serta pemilik menyetujui.
- [ ] Setelah langkah yang disetujui, periksa kembali `php artisan migrate:status`
  dan lakukan smoke test tanpa menghapus data.

## G. Konfigurasi cache dan URL publik

Setelah `.env` server benar, jalankan dari root project:

```sh
php artisan config:clear
php artisan config:cache
```

- [ ] Pastikan `APP_URL` sama persis dengan URL situs publik (termasuk
  subdomain/path jika memang digunakan) dan memakai `https://`.
- [ ] Atur DNS domain mengikuti nilai yang diberikan provider. Perubahan DNS
  tidak dilakukan oleh pemeriksaan lokal ini.
- [ ] Aktifkan sertifikat SSL dari panel hosting/penyedia sertifikat.
- [ ] Buka situs melalui HTTPS dan pastikan browser menampilkan koneksi aman.
- [ ] Jangan aktifkan debug production untuk mencari masalah; gunakan log server
  dan jangan menaruh password/token/data pribadi di log.

## H. Uji fitur setelah online

Lakukan uji awal di staging atau dengan akun dan data uji yang disetujui. Hindari
mengubah transaksi/data pengguna sungguhan untuk kebutuhan laporan.

- [ ] Login dengan akun uji, logout, dan pastikan halaman internal meminta login.
- [ ] Buku: buka katalog, cari/filter buku, dan lihat detail.
- [ ] Peminjaman/pengembalian: uji hanya dengan buku dan akun uji; pastikan stok
  berubah sekali saat pinjam/kembali.
- [ ] Denda: pastikan nominal dan status keterlambatan tampil sesuai data uji.
- [ ] Laporan: buka halaman laporan dan uji unduhan CSV/PDF dengan data uji.
- [ ] Absensi: buat sesi uji yang waktunya aktif; pastikan akun mahasiswa uji
  terhubung ke data mahasiswa.
- [ ] QR website dan QR sesi absensi: pratinjau/unduh QR setelah `APP_URL` publik
  HTTPS benar. Pindai dengan ponsel melalui jaringan seluler, bukan hanya Wi-Fi
  lokal. Pastikan tautan berisi domain publik, bukan IP lokal.
- [ ] Pastikan QR absensi mengarahkan pengguna ke login bila belum login dan
  check-in hanya bisa dilakukan satu kali saat sesi terbuka.
- [ ] Uji upload/akses foto dan PDF, serta kunjungan ulang setelah logout/login.
- [ ] Periksa halaman error dan log. Pastikan tidak ada detail debug/rahasia
  yang tampil ke pengunjung.
- [ ] API: jangan menguji operasi tulis/hapus terhadap data sungguhan. Pastikan
  keputusan akses publik API dibuat sebelum situs diumumkan.

## I. Scheduler (bila pengingat denda dipakai)

- [ ] Konfigurasikan mailer production dan uji melalui akun/inbox uji terlebih
  dahulu.
- [ ] Minta provider menambahkan cron Laravel setiap menit, dengan path PHP dan
  project yang benar. Contoh umum (sesuaikan dengan provider):

  ```cron
  * * * * * cd /home/akun/path-project && php artisan schedule:run >> /dev/null 2>&1
  ```

- [ ] Pastikan jadwal tidak mengirim email uji ke pengguna sungguhan.

## J. Daftar screenshot untuk laporan

Ambil screenshot setelah langkahnya benar-benar dilakukan. Sembunyikan password,
`APP_KEY`, alamat database privat, data pribadi, token, dan kredensial.

- [ ] Versi PHP dan ekstensi yang dibutuhkan pada hosting.
- [ ] Panel database online (nama akun/kredensial disamarkan).
- [ ] Struktur folder yang menunjukkan document root menunjuk ke `public`.
- [ ] Pengaturan environment production dengan semua nilai rahasia ditutup.
- [ ] Browser domain publik dengan HTTPS aktif.
- [ ] Halaman login dan dashboard dengan akun/data uji.
- [ ] Halaman buku, peminjaman, pengembalian, denda, dan laporan menggunakan
  data uji.
- [ ] Hasil migration status setelah migration disetujui (tanpa menampilkan
  detail sensitif).
- [ ] QR website dan QR absensi; sertakan bukti pindai di ponsel yang
  menampilkan domain HTTPS publik.
- [ ] Hasil test/build lokal: 74 test lulus dan build Vite berhasil.

## Yang belum selesai dan membutuhkan hosting/persetujuan

- [ ] Memilih hosting/domain dan mengatur DNS serta sertifikat HTTPS.
- [ ] Menyiapkan `.env` production dan kredensial database pada server.
- [ ] Mengunggah project (belum dilakukan).
- [ ] Memastikan permission, symlink, dan konfigurasi cron di hosting.
- [ ] Meninjau migration/seeder dan mendapatkan persetujuan sebelum menjalankan
  perubahan database.
- [ ] Menentukan apakah API tambah/ubah/hapus buku memang boleh diakses publik.
- [ ] Membuat dan menguji QR dengan domain publik melalui ponsel.
- [ ] Menjalankan smoke test online dan mengambil screenshot laporan.

**Status akhir:** persiapan dan pengujian lokal selesai; website belum diunggah,
belum online, dan belum siap diumumkan sebelum seluruh langkah hosting serta
keputusan keamanan di atas diselesaikan.
