# Arsitektur TIKETIN

TIKETIN menggunakan modular monolith CodeIgniter 4. Satu aplikasi PHP melayani halaman publik dan portal berdasarkan peran. Satu database MariaDB menyimpan katalog, identitas, dan histori transaksi.

~~~mermaid
flowchart LR
    Browser["Browser"] --> Router["Routes eksplisit dan filters CI4"]
    Router --> Public["PublicSite HomeController"]
    Public --> Models["EventModel dan EventCategoryModel"]
    Models --> Database[("MariaDB")]
    Public --> Views["CI4 Views, Bootstrap 5, dan aset lokal"]
    Views --> Browser
    Router -. Tahap 2–6 .-> Portals["Portal berdasarkan peran"]
    Portals -.-> Services["Service Layer untuk transaksi dan otorisasi"]
    Services -.-> Database
    Services -.-> Integrations["Gateway pembayaran, email, PDF, dan QR"]
~~~

GET / dan GET /events menggunakan HomeController. Controller memvalidasi bentuk dan panjang q, mencocokkan kategori dengan slug yang tersedia, dan meneruskan filter ke EventModel. Query Builder mengelompokkan pencarian nama, venue, dan alamat. EventModel menggabungkan kategori dan satu agregasi harga serta stok per event. EventCategoryModel memuat daftar kategori dalam kueri terpisah.

Layout dasar memuat token, Bootstrap, dan markup dasar. Layout publik menambahkan navigasi dan footer. Pencarian dan filter menggunakan GET server-rendered. Bootstrap menangani menu kecil dan JavaScript lokal memulihkan poster saat request gagal.

## Batas modul berikutnya

- Controller portal menangani request dan response serta memeriksa peran dan akses objek. Service mengelola aturan transaksi. Model mengelola akses data.
- Pembayaran membutuhkan adapter gateway resmi dengan verifikasi callback sebelum perubahan status. Audit menyimpan referensi dan hasil verifikasi sesuai kebijakan data sensitif.
- Penerbitan membuat satu tiket per peserta dan menyimpan representasi aman token. Check-in memeriksa pembayaran dan penugasan dalam transaksi. PDF, email, dan ekspor memakai penyimpanan privat.
- Routes eksplisit, filter CSRF untuk metode state-changing, session berbasis file di writable/session, cookie SameSite=Lax, dan secure headers telah disiapkan. Produksi membutuhkan HTTPS dan cookie Secure. Terapkan otorisasi objek pada setiap aksi yang mengakses data terbatas.

## Stage 2 — Authentication & Management Portal

AccountsController menangani formulir, flash, dan redirect lokal. Accounts memvalidasi serta menyimpan perubahan akun, memeriksa password, dan mencatat audit. AccountAccess memuat identitas dari sesi serta membaca status, peran, dan versi sesi dari MariaDB pada tiap request portal. PortalData menerapkan scope event dan pemesanan di kueri. Layout manajemen digunakan admin, organizer, dan officer. Pelanggan memakai layout publik.

| Peran aktif | Akses portal | Akses objek |
| --- | --- | --- |
| Admin | /admin/dashboard dan /admin/users | Seluruh data event dan pengelolaan akun |
| Organizer | /organizer/dashboard | Event dengan organizer_id miliknya |
| Officer | /officer/dashboard | Event yang memiliki penugasan untuk akun tersebut |
| Customer | /customer/dashboard | Akun, pemesanan, dan tiket miliknya |

Semua peran mengakses /profile. Tamu diarahkan ke /login, dan permintaan lintas peran mendapat 403. Daftar, masuk, dan keluar menggunakan POST dengan token CSRF berbasis sesi. Redirect setelah masuk memakai route tetap berdasarkan peran.

Sesi file menggunakan cookie HttpOnly dan SameSite=Lax dengan masa berlaku 7.200 detik. Login merotasi ID sesi. Logout menghancurkan sesi, termasuk bila penyimpanan audit gagal. Perubahan peran, status, email, dan password meningkatkan session_version, sehingga sesi lama kehilangan akses ketika dipakai kembali. Perubahan password atau email mandiri memperbarui sesi pelaku setelah validasi password saat ini. Di produksi aktifkan HTTPS, cookie Secure, dan gunakan mekanisme cache bersama jika aplikasi berjalan di beberapa instance. Login menggunakan CI4 Throttler berbasis IP dengan kapasitas delapan token dan pemulihan bertahap.

