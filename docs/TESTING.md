# Pengujian Stage 1 — Project Foundation, Database & Landing Page

Verifikasi dijalankan pada 3 Desember 2026 di Windows dengan PHP 8.5.12, CI4 4.7.6, dan MariaDB 10.11.16. Database pengembangan adalah db_tiketin. Tes integrasi memakai db_tiketin_test pada instance lokal yang sama. Harness memverifikasi grup dan SELECT DATABASE() sebelum migrasi. Setiap tes memasukkan fixture dalam transaksi yang dibatalkan pada akhir tes.

## Hasil terverifikasi

| Pemeriksaan | Hasil |
| --- | --- |
| php vendor/bin/phpunit --colors=never | 25 tes, 258 assertion, 0 error, 0 gagal, 0 skip |
| php -l untuk app, tests, dan public | 108 file PHP lolos |
| composer check-platform-reqs | Semua persyaratan platform berhasil |
| composer audit --locked --no-interaction | Composer melaporkan 0 advisori |
| php spark routes | GET / dan /events, CSRF dan secure headers. /login mengembalikan 404 |
| php spark migrate, migrate:status, dan db:seed DatabaseSeeder | 14 migration diterapkan pada development. Seeder dapat diulang. Harness juga menerapkan 14 migration pada test |
| Inspeksi information_schema pada development | 15 tabel InnoDB termasuk migrations, 17 FK, 22 constraint unik, 12 CHECK, dan 55 indeks termasuk PK |
| Inspeksi data | Empat peran, lima kategori, tujuh akun demo, sepuluh event, 16 kategori tiket, dan sepuluh assignment. Nol event tanpa relasi organizer/kategori yang valid dan nol pelanggaran kuota |
| Isolasi | Sesudah PHPUnit, development tetap memiliki 7 pengguna dan 10 event. Skema test memiliki 0 pengguna dan 0 event |
| HTTP menggunakan curl | GET / mengembalikan 200. Semua 54 file visual, font, CSS, dan JS diperiksa dengan GET dan mengembalikan 200 |

Tes mencakup pendaftaran route publik, filter lokasi dan kategori, hasil kosong, parameter non-skalar, harga dari database, jendela penjualan, escaping teks, poster cadangan, dan provisioning admin dengan hash. Tes database memeriksa kesesuaian model dengan tabel, seeding idempoten, FK, kuota, unique settlement setelah refund, unit peserta, tiket unik per unit, dan check-in oleh petugas yang ditugaskan.

## Chrome

Google Chrome 158.0.8127.107 dijalankan melalui Playwright 1.65.3 dengan konteks baru di setiap ukuran pada http://127.0.0.1:8080/. Pengujian memastikan judul, poster, grid, menu mobile, keyboard skip link, pencarian, kombinasi kategori, empty state, reset filter, serta aspek 16:9. Sebanyak 51 elemen gambar pada halaman dapat dimuat di tiap ukuran dan semuanya memiliki atribut alt. Browser memilih hero khusus mobile pada 390 px. Uji terpisah memblokir request poster pertama dan memverifikasi bahwa SVG kategori menggantikannya.

| Viewport | Kolom event | Waktu load | Hasil |
| --- | --- | --- | --- |
| 1440 × 950 | 4 | 727 ms | PASS |
| 1024 × 800 | 3 | 471 ms | PASS |
| 768 × 850 | 2 | 452 ms | PASS |
| 390 × 844 | 1 | 487 ms | PASS |

Keempat viewport bebas overflow horizontal, console error, dan request gagal dalam alur normal. Pada pengujian mobile dengan device pixel ratio 2, Chrome memilih poster 768 px. Waktu load dicatat pada loopback tanpa throttling. [Screenshot desktop](screenshots/stage-01-homepage-desktop.png) dan [screenshot mobile](screenshots/stage-01-homepage-mobile.png) menampilkan halaman lengkap.

## Batas verifikasi

- Pengukuran memakai koneksi loopback dan demo berukuran kecil. Uji perangkat fisik, browser selain Chrome, beban, HTTPS deployment, dan UAT lengkap dijadwalkan pada tahap terkait.
- Coverage driver Xdebug/PCOV tidak terpasang. PHPUnit dijalankan tanpa pelaporan coverage. Masalah awal pada helper DOM pengujian dikoreksi dengan assertion sesuai representasi HTML. Hasil dalam tabel adalah hasil suite akhir.
- Penggunaan Spark dalam CI_ENVIRONMENT=testing memerlukan bootstrap test CI4. Harness PHPUnit menginisialisasi jalur tersebut dan menargetkan koneksi test secara eksplisit. Verifikasi setelah percobaan setup awal memastikan tabel development tetap utuh.
- Alur login, booking, callback gateway, e-ticket, check-in operasional, dan pelaporan diuji setelah tersedia. Tes integritas Stage 1 menjalankan write fixture untuk memeriksa constraint di MariaDB.

## Checklist penerimaan Stage 1

