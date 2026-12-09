<?php

namespace App\Commands;

use App\Services\Accounts;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class ActivateDemoUsers extends BaseCommand
{
    protected $group = 'TIKETIN';
    protected $name = 'tiketin:demo-users';
    protected $description = 'Mengaktifkan satu akun demo yang sudah tersedia.';
    protected $usage = 'tiketin:demo-users <email> [--replace]';

    public function run(array $params)
    {
        $email = Accounts::email($params[0] ?? '');
        $replace = array_key_exists('replace', $params);
        $password = getenv('TIKETIN_DEMO_PASSWORD');
        if (! in_array(ENVIRONMENT, ['development', 'testing'], true)
            || preg_match('/^(organizer[12]|officer[12]|customer[123])@tiketin\.example\.test$/D', $email) !== 1
            || $password === false || strlen($password) < 14 || strlen($password) > 72 || str_contains($password, "\0")) {
            CLI::error('Gunakan alamat demo yang valid dan TIKETIN_DEMO_PASSWORD sepanjang 14–72 byte di development.');

            return EXIT_ERROR;
        }
        $db = db_connect();
        $schema = ENVIRONMENT === 'testing' ? 'db_tiketin_test' : 'db_tiketin';
        if ($db->query('SELECT DATABASE() AS name')->getRow()->name !== $schema || ! $db->transException(true)->transBegin()) {
            CLI::error('Provisioning demo memerlukan skema lokal db_tiketin.');

            return EXIT_ERROR;
        }
        try {
            $user = $db->query('SELECT users.id, users.status, roles.role_name FROM users JOIN roles ON roles.id = users.role_id WHERE users.email = ? FOR UPDATE', [$email])->getRowArray();
            if (! $user || ! str_starts_with($email, $user['role_name']) || ($user['status'] === 'active' && ! $replace)) {
                throw new \DomainException('Akun demo tidak ditemukan, perannya berubah, atau akun sudah aktif. Gunakan --replace untuk penggantian password yang disengaja.');
            }
            $db->table('users')->where('id', $user['id'])->set('session_version', 'COALESCE(session_version, 0) + 1', false)->update([
                'password' => password_hash($password, PASSWORD_DEFAULT), 'status' => 'active', 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            (new Accounts())->audit(null, 'user.demo_provision', (int) $user['id'], null);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new \RuntimeException('Gagal menyimpan perubahan.');
            }
        } catch (\Throwable $error) {
            $db->transRollback();
            CLI::error($error instanceof \DomainException ? $error->getMessage() : 'Provisioning demo gagal.');

            return EXIT_ERROR;
        }
        CLI::write('Akun demo siap digunakan: ' . $email, 'green');

        return EXIT_SUCCESS;
    }
}
