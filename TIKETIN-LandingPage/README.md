# TIKETIN — Implementasi Landing Page

## Identitas

- **Nama** Bagus Cahya Saputra
- **NRP** 5025241067
- **Program Studi** Teknik Informatika
- **Mata Kuliah** Pemrograman Berbasis Kerangka Kerja

## Deskripsi proyek

TIKETIN membantu pengunjung menemukan konser, seminar, festival, kegiatan pendidikan, dan pertemuan komunitas di Surabaya dan sekitarnya. Edisi pengumpulan ini adalah aplikasi CodeIgniter 4 mandiri dengan katalog berbasis MariaDB. Sepuluh event fiktif mencontohkan informasi yang dapat ditelusuri sebelum platform menyediakan pemesanan.

Edisi ini direkonstruksi dari implementasi publik proyek utama karena riwayat Git yang tersedia tidak memuat revisi Stage 1 TIKETIN. Tampilan, gambar, dan perilaku penelusuran dipertahankan. Katalog menyertakan halaman detail publik agar judul kartu tetap menjadi tautan yang berfungsi.

![Tampilan penuh landing page TIKETIN](docs/screenshots/01-landing-page-full.png)

## Teknologi yang digunakan

| Komponen | Versi yang diverifikasi |
| --- | --- |
| PHP | 8.5.12 |
| CodeIgniter 4 | 4.7.6 |
| Composer | 2.11.1 |
| MariaDB | 10.11.16, port 3307 |
| Bootstrap | 5.3.8 |
| Bootstrap Icons | 1.13.2 |
| Inter Variable | 5.2.8 melalui Fontsource |
| PHPUnit | 10.5.67 |

Bootstrap, ikon, font, dan gambar dilayani dari direktori public/assets. Dependency PHP mengikuti composer.lock.

## Desain antarmuka

[Referensi landing page dosen](references/Referensi_Landing_Page.png) menempatkan pesan utama di kiri hero, ilustrasi ponsel di kanan, dan kategori serta kartu sesudah hero. TIKETIN menggunakan susunan tersebut dengan komposisi gambar orisinal, navbar sederhana, dan palet berikut. Asal visual dan lisensi tercatat di [ASSETS.md](docs/ASSETS.md).

| Token | Nilai |
| --- | --- |
| Navy / radius dasar | #0B2040 · 8 px |
| Primary / secondary / accent | #123B72 · #2563EB · #F59E0B |
| Latar / permukaan | #F1F5F9 · #FFFFFF |
| Teks utama / sekunder | #0F172A · #475569 |
| Border / sukses / error | #E2E8F0 · #15803D · #DC2626 |

## Implementasi landing page

### 1. Navbar dan identitas TIKETIN

Logo SVG membuka beranda. Menu menuju katalog, kategori, Cara Beli, dan bantuan. Navigasi mobile dapat dibuka lewat tombol Bootstrap dengan status yang dibaca teknologi bantu. [Komponen navbar](app/Views/components/navbar.php)

![Navbar dan hero desktop](docs/screenshots/02-navbar-hero.png)

### 2. Hero

Foto hero menggambarkan pengunjung event dengan contoh tiket di ponsel. Judul dan tombol tetap berupa teks dan elemen HTML. Elemen picture memilih crop desktop atau mobile berdasarkan lebar viewport. [View beranda](app/Views/public/home.php)

### 3. Keunggulan platform

Tiga penjelasan memperkenalkan pencarian yang praktis, informasi tiket yang tersedia saat ini, dan rencana tiket digital. Bagian ini terlihat pada [tampilan beranda penuh](docs/screenshots/01-landing-page-full.png).

### 4. Pencarian event

Form GET mengirim parameter q. Model menggabungkan pencarian pada nama event, venue, dan alamat. Pencarian mempertahankan kategori yang aktif. [EventModel](app/Models/EventModel.php)

![Contoh hasil pencarian venue](docs/screenshots/04-search-results.png)

### 5. Filter kategori

Kategori dimuat dari tabel event_categories. Filter membawa kata kunci yang sudah diisi dan menandai pilihan aktif. Pengunjung dapat mengatur ulang filter bila perlu.

![Filter Festival dan Pameran](docs/screenshots/05-category-filter.png)

### 6. Kartu event dan informasi tiket

Kartu memuat poster, kategori, tanggal WIB, lokasi, harga terendah yang masih dapat ditawarkan, dan ketersediaan. Stok adalah kuota dikurangi reservasi dan penjualan. Status penjualan dan waktu acara memengaruhi hasil. Kartu memakai poster WebP responsif serta cadangan SVG. [Komponen kartu](app/Views/components/event_card.php)

![Penelusuran dan kartu event desktop](docs/screenshots/03-event-discovery.png)

### 7. Cara Beli

Empat ilustrasi memperkenalkan rencana alur dari pencarian hingga e-ticket. Edisi tugas berhenti pada katalog dan rincian tiket.

### 8. Footer

Footer menampilkan logo, konteks proyek PBKK, dan tautan ke bagian utama. Informasi bantuan menjelaskan sifat fiktif event dan batas fungsi edisi ini. [Komponen footer](app/Views/components/footer.php)

![Cara Beli, bantuan, dan footer](docs/screenshots/06-cara-beli-footer.png)

### 9. Desain responsif

Grid katalog menyesuaikan jumlah kolom dengan lebar layar. Tampilan mobile memakai navigasi yang dapat dilipat, hero dengan crop tersendiri, serta kartu satu kolom. [CSS storefront](public/assets/css/storefront.css)

