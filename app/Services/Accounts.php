<?php

namespace App\Services;

use CodeIgniter\Database\Exceptions\DatabaseException;
use DomainException;
use Throwable;

final class Accounts
{
    public const ROLES = ['admin' => 'Administrator', 'organizer' => 'Penyelenggara', 'officer' => 'Petugas Tiket', 'customer' => 'Pelanggan'];
    public const PUBLIC_FIELDS = 'users.id, users.role_id, users.name, users.email, users.phone, users.status, users.created_at, users.last_login_at, users.session_version, roles.role_name';
    private const DUMMY_HASH = '$2y$12$6aZ7TqHTJ6EcYu4WF.uWXeVn7X55W7FPdoQZb8qpNK/tC/yr4DU52';
    private $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public function query()
    {
        return $this->db->table('users')->select(self::PUBLIC_FIELDS)->join('roles', 'roles.id = users.role_id');
    }

    public function actor(): ?array
    {
        $identity = session()->get('identity');
        if (! is_array($identity)) {
            return null;
        }
        $actor = $this->query()->where('users.id', $identity['id'])->get()->getRowArray();

        if (! $actor || $actor['status'] !== 'active' || (string) $actor['session_version'] !== $identity['version']
            || ! isset(self::ROLES[$actor['role_name']])) {
            session()->remove('identity');
            session()->regenerate(true);

            return null;
        }

        return $actor;
    }

    public static function destination(array $actor): string
    {
        return site_url($actor['role_name'] . '/dashboard');
    }

