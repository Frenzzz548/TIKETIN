# TIKETIN

## Navigasi Proyek

| Proyek | Deskripsi | Dokumentasi |
| --- | --- | --- |
| TIKETIN | Aplikasi pemesanan dan pengelolaan tiket event | [Dokumentasi Utama](#deskripsi-proyek) |
| Implementasi Landing Page | Edisi pengumpulan tugas landing page berbasis CodeIgniter 4 | [Dokumentasi Landing Page](TIKETIN-LandingPage/README.md) |

## Deskripsi Proyek

TIKETIN adalah sistem pemesanan dan pengelolaan tiket event berbasis CodeIgniter 4 dan MariaDB. Stage 4 menyediakan checkout, reservasi inventori, simulasi pembayaran, riwayat dan bukti transaksi, serta pemantauan transaksi admin dan organizer.

Stack yang digunakan mencakup PHP 8.5.12 pada lingkungan verifikasi, CodeIgniter 4.7.6, MariaDB 10.11.16, Bootstrap 5.3.8, Bootstrap Icons 1.13.2, dan Inter.

| Peran | Tanggung jawab yang direncanakan |
| --- | --- |
| Admin | Pengguna, event, transaksi, konfigurasi, dan laporan |
| Organizer | Event yang dikelola, kategori tiket, kuota, dan peserta |
| Officer | Validasi dan check-in pada event yang ditugaskan |
| Customer | Menjelajahi event, melakukan pemesanan, dan mengakses e-ticket |

## Menjalankan aplikasi di Windows

~~~powershell
Set-Location 'C:\Kuliah\Semester 5\PBKK\TIKETIN'
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
~~~

Contoh .env mengarah ke MariaDB lokal pada 127.0.0.1:3307. Gunakan akun dan port yang diverifikasi untuk komputer tersebut. Lingkungan Stage 1 memakai instance khusus TIKETIN di .tiketin-mariadb karena port 3307 awalnya kosong.

Pada mesin baru dengan direktori data khusus yang belum ada, inisialisasi sekali memakai mariadb-install-db.exe dengan argumen "--datadir=$tiketinDbPath" dan --port=3307. Setelah tersedia, jalankan instance di terminal kedua bila server belum aktif.

~~~powershell
Set-Location 'C:\Kuliah\Semester 5\PBKK\TIKETIN'
$tiketinDbPath = Join-Path $PWD '.tiketin-mariadb'
& 'C:\xampp\mysql\bin\mariadbd.exe' --no-defaults "--datadir=$tiketinDbPath" --bind-address=127.0.0.1 --port=3307
~~~

Verifikasi identitas server sebelum melakukan setup skema.

~~~powershell
& 'C:\xampp\mysql\bin\mysql.exe' --protocol=TCP -h 127.0.0.1 -P 3307 -u root -e 'SELECT VERSION(), @@port, @@datadir; SHOW DATABASES;'
~~~

Buat skema kosong yang belum tersedia pada server lokal yang telah diverifikasi. Periksa tabel terlebih dahulu jika nama skema sudah ada. Hentikan setup database jika berisi data yang tidak berkaitan dengan TIKETIN.

~~~sql
CREATE DATABASE db_tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE db_tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
~~~

~~~powershell
php spark migrate
php spark db:seed DatabaseSeeder
php spark serve --host 127.0.0.1 --port 8080
~~~

Buka [TIKETIN lokal](http://127.0.0.1:8080/). Katalog awal menampilkan sepuluh event fiktif. Cari **Surabaya** dan pilih **Konser & Pertunjukan** untuk melihat dua hasil. Untuk deployment, arahkan document root ke public/ dan aktifkan HTTPS.

## Pengujian

~~~powershell
composer check-platform-reqs
composer audit --locked
php spark routes
php spark migrate:status
php vendor/bin/phpunit --colors=never
~~~

PHPUnit memigrasikan skema db_tiketin_test sebelum fixture pertama dan membatalkan fixture setiap tes. Lihat [pengujian](docs/TESTING.md) untuk detail dan bukti Chrome.

## Roadmap

- **Stage 1–3 selesai.** Fondasi, katalog publik, autentikasi, portal, dan pengelolaan event serta tiket telah diverifikasi.
- **Stage 4 terverifikasi secara lokal.** Pemesanan dan simulasi pembayaran lulus pengujian. Kontrak adapter Midtrans Sandbox diuji dengan respons terkontrol. Transaksi Sandbox aktual menunggu kredensial, dan verifikasi webhook eksternal juga memerlukan endpoint HTTPS yang dapat dijangkau Midtrans.
- **Stage 5–7 belum diimplementasikan.** Cakupannya tercantum pada roadmap berikut.

1. **Project Foundation, Database & Landing Page.** CI4, skema, data demo, dan katalog publik.
2. **Authentication & Management Portal.** Registrasi customer, login dan logout, profil, pengelolaan pengguna, serta dasbor empat peran.
3. **Event & Ticket Management.** Kategori event, event, poster, tiket, penugasan petugas, serta katalog dan detail publik.
4. **Booking & Payment Engine.** Reservasi stok, pemesanan, dan pembayaran.
5. **E-Ticket & QR Validation.** Penerbitan e-ticket serta validasi check-in.
6. **Reporting & Dashboard Completion.** Laporan dan dashboard operasional.
7. **Finalization, Testing & Documentation.** UAT, hardening, dan persiapan deployment.

Lihat [arsitektur](docs/ARCHITECTURE.md), [database](docs/DATABASE.md), [traceability](docs/REQUIREMENTS.md), [pengembangan](docs/DEVELOPMENT.md), dan [asal aset visual](docs/ASSETS.md).

## Mencoba Stage 2

Jalankan php spark migrate pada instance TIKETIN yang sudah diverifikasi. Buka /register untuk membuat customer atau /login untuk masuk. Gunakan petunjuk [provisioning akun lokal](docs/DEVELOPMENT.md#provisioning-stage-2) untuk menyiapkan admin, organizer, dan officer. Setiap peran langsung menuju dasbor setelah masuk dan dapat mengakses /profile.

## Mencoba Stage 3

Masuk sebagai organizer, buka /organizer/events, dan buat draf. Dari detail event, tambahkan kategori tiket lalu terbitkan event. Tautan event muncul di /events setelah publikasi. Admin dapat mengelola kategori di /admin/event-categories dan semua event di /admin/events. Officer melihat penugasannya di /officer/events.

## Mencoba Stage 4

1. Verifikasi instance MariaDB, jalankan php spark migrate, dan pastikan php spark tiketin:payment-config menampilkan simulasi aktif.
2. Daftar melalui /register, masuk sebagai customer, buka event **Gema Panggung Surabaya** pada /events saat penjualan aktif, dan pilih minimal satu tiket.
3. Lanjutkan ke checkout, isi nama tiap peserta, lalu konfirmasi pemesanan. Buka pembayaran, pilih Virtual Account, e-wallet, atau QRIS, dan pilih **Simulasikan Pembayaran Berhasil**.
4. Buka **Riwayat Booking** di /customer/bookings dan **Bukti Transaksi** dari detail booking. Riwayat pembayaran tersedia di /customer/payments.
5. Masuk dengan akun admin lokal untuk membuka /admin/bookings dan /admin/payments. Organizer dapat membuka /organizer/bookings dan /organizer/payments untuk event miliknya.

Midtrans Snap Sandbox tersedia setelah pemasangan kunci Sandbox. Pengujian eksternal masih menunggu kredensial dan webhook memerlukan endpoint HTTPS yang dapat dijangkau Midtrans. Lihat [konfigurasi pembayaran](docs/PAYMENT.md) dan [hasil pengujian Stage 4](docs/TESTING.md#stage-4--booking--payment-engine).