![Hero pada lebar 390 px](docs/screenshots/07-mobile-hero.png)
![Kartu dan kategori pada lebar 390 px](docs/screenshots/08-mobile-events.png)

## Implementasi CodeIgniter 4

[Routes.php](app/Config/Routes.php) menetapkan tiga rute GET untuk beranda, katalog, dan detail event. HomeController menormalkan parameter lalu memakai EventCategoryModel dan EventModel untuk mengambil data. TicketAvailability menghitung status dari jadwal serta stok. View meng-escape teks dan atribut sesuai konteks.

MariaDB memakai konfigurasi lokal di .env, kolasi utf8mb4_unicode_ci, dan zona waktu aplikasi Asia/Jakarta. Empat tabel domain menyimpan penyelenggara fiktif tanpa akun, kategori, event, dan jenis tiket. Tabel migrations mencatat versi skema. FK menjaga hubungan event dengan penyelenggara serta kategori dan mengikat jenis tiket ke event. DatabaseSeeder mengisi lima kategori, sepuluh event, dan enam belas jenis tiket. Tanggal demo dihitung relatif terhadap hari seeding dan pengulangan seeder mempertahankan data yang sudah ada.

~~~mermaid
flowchart LR
    A[Browser] --> B[Routes GET]
    B --> C[HomeController]
    C --> D[Model katalog dan kategori]
    D --> E[(MariaDB)]
    D --> C
    C --> F[View publik]
    F --> A
~~~

## Struktur folder

~~~text
TIKETIN-LandingPage/
├── app/
│   ├── Config/
│   ├── Controllers/PublicSite/
│   ├── Database/{Migrations,Seeds}/
│   ├── Models/
│   ├── Services/
│   └── Views/
├── docs/screenshots/
├── public/assets/
├── references/
├── tests/
├── writable/
├── .env.example
├── composer.json
├── composer.lock
└── spark
~~~

## Instalasi dan menjalankan aplikasi

Gunakan PHP 8.2 atau lebih baru dengan intl, mbstring, MySQLi, dan ekstensi yang diperiksa Composer. Contoh berikut memakai MariaDB yang sudah berjalan pada 127.0.0.1:3307. Ganti lokasi mysql.exe dan akun basis data sesuai instalasi. Tambahkan opsi -p untuk memasukkan sandi secara interaktif bila akun membutuhkannya.

~~~powershell
Set-Location 'C:\Kuliah\Semester 5\PBKK\TIKETIN-LandingPage'
composer install --prefer-dist --no-interaction
composer check-platform-reqs
if (-not (Test-Path -LiteralPath '.env')) { Copy-Item -LiteralPath '.env.example' -Destination '.env' }
~~~

Isi database.default.username dan database.default.password di .env. Isi pasangan database.tests bila akan menjalankan PHPUnit. Untuk instalasi baru, buat skema berikut setelah memverifikasi port dan identitas server.

~~~powershell
$db = 'C:\xampp\mysql\bin\mysql.exe'
& $db --protocol=TCP -h 127.0.0.1 -P 3307 -u root -e 'SELECT @@port, @@version, @@datadir;'
& $db --protocol=TCP -h 127.0.0.1 -P 3307 -u root -e 'CREATE DATABASE db_tiketin_landing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
php spark migrate
php spark db:seed DatabaseSeeder
php spark serve --host 127.0.0.1 --port 8081
~~~

Buka [TIKETIN Landing Page](http://127.0.0.1:8081/). Document root aplikasi adalah public/.

## Hasil pengujian

Pada 3 Desember 2026, PHPUnit menyelesaikan **9 tes dan 114 assertion** pada db_tiketin_landing_test. Tes mencakup pencarian nama, venue, dan alamat, filter kategori tunggal dan gabungan, visibilitas event, perhitungan harga dan stok dari database, escaping, serta poster cadangan. Migrasi dan dua eksekusi seeder menghasilkan empat tabel domain, satu tabel metadata, dua penyelenggara, lima kategori, sepuluh event, dan enam belas jenis tiket.

Chrome membuka aplikasi tujuan dengan HTTP 200 pada 1440 × 960 dan 390 × 844 px. Pencarian, kategori, filter gabungan, detail publik, navigasi mobile, dan aset lokal berhasil diperiksa tanpa overflow horizontal atau error browser. Delapan gambar pada README berasal dari sesi tersebut. Daftar rute berisi tiga GET publik. Pemeriksaan URL langsung mengonfirmasi endpoint dari tahap lanjutan tidak tersedia.

Untuk menjalankan suite lokal, siapkan skema uji terpisah dan akun yang berwenang di .env. Suite akan menjalankan migrasi dan membatalkan perubahan fixture setelah setiap tes.

~~~powershell
& 'C:\xampp\mysql\bin\mysql.exe' --protocol=TCP -h 127.0.0.1 -P 3307 -u root -e 'CREATE DATABASE db_tiketin_landing_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
php vendor/bin/phpunit --colors=never
~~~

## Kesimpulan

Implementasi ini menunjukkan cara CodeIgniter 4 menghubungkan rute, controller, model, migration, seeder, dan view untuk katalog event responsif. Cakupan pengumpulan adalah landing page, penelusuran katalog, dan informasi tiket. Pemesanan, pembayaran, penerbitan e-ticket, dan portal pengelolaan berada di luar edisi ini.