| Kriteria | Status | Bukti |
| --- | --- | --- |
| Seluruh referensi tersedia ditinjau dan dipertahankan | PASS | PRD 20 halaman, dua diagram, dan referensi landing page PNG |
| Appstarter CI4 langsung di root workspace | PASS | app, public, tests, writable, vendor, spark, env, Composer JSON dan lock |
| PHP, Composer, dan extension kompatibel | PASS | Audit CLI dan platform requirements |
| AGENTS.md memuat kontrak proyek | PASS | AGENTS.md |
| Konfigurasi lokal dengan locale dan timezone Indonesia | PASS | Tes konfigurasi dan HTTP |
| Desain skema diaudit dan didokumentasikan | PASS | DATABASE.md, ERD, dan schema.sql |
| Development database dikonfigurasi | PASS | db_tiketin pada 127.0.0.1:3307 |
| Database test terisolasi | PASS | Nama skema, migrasi, dan inspeksi regresi setelah PHPUnit |
| Semua migration dan constraint terverifikasi | PASS | migration status, information_schema, dan schema test |
| Model tersedia untuk setiap tabel domain | PASS | 14 model, tes relasi field terhadap skema |
| Seeder berhasil dan idempoten | PASS | Eksekusi ulang Spark dan tes seeder |
| Empat peran dan lima kategori resmi | PASS | Inspeksi MariaDB dan PHPUnit |
| Dataset event dan periode penjualan koheren | PASS | Sepuluh event, 16 tipe tiket, nol invariant stok yang dilanggar |
| Provisioning admin dan hash password | PASS | Command diuji di db_tiketin_test, termasuk penolakan email duplikat |
| Source bebas kredensial riil | PASS | Secret lokal melalui .env yang diabaikan Git atau variabel proses, seeder menghasilkan hash acak |
| Routing eksplisit dan CSRF | PASS | Spark routes dan tes konfigurasi |
| Design token dan layout bersama | PASS | Layout base, public, management, serta tiketin.css |
| Landing page database-driven lengkap | PASS | Chrome dan StorefrontTest |
| Kategori, pencarian, dan filter kombinasi | PASS | Chrome dan StorefrontTest |
| Harga dan ketersediaan akurat, draft dan arsip tersembunyi | PASS | StorefrontTest dan query EventModel |
| Aset sesuai dan dapat dimuat | PASS | 41 aset proyek, 54 pemeriksaan HTTP, uji fallback |
| Navigasi aktif dan CTA sesuai tahap | PASS | Chrome, GET /login 404, tautan publik menuju section yang ada |
| Layout desktop, laptop, tablet, mobile | PASS | Playwright pada empat viewport dan dua screenshot |
| Pengujian otomatis Stage 1 | PASS | 25 tes dan 258 assertion |
| README, dokumen detail, dan traceability | PASS | README, ARCHITECTURE, DATABASE, DEVELOPMENT, REQUIREMENTS, TESTING, ASSETS |
| Git ignore melindungi rahasia dan runtime | PASS | git check-ignore untuk .env, vendor PHP, data MariaDB lokal, dan log |
| Perubahan hanya pada proyek TIKETIN | PASS | File implementasi dalam workspace, dengan alat pemeriksaan PDF/Chrome di direktori sementara |
| Batas Stage 1 dipatuhi | PASS | Route publik dan fondasi data, roadmap Stage 2–7 di DEVELOPMENT.md |
| Verifikasi transaksi produk, laporan, serta UAT produksi | NOT APPLICABLE | Cakupan Stage 2–7 |

## Stage 2 — Authentication & Management Portal

Verifikasi dilakukan pada 3 Desember 2026. Baseline Stage 1 berhasil dijalankan kembali dengan 25 tes dan 258 assertion. Suite akhir memakai php vendor/bin/phpunit --colors=never dan menghasilkan **36 tes dan 389 assertion** dengan nol gagal, nol error, dan nol skip. Kode aplikasi dan tes lolos lint pada 125 file PHP. Composer check-platform-reqs lulus.

Migrasi 15 diverifikasi pada db_tiketin dan db_tiketin_test. Development tetap memiliki tujuh pengguna demo nonaktif, 10 event, 16 kategori tiket, 10 penugasan, dan nol audit uji. Pengujian PHPUnit memakai rollback fixture. Chrome memakai PHP development server terpisah pada 127.0.0.1:8081 dengan koneksi db_tiketin_test yang diperiksa sebelum provisioning. Tabel fixture kosong sebelum dan sesudah pengujian Chrome.

Tes mencakup registrasi dengan peran customer tetap, duplikat email, validasi nama/telepon/email/konfirmasi, akun nonaktif, hash, audit, matriks akses 4 × 4, akses langsung admin, POST dengan CSRF, penolakan GET logout, otorisasi terhadap event serta pemesanan, reautentikasi perubahan email, invalidasi versi sesi, tindakan admin terhadap akun sendiri, perubahan peran yang sudah terkait data, dan CLI aktivasi akun demo. Pencarian pengguna diuji dengan masukan SQL-like dan nama tersimpan yang di-escape.

Chrome memverifikasi landing page untuk tamu, registrasi dengan umpan balik validasi, login dan rotasi cookie empat peran, penolakan URL langsung lintas peran, penolakan POST tanpa token CSRF, pembaruan profil, pembuatan dan aktivasi pengguna oleh admin, logout, navigasi mobile, dan pemilihan event sesuai scope. Pengecekan 1440, 1024, 768, dan 390 px mencakup formulir autentikasi dan daftar pengguna serta tabel yang dapat digulir di dalam panel. Dasbor customer diperiksa pada desktop dan mobile.

| Screenshot | File |
| --- | --- |
| Login | [stage-02-login.png](screenshots/stage-02-login.png) |
| Registrasi | [stage-02-register.png](screenshots/stage-02-register.png) |
| Dasbor admin | [stage-02-admin-dashboard.png](screenshots/stage-02-admin-dashboard.png) |
| Daftar pengguna | [stage-02-admin-users.png](screenshots/stage-02-admin-users.png) |
| Dasbor organizer | [stage-02-organizer-dashboard.png](screenshots/stage-02-organizer-dashboard.png) |
| Dasbor officer | [stage-02-officer-dashboard.png](screenshots/stage-02-officer-dashboard.png) |
| Dasbor customer | [stage-02-customer-dashboard.png](screenshots/stage-02-customer-dashboard.png) |
| Dasbor mobile | [stage-02-mobile.png](screenshots/stage-02-mobile.png) |

Pada iterasi pertama, FeatureTestTrait melempar exception untuk route logout yang tidak terdaftar. Assertion disesuaikan untuk memeriksa status pada exception tersebut, dan Chrome memeriksa respons HTTP aktual. Pada penyiapan browser pertama, override environment Windows tidak mengubah konfigurasi dotenv. Pemeriksaan jumlah fixture menghentikan proses sebelum provisioning admin. Browser kemudian memakai override eksplisit pada proses terpisah. Cakupan akhir menggunakan Chrome dan pengujian lokal. Pengujian beban serentak, coverage, HTTPS produksi, dan pemulihan password melalui email berada di luar verifikasi ini.

### Checklist penerimaan Stage 2

