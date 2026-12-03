<?php

use App\Services\Accounts;
use App\Services\PortalData;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\Mock\MockInputOutput;
use Tests\Support\StageOneDatabaseCase;

final class AccountPortalTest extends StageOneDatabaseCase
{
    use FeatureTestTrait;

    public function testRegistrationEnforcesCustomerAndDuplicateEmail(): void
    {
        $service = new Accounts();
        $data = $this->fields('  REGISTERED@EXAMPLE.TEST  ') + ['role' => 'admin', 'status' => 'inactive'];
        $id = $service->save($data, null, null, 'register', '127.0.0.2');
        $account = $service->query()->where('users.id', $id)->get()->getRowArray();
        self::assertSame('customer', $account['role_name']);
        self::assertSame('active', $account['status']);
        self::assertSame('registered@example.test', $account['email']);
        self::assertArrayNotHasKey('password', $account);
        self::assertTrue(password_verify($data['password'], $this->db->table('users')->getWhere(['id' => $id])->getRow()->password));
        self::assertSame(1, $this->db->table('activity_logs')->where('activity', 'auth.register')->countAllResults());
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Alamat email sudah digunakan.');
        $service->save($data, null, null, 'register', '127.0.0.2');
    }

    public function testInvalidRegistrationCannotCreateAccount(): void
    {
        $service = new Accounts();
        foreach ([['email' => 'invalid@'], ['confirmation' => 'mismatch'], ['phone' => 'abc'], ['name' => '']] as $invalid) {
            try {
                $service->save($invalid + $this->fields('invalid@example.test'), null, null, 'register', '127.0.0.2');
                self::fail('Registrasi tidak valid diterima.');
            } catch (DomainException) {
                self::assertSame(0, $this->db->table('users')->where('email', 'invalid@example.test')->countAllResults());
            }
        }
    }

    public function testGuestAndCsrfEnforcement(): void
    {
        $this->withSession([])->get('/admin/users')->assertRedirectTo(site_url('login'));
        try {
            $this->withSession([])->get('/logout');
            self::fail('GET logout memiliki route.');
        } catch (PageNotFoundException $exception) {
            self::assertSame(404, $exception->getCode());
        }
        try {
            $this->withSession([])->post('/auth/register', $this->fields('csrf@example.test'));
            self::fail('POST tanpa token diterima.');
        } catch (SecurityException $exception) {
            self::assertSame(403, $exception->getCode());
        }
        self::assertSame(0, $this->db->table('users')->where('email', 'csrf@example.test')->countAllResults());
    }

    public function testFullRoleMatrixAndScopedDashboards(): void
    {
        foreach (['admin', 'organizer', 'officer', 'customer'] as $role) {
            $actor = $this->account($role);
            $identity = ['identity' => ['id' => (int) $actor['id'], 'version' => (string) $actor['session_version']]];
            $this->withSession($identity)->get('/login')->assertRedirectTo(site_url($role . '/dashboard'));
            foreach (array_keys(Accounts::ROLES) as $portal) {
                $page = $this->withSession($identity)->get('/' . $portal . '/dashboard');
                $page->assertStatus($role === $portal ? 200 : 403);
                if ($role === $portal && in_array($role, ['officer', 'organizer'], true)) {
                    $page->assertSee('Gema Panggung Surabaya');
                    $page->assertDontSee('Forum Kreator Digital');
                }
            }
            $this->withSession($identity)->get('/admin/users')->assertStatus($role === 'admin' ? 200 : 403);
        }
    }

    public function testAdminFilteringBindsInputAndEscapesStoredNames(): void
    {
        $admin = $this->account('admin');
        $actor = $this->account('customer');
        $this->db->table('users')->where('id', $actor['id'])->update(['name' => '<b>Uji</b>']);
        $identity = ['identity' => ['id' => (int) $admin['id'], 'version' => (string) $admin['session_version']]];
        $page = $this->withSession($identity)->get('/admin/users', ['q' => 'customer1', 'role' => 'customer', 'status' => 'active']);
        $page->assertStatus(200);
        $page->assertSee('&lt;b&gt;Uji&lt;/b&gt;');
        $page->assertDontSee('customer2@tiketin.example.test');
        self::assertStringNotContainsString('<b>Uji</b>', $page->response()->getBody());
        $this->withSession($identity)->get('/admin/users', ['q' => "' OR 1=1 --"])->assertSee('Tidak ada pengguna yang cocok.');
    }

