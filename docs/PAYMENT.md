# Pemesanan dan pembayaran Stage 4

## Alur transaksi

Halaman detail event menerima kuantitas tiket yang aktif dan masih dijual. Tamu masuk melalui login sebelum checkout. Checkout menampilkan data pemesan, satu formulir nama dan email opsional per unit, ringkasan harga, serta informasi batas pembayaran. Batas total satu booking adalah 50 tiket dengan batas tambahan per kategori. Data pemesan dan nominal dikonfirmasi dari server.

BookingService memeriksa kembali publikasi, harga yang disetujui, kuota, periode penjualan, dan kepemilikan kategori. Satu transaksi menyimpan booking berkode unik, kuantitas serta snapshot harga pada booking_items, satu booking_attendees per nomor unit, reservasi, serta audit. Semua perhitungan DECIMAL memakai satuan 1/100 rupiah dalam bilangan bulat. Biaya admin dan diskon bernilai nol. Token form 32 digit heksadesimal berlaku per customer. Pengiriman ulang data yang sama mengembalikan booking awal. Pemakaian token dengan perubahan data ditolak.

Batas bayar adalah waktu terdekat antara konfigurasi awal 15 menit, akhir penjualan paling awal, dan mulai acara. Status pending memakai reserved_qty. Pembayaran terverifikasi dalam batas waktu memindahkan jumlah yang sama ke sold_qty dan menetapkan booking paid. Booking gratis langsung memiliki pembayaran internal sebesar Rp 0 dan status paid dalam transaksi pembuatan. Satu booking hanya dapat memiliki satu settlement internal berhasil. Status terminal dipertahankan dan percobaan pembayaran disimpan sebagai histori.

~~~mermaid
sequenceDiagram
    actor C as Customer
    participant A as Aplikasi CI4
    participant D as MariaDB
    participant P as Simulator atau Midtrans Sandbox
    C->>A: Konfirmasi checkout dengan token form
    A->>D: Kunci event dan kategori, simpan booking, peserta, dan reservasi
    alt Total Rp 0
        A->>D: Simpan settlement internal pada transaksi yang sama
    else Total berbayar
        C->>A: Pilih kanal pembayaran
        A->>D: Simpan satu percobaan aktif
        A->>P: Buka percobaan simulasi atau sesi Snap
        P-->>A: Hasil simulasi atau notifikasi bertanda tangan
        opt Midtrans Sandbox
            A->>P: Ambil GET Status dengan Server Key
            P-->>A: Status, referensi, nominal, dan identitas eksternal
        end
        A->>D: Kunci ulang, validasi, pindahkan stok, catat status dan audit
    end
    A-->>C: Status booking dan bukti transaksi
~~~

## Konkurensi, kedaluwarsa, dan percobaan ulang

BookingLedger memeriksa dan mengunci sesi akun bila relevan. Urutan kunci inventori dimulai dari event, kemudian booking dan percobaan pembayaran jika sudah ada, lalu kategori tiket dalam urutan ID. Pengelolaan kuota Stage 3 juga mengunci event sebelum kategori. Rentang perubahan stok dibatasi oleh kuota di SQL dan constraint MariaDB. Transaksi diulang hingga dua kali setelah deadlock atau lock timeout yang bisa dipulihkan. Permintaan HTTP eksternal berada di luar transaksi database. Responsnya diterapkan setelah service mengunci kembali data dan memeriksa perubahan yang mungkin terjadi selama jeda tersebut.

