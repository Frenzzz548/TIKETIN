# Stage 1 — Project Foundation, Database & Landing Page

Stage 1 mencakup appstarter CI4 pada root workspace, konfigurasi lokal, 14 migration dan model domain, perintah provisioning admin, seeder, desain bersama, dan katalog publik responsif. Katalog menggunakan GET / serta /events untuk pencarian dan filter. Halaman menjelaskan alur pembelian yang direncanakan. Seluruh isi katalog adalah contoh fiktif.

## Audit referensi

| Referensi | Adaptasi atau keputusan |
| --- | --- |
| PRD_Aplikasi_TIKETIN_CodeIgniter4.pdf | Seluruh 20 halaman dibaca. FR-001–068, NFR-001–015, empat peran, aturan transaksi, relasi, dan penerimaan dicatat pada dokumen relevan. Roadmap tujuh tahap dari pemilik menggantikan pembagian delapan sprint PRD. |
| Diagram_Alur_Aplikasi.png | Alur katalog → pemesanan → pembayaran → penerbitan → check-in dan penugasan petugas dipertahankan untuk roadmap. Warna utama mengikuti token PRD. |
| Diagram_Alur_Customer.png | Penyimpanan peserta sebelum pembayaran disediakan melalui booking_attendees. Pemilihan metode pembayaran dan delivery tiket dijadwalkan bersama masing-masing modul. |
| Referensi_Landing_Page.png | Brief menyebut .webp, sedangkan file yang tersedia dan ditinjau adalah .png. Navigasi, hero dua area, kategori, dan hierarki kartu diadaptasi ke navy, biru, amber, dan HTML responsif. Label Event Mendatang digunakan karena katalog memiliki data jadwal. Kategori mengikuti lima nilai PRD. |

## Lingkungan terverifikasi

| Komponen | Nilai |
| --- | --- |
| PHP CLI | 8.5.12, C:\xampp\php\php.exe |
| Konfigurasi PHP | C:\xampp\php\php.ini |
| Composer | 2.11.1 |
| CodeIgniter | Appstarter dan framework 4.7.6 |
| PHPUnit | 10.5.67 |
| Git | 2.55.0.windows.5. Repositori berada pada folder induk PBKK |
| MariaDB | 10.11.16, 127.0.0.1:3307, data lokal pada .tiketin-mariadb |
| Frontend | Bootstrap 5.3.8, Bootstrap Icons 1.13.2, Inter Variable dari paket 5.2.8 |
| HTTP | http://127.0.0.1:8080/ |

Ekstensi intl, mbstring, mysqli, openssl, curl, fileinfo, gd, dom, xml, xmlwriter, dan zip terdeteksi. CI4 memerlukan intl dan mbstring. Stage 1 juga memakai mysqli, DOM/XML untuk tes, serta GD WebP untuk penyiapan aset. GD, fileinfo, ZIP, dan OpenSSL tersedia untuk penanganan media, ekspor, serta integrasi yang direncanakan. Seluruh persyaratan platform Composer diterima.

Port 3307 awalnya tidak melayani koneksi. Instance khusus proyek dibuat dari binary XAMPP yang sudah terpasang, dengan bind ke loopback dan direktori data baru. Konfigurasi PHP dan XAMPP global tetap seperti sebelumnya. Saat pemeriksaan awal menggunakan php spark --version, CLI menampilkan daftar command dan peringatan tput pada terminal Windows. Perintah routes, migrate, dan db:seed berjalan serta diverifikasi secara langsung.

## Data demo dan provisioning

DatabaseSeeder membuat empat peran, lima kategori, dua organizer, dua officer, tiga customer, sepuluh event published, 16 kategori tiket, dan sepuluh penugasan. Pembuatan event mengikuti tanggal Jakarta saat seed pertama dengan jarak 12–49 hari. Setel tiketin.demoDate dalam format YYYY-MM-DD untuk baseline yang tetap. Seed ulang melewati data yang sudah ada dan mempertahankan tanggal serta hash. Katalog memberi contoh penjualan aktif, segera dibuka, dan berakhir.

Akun demo memakai alamat .example.test, hash acak, dan status inactive. Buat admin awal dengan alamat milik pemilik di lingkungan yang telah diverifikasi. Masukkan secret melalui prompt PowerShell. Blok finally menghapus variabel proses setelah command selesai.

