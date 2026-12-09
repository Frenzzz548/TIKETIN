<?php

namespace App\Controllers;

use App\Services\Accounts;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class AccountsController extends BaseController
{
    public function loginForm()
    {
        return view('auth/form', ['title' => 'Masuk', 'register' => false]);
    }

    public function registerForm()
    {
        return view('auth/form', ['title' => 'Daftar', 'register' => true]);
    }

    public function login()
    {
        $service = new Accounts();
        $fields = $this->fields(['email', 'password']);
        try {
            $actor = $service->login($fields['email'], $fields['password'], $this->request->getIPAddress());
            if (! $actor) {
                throw new DomainException('Email atau password tidak valid.');
            }
            $service->remember($actor);
            $selection = session()->get('checkout_selection');
            if ($actor['role_name'] === 'customer' && is_array($selection)
                && preg_match('/\A[a-z0-9-]{1,160}\z/D', $selection['slug'] ?? '')) {
                return redirect()->to(site_url('customer/checkout/' . $selection['slug']));
            }

            return redirect()->to(Accounts::destination($actor));
        } catch (DomainException $error) {
            return redirect()->to(site_url('login'))->with('error', $error->getMessage());
        }
    }

    public function register()
    {
        return $this->change('register', null, 'register', 'login', 'Akun siap digunakan. Silakan masuk.');
    }

    public function logout()
    {
        $service = new Accounts();
        $service->logout($service->actor(), $this->request->getIPAddress());

        return redirect()->to(site_url('/'));
    }

    public function profile()
    {
        return view('portal/profile', ['title' => 'Profil Saya', 'actor' => (new Accounts())->actor(), 'year' => date('Y')]);
    }

    public function updateProfile()
    {
        return $this->change('profile', null, 'profile', 'profile', 'Profil diperbarui.');
    }

    public function password()
    {
        return $this->change('password', null, 'profile', 'profile', 'Password diperbarui. Sesi lain telah berakhir.');
    }

    public function users()
    {
        $service = new Accounts();
        $query = $service->query();
        $filters = [];
        foreach (['q', 'role', 'status'] as $field) {
            $value = $this->request->getGet($field);
            $filters[$field] = is_string($value) && strlen($value) <= 100 && mb_check_encoding($value) ? trim($value) : '';
        }
        if ($filters['q'] !== '') {
            $query->groupStart()->like('users.name', $filters['q'])->orLike('users.email', $filters['q'])->groupEnd();
        }
        if (isset(Accounts::ROLES[$filters['role']])) {
            $query->where('roles.role_name', $filters['role']);
        }
        if (in_array($filters['status'], ['active', 'inactive'], true)) {
            $query->where('users.status', $filters['status']);
        }
        $pages = max(1, (int) ceil($query->countAllResults(false) / 12));
        $page = $this->request->getGet('page');
        $page = is_string($page) && ctype_digit($page) ? min($pages, max(1, (int) $page)) : 1;

        return view('portal/users', [
            'title' => 'Pengguna', 'actor' => $service->actor(), 'users' => $query->orderBy('users.id', 'DESC')->get(12, ($page - 1) * 12)->getResultArray(),
            'filters' => $filters, 'page' => $page, 'pages' => $pages,
        ]);
    }

    public function user(?int $id = null, bool $edit = false)
    {
        $service = new Accounts();
        $user = $id === null ? null : $service->query()->where('users.id', $id)->get()->getRowArray();
        if ($id !== null && ! $user) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('portal/user', [
            'title' => $id === null ? 'Tambah Pengguna' : ($edit ? 'Edit Pengguna' : 'Detail Pengguna'),
            'actor' => $service->actor(), 'user' => $user, 'showForm' => $id === null || $edit,
        ]);
    }

    public function edit(int $id)
    {
        return $this->user($id, true);
    }

    public function create()
    {
        return $this->change('create', null, 'admin/users/create', 'admin/users', 'Pengguna ditambahkan.');
    }

    public function update(int $id)
    {
        return $this->change('edit', $id, "admin/users/$id/edit", "admin/users/$id", 'Akun diperbarui.');
    }

    public function status(int $id)
    {
        return $this->change('status', $id, "admin/users/$id", "admin/users/$id", 'Status akun diperbarui.');
    }

    public function reset(int $id)
    {
        return $this->change('reset', $id, "admin/users/$id", "admin/users/$id", 'Password akun diatur ulang.');
    }

    private function change(string $operation, ?int $id, string $failure, string $success, string $message)
    {
        $service = new Accounts();
        $actor = $operation === 'register' ? null : $service->actor();
        $data = $this->fields(['name', 'email', 'phone', 'role', 'status', 'password', 'confirmation', 'current_password']);
        try {
            $target = $service->save($data, $actor, $id, $operation, $this->request->getIPAddress());
            if (in_array($operation, ['password', 'profile'], true)) {
                $fresh = $service->query()->where('users.id', $target)->get()->getRowArray();
                if ($fresh['status'] === 'active' && $fresh['role_id'] === $actor['role_id']
                    && (int) $fresh['session_version'] === (int) $actor['session_version'] + (int) ($operation === 'password' || Accounts::email($data['email']) !== $actor['email'])) {
                    $service->remember($fresh);
                }
            }

            return redirect()->to(site_url($success))->with('message', $message);
        } catch (DomainException $error) {
            $safe = array_intersect_key($data, array_flip(['name', 'email', 'phone', 'role', 'status']));
            $safe = array_map(static fn (string $value) => mb_strcut($value, 0, 254), $safe);

            return redirect()->to(site_url($failure))->with('error', $error->getMessage())->with('form', $safe);
        }
    }

    private function fields(array $keys): array
    {
        $data = [];
        foreach ($keys as $key) {
            $value = $this->request->getPost($key);
            $data[$key] = is_string($value) && strlen($value) <= 1024 && mb_check_encoding($value) ? $value : '';
        }

        return $data;
    }
}
