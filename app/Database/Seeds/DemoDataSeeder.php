<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Payment;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

final class DemoDataSeeder extends Seeder
{
    private const EVENTS = [
        ['gema-panggung-surabaya', 'Gema Panggung Surabaya', 'konser-pertunjukan', 'Gedung Kesenian Cak Durasim', 'Jl. Genteng Kali, Surabaya', 12, '19:00:00', '22:00:00', 150000, 220, 'Konser musik independen dengan warna rock dan pop dari musisi Jawa Timur.', 'Penonton konser di bawah lampu panggung biru'],
        ['forum-kreator-digital', 'Forum Kreator Digital', 'seminar-workshop', 'ITS Convention Hall', 'Jl. Teknik Kimia, Sukolilo, Surabaya', 16, '09:00:00', '15:00:00', 75000, 120, 'Forum tentang produksi konten dan strategi kreatif dengan sesi berbagi pengalaman.', 'Pembicara konferensi di depan peserta dalam auditorium'],
        ['pasar-rasa-jatim', 'Pasar Rasa Jatim', 'festival-pameran', 'Taman Bungkul', 'Jl. Raya Darmo, Surabaya', 19, '15:00:00', '21:00:00', 25000, 300, 'Jelajahi olahan khas Jawa Timur dan demonstrasi memasak di pasar kuliner sore.', 'Festival kuliner luar ruang dengan tenda dan lampu gantung'],
        ['kelas-sains-cilik', 'Kelas Sains Cilik', 'pendidikan', 'Balai Pemuda', 'Jl. Gubernur Suryo, Surabaya', 23, '09:00:00', '12:00:00', 45000, 50, 'Eksperimen sains sederhana untuk anak dan pendamping di ruang belajar interaktif.', 'Anak dan fasilitator mengamati eksperimen sains berwarna'],
        ['temu-sepeda-kota', 'Temu Sepeda Kota', 'komunitas', 'Alun-Alun Sidoarjo', 'Jl. Sultan Agung, Sidoarjo', 27, '06:00:00', '10:00:00', 0, 90, 'Jelajah santai bersama komunitas sepeda dengan titik kumpul di pusat kota.', 'Rombongan pesepeda melintasi jalan rindang pada pagi hari'],
        ['malam-jazz-darmo', 'Malam Jazz Darmo', 'konser-pertunjukan', 'Ruang Nada Darmo', 'Kawasan Darmo, Surabaya', 31, '19:00:00', '21:30:00', 115000, 70, 'Pertunjukan jazz akustik dengan saksofon dan kontrabas dalam format intim.', 'Pemain saksofon dan kontrabas di panggung jazz dengan cahaya hangat'],
        ['lokakarya-foto-jalanan', 'Lokakarya Foto Jalanan', 'seminar-workshop', 'Kawasan Kota Lama', 'Jl. Rajawali, Surabaya', 35, '08:00:00', '12:00:00', 95000, 35, 'Latihan membaca cahaya, menyusun komposisi, dan memotret suasana Kota Lama.', 'Fotografer membidik gang di kawasan Kota Lama Surabaya'],
        ['pameran-rupa-pesisir', 'Pameran Rupa Pesisir', 'festival-pameran', 'Galeri Pesisir', 'Kawasan Gresik Kota Baru, Gresik', 40, '10:00:00', '17:00:00', 30000, 100, 'Pameran seni rupa dan tekstil yang terinspirasi kehidupan masyarakat pesisir.', 'Pengunjung melihat karya tekstil bernuansa laut di galeri'],
        ['jelajah-karier-kampus', 'Jelajah Karier Kampus', 'pendidikan', 'Gedung Pertemuan Kampus', 'Kawasan Ketintang, Surabaya', 44, '09:00:00', '16:00:00', 35000, 150, 'Temui praktisi dan jelajahi pilihan magang, studi, dan karier awal.', 'Mahasiswa berbincang dengan peserta pameran karier di kampus'],
        ['temu-baca-taman', 'Temu Baca Taman', 'komunitas', 'Taman Flora', 'Jl. Manyar, Surabaya', 49, '15:30:00', '18:00:00', 0, 40, 'Pertemuan pembaca untuk bertukar rekomendasi dan berdiskusi di taman kota.', 'Anggota komunitas membaca dan berdiskusi di taman kota'],
    ];

