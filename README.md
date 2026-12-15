<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Pengingat Denda Melalui Email

Skema proyek saat ini menghitung denda dari keterlambatan peminjaman dan belum memiliki tabel/status pembayaran denda tersendiri. Sejalan dengan halaman denda yang ada, nilai denda positif diperlakukan sebagai belum dibayar; nilai nol tidak dikirimi pengingat. Pengingat dikirim satu kali untuk setiap peminjaman dan nilai denda mengikuti perhitungan aplikasi. Jalankan migrasi untuk menambahkan penanda pengiriman:

```powershell
php artisan migrate
```

Atur mailer pada `.env`. Untuk inbox pengujian Mailtrap, gunakan kredensial SMTP dari inbox Mailtrap Anda:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-mailtrap-username
MAIL_PASSWORD=your-mailtrap-password
MAIL_FROM_ADDRESS="no-reply@horizon-library.test"
MAIL_FROM_NAME="Horizon Library"
```

Setelah menyimpan konfigurasi, bersihkan cache konfigurasi lalu jalankan command untuk mengirim pengingat yang memenuhi syarat:

```powershell
php artisan config:clear
php artisan fines:send-reminders
```

Command juga dijadwalkan berjalan setiap hari. Jalankan scheduler Laravel di lingkungan pengembangan dengan `php artisan schedule:work`; pada server, jalankan scheduler melalui cron sesuai dokumentasi Laravel. Pengujian fitur menggunakan mail fake Laravel, sehingga tidak mengirim email sungguhan:

```powershell
php artisan test --filter=FineReminderEmailTest
```

## Hosting Online, QR, dan Absensi HP

Untuk checklist deployment lokal-ke-shared-hosting dan daftar screenshot
laporan, lihat [CHECKLIST_DEPLOYMENT_HORIZON_LIBRARY.md](docs/CHECKLIST_DEPLOYMENT_HORIZON_LIBRARY.md).

Proyek ini memerlukan PHP 8.2 atau lebih baru, Composer, MySQL dengan ekstensi PDO MySQL, HTTPS, dan document root yang menunjuk ke folder `public`. Jalankan `composer check-platform-reqs` pada lingkungan target untuk memeriksa ekstensi PHP yang dibutuhkan. Node.js/npm diperlukan saat membangun aset frontend; server dapat menggunakan hasil build `public/build`.

Jangan unggah `.env` ke repositori publik. File tersebut sudah tercantum di `.gitignore`. Buat `.env` khusus di server dan atur setidaknya:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-atau-subdomain-anda
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
SESSION_SECURE_COOKIE=true
```

Isi `APP_KEY` dan kredensial database/mail secara aman di server. Jika memindahkan database yang sudah berisi data, pertahankan APP_KEY yang sesuai dan buat backup sebelum migrasi. Jangan jalankan `migrate:fresh` atau seeder demo pada database produksi. Pastikan `storage/` dan `bootstrap/cache/` dapat ditulis oleh PHP; simpan file foto dan PDF pada storage persisten, lalu jalankan `php artisan storage:link` pada server.

Urutan deployment bergantung pada layanan hosting. Secara umum: siapkan domain/subdomain serta database di provider, unggah kode tanpa `.env` dan `vendor`, lalu jalankan:

```sh
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate:status
php artisan storage:link
php artisan config:cache
```

Bangun aset di mesin/CI yang memiliki Node.js jika hosting tidak menyediakannya. Arahkan web root ke `public`, atur DNS berdasarkan instruksi provider, dan aktifkan sertifikat HTTPS. Buat backup dan tinjau migrasi yang tertunda sebelum menjalankan `php artisan migrate --force`; jangan jalankan `migrate:fresh` pada data produksi. Scheduler pengingat denda perlu dijalankan oleh cron setiap menit dengan `php artisan schedule:run`.

Untuk pengembangan pada Wi-Fi yang sama, gunakan `APP_ENV=local`, `APP_URL=http://10.60.4.150:8000`, lalu jalankan `php artisan serve --host=10.60.4.150 --port=8000`. QR website dan QR sesi absensi dapat memakai alamat lokal tersebut; pengecualian hanya berlaku untuk IP dan port ini di environment lokal. Di environment lain, QR website dan absensi tetap menolak URL lokal, IP, atau non-HTTPS. QR buku tamu juga hanya memakai alamat LAN pada environment lokal; di environment lain perlu `APP_URL` domain publik HTTPS tanpa fallback ke LAN. QR website membuka halaman utama; QR sesi membuka form check-in. Mahasiswa harus login dan akun harus terhubung dengan data mahasiswa. Check-in hanya diterima ketika sesi aktif dan masih berada dalam rentang waktu yang ditentukan. Data disimpan ke tabel `absensi` dan `pertemuan` yang sudah ada. QR buku tamu lama tetap terpisah dan tidak diganti.

Alamat domain publik belum ditetapkan, sehingga QR publik belum dapat dibuat atau diuji dari internet. Jangan ubah DNS atau unggah data pengguna sebelum domain, hosting, backup, dan rencana migrasi disetujui. Uji check-in lokal dengan:

```powershell
php artisan test --filter=AttendanceMobileFlowTest
```

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
