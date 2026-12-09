<?php

namespace App\Controllers;

use App\Services\Accounts;
use App\Services\PortalData;
use App\Services\Reporting;
use App\Services\ReportPeriod;
use App\Services\TicketRead;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class PortalController extends BaseController
{
    public function index()
    {
        $actor = (new Accounts())->actor();

        $data = (new PortalData())->collect($actor) + ['title'=>'Dasbor', 'actor'=>$actor, 'year'=>date('Y')];
        if (in_array($actor['role_name'], ['admin','organizer'], true)) {
            $reports = new Reporting($actor);
            $path = $actor['role_name'] . '/dashboard';
            try {
                $values = array_intersect_key($this->request->getGet() ?? [], array_flip(['from','to','event','category','provider']));
                $period = new ReportPeriod($values);
                $options = $reports->options();
                $data['analytics'] = $reports->dashboard($period) + compact('period','path')
                    + ['eventOptions'=>$options['events'], 'categories'=>$options['categories']];
            } catch (DomainException $error) {
                return $this->response->setStatusCode(422)->setBody(view('reports/error', $data + [
                    'path'=>$path, 'message'=>$error->getMessage(),
                ]));
            }
        } elseif ($actor['role_name'] === 'officer' && $data['events']) {
            $requested = $this->request->getGet('event');
            $events = array_column($data['events'], null, 'id');
            if ($requested !== null && (!is_string($requested) || !ctype_digit($requested) || !isset($events[$requested]))) {
                throw PageNotFoundException::forPageNotFound();
            }
            $selected = $requested === null ? $data['events'][0] : $events[$requested];
            $tickets = new TicketRead($actor);
            $id = (int) $selected['id'];
            $data['officer'] = ['selected'=>$selected,'counts'=>$tickets->counts($id),'recent'=>$tickets->recentCheckIns($id)];
        }

        return $this->response->setHeader('Cache-Control', 'private, no-store')->setBody(view('portal/dashboard', $data));
    }
}