| Kriteria | Status | Bukti |
| --- | --- | --- |
| Stage 1 tetap berfungsi | PASS | 25 tes baseline dan regresi dipertahankan |
| Database TIKETIN dipertahankan | PASS | Migrasi maju dan jumlah record sebelum serta sesudah |
| Proyek lain tetap utuh | PASS | Workspace TIKETIN dan instance yang terverifikasi |
| Registrasi customer | PASS | Browser dan AccountPortalTest |
| Login empat peran | PASS | Browser dan AccountPortalTest |
| Akun nonaktif ditolak | PASS | AccountPortalTest |
| Password tersimpan sebagai hash | PASS | AccountPortalTest dan StageOneSchemaTest |
| Logout aman | PASS | POST browser, CSRF, dan GET 404 |
| Pengelolaan sesi | PASS | Rotasi cookie dan invalidasi versi |
| RBAC | PASS | Matriks 4 × 4 dan akses langsung browser |
| Isolasi objek | PASS | Event milik organizer, penugasan officer, booking customer |
| Manajemen pengguna | PASS | Browser dan siklus akun pada AccountPortalTest |
| Aktivasi dan deaktivasi | PASS | Browser, AccountPortalTest, dan CLI demo |
| Perlindungan admin aktif terakhir | PASS | Tes penolakan mutasi diri dan penguncian transaksi peran admin |
| Proteksi assignment peran | PASS | Tes registrasi privilese dan peran yang terikat relasi |
| Profil | PASS | Browser dan tes pembatasan akun sendiri |
| Perubahan password | PASS | Tes password saat ini, hash, dan invalidasi |
| Audit autentikasi | PASS | Audit transaksi, verifikasi di MariaDB test dan dasbor |
| Dasbor admin berbasis data | PASS | Agregasi MariaDB dan screenshot browser |
| Dasbor organizer berbasis kepemilikan | PASS | Chrome dan pengujian scope |
| Dasbor officer berbasis penugasan | PASS | Chrome dan pengujian scope |
| Dasbor customer berbasis akun | PASS | Chrome dan pengujian pemesanan lintas akun |
| Navigasi autentikasi di beranda | PASS | Browser |
| Pencarian dan kategori tetap berfungsi | PASS | StorefrontTest |
| Layout pengelolaan bersama | PASS | Layout management dipakai tiga peran |
| Login dan registrasi responsif | PASS | Empat viewport |
| Tautan aktif dapat digunakan | PASS | Alur browser, route eksplisit, dan navigasi portal |
| Pengujian otomatis dijalankan | PASS | 36 tes, 389 assertion |
| Verifikasi browser | PASS | Delapan tangkapan layar asli |
| Dokumentasi dan traceability diperbarui | PASS | Dokumen Stage 2 dan matriks FR/NFR |
| Kredensial plaintext terjaga | PASS | Prompt PowerShell, variabel proses, hash tersimpan, dan Git ignore |
| Batas Stage 2 dipatuhi | PASS | Dasbor hanya membaca data event dan transaksi |
| Pemulihan password lewat email serta alur transaksi produk | NOT APPLICABLE | Layanan dan pengujian dijadwalkan pada cakupan terkait |

## Stage 3 — Event & Ticket Management

Verifikasi menggunakan MariaDB 10.11.16 yang sama pada 127.0.0.1:3307. Pengujian PHPUnit memakai db_tiketin_test dan fixture transaksi. Chrome memakai server terpisah pada port 8081 dan memeriksa identitas serta jumlah record skema sebelum membuat fixture. Fixture database dan file poster hasil upload untuk pengujian dibersihkan setelah selesai. Baseline Stage 2 terverifikasi dengan 36 tes dan 389 assertion. Suite lengkap Stage 3 menghasilkan 46 tes dan 494 assertion, dengan nol gagal, nol error, dan nol skip. Uji ulang poster setelah penambahan thumbnail lulus dengan 1 tes dan 16 assertion. Lint pada 138 file PHP lulus.

Chrome menjalankan alur admin membuat kategori, organizer membuat draf dan mengunggah poster, validasi jadwal, pembuatan tiket berbayar dan gratis, penugasan officer, publikasi, pencarian tamu, detail serta harga/stok, dan pengarsipan. Portal, katalog, dan detail diperiksa pada 1440, 1024, 768, dan 390 px tanpa overflow halaman, console error, atau kegagalan aset. Tamu mendapat 404 untuk poster draf atau arsip, termasuk thumbnail draf. Organizer kedua mendapat 404 untuk event milik organizer pertama, termasuk percobaan arsip dengan token CSRF valid. Navigasi mobile dan pratinjau upload berfungsi. Audit setiap langkah utama diperiksa di skema test. Verifikasi memakai Chrome lokal, dengan nol booking dan payment dari browser.

Pada iterasi pertama, percobaan insert duplikat memicu rollback CI4 terhadap transaksi fixture yang lebih luas. Validasi duplikat kini memberi pesan sebelum insert bila konflik sudah ada. Constraint unik tetap menangani race. Tes officer juga menemukan tabrakan kolom id pada JOIN penugasan. Query detail kini memilih kolom dari events secara eksplisit.

| Screenshot | File |
| --- | --- |
| Kategori admin | [stage-03-admin-event-categories.png](screenshots/stage-03-admin-event-categories.png) |
| Event admin | [stage-03-admin-events.png](screenshots/stage-03-admin-events.png) |
| Event organizer | [stage-03-organizer-events.png](screenshots/stage-03-organizer-events.png) |
| Form event | [stage-03-event-create.png](screenshots/stage-03-event-create.png) |
| Detail portal | [stage-03-event-management-detail.png](screenshots/stage-03-event-management-detail.png) |
| Kategori tiket | [stage-03-ticket-categories.png](screenshots/stage-03-ticket-categories.png) |
| Penugasan officer | [stage-03-officer-assignments.png](screenshots/stage-03-officer-assignments.png) |
| Katalog publik | [stage-03-public-catalog.png](screenshots/stage-03-public-catalog.png) |
| Detail publik | [stage-03-public-event-detail.png](screenshots/stage-03-public-event-detail.png) |
| Detail mobile | [stage-03-public-event-detail-mobile.png](screenshots/stage-03-public-event-detail-mobile.png) |

### Checklist penerimaan Stage 3

