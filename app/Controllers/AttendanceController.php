<?php

namespace App\Controllers;

use App\Services\Accounts;
use App\Services\PortalData;
use App\Services\TicketCheckIn;
use App\Services\TicketRead;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

final class AttendanceController extends BaseController
{
    protected $helpers = ['url'];

    public function index()
    {
        $actor = (new Accounts())->actor();
        $events = (new PortalData())->eventsFor($actor)->select('events.id, events.event_name, events.event_date, events.venue')
            ->orderBy('events.event_date', 'DESC')->get()->getResultArray();

        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setBody(view('tickets/events', compact('actor', 'events') + ['title' => 'Kehadiran', 'year' => date('Y')]));
    }

    public function event(int $id)
    {
        $actor = (new Accounts())->actor();
        $event = (new PortalData())->eventsFor($actor)->select('events.*')->where('events.id', $id)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
        $read = new TicketRead($actor);
        $pageInput = $this->request->getGet('page');
        $page = is_string($pageInput) && ctype_digit($pageInput) ? (int) $pageInput : 1;
        $counts = $read->counts($id);
        $open = (new TicketCheckIn())->isOpen($event);

        return $this->response->setHeader('Cache-Control', 'private, no-store')->setHeader('Permissions-Policy', 'camera=(self)')
            ->setBody(view('tickets/attendance', $read->page($page, eventId: $id) + compact('actor', 'event', 'counts', 'open')
                + ['title' => 'Kehadiran Event', 'year' => date('Y')]));
    }

    public function check(int $id)
    {
        $actor = (new Accounts())->actor();
        try {
            $result = (new TicketCheckIn())->check($actor, $id, $this->request->getPost('credential'));
        } catch (DomainException) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden'));
        }
        $message = TicketCheckIn::MESSAGES[$result['code']];
        if (!empty($result['time'])) {
            $message .= ' ' . $result['time'] . ' WIB.';
        }
        $success = $result['code'] === 'accepted';
        if ($this->request->isAJAX()) {
            return $this->response->setHeader('Cache-Control', 'no-store')->setJSON($result + [
                'message' => $message, 'csrf' => csrf_hash(),
            ]);
        }

        return redirect()->to(site_url('officer/attendance/' . $id))->with($success ? 'message' : 'error', $message);
    }
}
