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
| PHP CLI | 8.5.12 |
| Konfigurasi PHP | Periksa dengan php --ini |
| Composer | 2.11.1 |
| CodeIgniter | Appstarter dan framework 4.7.6 |
| PHPUnit | 10.5.67 |
| Git | 2.55.0.windows.5 |
| MariaDB | 10.11.16, 127.0.0.1:3307, data lokal pada .tiketin-mariadb |
| Frontend | Bootstrap 5.3.8, Bootstrap Icons 1.13.2, Inter Variable dari paket 5.2.8 |
| HTTP | http://127.0.0.1:8080/ |

Ekstensi intl, mbstring, mysqli, openssl, curl, fileinfo, gd, dom, xml, xmlwriter, dan zip terdeteksi. CI4 memerlukan intl dan mbstring. Stage 1 juga memakai mysqli, DOM/XML untuk tes, serta GD WebP untuk penyiapan aset. GD, fileinfo, ZIP, dan OpenSSL tersedia untuk penanganan media, ekspor, serta integrasi yang direncanakan. Seluruh persyaratan platform Composer diterima.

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
| 7 — Finalization, Testing & Documentation | Regresi, audit, reproduksibilitas instalasi, dan publikasi akademik |

Keputusan pengembangan dicatat pada bagian tiap tahap dan matriks persyaratan.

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
Set-Location '.'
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

## Stage 3 — Event & Ticket Management

Katalog ada di GET /events dengan pencarian nama/venue/alamat, filter kategori dan jadwal, serta urutan jadwal, baru ditambahkan, dan harga. Harga urutan memakai harga aktif terendah yang dapat digunakan pada saat itu. Event tanpa harga berlaku diurutkan terakhir pada kedua mode harga. Daftar memakai 12 kartu per halaman dan mempertahankan filter. GET /events/{slug} memakai visibilitas yang sama. Event terbit yang sedang berlangsung masih terlihat hingga waktu selesai dan tiketnya berstatus penjualan berakhir. Kategori tiket nonaktif tetap dapat dikelola di portal.

Event dimulai sebagai draf. Admin memilih organizer aktif pada saat membuat event. Organizer menjadi pemilik draf yang dibuatnya. Publikasi langsung tersedia bagi admin dan organizer pemilik setelah informasi lengkap, jadwal masih akan datang, organizer aktif, dan minimal satu tiket aktif dengan periode penjualan valid. Poster cadangan tersedia jika unggahan kosong. Pengarsipan bersifat terminal dan menyembunyikan event serta poster terkelolanya dari publik. Jadwal lintas tengah malam belum didukung.

Rute portal menggunakan /admin/event-categories, /admin/events dan /organizer/events. Detail event terhubung ke /{id}/tickets dan /{id}/assignments. Officer memiliki akses baca di /officer/events untuk event yang benar-benar ditugaskan. Status dan penghapusan memakai POST serta CSRF. Penghapusan draf, pengarsipan, penghapusan tiket, dan pelepasan petugas menampilkan konfirmasi.