| Kriteria | Status | Bukti |
| --- | --- | --- |
| Stage 1 dan Stage 2 tetap berfungsi | PASS | Suite regresi dan smoke test HTTP |
| Database development terpelihara | PASS | Instance diverifikasi, tanpa migrasi atau fixture baru pada development |
| Manajemen kategori event admin | PASS | Chrome dan EventManagementTest |
| Manajemen event admin | PASS | Daftar portal Chrome dan uji pembuatan dengan organizer yang dipilih |
| Manajemen event organizer | PASS | Chrome dari draf, publikasi, hingga arsip |
| Akses lintas organizer ditolak | PASS | HTTP 404 dan tes nested resource |
| Unggah dan penggantian poster | PASS | Upload multipart Chrome, tes normalisasi dan validasi |
| Persyaratan publikasi | PASS | Publikasi tanpa tiket ditolak, event valid diterbitkan |
| Pengarsipan | PASS | Chrome memastikan event dan poster tidak tersedia bagi publik |
| Histori event terjaga | PASS | Arsip, soft delete draf, foreign key, dan tes histori |
| Manajemen kategori tiket | PASS | Chrome dan EventManagementTest |
| Validasi harga | PASS | Tes harga negatif/precision dan tiket gratis |
| Batas kuota | PASS | Tes kuota aktual, row lock, dan constraint |
| Proteksi reserved_qty dan sold_qty | PASS | Tes input yang disisipkan dan nilai DB yang tetap |
| Validasi periode penjualan | PASS | Tes urutan waktu dan deadline event |
| Konsistensi ketersediaan | PASS | CASE SQL bersama dan tes status serta batas waktu |
| Manajemen penugasan officer | PASS | Chrome, role eligibility, duplikat, dan histori |
| Dasbor officer mencerminkan penugasan | PASS | Chrome membuka detail dari dasbor |
| Katalog publik | PASS | GET /events dan Chrome |
| Pencarian dan filter kategori | PASS | StorefrontTest, EventManagementTest, dan Chrome |
| Paginasi dan urutan katalog | PASS | Tes paginasi fixture dan urutan harga |
| Detail publik | PASS | GET /events/{slug} dan verifikasi harga pada Chrome |
| Draf dan arsip terlindungi | PASS | 404 pada scope publik |
| Tautan detail pada beranda | PASS | Kartu katalog memakai komponen yang sama dan smoke test HTML |
| Navigasi portal | PASS | Sidebar per peran dan navigasi mobile Chrome |
| Audit perubahan | PASS | Log kegiatan ditulis oleh mutasi yang berada dalam transaksi |
| Layout responsif | PASS | Empat viewport Chrome |
| Tes otomatis relevan | PASS | EventManagementTest dan tes regresi |
| Tes regresi | PASS | Suite PHPUnit lengkap |
| Dokumentasi dan traceability | PASS | README, ARCHITECTURE, DATABASE, DEVELOPMENT, REQUIREMENTS, ASSETS, TESTING |
| Proyek lain tetap utuh | PASS | Perubahan pada workspace TIKETIN dan fixture pada skema yang terisolasi |
| Batas Stage 3 dipatuhi | PASS | Katalog dan portal tanpa mutasi transaksi pelanggan |
| Booking, checkout, pembayaran, dan penerbitan tiket | NOT APPLICABLE | Cakupan Stage 4 dan seterusnya |

## Stage 4 — Booking & Payment Engine

Pengujian menggunakan PHP 8.5.12, PHPUnit 10.5.67, CI4 4.7.6, dan MariaDB 10.11.16 pada port 3307. db_tiketin_test menampung seluruh fixture. Baseline Stage 3 mencatat 46 tes dan 494 assertion. Suite akhir menghasilkan **58 tes dan 658 assertion** dengan nol gagal, nol error, dan nol skip. Persyaratan platform Composer dan lint PHP/JavaScript lulus. Composer audit berhasil setelah percobaan jaringan pertama gagal dan hasil akhirnya tidak menemukan advisori pada dependensi terkunci.

Chrome headless memakai server PHP terpisah pada port 8081 dengan pengujian data demo. Pengujian memeriksa katalog tamu, login yang melanjutkan pilihan, kuantitas dan subtotal, validasi peserta, replay form, booking pending, countdown, simulasi QRIS berhasil, e-wallet gagal, retry VA, pembatalan, kedaluwarsa melalui POST, tiket habis, tiket gratis, bukti cetak, dan riwayat. Admin menjalankan expiry atas booking jatuh tempo dan ID admin tercatat pada audit. Customer kedua mendapat 404 untuk booking dan bukti milik customer pertama. Organizer kedua mendapat 404 untuk booking event di luar scope. Officer menerima 403 pada halaman pembayaran admin. Chrome memeriksa checkout dan pembayaran pada lebar 1440, 1024, 768, dan 390 px, termasuk overflow horizontal dan error browser. Data dan nama pada bukti adalah fixture fiktif.

Tujuh tes konkurensi menjalankan dua proses PHP dengan koneksi MariaDB independen, dimulai saat koneksi ketiga menahan row lock event. Interval operasi diverifikasi tumpang tindih. Perebutan unit terakhir pada satu dan dua kategori masing-masing memberi satu reservasi. Replay paralel menghasilkan satu booking. Penurunan kuota melawan reservasi menjaga batas kuota. Tiga skenario settlement serentak melawan settlement, expiry, dan pembatalan hanya memindahkan stok sekali. Pada eksekusi akhir, status ketiga skenario tersebut berturut-turut paid, expired, dan cancelled. Uji rollback menyuntikkan gangguan setelah pembaruan stok pertama dan memeriksa bahwa seluruh catatan parsial dan reservasi dibatalkan. Expiry CLI menutup empat fixture pada eksekusi pertama dan melaporkan nol kandidat pada pengulangan. [Skrip pengujian operasional](../tests/operational/stage04_verify.py)

Jalankan ulang dengan `python -X utf8 -u tests/operational/stage04_verify.py` dari root proyek dengan Python Playwright, Chrome, PHP, dan klien XAMPP yang tersedia. Skrip memverifikasi skema db_tiketin_test yang kosong dan telah dimigrasi pada instance lokal port 3307 sebelum membuat fixture, lalu menghapusnya. Jalankan PHPUnit setelah skrip selesai karena keduanya memakai skema uji yang sama.

