<?php

namespace App\Commands;

use App\Models\RoleModel;
use App\Models\UserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class ProvisionAdmin extends BaseCommand
{
    protected $group = 'TIKETIN';
    protected $name = 'tiketin:admin';
    protected $description = 'Membuat akun administrator awal.';
    protected $usage = 'tiketin:admin <email>';

    public function run(array $params)
    {
        $email = strtolower(trim($params[0] ?? ''));
        $password = getenv('TIKETIN_ADMIN_PASSWORD');

        if (count($params) !== 1 || strlen($email) > 254 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Masukkan satu alamat email yang valid.');

            return EXIT_ERROR;
        }
        if ($password === false || strlen($password) < 14 || strlen($password) > 72 || str_contains($password, "\0")) {
            CLI::error('Atur TIKETIN_ADMIN_PASSWORD dengan panjang 14–72 byte.');

            return EXIT_ERROR;
        }

        $role = (new RoleModel())->where('role_name', 'admin')->first();
        $users = new UserModel();
        if ($role === null || $users->where('email', $email)->first() !== null) {
            CLI::error('Peran admin belum tersedia atau alamat email sudah digunakan.');

            return EXIT_ERROR;
        }

        try {
            $created = $users->insert([
                'role_id' => $role['id'],
                'name' => 'Administrator',
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'status' => 'active',
            ]);
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException) {
            $created = false;
        }
        if ($created === false) {
            CLI::error('Akun admin gagal dibuat.');

            return EXIT_ERROR;
        }

        CLI::write('Akun admin berhasil dibuat.', 'green');

        return EXIT_SUCCESS;
    }
}
