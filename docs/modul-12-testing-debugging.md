# Modul 12 — Testing & Debugging

## Ringkasan hasil otomatis

| Pemeriksaan | Hasil |
| --- | --- |
| Unit dan feature test (`php artisan test`) | 60 passed, 610 assertions |
| Exit code | 0 |
| Warning/error PHPUnit | Tidak ada |
| API | Tidak ada route API terdaftar; pengujian API tidak berlaku |
| Database/data aplikasi | Tidak diubah oleh pekerjaan ini |

Suite mencakup autentikasi dan registrasi, katalog dan sirkulasi buku, denda,
dashboard, direktori mahasiswa/dosen, profil/foto, buku tamu, seeder, serta
akses portal anggota. Unit test tambahan memverifikasi status peminjaman dan
perhitungan hari serta nominal denda untuk kondisi tepat waktu, terlambat, dan
sudah dikembalikan.

## Checklist pengujian manual

Jalankan di lingkungan lokal dengan akun/data uji. Checklist ini disediakan
untuk verifikasi manual dan belum dijalankan sebagai bagian dari suite otomatis.

- [ ] Tamu yang membuka `/` diarahkan ke halaman login.
- [ ] Login dengan akun uji valid berhasil; logout mengakhiri sesi.
- [ ] Kredensial salah ditolak tanpa membuat pengguna terautentikasi.
- [ ] Registrasi mahasiswa/dosen dengan data kampus valid berhasil; email luar
      dan pendaftaran role admin ditolak.
- [ ] Katalog dapat dicari dan difilter menurut jenis buku.
- [ ] Peminjaman buku fisik yang tersedia mengurangi stok satu kali; pengembalian
      memulihkan stok satu kali.
- [ ] Buku digital dapat dibuka dan tidak mengubah alur/stok buku fisik.
- [ ] Favorit dan ulasan buku dapat ditambah; admin dapat menyembunyikan ulasan.
- [ ] Dashboard menampilkan hitungan sesuai data dan akun yang sedang login.
- [ ] Halaman transaksi, peminjaman, denda, dan profil anggota dapat dibuka.
- [ ] Admin dapat mencari dan melihat detail mahasiswa serta dosen.
- [ ] Foto profil dapat disimpan; format/ukuran yang tidak didukung ditolak
      dengan pesan validasi.
- [ ] Alur buku tamu/QR mengarahkan tamu ke login; anggota dapat mencatat
      kunjungan dan hanya melihat riwayatnya sendiri.
- [ ] Admin dapat melihat kunjungan serta mengunduh pratinjau/QR.
- [ ] Ekspor peminjaman CSV dan PDF dapat dibuka.
- [ ] Setelah mereproduksi error secara terkontrol di lokal, periksa log dan
      pastikan tidak ada password, token, atau data sensitif di dalamnya.

## API testing

Tidak ditemukan `routes/api.php` maupun route API. Perintah
`php artisan route:list --path=api` tidak menemukan route yang cocok, sehingga
tidak ada endpoint API aplikasi yang dapat diuji. API sengaja tidak ditambahkan
karena akan mengubah ruang lingkup dan perilaku aplikasi.

## Debugging dan logging

- Periksa environment dan debug mode dengan `php artisan about --only=environment`.
- Periksa route yang tersedia dengan `php artisan route:list`.
- Jalankan suite dengan `php artisan test`; tambahkan `--filter=NamaTest` untuk
  menjalankan subset saat investigasi.
- Konfigurasi repository memakai default channel `stack` yang mengarah ke
  `single`; file default-nya `storage/logs/laravel.log`. Nilai runtime dapat
  diubah melalui `.env`. Level mengikuti `LOG_LEVEL` (default konfigurasi
  `debug`).
- Untuk melihat log terbaru di PowerShell:
  `Get-Content storage\logs\laravel.log -Tail 100`
- Untuk mengikuti log yang bertambah:
  `Get-Content storage\logs\laravel.log -Wait`
- Laravel melaporkan exception yang tidak tertangani melalui handler logging
  default. Tidak ditemukan pemanggilan log aplikasi khusus di kode `app/`.
- `APP_DEBUG` pada environment yang diperiksa aktif karena environment tersebut
  `local`. Jangan menampilkan detail debug kepada pengguna atau mengaktifkan
  debug mode di production; gunakan `APP_DEBUG=false` di production.
- Jangan menulis password, token, atau data pribadi ke log. Suite test
  menggunakan koneksi SQLite in-memory untuk test yang menyiapkan skemanya.

## Menjalankan kembali

```powershell
php artisan test
```
