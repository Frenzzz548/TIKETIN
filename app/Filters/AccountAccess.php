<?php

namespace App\Filters;

use App\Services\Accounts;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class AccountAccess implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $actor = (new Accounts())->actor();
        $role = $arguments[0] ?? null;
        if ($role === 'guest') {
            return $actor ? redirect()->to(Accounts::destination($actor)) : null;
        }
        if (! $actor) {
            return redirect()->to(site_url('login'));
        }
        if ($role !== null && $actor['role_name'] !== $role) {
            return service('response')->setStatusCode(403)->setBody(view('errors/forbidden'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