Untuk mencoba secara lokal, siapkan admin dan organizer aktif melalui [provisioning](#provisioning-stage-2). Buat draf di /organizer/events/create, tambahkan kategori tiket di detail event, kemudian terbitkan. Buka /events di jendela tamu dan telusuri judul event tersebut. Uji officer dengan akun demo aktif yang ditugaskan dari detail event.

## Stage 4 — Booking & Payment Engine

Brief Stage 4 menetapkan dua mode pembayaran dan biaya admin serta diskon nol. Implementasi memprioritaskan simulasi lokal dan Midtrans Snap Sandbox. Ini memenuhi alur pengembangan lokal dari diagram dan memisahkan pengujian gateway eksternal. Booking Midtrans yang belum bisa diverifikasi menahan reservasi agar stok tidak digunakan kembali lebih awal.

Lingkungan Windows memakai PHP 8.5.12, Composer 2.11.1, CI4 4.7.6, dan MariaDB 10.11.16 pada 127.0.0.1:3307 dengan direktori data .tiketin-mariadb. Aplikasi lokal berjalan di http://127.0.0.1:8080/. Migrasi 16 diterapkan pada instance TIKETIN yang terverifikasi, dengan 7 pengguna, 10 event, 16 kategori tiket, dan 10 penugasan sebelumnya tetap tersedia. Tes dan fixture transaksi memakai db_tiketin_test. [Menjalankan lokal](../README.md#demo-pbkk) · [Konfigurasi, CLI, dan restart](PAYMENT.md) · [Hasil pengujian](TESTING.md#stage-4--booking--payment-engine)

Penerbitan pada tahap berikutnya memakai booking lunas dengan settlement yang sah dan satu peserta tersimpan per unit.

## Stage 5 — E-Ticket & QR Validation

### Verifikasi awal

Aplikasi lokal, dependensi, dan 16 migrasi di setiap skema diverifikasi sebelum Stage 5. Baseline Stage 4 lulus dengan 58 tes dan 658 assertion.

### Setup dan demo lokal

Jalankan perintah dari root aplikasi utama. Gunakan instance MariaDB lokal yang terverifikasi dan konfigurasi .env yang sudah ada. Ekstensi GD dan DOM diperlukan untuk dokumen tiket.

~~~powershell
composer install
composer check-platform-reqs
php spark migrate:status
php spark serve --host 127.0.0.1 --port 8080
php spark tiketin:audit-bookings
~~~

1. Masuk sebagai customer. Selesaikan pembayaran simulasi atau checkout event gratis. Buka **Lihat E-Ticket** dari booking atau bukti transaksi. Daftar lengkap tersedia di /customer/tickets. Buka satu tiket lalu pilih **Unduh PDF**.
2. Untuk demo check-in, siapkan event yang masih bisa dijual dan dimulai dalam dua jam, lalu tugaskan akun officer aktif melalui portal event. Gunakan tiket yang telah lunas. Event seed yang masih jauh akan menampilkan status check-in tertutup.
3. Masuk sebagai officer, buka **Check-in**, dan pilih event penugasan. Gunakan kamera atau isi kode ET dari tiket untuk mencatat kehadiran. Penggunaan ulang menampilkan waktu check-in sebelumnya.
4. Buka **Kehadiran** sebagai organizer pemilik atau admin untuk melihat tiket terbit, sisa yang bisa check-in, serta histori peserta, waktu, dan petugas. Akses organizer dan officer dibatasi sesuai kepemilikan atau penugasan.

Akun demo tetap mengikuti prosedur aktivasi lokal yang sudah tersedia. [Provisioning Stage 2](#provisioning-stage-2)

Secara default, check-in dibuka 120 menit sebelum acara dan ditutup tepat pada waktu selesai. Ubah tiketin.checkInBeforeMinutes melalui .env dengan nilai 0–1440 bila pengelola membutuhkan batas yang berbeda. Event terbit dan arsip dapat menerima pemegang tiket selama jendela itu. Pengarsipan pada Stage 3 menghentikan penjualan baru dan menjaga komitmen kepada pemegang tiket. Kamera browser memerlukan konteks aman. Gunakan localhost atau 127.0.0.1 untuk demo dan HTTPS pada deployment. Izin kamera yang ditolak atau perangkat yang tidak tersedia tetap memungkinkan input manual.

Untuk rekonsiliasi lokal booking yang lunas sebelum fitur ini, jalankan php spark tiketin:issue-tickets KODE_BOOKING. Tanpa kode, command memproses paling banyak 50 booking lunas yang masih memiliki peserta tanpa tiket. Jalankan lagi bila batch penuh. Operasi ini hanya menerbitkan tiket yang kurang dan mencatat audit.

QR PNG menggunakan chillerlan/php-qrcode 5.0.5 dan GD. PDF memakai Dompdf 3.1.6 dengan sumber jaringan, PHP, dan JavaScript dinonaktifkan. Pemindai memakai jsQR 1.4.0 dan getUserMedia. Distribusi JavaScript dan lisensinya tersedia di public/assets/vendor/. PDF dan QR dibuat saat diminta dari rute privat customer. Pengiriman email, transaksi Midtrans Sandbox aktual, dan pelaporan lengkap berada di luar verifikasi Stage 5. [chillerlan/php-qrcode](https://github.com/chillerlan/php-qrcode) · [Dompdf](https://github.com/dompdf/dompdf) · [jsQR](https://github.com/cozmo/jsQR)

Implementasi Stage 5 berada di aplikasi utama lokal. Bukti pengujian dan tangkapan layar tercatat di [TESTING.md](TESTING.md).

## Stage 6 — Reporting & Dashboard Completion

Preflight memakai PHP 8.5.12, CI4 4.7.6, MariaDB 10.11.16 pada port 3307, serta 16 migrasi yang sama. Beranda merespons HTTP 200 dan baseline Stage 5 lulus 64 tes serta 726 assertion. Pengerjaan Stage 6 menggunakan aplikasi utama lokal. README utama lokal diperbarui di .tiketin-main-README.local.md. README pengumpulan di root dan aplikasi standalone dipertahankan.

### Definisi metrik dan periode

| Laporan | Kolom tanggal | Definisi |
| --- | --- | --- |
| Penjualan Tiket | Waktu settlement | Jumlah booking_items.quantity dan subtotal tersimpan per kategori tiket pada payment yang sah. Harga kategori saat ini tidak dipakai. |
| Nilai Settlement | Waktu settlement | Satu pembayaran sah untuk setiap booking, dikelompokkan per event dan penyedia. Nilai berasal dari payments.amount. |
| Status Pemesanan | Waktu booking | Satu hitungan per booking dengan status saat ini. Kolom settlement sah memakai kondisi pembayaran yang sama dengan laporan settlement. |
| Status Pembayaran | Waktu percobaan | Setiap percobaan dihitung menurut status saat ini. Hanya percobaan yang menjadi settlement sah membawa nilai. |
| Kinerja Event | Waktu booking | Perbandingan event memakai booking dalam periode. Unit dan nilai mengacu pada settlement sah dari kelompok booking tersebut. Event tanpa aktivitas tampil dengan nol. |
| Kehadiran dan Peserta | Waktu tiket terbit | Tiket terbit adalah jumlah e_tickets. Kehadiran menampilkan check-in yang sudah tercatat saat laporan dibuka untuk tiket pada kelompok tanggal terbit tersebut. |

Tanggal memakai Asia/Jakarta. Periode bawaan adalah 30 hari termasuk hari ini. Batas bawah inklusif dari pukul 00.00 dan batas atas eksklusif pada tengah malam setelah tanggal akhir. Rentang maksimum 366 hari. Label tanggal di masing-masing laporan menjelaskan mengapa total dari dua kelompok tanggal dapat berbeda.

Settlement sah memerlukan booking paid, payment paid dan paid_at, penyedia dan nominal yang cocok, serta tanpa pengecualian rekonsiliasi. Unique index settled_booking_id menjaga satu payment kanonik untuk tiap booking. Percobaan ulang tidak meningkatkan settlement. Booking gratis menambah booking dan unit dengan nilai Rp 0. Nilai tiket menggunakan subtotal snapshot. Nilai settlement mencakup biaya dan diskon yang tersimpan. Keduanya sama pada kebijakan aktif dengan biaya dan diskon nol.

Nilai simulasi dan Midtrans Sandbox ditampilkan terpisah di dasbor, serta dicantumkan per penyedia pada laporan settlement. Sandbox merupakan mode uji eksternal. Penyedia produksi belum aktif. Nilai legacy, jika ada, diberi label historis tanpa klasifikasi produksi. Tidak ada seed transaksi di development.

Kapasitas, reservasi, dan sisa kuota merupakan posisi stok saat ini pada event yang dipilih. Sisa kuota dihitung dari kuota dikurangi unit yang dijual dan direservasi. Persentase kehadiran memakai check-in dibagi jumlah peserta tercakup. Jumlah tercakup adalah check-in yang tercatat ditambah tiket valid, lunas, dan belum dipakai. Tiket yang sudah dicatat tetap ada di histori bila status pembayarannya berubah. Bila tidak ada peserta tercakup, persentase adalah 0%.

### Akses, filter, dan ekspor

- **Admin** melihat agregasi platform, peran pengguna, status event, grafik tren, perbandingan event, serta laporan dan ekspor. **Organizer** melihat ringkasan yang sama untuk event miliknya, termasuk kategori tiket dan kehadiran.
- **Officer** memilih event penugasan untuk melihat jumlah tiket, kehadiran, peserta tersisa, dan check-in terbaru. Tautan menuju pemindai Stage 5. **Customer** melihat booking, pembayaran tertunda, tiket aktif atau terpakai, serta event mendatang dari booking lunas miliknya.
- Filter event dan kategori tiket diperiksa terhadap scope. Perubahan ID lintas kepemilikan ditolak. Filter tanggal, kategori event, penyedia, dan status memakai input tervalidasi serta binding query. Grafik memiliki tabel alternatif. Ringkasan operasional dan daftar terbaru tetap menunjukkan riwayat dalam scope peran.
- Laporan tampil 12 baris per halaman. Total dihitung dari seluruh data terfilter dalam snapshot transaksi yang sama dengan baris halaman atau ekspor. Urutan konsisten. Ekspor membaca filter yang sama dan dimulai dari baris pertama.
- CSV mengandung BOM UTF-8 dan menetralkan sel yang menyerupai formula spreadsheet. Batas CSV 500 baris dan PDF 150 baris. Jika batas terlampaui, persempit filter. File dihasilkan dalam respons unduhan privat. Publikasi file di path statis tidak diperlukan.
- Daftar peserta menyertakan nama dan kehadiran karena diperlukan untuk operasional event. Email peserta, kredensial, kode tiket, dan QR dikeluarkan dari laporan. Scope tetap berlaku pada CSV dan PDF.

PRD FR-061–067 menyebut PDF dan Excel. Tahap aktif meminta PDF dan CSV untuk pertukaran data spreadsheet. Tidak ada berkas XLSX atau dependensi spreadsheet baru. PDF menggunakan Dompdf yang sudah terpasang dan grafik memakai Canvas tanpa CDN. Tidak ada migrasi baru. [Bukti pengujian Stage 6](TESTING.md#stage-6--reporting--dashboard-completion)

### Demo lokal

1. Buka http://127.0.0.1:8080/ dan masuk menggunakan akun aktif. Jika perlu, jalankan php spark serve --host 127.0.0.1 --port 8080 dari root.
2. Sebagai admin, buka **Laporan**. Pilih jenis laporan, tentukan tanggal dan event, lalu bandingkan **Total periode** dengan hasil CSV dan PDF. Sebagai organizer, daftar event dan hasil dibatasi pada miliknya.
3. Sebagai officer, pilih event pada dasbor dan buka **Pindai atau Masukkan Kode**. Sebagai customer, buka **Tiket Saya** dari dasbor atau pilih booking untuk melanjutkan pembayaran.
4. Jalankan php spark tiketin:audit-bookings untuk pemeriksaan baca-saja pada stok, pembayaran, tiket, kehadiran, dan rekonsiliasi metrik.

## Stage 7 — Finalisasi dan publikasi

Rilis akademik mencakup aplikasi utama dan pengumpulan landing page mandiri. Aplikasi utama tetap memakai simulasi untuk demo lokal. Tidak ada perubahan skema atau paket Composer dalam finalisasi. Bukti operasional memakai data fiktif pada skema uji, dan tangkapan layar menutupi kredensial tiket.

Peninjauan Chrome menemukan kolom kategori tiket terlalu sempit pada tablet. Portal menggunakan menu lipat di bawah 992 px dan menjaga harga serta judul kolom tetap utuh. Kategori aktif pada draf event menampilkan bahwa penjualan menunggu event terbit. Ringkasan officer memperjelas jumlah peserta yang tercakup dan memberi petunjuk untuk menggeser tabel pada ponsel.

Untuk pengujian instalasi, gunakan salinan publik yang bersih dan skema MariaDB baru di luar `db_tiketin`. Ikuti [panduan instalasi](../README.md#instalasi-di-powershell), jalankan migrasi dan seed demo, buat admin dengan sandi lokal, lalu buka beranda, katalog, dan dasbor. Cocokkan hasil dengan [pengujian Stage 7](TESTING.md#stage-7--finalisasi-dan-publikasi).

## Stage 8 — Deployment publik

Demo akademik memakai PHP native Alwaysdata Free, MariaDB cloud yang terpisah, dan document root `public/`. Simulasi di mode production memerlukan opt-in eksplisit. Seed demo untuk instalasi cloud kosong juga memerlukan izin CLI sekali pakai. Aplikasi cloud memakai konfigurasi serta runtime privat yang persisten, terpisah dari paket rilis.

Preflight Linux, migrasi, seed fiktif, HTTPS, uji alur empat peran, dan regresi lokal telah selesai. Tugas penjadwalan berkala dikelola dari dashboard Alwaysdata. [Panduan deployment](DEPLOYMENT.md) · [Bukti Stage 8](TESTING.md#stage-8--deployment-publik)