~~~powershell
$tiketinAdminSecret = Read-Host 'Password admin (14–72 byte)' -AsSecureString
$env:TIKETIN_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', $tiketinAdminSecret).Password
try {
    php spark tiketin:admin 'alamat-admin@contoh.test'
} finally {
    Remove-Item Env:TIKETIN_ADMIN_PASSWORD
    Remove-Variable tiketinAdminSecret
}
~~~

## Roadmap dan keputusan terbuka

| Stage | Hasil |
| --- | --- |
| 1 — Project Foundation, Database & Landing Page | Skema, data demo, katalog, aset, serta bukti pengujian |
| 2 — Authentication & Management Portal | Registrasi, login, profil, pengelolaan pengguna, proteksi objek, dan portal empat peran |
| 3 — Event & Ticket Management | Pengelolaan event dan tiket, detail publik, upload poster, dan kebijakan publikasi |
| 4 — Booking & Payment Engine | Reservasi, pemesanan, callback, dan integrasi sandbox |
| 5 — E-Ticket & QR Validation | Penerbitan tiket, PDF, pengiriman, dan validasi check-in |
| 6 — Reporting & Dashboard Completion | Rekap, dashboard, ekspor, dan audit yang relevan |
| 7 — Finalization, Testing & Documentation | UAT, uji beban, keamanan, dan deployment |

Pemilik meninjau Stage 2 sebelum melanjutkan ke Stage 3. Keputusan berikutnya meliputi persetujuan publikasi event, gateway dan biaya pembayaran, kebijakan refund, serta pencabutan penugasan petugas dengan histori.

## Stage 2 — Authentication & Management Portal

Stage 2 menggunakan instance MariaDB lokal yang sama dan menambahkan migration maju pada users. Katalog publik mempertahankan visual dan perilaku pencarian Stage 1. Masuk dan Daftar muncul untuk tamu dan menu akun muncul setelah autentikasi.

| Metode | Route |
| --- | --- |
| GET | /login, /register |
| POST | /auth/login, /auth/register, /logout |
| GET | /profile, /admin/dashboard, /organizer/dashboard, /officer/dashboard, /customer/dashboard |
| POST | /profile/update, /profile/password |
| GET | /admin/users, /admin/users/create, /admin/users/{id}, /admin/users/{id}/edit |
| POST | /admin/users, /admin/users/{id}/update, /admin/users/{id}/status, /admin/users/{id}/reset-password |

Registrasi membuat customer aktif. Admin menetapkan peran dan status saat membuat akun dan dapat mengatur ulang password dengan konfirmasi. Profil hanya menulis akun yang sedang masuk. Perubahan email atau password memerlukan password saat ini. Pemulihan password lewat email ditunda sampai layanan email serta token pemulihan dapat dikonfigurasi dan diuji.

### Provisioning Stage 2

Jalankan PowerShell dari root TIKETIN setelah memverifikasi identitas MariaDB dengan SELECT VERSION(), @@port, @@datadir dan menjalankan php spark migrate. Gunakan alamat email admin milik pemilik. Setiap prompt berikut meminta password lokal yang tidak dimasukkan ke riwayat command.

~~~powershell
Set-Location 'C:\Kuliah\Semester 5\PBKK\TIKETIN'
$tiketinEmail = Read-Host 'Email administrator'
$tiketinSecret = Read-Host 'Password administrator (14–72 byte)' -AsSecureString
$env:TIKETIN_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new('', $tiketinSecret).Password
try {
    php spark tiketin:admin $tiketinEmail
} finally {
    Remove-Item Env:TIKETIN_ADMIN_PASSWORD
    Remove-Variable tiketinSecret
}

foreach ($tiketinDemo in @('organizer1','officer1','customer1')) {
    $tiketinSecret = Read-Host "Password $tiketinDemo (14–72 byte)" -AsSecureString
    $env:TIKETIN_DEMO_PASSWORD = [System.Net.NetworkCredential]::new('', $tiketinSecret).Password
    try {
        php spark tiketin:demo-users "$tiketinDemo@tiketin.example.test"
    } finally {
        Remove-Item Env:TIKETIN_DEMO_PASSWORD
        Remove-Variable tiketinSecret
    }
}
~~~

Command demo mempertahankan ID, event, dan penugasan. Pass --replace hanya untuk mengganti password akun demo aktif secara sengaja. Pemilik dapat keluar dari server yang dijalankan di terminal sendiri dengan Ctrl+C. Untuk instance yang berjalan di latar, cek @@datadir dan PID listener sebelum menggunakan mysqladmin shutdown pada instance TIKETIN. Petunjuk startup ada di README.

