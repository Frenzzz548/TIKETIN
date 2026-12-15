# TIKETIN — Sistem Pemesanan Tiket Event Berbasis Web

TIKETIN adalah aplikasi CodeIgniter 4 untuk menemukan acara, memesan tiket, menerbitkan e-ticket, mencatat check-in, dan melihat laporan acara. Proyek PBKK ini memperagakan alur dari katalog sampai pintu masuk dengan pembayaran simulasi lokal.

| Identitas | Keterangan |
| --- | --- |
| Pengembang | Bagus Cahya Saputra |
| NRP | 5025241067 |
| Mata kuliah | Pemrograman Berbasis Kerangka Kerja (PBKK) |
| Departemen | Informatika, Institut Teknologi Sepuluh Nopember |

![Beranda TIKETIN](docs/screenshots/stage-01-homepage-desktop.png)

## Hak akses

| Peran | Fitur |
| --- | --- |
| Pengunjung | Katalog, pencarian dan filter event, harga dan ketersediaan tiket, registrasi customer, serta login. |
| Customer | Checkout dan data peserta, riwayat pemesanan, pembayaran simulasi, bukti transaksi, e-ticket QR dan PDF, serta dasbor pribadi. |
| Organizer | Event sendiri, kategori tiket dan kuota, publikasi dan arsip, penugasan officer, serta laporan penjualan dan kehadiran. |
| Officer | Event penugasan, pemindai QR dan input manual, serta riwayat check-in. |
| Administrator | Akun dan peran, kategori event, event lintas organizer, penugasan petugas, transaksi, kehadiran, dan laporan platform. |

## Arsitektur dan alur

Aplikasi memakai modular monolith CodeIgniter 4, MariaDB, Bootstrap 5, Bootstrap Icons, Inter, Dompdf, dan jsQR yang dibundel lokal. Controller dan filter menangani permintaan serta otorisasi. Model dan layanan bisnis menangani katalog, reservasi, settlement, penerbitan tiket, check-in, dan agregasi laporan.

~~~mermaid
flowchart LR
    A[Katalog] --> B[Booking dan reservasi]
    B --> C[Settlement sah]
    B --> D[Expiry atau pembatalan]
    D --> E[Stok dilepas]
    C --> F[Satu e-ticket per peserta]
    F --> G[Check-in oleh officer penugasan]
    G --> H[Laporan kehadiran]
~~~

Constraint unik menjaga satu settlement per booking, satu tiket per peserta, dan satu check-in per tiket. [Arsitektur](docs/ARCHITECTURE.md) · [ERD dan skema](docs/DATABASE.md) · [Diagram aplikasi](references/Diagram_Alur_Aplikasi.png)

~~~text
app/                   Konfigurasi, Controller, Model, layanan, dan View
public/                Document root dan aset lokal
tests/                 Regresi PHPUnit dan skrip pengujian operasional
docs/                  Dokumentasi, skema, dan tangkapan layar
references/            PRD serta diagram alur
TIKETIN-LandingPage/   Edisi pengumpulan landing page yang mandiri
writable/              Direktori runtime lokal
~~~

## Instalasi di PowerShell

Lingkungan terverifikasi memakai PHP **8.5.12**, Composer **2.11.1**, CodeIgniter **4.7.6**, dan MariaDB **10.11.16**. Aktifkan mysqli, intl, mbstring, gd, dom, iconv, serta ekstensi yang diminta Composer. Adapter Midtrans Sandbox juga memakai curl.

1. Dari root proyek, pasang dependensi dan isi konfigurasi database lokal di .env.

   ~~~powershell
   composer install
   composer check-platform-reqs
   if (-not (Test-Path -LiteralPath '.env')) { Copy-Item -LiteralPath '.env.example' -Destination '.env' }
   ~~~