Jika simulasi gagal, percobaan berikutnya memakai booking, harga, dan reservasi awal. Pembatalan pelanggan dan expiry melepaskan reservasi hanya setelah percobaan aktif dipastikan tidak dapat dibayar. Jika settlement menang lebih dahulu, pembatalan mempertahankan booking paid. Reservasi Midtrans tetap tertahan saat hasil eksternal belum bisa dipastikan. Lihat hasil perlombaan aktual pada [pengujian Stage 4](TESTING.md#stage-4--booking--payment-engine).

## Menjalankan mode lokal

Pengaturan awal untuk development terdapat di .env.example. Simulator menyediakan Virtual Account, e-wallet, serta QRIS dengan tombol hasil berhasil dan gagal. Halaman simulasi dan bukti transaksi menampilkan label non-finansial. Mutasi simulasi memerlukan customer pemilik, CSRF, dan percobaan ber-provider simulation. Pada mode production, simulasi memerlukan izin eksplisit `payment.publicDemoEnabled = true` dan `payment.simulationEnabled = true`. Midtrans Sandbox tetap terbatas pada development dan testing. [Pengaturan demo publik](DEPLOYMENT.md)

~~~ini
CI_ENVIRONMENT = development
payment.provider = simulation
payment.simulationEnabled = true
tiketin.bookingExpiryMinutes = 15
~~~

Mulai aplikasi dari direktori proyek setelah memverifikasi MariaDB dan menjalankan migrasi maju.

~~~powershell
php spark serve --host 127.0.0.1 --port 8080
php spark tiketin:payment-config
php spark tiketin:expire-bookings --limit 10
php spark tiketin:reconcile-payments --limit 10
php spark tiketin:reconcile-payments 123
php spark tiketin:audit-bookings
~~~

Ganti 123 dengan ID pembayaran di portal Admin. Expiry melaporkan jumlah diperiksa, kedaluwarsa, tertahan, selesai, serta error. Rekonsiliasi melaporkan jumlah diperiksa, respons status yang diperoleh, dan jumlah yang perlu diperiksa ulang. Audit baca-saja menampilkan jumlah setiap anomali dan mengembalikan status error bila jumlahnya bukan nol. Scope rekonsiliasi mencakup percobaan Midtrans pending atau bermasalah. Jalankan perintah kembali ketika batch penuh. Untuk pengujian terjadwal, operator dapat membuat tugas Task Scheduler yang berjalan setiap menit dari root proyek dengan path absolut php.exe, akun lokal yang berwenang, dan kebijakan satu instance. Catat output command di lokasi privat. Instalasi ini menggunakan eksekusi manual. Hentikan PHP lokal melalui Ctrl+C di terminal yang menjalankannya, kemudian jalankan perintah serve kembali setelah perubahan .env. Riwayat dan pekerjaan tertunda berada di database.

## Mengaktifkan Midtrans Sandbox

1. Masuk atau daftar ke Dashboard Midtrans, pilih environment **Sandbox**, lalu buka **Settings → Access Keys**. Salin Sandbox Server Key dan Client Key langsung ke .env lokal yang diabaikan Git. Jalankan pemeriksaan konfigurasi yang hanya menampilkan status kesiapan. [Panduan integrasi Snap Midtrans](https://docs.midtrans.com/docs/snap-snap-integration-guide)
2. Atur payment.provider ke midtrans, payment.midtransEnvironment ke sandbox, dan isi payment.serverKey serta payment.clientKey dengan kunci Sandbox. Pertahankan payment.simulationEnabled jika customer perlu pilihan simulasi eksplisit sebelum percobaan pertama. Booking dengan percobaan yang sudah ada mempertahankan provider awal.
3. Buka booking berbayar dan pilih VA BNI, QRIS, atau e-wallet. Hosted Snap mengatur opsi akhir sesuai kanal dan akun sandbox. QRIS memakai kanal GoPay dan dapat menampilkan pengalaman GoPay/QRIS. Lakukan pembayaran uji melalui simulator kanal yang ditautkan Dashboard. Nominal IDR dan setiap harga unit untuk Snap harus bulat. Sesi baru memerlukan sedikitnya lima menit ditambah cadangan 12 detik, agar expiry halaman dan transaksi berada dalam batas booking. [Kanal dan siklus transaksi](https://docs.midtrans.com/docs/transaction-status-cycle) · [Pengaturan periode Snap](https://docs.midtrans.com/docs/snap-advanced-feature)
4. Halaman kembali menawarkan pemeriksaan status server. Rekonsiliasi CLI memakai status otoritatif yang sama. Untuk verifikasi webhook aktual nanti, siapkan URL HTTPS yang dapat dijangkau Midtrans dan atur **Payment Notification URL** ke path /webhooks/payment pada host uji yang berwenang. Gunakan notifikasi sandbox. Midtrans tidak dapat mengirim notifikasi langsung ke 127.0.0.1. [Panduan HTTPS Notification Midtrans](https://docs.midtrans.com/docs/https-notification-webhooks)

Adapter memakai CURLRequest CI4 dengan verifikasi TLS, Basic Auth server-side, batas waktu, dan endpoint Sandbox tetap. Checkout menggunakan redirect_url hanya bila origin dan token cocok dengan respons Snap. Browser dilarang menentukan status, nominal, atau referensi. Callback POST memverifikasi signature SHA-512 dari nilai asli order_id, status_code, gross_amount, dan Server Key, mencocokkan percobaan dan memeriksa GET Status melalui server. Duplikat yang telah diproses diakui tanpa mengulang settlement. Notifikasi yang belum memperoleh status otoritatif mendapat respons bisa dicoba ulang. Payload mentah, rahasia, token Snap, dan data peserta tidak dicatat pada log. [Get Transaction Status](https://docs.midtrans.com/reference/get-transaction-status)

## Penanganan hasil eksternal yang belum pasti

| Kasus | Tindakan sistem dan operator |
| --- | --- |
| Inisiasi timeout, tidak ada token, atau status 404 | Simpan referensi dan tandai rekonsiliasi. Status 404 bisa berarti metode pembayaran belum dipilih. Periksa referensi pada dashboard Sandbox dan jalankan rekonsiliasi ulang. Pertahankan stok sampai ada kepastian. |
| Pembatalan atau expiry dengan percobaan aktif | Untuk transaksi pending, minta cancel dan periksa kembali status. Bila Snap masih berupa sesi, gunakan pembatalan token dan verifikasi lagi. Jika keduanya belum dapat dipastikan, tampilkan alasan di Admin dan tahan stok. |
| Pembayaran terlambat, pembayaran sukses kedua, atau nominal tidak cocok | Simpan hasil eksternal, status provider, ID, dan alasan pengecualian. Admin memeriksa detail percobaan dan dashboard Midtrans. Settlement internal serta stok tetap mengikuti hasil sah yang pertama atau keadaan terminal. |
| Gangguan provider | Coba ulang pemeriksaan. Jaga referensi awal agar investigasi tetap dapat dicocokkan. |
| Refund atau sengketa | Hasil eksternal berikutnya dicatat untuk investigasi. Operasi refund dan pemulihan anomali dijadwalkan di luar Stage 4. |

Rujukan perilaku penutupan tersedia di [Cancel Transaction](https://docs.midtrans.com/reference/cancel-transaction) dan [Cancel a Snap Session](https://docs.midtrans.com/reference/cancel-a-snap-session).

## Verifikasi dan batas penerbitan

Simulasi dan kontrol akses diuji terhadap MariaDB terisolasi, termasuk UI Chrome. Kontrak HTTP Midtrans diuji dengan respons terkontrol, termasuk status tidak ditemukan, signature, nominal, settlement duplikat, pembatalan, dan hasil terlambat. Transaksi eksternal Sandbox serta pengiriman webhook Midtrans aktual masih memerlukan lingkungan uji yang berwenang dan kunci Sandbox. Deployment akademik menggunakan simulasi. [Bukti dan checklist Stage 4](TESTING.md#stage-4--booking--payment-engine)

Stage 5 menerbitkan satu tiket per peserta sebagai bagian dari transaksi yang menyelesaikan booking. Simulasi, settlement gratis, dan settlement Midtrans terverifikasi memakai jalur penerbitan yang sama. Booking lama yang lunas dapat diproses dengan command tiketin:issue-tickets. [Alur dan rekonsiliasi tiket](DEVELOPMENT.md#stage-5--e-ticket--qr-validation)
