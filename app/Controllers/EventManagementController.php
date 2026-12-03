<?php

namespace App\Controllers;

use App\Services\Accounts;
use App\Services\EventManagement;
use App\Services\TicketAvailability;
use CodeIgniter\Exceptions\PageNotFoundException;
use DateTimeImmutable;
use DomainException;

final class EventManagementController extends BaseController
{
    protected $helpers = ['url'];

    public function index()
    {
        $actor = $this->actor();
        $db = db_connect();
        $query = $this->service()->events()
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('users', 'users.id = events.organizer_id')
            ->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, users.name AS organizer_name');
        $q = $this->query('q');
        $category = $this->query('category');
        $status = $this->query('status');
        $period = $this->query('period');
        if ($q !== '') {
            $query->groupStart()->like('events.event_name', $q)->orLike('events.venue', $q)->orLike('events.address', $q)->groupEnd();
        }
        if (ctype_digit($category)) {
            $query->where('events.category_id', $category);
        }
        if (isset(EventManagement::STATUSES[$status])) {
            $query->where('events.status', $status);
        }
        if (in_array($period, ['upcoming', 'past'], true)) {
            $operator = $period === 'upcoming' ? ' > ' : ' <= ';
            $query->where('TIMESTAMP(events.event_date, events.end_time)' . $operator . $db->escape(date('Y-m-d H:i:s')), null, false);
        }
        $total = $query->countAllResults(false);
        $page = $this->page($total);
        $stock = $db->table('ticket_categories')->select('event_id')
            ->select('SUM(quota) AS quota, SUM(quota - reserved_qty - sold_qty) AS remaining', false)->groupBy('event_id')->getCompiledSelect();
        $events = $query->join("($stock) AS inventory", 'inventory.event_id = events.id', 'left', false)
            ->select('inventory.quota, inventory.remaining')->orderBy('events.event_date', 'DESC')->orderBy('events.id', 'DESC')
            ->get(12, ($page - 1) * 12)->getResultArray();

        return $this->render('events', 'Event', compact('events', 'total', 'page', 'q', 'category', 'status', 'period')
            + ['categories' => $this->categories(), 'editable' => $actor['role_name'] !== 'officer']);
    }

    public function show(int $id)
    {
        $event = $this->service()->event($id);
        $db = db_connect();
        $category = $db->table('event_categories')->select('slug, category_name')->getWhere(['id' => $event['category_id']])->getRowArray();
        $event['category_slug'] = $category['slug'];
        $event['category_name'] = $category['category_name'];
        $event['organizer_name'] = $db->table('users')->select('name')->getWhere(['id' => $event['organizer_id']])->getRow()->name;
        $tickets = TicketAvailability::tickets($db, new DateTimeImmutable())->where('ticket_categories.event_id', $id)
            ->orderBy('ticket_categories.id')->get()->getResultArray();
        $editable = $this->actor()['role_name'] !== 'officer' && $event['status'] !== 'archived';
        $assigned = [];
        if ($this->actor()['role_name'] !== 'officer') {
            $assigned = $db->table('event_officers')->join('users', 'users.id = event_officers.officer_id')
                ->select('event_officers.id, users.name, users.status')->where('event_officers.event_id', $id)->get()->getResultArray();
        }

        return $this->render('detail', 'Detail Event', compact('event', 'tickets', 'assigned', 'editable'));
    }

    public function createForm()
    {
        return $this->eventForm(null);
    }

    public function edit(int $id)
    {
        return $this->eventForm($this->service()->event($id));
    }

    private function eventForm(?array $event)
    {
        $organizers = $this->actor()['role_name'] === 'admin' && $event === null
            ? $this->eligible('organizer')->orderBy('users.name')->get()->getResultArray() : [];

        return $this->render('event_form', $event ? 'Edit Event' : 'Buat Event', [
            'event' => $event, 'categories' => $this->categories(), 'organizers' => $organizers,
        ]);
    }

