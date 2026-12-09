<?php

namespace App\Controllers;

use App\Services\Accounts;
use App\Services\TicketDocument;
use App\Services\TicketRead;
use CodeIgniter\Exceptions\PageNotFoundException;

final class ETicketController extends BaseController
{
    protected $helpers = ['url'];

    public function index()
    {
        $actor = (new Accounts())->actor();
        $input = $this->request->getGet('q');
        $search = is_string($input) && strlen($input) <= 400 && preg_match('/\A[^\p{C}]{0,100}\z/uD', $input) ? trim($input) : '';
        $input = $this->request->getGet('booking');
        $bookingCode = is_string($input) && preg_match('/\A[A-Z0-9-]{1,40}\z/D', $input) ? $input : '';
        $pageInput = $this->request->getGet('page');
        $page = is_string($pageInput) && ctype_digit($pageInput) ? (int) $pageInput : 1;

        return $this->privateResponse()->setBody(view('tickets/index', (new TicketRead($actor))->page($page, $search, $bookingCode)
            + compact('actor', 'search', 'bookingCode') + ['title' => 'Tiket Saya', 'year' => date('Y')]));
    }

    public function show(int $id)
    {
        $actor = (new Accounts())->actor();
        $ticket = (new TicketRead($actor))->customerTicket($id);

        return $this->privateResponse()->setBody(view('tickets/detail', compact('actor', 'ticket')
            + ['title' => 'E-Ticket', 'year' => date('Y')]));
    }

    public function qr(int $id)
    {
        $ticket = (new TicketRead((new Accounts())->actor()))->customerTicket($id);
        if (TicketRead::state($ticket) !== 'valid') {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->privateResponse()->setContentType('image/png')->setBody((new TicketDocument())->png($ticket));
    }

    public function pdf(int $id)
    {
        $ticket = (new TicketRead((new Accounts())->actor()))->customerTicket($id);

        return $this->privateResponse()->setContentType('application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="TIKETIN-tiket-' . $id . '.pdf"')
            ->setBody((new TicketDocument())->pdf($ticket));
    }

    private function privateResponse()
    {
        return $this->response->setHeader('Cache-Control', 'private, no-store')->setHeader('Referrer-Policy', 'no-referrer');
    }
}