    public function testLoginUsesEachDestinationAndRejectsInactiveAccount(): void
    {
        $service = new Accounts();
        $password = $this->fields('unused')['password'];
        foreach (['admin', 'organizer', 'officer', 'customer'] as $index => $role) {
            $account = $this->account($role);
            $actor = $service->login($account['email'], $password, '127.0.1.' . ($index + 1));
            self::assertSame(site_url("$role/dashboard"), Accounts::destination($actor));
            self::assertArrayNotHasKey('password', $actor);
            $this->db->table('users')->where('id', $actor['id'])->update(['status' => 'inactive']);
            self::assertNull($service->login($account['email'], $password, '127.0.2.' . ($index + 1)));
            service('cache')->delete('throttler_signin-' . hash('sha256', '127.0.1.' . ($index + 1)));
            service('cache')->delete('throttler_signin-' . hash('sha256', '127.0.2.' . ($index + 1)));
        }
    }

    public function testAdminLifecycleAndPrivilegeInvariants(): void
    {
        $admin = $this->account('admin');
        $service = new Accounts();
        $data = $this->fields('managed@example.test') + ['role' => 'officer', 'status' => 'inactive'];
        $id = $service->save($data, $admin, null, 'create', '127.0.0.2');
        $service->save(['status' => 'active'], $admin, $id, 'status', '127.0.0.2');
        $service->save(['name' => 'Nama Baru'] + $data + ['status' => 'active'], $admin, $id, 'edit', '127.0.0.2');
        $secret = bin2hex(random_bytes(12));
        $service->save(['password' => $secret, 'confirmation' => $secret], $admin, $id, 'reset', '127.0.0.2');
        $service->save(['status' => 'inactive'], $admin, $id, 'status', '127.0.0.2');
        $updated = $this->db->table('users')->getWhere(['id' => $id])->getRowArray();
        self::assertSame('Nama Baru', $updated['name']);
        self::assertSame('inactive', $updated['status']);
        self::assertTrue(password_verify($secret, $updated['password']));
        self::assertSame(1, $this->db->table('activity_logs')->where('activity', 'user.password_reset')->countAllResults());
        $organizer = $this->account('organizer');
        $this->reject(fn () => $service->save(['status' => 'inactive'], $admin, (int) $admin['id'], 'status', '127.0.0.2'));
        $this->reject(fn () => $service->save(['role' => 'customer', 'status' => 'active'] + $this->fields($admin['email']), $admin, (int) $admin['id'], 'edit', '127.0.0.2'));
        $this->reject(fn () => $service->save(['role' => 'invalid'] + $data, $admin, null, 'create', '127.0.0.2'));
        $this->reject(fn () => $service->save(['role' => 'customer', 'status' => 'active'] + $this->fields($organizer['email']), $admin, (int) $organizer['id'], 'edit', '127.0.0.2'));
    }

    public function testDemoProvisioningPreservesExistingIdentityAndRequiresReplace(): void
    {
        $email = 'organizer1@tiketin.example.test';
        $service = new Accounts();
        $before = $service->query()->where('users.email', $email)->get()->getRowArray();
        $password = bin2hex(random_bytes(24));
        $previous = getenv('TIKETIN_DEMO_PASSWORD');
        $output = new MockInputOutput();
        CLI::setInputOutput($output);
        putenv('TIKETIN_DEMO_PASSWORD=' . $password);
        try {
            self::assertSame(EXIT_SUCCESS, service('commands')->run('tiketin:demo-users', [$email]));
            self::assertSame(EXIT_ERROR, service('commands')->run('tiketin:demo-users', [$email]));
            self::assertSame(EXIT_SUCCESS, service('commands')->run('tiketin:demo-users', [0 => $email, 'replace' => null]));
            $after = $service->query()->where('users.email', $email)->get()->getRowArray();
            self::assertSame($before['id'], $after['id']);
            self::assertSame('active', $after['status']);
            self::assertSame(2, (int) $after['session_version']);
            self::assertStringNotContainsString($password, $output->getOutput());
        } finally {
            putenv($previous === false ? 'TIKETIN_DEMO_PASSWORD' : 'TIKETIN_DEMO_PASSWORD=' . $previous);
            CLI::resetInputOutput();
        }
    }