    public function create()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save($id);
    }

    private function save(?int $id)
    {
        $base = $this->base();
        return $this->mutate(function () use ($id, $base) {
            $saved = $this->service()->saveEvent($id, $this->fields(), $this->request->getFile('poster'));

            return "$base/$saved";
        }, $id ? "$base/$id/edit" : "$base/create", 'Event disimpan.');
    }

    public function transition(int $id, string $action)
    {
        $path = $this->base() . '/' . $id;
        return $this->mutate(function () use ($id, $action, $path) {
            $this->service()->transition($id, $action);

            return $action === 'delete' ? $this->base() : $path;
        }, $path, 'Status event diperbarui.');
    }

    public function tickets(int $id, ?int $ticketId = null)
    {
        $event = $this->service()->event($id);
        $ticket = $ticketId === null ? null : $this->service()->ticket($id, $ticketId);
        $tickets = TicketAvailability::tickets(db_connect(), new DateTimeImmutable())
            ->where('ticket_categories.event_id', $id)->orderBy('ticket_categories.id')->get()->getResultArray();

        return $this->render('tickets', 'Kategori Tiket', compact('event', 'tickets', 'ticket'));
    }

    public function saveTicket(int $id, ?int $ticketId = null)
    {
        $path = $this->base() . "/$id/tickets";

        return $this->mutate(function () use ($id, $ticketId, $path) {
            $this->service()->saveTicket($id, $ticketId, $this->fields());

            return $path;
        }, $ticketId ? "$path/$ticketId/edit" : $path, 'Kategori tiket disimpan.');
    }

    public function changeTicket(int $id, int $ticketId, string $action)
    {
        $path = $this->base() . "/$id/tickets";

        return $this->mutate(function () use ($id, $ticketId, $action, $path) {
            $this->service()->changeTicket($id, $ticketId, $action);

            return $path;
        }, $path, 'Kategori tiket diperbarui.');
    }

    public function assignments(int $id)
    {
        $event = $this->service()->event($id);
        $db = db_connect();
        $assigned = $db->table('event_officers')->join('users', 'users.id = event_officers.officer_id')
            ->select('event_officers.id, event_officers.officer_id, users.name, users.status')
            ->where('event_officers.event_id', $id)->get()->getResultArray();
        $q = $this->query('q');
        $eligible = $this->eligible('officer');
        if ($assigned) {
            $eligible->whereNotIn('users.id', array_column($assigned, 'officer_id'));
        }
        if ($q !== '') {
            $eligible->like('users.name', $q);
        }
        $officers = $eligible->orderBy('users.name')->get(40)->getResultArray();

        return $this->render('assignments', 'Penugasan Petugas', compact('event', 'assigned', 'officers', 'q'));
    }

    public function assign(int $id)
    {
        $officer = $this->fields()['officer_id'] ?? '';

        return $this->changeAssignment($id, ctype_digit($officer) ? (int) $officer : 0, false);
    }

    public function unassign(int $id, int $assignment)
    {
        return $this->changeAssignment($id, $assignment, true);
    }

    private function changeAssignment(int $id, int $target, bool $remove)
    {
        $path = $this->base() . "/$id/assignments";
        return $this->mutate(function () use ($id, $target, $remove, $path) {
            $this->service()->assignment($id, $target, $remove);

            return $path;
        }, $path, 'Penugasan petugas diperbarui.');
    }

    public function categoryIndex(?int $id = null)
    {
        $db = db_connect();
        $q = $this->query('q');
        $query = $db->table('event_categories');
        if ($q !== '') {
            $query->like('category_name', $q);
        }
        $total = $query->countAllResults(false);
        $page = $this->page($total);
        $counts = $db->table('events')->select('category_id')->selectCount('id', 'event_count')->where('deleted_at', null)->groupBy('category_id')->getCompiledSelect();
        $categories = $query->select('event_categories.*, counts.event_count')
            ->join("($counts) counts", 'counts.category_id = event_categories.id', 'left', false)
            ->orderBy('event_categories.category_name')->orderBy('event_categories.id')->get(12, ($page - 1) * 12)->getResultArray();
        $edit = $id === null ? null : $db->table('event_categories')->getWhere(['id' => $id])->getRowArray();
        if ($id !== null && ! $edit) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->render('categories', 'Kategori Event', compact('categories', 'edit', 'q', 'total', 'page'));
    }

    public function saveCategory(?int $id = null, string $action = 'save')
    {
        $path = 'admin/event-categories';
        return $this->mutate(function () use ($id, $action, $path) {
            $this->service()->category($id, $this->fields(), $action === 'delete');

            return $path;
        }, $id && $action !== 'delete' ? "$path/$id/edit" : $path, 'Kategori event diperbarui.');
    }

    private function eligible(string $role)
    {
        return db_connect()->table('users')->select('users.id, users.name')->join('roles', 'roles.id = users.role_id')
            ->where(['users.status' => 'active', 'roles.role_name' => $role]);
    }

    private function page(int $total): int
    {
        $page = $this->query('page');

        return ctype_digit($page) ? max(1, min((int) $page, (int) ceil($total / 12))) : 1;
    }

    private function categories(): array
    {
        return db_connect()->table('event_categories')->orderBy('category_name')->get()->getResultArray();
    }

    private function actor(): array
    {
        return (new Accounts())->actor() ?? throw PageNotFoundException::forPageNotFound();
    }

    private function service(): EventManagement
    {
        return new EventManagement($this->actor(), $this->request->getIPAddress());
    }

    private function base(): string
    {
        return $this->actor()['role_name'] . '/events';
    }

    private function render(string $view, string $title, array $data)
    {
        return view("event_management/$view", $data + ['actor' => $this->actor(), 'base' => $this->base(), 'title' => $title]);
    }

    private function query(string $key): string
    {
        $value = $this->request->getGet($key);

        return is_string($value) && preg_match('/^[^\p{C}]{0,100}$/uD', $value) === 1 ? trim($value) : '';
    }

    private function fields(): array
    {
        return array_filter($this->request->getPost(), static fn ($value) =>
            is_string($value) && strlen($value) <= 32000 && mb_check_encoding($value) && ! str_contains($value, "\0"));
    }

    private function mutate(callable $action, string $back, string $message)
    {
        try {
            return redirect()->to(site_url($action()))->with('message', $message);
        } catch (DomainException $error) {
            $fields = array_intersect_key($this->fields(), array_flip([
                'event_name', 'description', 'venue', 'address', 'category_id', 'organizer_id', 'event_date', 'start_time',
                'end_time', 'category_name', 'ticket_name', 'price', 'quota', 'max_per_order', 'sale_start', 'sale_end', 'status',
            ]));

            return redirect()->to(site_url($back))->with('error', $error->getMessage())->with('event_form', $fields);
        }
    }
}