2. Verifikasi identitas instance MariaDB. Template memakai 127.0.0.1:3307. Buat skema berikut hanya jika belum tersedia.

   ~~~sql
   SELECT VERSION(), @@port, @@datadir;
   CREATE DATABASE db_tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE db_tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ~~~

   Aplikasi memakai db_tiketin. Sediakan db_tiketin_test yang terisolasi untuk PHPUnit.

3. Jalankan migrasi, seed data demo, lalu provision admin dan akun demo yang diperlukan dengan kata sandi lokal. [Provisioning akun](docs/DEVELOPMENT.md#provisioning-stage-2)

   ~~~powershell
   php spark migrate
   php spark db:seed DatabaseSeeder
   php spark tiketin:payment-config
   php spark serve --host 127.0.0.1 --port 8080
   ~~~

Buka [TIKETIN lokal](http://127.0.0.1:8080/). Konfigurasi server web menggunakan public/ sebagai document root. Untuk akses di luar loopback, atur HTTPS dan cookie Secure. [Kontrol keamanan](docs/SECURITY.md)

## Demo PBKK

Demo publik tersedia melalui PHP native Alwaysdata Free dan MariaDB cloud. Pembayaran di situs menggunakan simulasi akademik. Untuk akses portal staff, minta akun peran kepada pengelola demo melalui jalur privat. Customer dapat mendaftar melalui situs. [Buka demo publik TIKETIN](https://tiketin.alwaysdata.net/) · [Panduan deployment dan pembaruan](docs/DEPLOYMENT.md)

1. Admin membuat draf event dan memilih organizer aktif. Organizer menambah kategori tiket, menentukan periode penjualan, menugaskan officer, dan menerbitkan event.
2. Customer memilih tiket, mengisi peserta, lalu memilih **Simulasikan Pembayaran Berhasil**. Event gratis diselesaikan secara internal dengan nilai Rp 0.
3. Dari booking lunas, buka **Lihat E-Ticket**. Officer dapat membaca QR atau memasukkan kode tiket pada event penugasan dalam jendela check-in.
4. Admin atau organizer membuka **Laporan**, menerapkan filter, dan membandingkan **Total periode** dengan CSV atau PDF.

![Dasbor administratif](docs/screenshots/stage-06-admin-dashboard.png)

[Konfigurasi tiket di tablet](docs/screenshots/stage-07-kategori-tiket-tablet.png) · [Check-in di ponsel](docs/screenshots/stage-07-checkin-mobile.png) · [Laporan penjualan](docs/screenshots/stage-07-rekonsiliasi-laporan.png)

## Pengujian dan batasan

~~~powershell
composer audit --locked
php vendor/bin/phpunit --colors=never
php spark tiketin:audit-bookings
~~~

[Bukti pengujian](docs/TESTING.md#stage-7--finalisasi-dan-publikasi) mencakup regresi, browser, konkurensi, audit integritas, dan instalasi bersih. [Matriks cakupan PRD](docs/REQUIREMENTS.md) menunjukkan fitur yang terverifikasi dan yang masih terbatas.

Demo lokal dan demo publik memakai simulasi. Transaksi Midtrans Sandbox eksternal dan pengiriman webhook Midtrans aktual masih tertunda. Pemindai QR telah diuji melalui kamera fixture Chrome pada situs HTTPS. Uji perangkat kamera fisik masih tertunda. Nilai simulasi dan Sandbox adalah transaksi uji. [Panduan pembayaran](docs/PAYMENT.md)

## Dokumentasi

- [Pengembangan dan provisioning](docs/DEVELOPMENT.md)
- [Arsitektur](docs/ARCHITECTURE.md)
- [Basis data](docs/DATABASE.md)
- [Persyaratan](docs/REQUIREMENTS.md)
- [Keamanan](docs/SECURITY.md)
- [Pengujian dan screenshot](docs/TESTING.md)
- [Aset dan lisensi](docs/ASSETS.md)
- [Edisi Landing Page mandiri](TIKETIN-LandingPage/README.md)
