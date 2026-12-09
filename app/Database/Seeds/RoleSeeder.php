<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

final class RoleSeeder extends Seeder
{
    public function run()
    {
        $roles = [
            'admin' => 'Administrator sistem',
            'organizer' => 'Penyelenggara event',
            'officer' => 'Petugas validasi tiket',
            'customer' => 'Pelanggan',
        ];

        $table = $this->db->table('roles');
        foreach ($roles as $name => $description) {
            if ($table->where('role_name', $name)->countAllResults() === 0) {
                $table->insert(['role_name' => $name, 'description' => $description]);
            }
        }
    }
}