Command audit dijalankan pada fixture yang sudah bertransaksi dan pada skema development. Hasil keduanya nol untuk 11 pemeriksaan. Pemeriksaan mencakup batas kuota, kecocokan reservasi dan tiket terjual dengan item booking, orphan atau event yang tidak cocok, jumlah peserta, total snapshot, satu settlement dengan jumlah sesuai, referensi unik, serta ketiadaan e-ticket dan check-in baru. Transisi terminal juga diuji melalui replay, polling Midtrans terkontrol, dan uji serentak. Data master development tetap 7 pengguna, 10 event, 16 tipe tiket, dan 10 penugasan. Skema development memiliki nol booking dan pembayaran. Migrasi 16 diterapkan pada kedua skema.

Kontrak Midtrans memakai respons terkontrol dalam StageFourTest, termasuk HTTPS Sandbox, body Snap, autentikasi, signature, referensi, timeout, nominal, settlement dan replay, hasil terlambat, serta status 404. Integrasi eksternal tetap **BLOCKED** karena kunci Sandbox belum tersedia. Pengiriman webhook aktual juga **BLOCKED** karena membutuhkan endpoint HTTPS yang dapat dijangkau Midtrans. Verifikasi browser terbatas pada Chrome dan emulasi viewport, sehingga antarmuka hosted Snap belum dinilai. Saat iterasi, assertion tiket habis diperbaiki untuk mencocokkan label harga dan status dalam satu elemen. Fixture expiry diperbaiki untuk memenuhi constraint bahwa booking_date mendahului expired_at.

| Screenshot | File |
| --- | --- |
| Pemilihan tiket | [stage-04-ticket-selection.png](screenshots/stage-04-ticket-selection.png) |
| Checkout desktop | [stage-04-checkout.png](screenshots/stage-04-checkout.png) |
| Checkout mobile | [stage-04-checkout-mobile.png](screenshots/stage-04-checkout-mobile.png) |
| Peserta | [stage-04-participants.png](screenshots/stage-04-participants.png) |
| Booking pending | [stage-04-booking-pending.png](screenshots/stage-04-booking-pending.png) |
| Simulasi pembayaran | [stage-04-payment-simulation.png](screenshots/stage-04-payment-simulation.png) |
| Pembayaran mobile | [stage-04-payment-mobile.png](screenshots/stage-04-payment-mobile.png) |
| Pembayaran berhasil | [stage-04-payment-success.png](screenshots/stage-04-payment-success.png) |
| Bukti transaksi | [stage-04-payment-receipt.png](screenshots/stage-04-payment-receipt.png) |
| Riwayat pelanggan | [stage-04-booking-history.png](screenshots/stage-04-booking-history.png) |
| Booking admin | [stage-04-admin-bookings.png](screenshots/stage-04-admin-bookings.png) |
| Pembayaran admin | [stage-04-admin-payments.png](screenshots/stage-04-admin-payments.png) |
| Booking organizer | [stage-04-organizer-bookings.png](screenshots/stage-04-organizer-bookings.png) |

### Checklist penerimaan Stage 4

| Kriteria | Status | Bukti |
| --- | --- | --- |
| Fitur Stage 1–3 tetap tersedia | PASS | Suite regresi dan smoke test katalog. |
| Database development terpelihara | PASS | Instance dan jumlah master diperiksa. Migrasi maju saja. |
| Pemilihan tiket berfungsi | PASS | Chrome dan validasi ketersediaan di MariaDB. |
| Checkout customer berfungsi | PASS | Chrome, termasuk login tamu dan validasi peserta. |
| Satu peserta per unit tiket | PASS | StageFourTest dan audit isi database. |
| Perhitungan harga di server | PASS | Pemeriksaan harga terkini dan nominal server di StageFourTest. |
| Snapshot harga historis terpelihara | PASS | Harga disimpan per item dan tetap setelah harga kategori diubah. |
| Kode booking unik | PASS | Unique index serta booking berbeda di Chrome dan uji operasional. |
| Pengiriman ganda aman | PASS | Replay Chrome dan pengiriman paralel dengan kunci sama. |
| Reservasi inventori atomik | PASS | Rollback di tengah penulisan pada koneksi MariaDB independen. |
| Booking serentak tidak oversell | PASS | Perebutan unit terakhir pada satu dan dua kategori. |
| Batas bayar ditegakkan di server | PASS | Clock uji, penolakan inisiasi, serta batas akhir penjualan terdekat. |
| Kedaluwarsa booking berfungsi | PASS | Chrome dan Spark melepas stok transaksi jatuh tempo. |
| Command expiry idempoten | PASS | Dua eksekusi Spark terhadap fixture yang sama. |
| Pembatalan pending aman | PASS | Chrome, mock penutupan Midtrans, dan balapan dengan settlement. |
| Retry memakai reservasi awal | PASS | Chrome dan database setelah gagal lalu retry. |
| Simulasi berfungsi tanpa kredensial | PASS | Chrome dan konfigurasi development tanpa kunci Midtrans. |
| Simulasi berlabel non-finansial | PASS | Halaman pembayaran dan bukti transaksi Chrome. |
| Simulator menolak pembayaran Midtrans | PASS | StageFourTest dan pemeriksaan provider. |
| Mutasi simulasi dinonaktifkan dalam production | PASS | CI4 production melaporkan simulasi nonaktif dan provider menolak permintaan settlement simulasi saat ENVIRONMENT bernilai production. |
| Provider Midtrans Sandbox tersedia | PASS | Adapter CURLRequest CI4, Snap redirect, GET Status, dan penutupan. |
| Kontrak HTTP Midtrans lulus | PASS | StageFourTest memakai respons terkontrol. |
| Transaksi eksternal Sandbox aktual | BLOCKED | Kedua kunci Sandbox belum tersedia. Webhook aktual juga memerlukan HTTPS yang dapat dijangkau Midtrans. |
| Webhook memverifikasi signature dan referensi | PASS | Tes lokal memeriksa handler, signature, referensi, nominal, dan provider. |
| Status pembayaran otoritatif diverifikasi | PASS | Mock GET Status dan penolakan ketika status masih pending atau tidak pasti. |
| Notifikasi duplikat tidak mengulang settlement | PASS | Tes replay callback dan bukti satu perpindahan stok. |
| Callback tidak berurutan ditangani | PASS | Tes update setelah settlement dan polling status yang belum berubah. |
| Settlement eksternal terlambat tersimpan | PASS | Mock settlement setelah pembatalan mempertahankan histori dan stok. |
| Percobaan eksternal tidak pasti menahan inventori | PASS | Mock timeout inisiasi dan status 404 saat penutupan. |
| Booking gratis selesai otomatis | PASS | Chrome dan StageFourTest melihat settlement internal Rp 0. |
| Riwayat booking customer berfungsi | PASS | Chrome pada daftar dan detail dengan scope customer. |
| Bukti transaksi customer berfungsi | PASS | Chrome dan tes penolakan pemilik lain. |
| Manajemen booking admin berfungsi | PASS | Chrome pada daftar dan detail dengan akses terbatas peran. |
| Manajemen pembayaran admin berfungsi | PASS | Chrome pada daftar dan detail, rekonsiliasi diuji melalui service. |
| Transaksi organizer hanya milik event sendiri | PASS | Chrome pada daftar/detail dan penolakan organizer kedua. |
| Metrik membedakan simulasi dan Sandbox dari pendapatan | PASS | Label dasbor dan angka dari fixture Chrome. |
| Audit dan log pembayaran berfungsi | PASS | StageFourTest, bukti pemeriksaan admin, dan audit MariaDB. |
| UI checkout dan pembayaran responsif | PASS | Chrome pada 1440, 1024, 768, dan 390 px. |
| Suite regresi lulus | PASS | PHPUnit melaporkan hasil suite penuh di atas. |
| Pengujian konkurensi dijalankan | PASS | Tujuh pasangan proses dan koneksi independen. |
| Audit integritas database dijalankan | PASS | Command audit pada data uji dan database development. |
| Dokumentasi lengkap | PASS | README, PAYMENT, ARCHITECTURE, DATABASE, DEVELOPMENT, REQUIREMENTS, dan TESTING. |
| Traceability persyaratan diperbarui | PASS | FR-024, FR-027 hingga FR-044, dan NFR terkait. |
| Rahasia terlindung dari Git | PASS | Git ignore memverifikasi .env, vendor, dan runtime. Tidak ada commit. |
| Proyek lain dipertahankan | PASS | Perubahan source dan output terbatas pada workspace TIKETIN. |
| Batas Stage 4 dipatuhi | PASS | Audit menemukan nol penerbitan e-ticket dan nol check-in dari booking Stage 4. |