    public function login(string $email, #[\SensitiveParameter] string $password, string $ip): ?array
    {
        if (! service('throttler')->check('signin-' . hash('sha256', $ip), 8, 300)) {
            throw new DomainException('Terlalu banyak percobaan. Coba lagi beberapa menit.');
        }
        $account = $this->query()->select('users.password')->where('users.email', self::email($email))->get()->getRowArray();
        $valid = strlen($password) <= 72 && ! str_contains($password, "\0")
            && password_verify($password, $account['password'] ?? self::DUMMY_HASH);
        if (! $valid || ! $account || $account['status'] !== 'active' || ! isset(self::ROLES[$account['role_name']])) {
            log_message('notice', 'Percobaan masuk TIKETIN ditolak.');

            return null;
        }
        $this->atomic(function () use ($account, $password, $ip) {
            $fresh = $this->lockUser((int) $account['id']);
            if (! $fresh || $fresh['status'] !== 'active' || $fresh['session_version'] !== $account['session_version']
                || $fresh['password'] !== $account['password']) {
                throw new DomainException('Email atau password tidak valid.');
            }
            $changes = ['last_login_at' => date('Y-m-d H:i:s')];
            if (password_needs_rehash($fresh['password'], PASSWORD_DEFAULT)) {
                $changes['password'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $this->db->table('users')->where('id', $account['id'])->update($changes);
            $this->audit((int) $account['id'], 'auth.login', (int) $account['id'], $ip);
        });
        unset($account['password']);

        return $account;
    }

    public function remember(array $actor): void
    {
        session()->regenerate(true);
        session()->set('identity', ['id' => (int) $actor['id'], 'version' => (string) $actor['session_version']]);
    }

    public function logout(array $actor, string $ip): void
    {
        try {
            $this->audit((int) $actor['id'], 'auth.logout', (int) $actor['id'], $ip);
        } catch (Throwable) {
            log_message('error', 'Audit logout TIKETIN gagal disimpan.');
        } finally {
            session()->destroy();
        }
    }

    public static function email(string $email): string
    {
        return strtolower(trim($email));
    }

    public function save(#[\SensitiveParameter] array $input, ?array $actor, ?int $target, string $operation, string $ip): int
    {
        $creating = in_array($operation, ['register', 'create'], true);
        $admin = in_array($operation, ['create', 'edit', 'status', 'reset'], true);
        $editing = in_array($operation, ['register', 'create', 'edit', 'profile'], true);
        $changes = [];
        if ($editing) {
            $name = trim($input['name'] ?? '');
            $email = self::email($input['email'] ?? '');
            $phone = trim($input['phone'] ?? '');
            if (preg_match('/^[^\p{C}<>]{2,120}$/uD', $name) !== 1 || strlen($email) > 254
                || ! filter_var($email, FILTER_VALIDATE_EMAIL)
                || ($phone !== '' && preg_match('/^\+?[0-9][0-9 ()-]{6,22}$/D', $phone) !== 1)) {
                throw new DomainException('Periksa nama, alamat email, dan nomor telepon.');
            }
            $changes = ['name' => $name, 'email' => $email, 'phone' => $phone === '' ? null : $phone];
        }
        if ($creating || in_array($operation, ['password', 'reset'], true)) {
            $password = $input['password'] ?? '';
            if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")
                || $password !== ($input['confirmation'] ?? '')) {
                throw new DomainException('Gunakan password minimal 8 karakter dan maksimal 72 byte. Pastikan konfirmasi cocok.');
            }
            $changes['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        return $this->atomic(function () use ($input, $actor, $target, $operation, $ip, $creating, $admin, $changes) {
            if ($admin) {
                $this->db->query("SELECT id FROM roles WHERE role_name = 'admin' FOR UPDATE");
            }
            if ($actor !== null) {
                $fresh = $this->lockUser((int) $actor['id']);
                if (! $fresh || $fresh['status'] !== 'active' || $fresh['session_version'] !== $actor['session_version']
                    || $fresh['role_id'] !== $actor['role_id'] || ($admin && $actor['role_name'] !== 'admin')) {
                    throw new DomainException('Sesi berubah. Silakan masuk kembali.');
                }
            } elseif ($operation !== 'register') {
                throw new DomainException('Masuk untuk melanjutkan.');
            }
            if ($admin && in_array($operation, ['create', 'edit', 'status'], true)) {
                $status = $input['status'] ?? '';
                if (! in_array($status, ['active', 'inactive'], true)) {
                    throw new DomainException('Status akun tidak valid.');
                }
                $changes['status'] = $status;
            }

            $role = null;
            if (in_array($operation, ['register', 'edit', 'create'], true)) {
                $roleName = $operation === 'register' ? 'customer' : ($input['role'] ?? '');
                if (! isset(self::ROLES[$roleName])) {
                    throw new DomainException('Peran akun tidak valid.');
                }
                $role = $this->db->table('roles')->getWhere(['role_name' => $roleName])->getRowArray();
                $changes['role_id'] = $role['id'];
            }
            $changes['updated_at'] = date('Y-m-d H:i:s');
            if ($creating) {
                $changes['created_at'] = $changes['updated_at'];
                $changes['status'] ??= 'active';
                $this->db->table('users')->insert($changes);
                $id = (int) $this->db->insertID();
                $this->audit($actor ? (int) $actor['id'] : $id, $operation === 'register' ? 'auth.register' : 'user.create', $id, $ip);

                return $id;
            }

            $id = $admin ? $target : (int) $actor['id'];
            $old = $this->lockUser($id);
            if (! $old) {
                throw new DomainException('Akun tidak ditemukan.');
            }
            $roleChanged = isset($changes['role_id']) && $changes['role_id'] !== $old['role_id'];
            $statusChanged = isset($changes['status']) && $changes['status'] !== $old['status'];
            $emailChanged = isset($changes['email']) && $changes['email'] !== $old['email'];
            if ($operation === 'password' || ($operation === 'profile' && $emailChanged)) {
                $current = $input['current_password'] ?? '';
                if (strlen($current) > 72 || str_contains($current, "\0") || ! password_verify($current, $old['password'])) {
                    throw new DomainException('Password saat ini tidak sesuai.');
                }
            }
            if ($admin && ($roleChanged || $statusChanged)) {
                $wasAdmin = $actor['role_id'] === $old['role_id'];
                $removingAdmin = $wasAdmin && ($roleChanged || $changes['status'] === 'inactive');
                if ($id === (int) $actor['id'] && $removingAdmin) {
                    throw new DomainException('Administrator tidak dapat menonaktifkan atau menurunkan perannya sendiri.');
                }
                if ($removingAdmin && $old['status'] === 'active') {
                    $activeAdmins = $this->db->query(
                        "SELECT id FROM users WHERE role_id = ? AND status = 'active' FOR UPDATE",
                        [$old['role_id']]
                    )->getResultArray();
                    if (count($activeAdmins) <= 1) {
                        throw new DomainException('Minimal satu administrator harus tetap aktif.');
                    }
                }
                if ($roleChanged && ($this->db->table('events')->where('organizer_id', $id)->countAllResults()
                    || $this->db->table('event_officers')->where('officer_id', $id)->countAllResults()
                    || $this->db->table('bookings')->where('user_id', $id)->countAllResults())) {
                    throw new DomainException('Peran terkait event, penugasan, atau riwayat pemesanan.');
                }
            }
            $invalidated = $roleChanged || $statusChanged || $emailChanged || isset($changes['password']);
            $builder = $this->db->table('users')->where('id', $id);
            if ($invalidated) {
                $builder->set('session_version', 'COALESCE(session_version, 0) + 1', false);
            }
            $builder->update($changes);
            $activity = match ($operation) {
                'profile' => 'profile.update', 'password' => 'profile.password',
                'reset' => 'user.password_reset', default => 'user.update',
            };
            $actorId = (int) $actor['id'];
            $this->audit($actorId, $activity, $id, $ip);
            if ($roleChanged) {
                $this->audit($actorId, 'user.role_change', $id, $ip);
            }
            if ($statusChanged) {
                $this->audit($actorId, $changes['status'] === 'active' ? 'user.activate' : 'user.deactivate', $id, $ip);
            }

            return $id;
        });
    }

    private function lockUser(int $id): ?array
    {
        return $this->db->query('SELECT id, role_id, email, password, status, session_version FROM users WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    public function audit(?int $actor, string $activity, int $target, ?string $ip, string $resource = 'users'): void
    {
        if (! $this->db->table('activity_logs')->insert([
            'user_id' => $actor, 'activity' => $activity, 'description' => $resource . '.id=' . $target,
            'ip_address' => $ip, 'created_at' => date('Y-m-d H:i:s'),
        ])) {
            throw new \RuntimeException('Audit gagal disimpan.');
        }
    }

    private function atomic(callable $action): mixed
    {
        if (! $this->db->transException(true)->transBegin()) {
            throw new \RuntimeException('Transaksi akun gagal dimulai.');
        }
        try {
            $result = $action();
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new \RuntimeException('Transaksi akun gagal diselesaikan.');
            }

            return $result;
        } catch (Throwable $exception) {
            $code = (int) $exception->getCode();
            $this->db->transRollback();
            $this->db->resetTransStatus();
            if ($exception instanceof DatabaseException && $code === 1062) {
                throw new DomainException('Alamat email sudah digunakan.');
            }
            if ($exception instanceof DomainException) {
                throw $exception;
            }
            log_message('error', 'Operasi akun TIKETIN gagal dan dibatalkan.');
            throw new \RuntimeException('Operasi akun tidak dapat diselesaikan.');
        }
    }
}