    public function testCustomerSummaryExcludesOtherCustomerBookings(): void
    {
        $actor = $this->account('customer');
        $other = $this->db->table('users')->where('email', 'customer2@tiketin.example.test')->get()->getRow()->id;
        $event = $this->event()['id'];
        $this->db->query("INSERT INTO bookings (booking_code,user_id,event_id,booking_date,subtotal,total_amount,expired_at,created_at,updated_at)
            VALUES ('SCOPED-ACCOUNT-TEST',?,?,NOW(),100,100,NOW()+INTERVAL 15 MINUTE,NOW(),NOW())", [$other, $event]);
        self::assertSame(['Pemesanan Saya' => 0, 'E-Ticket Saya' => 0], (new PortalData())->collect($actor)['metrics']);
    }

    public function testProfileTargetsSelfAndChangesInvalidatePriorSession(): void
    {
        $customer = $this->account('customer');
        $service = new Accounts();
        $id = (int) $customer['id'];
        $this->reject(fn () => $service->save($this->fields('changed@example.test'), $customer, null, 'profile', '127.0.0.2'));
        $this->reject(fn () => $service->save(['name' => '<invalid>'] + $this->fields($customer['email']), $customer, null, 'profile', '127.0.0.2'));
        $input = ['current_password' => $this->fields('unused')['password']] + $this->fields('changed@example.test');
        $service->save($input, $customer, null, 'profile', '127.0.0.2');
        $fresh = $service->query()->where('users.id', $id)->get()->getRowArray();
        self::assertSame('changed@example.test', $fresh['email']);
        self::assertSame((int) $customer['session_version'] + 1, (int) $fresh['session_version']);
    }

    public function testPasswordAndDeactivationAndRoleChangeInvalidateSessions(): void
    {
        $admin = $this->account('admin');
        $customer = $this->account('customer');
        $service = new Accounts();
        $id = (int) $customer['id'];
        $identity = ['identity' => ['id' => $id, 'version' => (string) $customer['session_version']]];
        $this->withSession($identity)->get('/profile')->assertStatus(200);
        $input = ['name' => 'Pemilik Akun', 'status' => 'inactive', 'role' => 'admin'] + $this->fields($customer['email']);
        $service->save($input, $customer, (int) $admin['id'], 'profile', '127.0.0.2');
        $fresh = $service->query()->where('users.id', $id)->get()->getRowArray();
        self::assertSame('Pemilik Akun', $fresh['name']);
        self::assertSame('customer', $fresh['role_name']);
        self::assertSame('active', $fresh['status']);
        $this->reject(fn () => $service->save($this->fields($customer['email']), $customer, null, 'password', '127.0.0.2'));
        $current = $input['password'];
        $new = bin2hex(random_bytes(12));
        $service->save(['password' => $new, 'confirmation' => $new, 'current_password' => $current], $customer, null, 'password', '127.0.0.2');
        $this->withSession($identity)->get('/profile')->assertRedirectTo(site_url('login'));
        $identity['identity']['version'] = (string) ((int) $customer['session_version'] + 1);
        $service->save(['status' => 'inactive'], $admin, $id, 'status', '127.0.0.2');
        $this->withSession($identity)->get('/customer/dashboard')->assertRedirectTo(site_url('login'));
        $service->save(['status' => 'active'], $admin, $id, 'status', '127.0.0.2');
        $identity['identity']['version'] = (string) ((int) $customer['session_version'] + 3);
        $service->save(['role' => 'officer', 'status' => 'active'] + $this->fields($customer['email']), $admin, $id, 'edit', '127.0.0.2');
        $this->withSession($identity)->get('/customer/dashboard')->assertRedirectTo(site_url('login'));
        self::assertSame(0, (new PortalData())->customerBookings($customer)->countAllResults());
    }

    private function fields(string $email): array
    {
        static $password;
        $password ??= bin2hex(random_bytes(24));

        return ['name' => 'Pengguna Uji', 'email' => $email, 'phone' => '', 'password' => $password, 'confirmation' => $password];
    }

    private function account(string $role): array
    {
        $hash = password_hash($this->fields('unused')['password'], PASSWORD_DEFAULT);
        $email = $role === 'admin' ? 'admin@example.test' : $role . '1@tiketin.example.test';
        $users = $this->db->table('users');
        if ($role === 'admin') {
            $roleId = $this->db->table('roles')->where('role_name', 'admin')->get()->getRow()->id;
            $time = date('Y-m-d H:i:s');
            $users->insert(['role_id' => $roleId, 'name' => 'Administrator Uji', 'email' => $email,
                'password' => $hash, 'status' => 'active', 'created_at' => $time, 'updated_at' => $time]);
        } else {
            $users->where('email', $email)->update(['password' => $hash, 'status' => 'active']);
        }

        return (new Accounts())->query()->where('users.email', $email)->get()->getRowArray();
    }

    private function reject(callable $action): void
    {
        try {
            $action();
            self::fail('Operasi tidak valid diterima.');
        } catch (DomainException $exception) {
            self::assertNotSame('', $exception->getMessage());
        }
    }
}