## Stage 5 — E-Ticket & QR Validation

Pada 9 Desember 2026, baseline Stage 4 terverifikasi dengan 58 tes dan 658 assertion. PHP 8.5.12, CI4 4.7.6, MariaDB 10.11.16 dan 16 migrasi pada kedua skema terverifikasi. Tes terarah awal Stage 4–5 lulus 18 tes dan 231 assertion. Suite regresi akhir lulus dengan **64 tes dan 726 assertion**, tanpa kegagalan atau skip. Lint 172 file PHP dan sintaks JavaScript scanner lulus. Composer tidak melaporkan advisori untuk dependency terkunci.

| Pemeriksaan | Bukti |
| --- | --- |
| Penerbitan | Booking simulasi dan gratis, satu tiket per peserta, penolakan sebelum lunas, replay, dan pemulihan booking lama. |
| Akses | Customer lain mendapat 404 untuk detail, PNG, dan PDF. Officer di luar penugasan dan organizer di luar kepemilikan mendapat 404. Customer yang masuk ke portal officer dan POST tanpa CSRF ditolak. |
| Validasi gate | QR rusak dan kode tidak dikenal ditolak. Tiket salah event, belum memenuhi settlement, dibatalkan, serta tiket di luar jendela waktu ditolak. Validasi manual dan kamera menghasilkan check-in pada data uji. |
| Penerbitan serentak | Dua proses menunggu lock event dan bersaing memulihkan satu tiket yang hilang. Satu proses menerbitkan tiket, satu proses mengembalikan nol. Settlement tetap satu. |
| Check-in serentak | Dua koneksi pada tiket yang sama menghasilkan accepted dan used. Satu record check_ins tersimpan. |
| Rollback settlement | Gangguan setelah insert e-ticket membatalkan tiket parsial, perubahan status, dan pemindahan stok. Percobaan berikutnya menyelesaikan booking dan menerbitkan dua tiket. |
| Pemulihan CLI | Satu tiket yang dikeluarkan dari fixture terbit kembali. Pengulangan menerbitkan nol. |
| Audit | Audit development dan fixture bertransaksi memeriksa 13 invariant booking, stok, pembayaran, tiket, QR, dan check-in. Semua menghasilkan nol anomali. |

Pada pengujian konkurensi awal, pembacaan peserta biasa dapat memakai snapshot yang dibuat sebelum proses memperoleh lock event. Locking read sekarang membaca tiket terbaru. Pada audit pertama, perbandingan digest mengalami konflik kolasi. Audit sekarang membandingkan byte.

Chrome menggunakan server terpisah pada 8081 dan db_tiketin_test. Bukti mencakup lebar 1440 dan 390 px. Unduhan PDF dibuka dengan PyMuPDF, teks diperiksa, lalu QR dari raster halaman dan PNG web didekode dengan jsQR dan menghasilkan payload yang sama. Sumber kamera Chrome berupa video yang dibuat dari PNG tiket uji dan dilewatkan ke getUserMedia. Verifikasi ini memakai kamera fixture. Kamera fisik belum diuji. Midtrans eksternal tetap tertunda. Semua peserta, kode, dan QR pada screenshot berasal dari fixture yang dibersihkan.