Perubahan akun dan audit basis data berada dalam transaksi yang sama. Audit berisi ID aktor dan target, jenis tindakan, waktu, dan IP jika tersedia. Percobaan masuk gagal menghasilkan pesan log aplikasi generik di dalam batas throttling. Log tidak memuat kredensial atau isi formulir.

Respons error HTTP memakai tampilan umum juga di development karena tampilan debug CI4 bisa memuat body formulir, cookie, dan sesi. Diagnostik lokal tersedia di log dengan argumen exception dinonaktifkan pada development dan production.

## Stage 3 — Event & Ticket Management

EventManagementController menangani form dan navigasi di portal. EventManagement mengunci event, memberi otorisasi pada perubahan akun dan resource, dan mencatat audit dalam transaksi yang sama. Scope baca event menggunakan PortalData dari Stage 2. EventModel menggabungkan katalog dengan agregasi kategori tiket dalam kueri SQL. TicketAvailability memakai satu CASE SQL untuk ketersediaan per tiket dan ringkasan katalog. Stok fisik ditampilkan bersama status waktu penjualan.

| Tindakan | Admin | Organizer | Officer | Customer dan tamu |
| --- | --- | --- | --- | --- |
| Kelola kategori event global | Ya | — | — | — |
| Kelola event, tiket, poster, dan penugasan | Semua event | Event sendiri | — | — |
| Baca event portal | Semua event | Event sendiri | Event penugasan | — |
| Katalog dan detail publik | Ya | Ya | Ya | Ya |

Resource anak selalu dicocokkan dengan ID event. Ketidakcocokan scope objek menghasilkan 404 dan akses lintas peran ke route yang dilindungi menghasilkan 403. Endpoint poster menggunakan jalur visibilitas publik yang sama dengan katalog dan menggunakan scope portal untuk sesi yang berwenang. Poster terkelola berada di writable, di luar document root.

## Stage 4 — Booking & Payment Engine

BookingController melayani checkout, riwayat, portal transaksi, dan tindakan customer. BookingService memvalidasi kuantitas dan harga server, menyimpan peserta per unit, serta mengelola reservasi melalui BookingLedger. PaymentService mengelola percobaan, settlement, expiry, pembatalan, dan rekonsiliasi menggunakan ledger yang sama. Adapter lokal dan Midtrans Sandbox memasok hasil kepada service bersama. PaymentWebhook menerima JSON dan memverifikasi notifikasi Midtrans melalui GET Status sebelum menerapkan hasil. TransactionRead menyaring data customer, administrator, dan organizer. PortalData mengisi ringkasan dasbor dari MariaDB dan menampilkan nilai transaksi simulasi serta Sandbox secara terpisah. [Rancangan pembayaran](PAYMENT.md)

## Stage 5 — E-Ticket & QR Validation

TicketIssuance melengkapi jalur settlement yang sama untuk simulasi, pemesanan gratis, dan Midtrans terverifikasi. TicketRead menyaring kepemilikan dan penugasan sebelum membaca daftar. ETicketController menggunakan TicketDocument untuk mengirim PNG dan PDF secara privat. AttendanceController memakai TicketCheckIn untuk validasi server dan penyimpanan kehadiran atomik. Browser hanya mengirim isi QR atau kode manual melalui POST dengan CSRF. Admin dan organizer memakai halaman kehadiran baca-saja. [Setup dan demo Stage 5](DEVELOPMENT.md#stage-5--e-ticket--qr-validation)

## Stage 6 — Reporting & Dashboard Completion

ReportsController menerjemahkan filter tervalidasi ke ReportPeriod. Reporting menjalankan agregasi MariaDB dengan scope admin atau organizer, menghitung total dari seluruh hasil filter, lalu membaca halaman data atau baris ekspor. ReportExport menggunakan keputusan format yang sama pada tabel HTML, CSV, dan PDF. Dasbor admin serta organizer memakai agregasi ini. PortalData dan TicketRead memasok ringkasan customer serta officer dari relasi transaksi dan penugasan yang sudah ada. Grafik Canvas menggunakan hasil kueri dan menyediakan tabel sebagai alternatif. [Definisi metrik dan panduan laporan](DEVELOPMENT.md#stage-6--reporting--dashboard-completion)
