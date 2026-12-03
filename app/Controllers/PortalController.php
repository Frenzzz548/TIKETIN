<?php

namespace App\Controllers;

use App\Services\Accounts;
use App\Services\PortalData;

final class PortalController extends BaseController
{
    public function index()
    {
        $actor = (new Accounts())->actor();

        return view('portal/dashboard', (new PortalData())->collect($actor) + [
            'title' => 'Dasbor', 'actor' => $actor, 'year' => date('Y'),
        ]);
    }
}