| Bukti | File |
| --- | --- |
| Tiket Saya | [stage-05-tiket-saya.png](screenshots/stage-05-tiket-saya.png) |
| Detail dan QR | [stage-05-detail-tiket.png](screenshots/stage-05-detail-tiket.png) |
| Detail mobile | [stage-05-tiket-mobile.png](screenshots/stage-05-tiket-mobile.png) |
| Raster PDF unduhan | [stage-05-tiket-pdf.png](screenshots/stage-05-tiket-pdf.png) |
| Portal officer mobile | [stage-05-check-in-mobile.png](screenshots/stage-05-check-in-mobile.png) |
| Hasil pemindaian | [stage-05-scan-qr.png](screenshots/stage-05-scan-qr.png) |
| Kehadiran admin | [stage-05-kehadiran-admin.png](screenshots/stage-05-kehadiran-admin.png) |
| Kehadiran organizer | [stage-05-kehadiran-organizer.png](screenshots/stage-05-kehadiran-organizer.png) |

Jalankan python -X utf8 -u tests/operational/stage05_verify.py dari root dengan Chrome, Playwright Python, PyMuPDF, FFmpeg, dan klien MariaDB lokal. Skrip menolak skema uji yang sudah memiliki isi dan memakai koneksi independen untuk tes serentak. Jalankan suite PHPUnit setelah skrip selesai karena skema uji dipakai bergantian.

## Stage 6 — Reporting & Dashboard Completion

Baseline Stage 5 terverifikasi dengan **64 tes dan 726 assertion**. PHPUnit terarah awal Stage 6 lulus **5 tes dan 78 assertion**. Regresi awal menemukan satu kegagalan ketika struktur metrik customer lama berubah. Struktur Pemesanan Saya dan E-Ticket Saya dipertahankan, dan metrik baru ditempatkan pada kelompok tambahan. Pada 10 Desember 2026, regresi akhir lulus **69 tes dan 804 assertion** tanpa gagal atau skip. Tes memakai db_tiketin_test. Kasus meliputi harga snapshot, pembayaran tertunda dan gagal, retry, booking gratis, fixture Sandbox, filter tanggal dan peran, paginasi independen dari total, pengamanan formula CSV, dan unduhan PDF.

Chrome pada 1440 dan 390 px memverifikasi dasbor empat peran, grafik tren, filter tanggal/event, laporan kosong, navigasi officer ke check-in, dan tiket customer. Pengujian juga memeriksa HTTP 403 untuk peran yang tidak diizinkan, 404 untuk event di luar scope, total HTML yang cocok dengan baris total CSV, dan teks total pada halaman PDF yang dibuka dan dirender. Sampel Rp 300.000 dan Rp 75.000 berasal dari fixture simulasi dan Sandbox terkontrol di skema uji. Pembayaran Sandbox eksternal dan kamera fisik tidak dilakukan.

Audit mencatat nol anomali pada 13 pemeriksaan Stage 5 serta 3 rekonsiliasi laporan, pada fixture bertransaksi dan database development. Sampel EXPLAIN mengonfirmasi join payment kanonik memakai settled_booking_id. Pengujian operasional memakai skema uji untuk angka dasbor. Lint pada 184 file PHP dan sintaks grafik lulus.

| Bukti | File |
| --- | --- |
| Dasbor admin dan grafik | [stage-06-admin-dashboard.png](screenshots/stage-06-admin-dashboard.png) |
| Dasbor organizer | [stage-06-organizer-dashboard.png](screenshots/stage-06-organizer-dashboard.png) |
| Officer mobile | [stage-06-officer-mobile.png](screenshots/stage-06-officer-mobile.png) |
| Customer mobile | [stage-06-customer-mobile.png](screenshots/stage-06-customer-mobile.png) |
| Laporan dengan filter | [stage-06-laporan-terfilter.png](screenshots/stage-06-laporan-terfilter.png) |
| Laporan kosong mobile | [stage-06-laporan-kosong-mobile.png](screenshots/stage-06-laporan-kosong-mobile.png) |
| Kehadiran organizer | [stage-06-kehadiran-organizer.png](screenshots/stage-06-kehadiran-organizer.png) |
| PDF laporan | [stage-06-laporan-pdf.png](screenshots/stage-06-laporan-pdf.png) |

Jalankan python -X utf8 -u tests/operational/stage06_verify.py dari root dengan Playwright Python, Chrome, PyMuPDF, dan klien MariaDB lokal. Jalankan PHPUnit setelah skrip selesai karena keduanya memakai skema uji yang sama.

## Stage 7 — Finalisasi dan publikasi

Chrome memverifikasi alur empat peran pada lebar 1440, 834, dan 390 px. Admin membuat event, organizer mengatur kategori serta penugasan dan menerbitkan event, customer mendaftar dan membeli dua tiket, lalu officer mencatat satu kehadiran. Check-in kedua ditolak. PDF e-ticket dibuka dan isinya diverifikasi. Ketujuh jenis laporan diuji dengan filter event. Total PDF dan baris total CSV dicocokkan dengan tabel HTML. Akses customer ke laporan dan check-in ditolak, demikian pula ekspor organizer untuk event di luar kepemilikannya. Event dengan transaksi dapat diarsipkan dan tiketnya tetap tercatat.

PHPUnit lulus **70 tes dan 817 assertion**, dengan **0 gagal dan 0 dilewati**. Cakupan tambahan memastikan percobaan login kesembilan dari klien yang sama dalam jendela batas ditolak.

Regresi Chrome tambahan mencakup pembayaran gagal dan percobaan ulang, kedaluwarsa, pembatalan, booking gratis, tiket terjual habis, akses lintas akun, serta pembacaan QR dari PNG dan PDF. Pemindai diuji menggunakan aliran video fixture Chrome. Pada MariaDB, tujuh perlombaan reservasi dan penyelesaian pembayaran lulus. Dua proses penerbitan menghasilkan satu tiket untuk peserta yang sama. Dua check-in serentak menghasilkan satu kehadiran. Pengujian juga memverifikasi rollback stok dan penerbitan tiket, pemulihan tiket idempoten, serta penutupan booking kedaluwarsa. Ke-16 pemeriksaan integritas mencatat nol anomali pada data uji dan pada database pengembangan.

Composer melaporkan nol advisori untuk dependensi terkunci. Pemeriksaan sintaks lulus pada 186 file PHP dan enam file JavaScript aplikasi. Pengujian mencakup CSRF, peran dan kepemilikan objek, pembatasan login, proteksi PDF dan QR, signature dan status pembayaran fixture, serta penetralan formula CSV. [Kontrol dan batas audit](SECURITY.md)