    public function run()
    {
        $publicDemoSeed = ENVIRONMENT === 'production'
            && is_cli()
            && getenv('TIKETIN_SEED_PUBLIC_DEMO') === '1'
            && config(Payment::class)->publicDemoEnabled;
        if (! $publicDemoSeed && ! in_array(ENVIRONMENT, ['development', 'testing'], true)) {
            throw new RuntimeException('Data demo memerlukan lingkungan lokal atau izin seeding demo publik melalui CLI.');
        }

        $zone = new DateTimeZone(config('App')->appTimezone);
        $reference = (string) env('tiketin.demoDate', '');
        $date = $reference === '' ? new DateTimeImmutable('today', $zone)
            : DateTimeImmutable::createFromFormat('!Y-m-d', $reference, $zone);
        if ($date === false || ($reference !== '' && $date->format('Y-m-d') !== $reference)) {
            throw new RuntimeException('tiketin.demoDate harus menggunakan tanggal YYYY-MM-DD yang valid.');
        }
        $timestamp = $date->format('Y-m-d H:i:s');
        $roles = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'role_name');
        $categories = array_column($this->db->table('event_categories')->get()->getResultArray(), 'id', 'slug');

        if (! $this->db->transException(true)->transBegin()) {
            throw new RuntimeException('Transaksi data demo tidak dapat dimulai.');
        }
        try {
            $organizers = $this->accounts($roles, 'organizer', ['Laras Widuri', 'Bima Samudra'], $timestamp);
            $officers = $this->accounts($roles, 'officer', ['Raka Wisesa', 'Maya Aksara'], $timestamp);
            $this->accounts($roles, 'customer', ['Dian Swara', 'Nara Atma', 'Sari Bentala'], $timestamp);

            $events = $this->db->table('events');
            foreach (self::EVENTS as $index => $definition) {
                [$slug, $name, $category, $venue, $address, $days, $start, $end, $price, $quota, $description, $alt] = $definition;
                if ($events->where('slug', $slug)->countAllResults() !== 0) {
                    continue;
                }

                $eventDate = $date->modify("+{$days} days")->format('Y-m-d');
                $events->insert([
                    'organizer_id' => $organizers[$index % count($organizers)],
                    'category_id' => $categories[$category],
                    'event_name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'poster' => "assets/images/events/{$slug}.webp",
                    'poster_alt' => $alt,
                    'event_date' => $eventDate,
                    'start_time' => $start,
                    'end_time' => $end,
                    'venue' => $venue,
                    'address' => $address,
                    'status' => 'published',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
                $eventId = $this->db->insertID();
                $this->tickets($eventId, $slug, $price, $quota, $date, $eventDate);
                $this->db->table('event_officers')->insert([
                    'event_id' => $eventId,
                    'officer_id' => $officers[$index % count($officers)],
                    'assigned_at' => $timestamp,
                ]);
            }
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Penyimpanan data demo gagal.');
            }
        } catch (Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function accounts(array $roles, string $role, array $names, string $timestamp): array
    {
        $users = $this->db->table('users');
        $ids = [];
        foreach ($names as $index => $name) {
            $number = $index + 1;
            $email = "{$role}{$number}@tiketin.example.test";
            $existing = $users->select('id, role_id')->getWhere(['email' => $email])->getRowArray();
            if ($existing !== null) {
                if ((string) $existing['role_id'] !== (string) $roles[$role]) {
                    throw new RuntimeException('Alamat akun demo telah digunakan untuk peran yang berbeda.');
                }
                $ids[] = $existing['id'];
                continue;
            }

            $users->insert([
                'role_id' => $roles[$role],
                'name' => $name,
                'email' => $email,
                'password' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                'status' => 'inactive',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
            $ids[] = $this->db->insertID();
        }

        return $ids;
    }

    private function tickets(int|string $eventId, string $slug, int $price, int $quota, DateTimeImmutable $date, string $eventDate): void
    {
        $saleStart = $slug === 'pameran-rupa-pesisir' ? $date->modify('+3 days') : $date->modify('-3 days');
        $saleEnd = $slug === 'temu-baca-taman' ? $date->modify('-1 day')->format('Y-m-d') : $eventDate;
        $tickets = [['Reguler', $price, $quota]];
        if ($price > 0 && $quota >= 70) {
            $tickets[] = ['Prioritas', $price + 65000, intdiv($quota, 4)];
        }
        foreach ($tickets as [$name, $amount, $allocation]) {
            $this->db->table('ticket_categories')->insert([
                'event_id' => $eventId,
                'ticket_name' => $name,
                'price' => $amount,
                'quota' => $allocation,
                'max_per_order' => 4,
                'sale_start' => $saleStart->format('Y-m-d H:i:s'),
                'sale_end' => $saleEnd . ' 00:00:00',
                'status' => 'active',
                'created_at' => $date->format('Y-m-d H:i:s'),
                'updated_at' => $date->format('Y-m-d H:i:s'),
            ]);
        }
    }
}
