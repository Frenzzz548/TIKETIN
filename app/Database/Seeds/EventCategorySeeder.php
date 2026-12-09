<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

final class EventCategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            'seminar-workshop' => ['Seminar & Workshop', 'Sesi berbagi dan lokakarya praktik.'],
            'konser-pertunjukan' => ['Konser & Pertunjukan', 'Musik dan pertunjukan langsung.'],
            'pendidikan' => ['Pendidikan', 'Kegiatan belajar dan pengembangan karier.'],
            'festival-pameran' => ['Festival & Pameran', 'Festival, kuliner, seni, dan pameran.'],
            'komunitas' => ['Komunitas', 'Pertemuan dan kegiatan komunitas lokal.'],
        ];

        $table = $this->db->table('event_categories');
        foreach ($categories as $slug => [$name, $description]) {
            if ($table->where('slug', $slug)->countAllResults() === 0) {
                $table->insert(['slug' => $slug, 'category_name' => $name, 'description' => $description]);
            }
        }
    }
}