Sampel Chrome di localhost mencatat waktu `loadEventEnd` beranda sebesar 687 ms pada 1440 px, 803 ms pada 834 px, dan 1075 ms pada 390 px. Semua gambar yang dimuat langsung terbaca dan halaman tidak meluber secara horizontal pada ketiga viewport. Sampel MariaDB `EXPLAIN` memakai indeks `event_id` pada booking dan check-in, serta indeks unik `settled_booking_id` pada join pembayaran kanonik. Pengukuran ini memakai data demo dan lingkungan lokal.

Jalankan regresi PHPUnit dengan `php vendor/bin/phpunit`. Skrip operasional `python -X utf8 -u tests/operational/stage07_verify.py --previous` memakai Playwright Python, Chrome, PyMuPDF, FFmpeg, dan klien MariaDB XAMPP di `C:/xampp/mysql/bin/mysql.exe`. Lingkungan yang direkam memakai MariaDB loopback pada port 3307, direktori data `.tiketin-mariadb`, dan HTTP pada port uji 8081. Jalankan kedua rangkaian secara berurutan karena skema uji dipakai bersama. Skrip memeriksa identitas `db_tiketin_test`, 16 migrasi, dan tabel fixture kosong sebelum menulis data.

### Bukti visual

| Tampilan | Bukti |
| --- | --- |
| Katalog dan detail event pada ponsel | [Detail event](screenshots/stage-07-event-mobile.png) |
| Konfigurasi tiket pada tablet | [Kategori tiket](screenshots/stage-07-kategori-tiket-tablet.png) |
| Form dan ringkasan check-in pada ponsel | [Portal officer](screenshots/stage-07-checkin-mobile.png) |
| Total penjualan dari data simulasi | [Rekonsiliasi laporan](screenshots/stage-07-rekonsiliasi-laporan.png) |
| QR, e-ticket dan PDF demo dengan kredensial tiket ditutupi | [Bukti Stage 5](#stage-5--e-ticket--qr-validation) |

### Uji kamera fisik

Uji perangkat fisik masih tertunda. Untuk melakukannya, siapkan dua perangkat dan tiket baru dari transaksi simulasi pada event uji dalam waktu check-in. Buka QR sebagai customer di perangkat pertama. Masuk sebagai officer yang ditugaskan di perangkat kedua melalui HTTPS atau loopback pada host yang menjalankan aplikasi, lalu izinkan kamera dan arahkan ke QR. Pastikan pemindaian pertama berhasil, pemindaian ulang ditolak, dan laporan hanya menambahkan satu kehadiran. Gunakan akun dan data demo untuk pengujian ini.

Midtrans Sandbox eksternal, webhook HTTPS publik, dan pengujian infrastruktur produksi masih tertunda. [Konfigurasi Sandbox](PAYMENT.md)

### Instalasi dari snapshot Git

Arsip dari indeks yang disanitasi dipasang pada direktori kosong dan skema MariaDB sekali pakai. `composer install` dari lockfile dan `composer check-platform-reqs` lulus. Migrasi dan seed membuat 16 catatan migrasi serta 10 event demo. Setelah provisioning administrator terdapat delapan akun. Chrome membuka beranda, katalog, aset Bootstrap lokal, dan dasbor admin, lalu menjalankan alur empat peran termasuk penjualan organizer, check-in, dan tujuh ekspor CSV/PDF. Audit sebelum dan sesudah alur melaporkan nol anomali pada 16 pemeriksaan. Skema uji dibuang dan server uji dihentikan setelah verifikasi.

## Stage 8 — Deployment publik

Pada 15 Desember 2026, PHPUnit lokal lulus **70 tes dan 817 assertion**, dengan **0 gagal dan 0 dilewati**, sebelum dan sesudah perubahan deployment. CLI Linux mengonfirmasi simulasi produksi mati secara bawaan, dapat diaktifkan untuk demo, dan tetap tunduk pada switch simulasi. Midtrans Sandbox tetap nonaktif di production.

PHP web dan CLI Alwaysdata terverifikasi pada 8.5.13, Composer pada 2.11.3, dan MariaDB cloud pada 11.8.10. Skema cloud kosong menerima 16 migrasi, 10 event, dan tujuh akun seed nonaktif. Audit integritas 16 pemeriksaan mencatat nol anomali pada cloud dan database development.

Chrome nyata pada 1440, 834, dan 390 px memverifikasi login empat peran, pengelolaan event dan kategori, pencarian, penugasan, registrasi, booking gratis dan berbayar, settlement simulasi, QR dan PDF e-ticket, check-in manual dan video fixture, penolakan check-in ulang, arsip, serta tujuh laporan dengan filter event dan unduhan CSV/PDF yang cocok dengan tabel. Akun sementara dinonaktifkan setelah pengujian. Permintaan lintas peran, ekspor di luar kepemilikan organizer, dan check-in tanpa token CSRF ditolak. Cookie sesi menggunakan Secure, HttpOnly, dan SameSite=Lax.

HTTP mengarah ke HTTPS. Beranda, katalog, login, registrasi, dan aset lokal mengembalikan 200. Pengujian akses eksternal terhadap `/.env`, `/app/`, `/writable/`, manifes Composer, `/.git/`, dan `/AGENTS.md` berakhir dengan 404. Sampel ukuran aplikasi aktif sekitar 21 MB, termasuk 18 MB dependensi dan 1,9 MB aset. PHP web mempunyai batas memori 256 MB dan waktu eksekusi 120 detik. Pada sampel CLI satu proses, puncak alokasi PHP tercatat 6 MiB untuk QR, 28 MiB setelah render PDF e-ticket, dan 36 MiB setelah render PDF laporan 25 baris. Angka ini mengukur sampel fiktif yang dijalankan berurutan, bukan pengujian beban.

Sandbox eksternal, webhook aktual, dan kamera fisik masih tertunda. Perintah kedaluwarsa lulus uji sekali jalan. Penjadwalan berkala dapat ditambahkan melalui dashboard Alwaysdata. [Panduan deployment](DEPLOYMENT.md)