### Menghentikan instance MariaDB TIKETIN

Gunakan perintah ini hanya saat perlu menghentikan server lokal. Pemeriksaan direktori menghentikan prosedur bila port 3307 ditempati instance lain.

~~~powershell
Set-Location 'C:\Kuliah\Semester 5\PBKK\TIKETIN'
$tiketinExpected = (Resolve-Path -LiteralPath '.tiketin-mariadb').Path
$tiketinActual = & 'C:\xampp\mysql\bin\mysql.exe' --protocol=TCP -h 127.0.0.1 -P 3307 -u root --batch --raw --skip-column-names -e 'SELECT @@datadir'
if ($LASTEXITCODE -ne 0 -or $tiketinActual.TrimEnd('\', '/') -ne $tiketinExpected) {
    throw 'Instance pada port 3307 bukan instance TIKETIN.'
}
& 'C:\xampp\mysql\bin\mysqladmin.exe' --protocol=TCP -h 127.0.0.1 -P 3307 -u root shutdown
~~~

## Stage 3 — Event & Ticket Management

Katalog ada di GET /events dengan pencarian nama/venue/alamat, filter kategori dan jadwal, serta urutan jadwal, baru ditambahkan, dan harga. Harga urutan memakai harga aktif terendah yang dapat digunakan pada saat itu. Event tanpa harga berlaku diurutkan terakhir pada kedua mode harga. Daftar memakai 12 kartu per halaman dan mempertahankan filter. GET /events/{slug} memakai visibilitas yang sama. Event terbit yang sedang berlangsung masih terlihat hingga waktu selesai dan tiketnya berstatus penjualan berakhir. Kategori tiket nonaktif tetap dapat dikelola di portal.

Event dimulai sebagai draf. Admin memilih organizer aktif pada saat membuat event. Organizer menjadi pemilik draf yang dibuatnya. Publikasi langsung tersedia bagi admin dan organizer pemilik setelah informasi lengkap, jadwal masih akan datang, organizer aktif, dan minimal satu tiket aktif dengan periode penjualan valid. Poster cadangan tersedia jika unggahan kosong. Pengarsipan bersifat terminal dan menyembunyikan event serta poster terkelolanya dari publik. Jadwal lintas tengah malam belum didukung.

Rute portal menggunakan /admin/event-categories, /admin/events dan /organizer/events. Detail event terhubung ke /{id}/tickets dan /{id}/assignments. Officer memiliki akses baca di /officer/events untuk event yang benar-benar ditugaskan. Status dan penghapusan memakai POST serta CSRF. Penghapusan draf, pengarsipan, penghapusan tiket, dan pelepasan petugas menampilkan konfirmasi.

Untuk mencoba secara lokal, siapkan admin dan organizer aktif melalui [provisioning](#provisioning-stage-2). Buat draf di /organizer/events/create, tambahkan kategori tiket di detail event, kemudian terbitkan. Buka /events di jendela tamu dan telusuri judul event tersebut. Uji officer dengan akun demo aktif yang ditugaskan dari detail event.

## Stage 4 — Booking & Payment Engine

Brief Stage 4 menetapkan dua mode pembayaran dan biaya admin serta diskon nol. Implementasi memprioritaskan simulasi lokal dan Midtrans Snap Sandbox. Ini memenuhi alur pengembangan lokal dari diagram dan memisahkan pengujian gateway eksternal. Booking Midtrans yang belum bisa diverifikasi menahan reservasi agar stok tidak digunakan kembali lebih awal.

Lingkungan Windows memakai PHP 8.5.12, Composer 2.11.1, CI4 4.7.6, dan MariaDB 10.11.16 pada 127.0.0.1:3307 dengan direktori data .tiketin-mariadb. Aplikasi lokal berjalan di http://127.0.0.1:8080/. Migrasi 16 diterapkan pada instance TIKETIN yang terverifikasi, dengan 7 pengguna, 10 event, 16 kategori tiket, dan 10 penugasan sebelumnya tetap tersedia. Tes dan fixture transaksi memakai db_tiketin_test. [Menjalankan lokal](../README.md#mencoba-stage-4) · [Konfigurasi, CLI, dan restart](PAYMENT.md) · [Hasil pengujian](TESTING.md#stage-4--booking--payment-engine)

Stage 5 dapat mengandalkan booking paid, settlement yang sah, dan peserta tersimpan per unit. QR dan penerbitan menunggu instruksi pemilik setelah peninjauan Stage 4.
