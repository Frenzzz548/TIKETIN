<?php

namespace App\Models;

use App\Services\TicketAvailability;
use CodeIgniter\Model;
use DateTimeImmutable;

final class EventModel extends Model
{
    protected $table = 'events';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster', 'poster_alt',
        'event_date', 'start_time', 'end_time', 'venue', 'address', 'status',
    ];

    public function visible(DateTimeImmutable $now)
    {
        $boundary = $this->db->escape($now->format('Y-m-d H:i:s'));

        return $this->db->table('events')->where(['events.status' => 'published', 'events.deleted_at' => null])
            ->where("TIMESTAMP(events.event_date, events.end_time) > $boundary", null, false);
    }

    public function catalog(string $search, ?int $category, DateTimeImmutable $now, string $sort, bool $upcoming, int $page): array
    {
        $boundary = $this->db->escape($now->format('Y-m-d H:i:s'));
        $state = TicketAvailability::stateSql($this->db, $now);
        $states = $this->db->table('ticket_categories')->join('events', 'events.id = ticket_categories.event_id')
            ->select("ticket_categories.event_id, ticket_categories.price, ticket_categories.quota - ticket_categories.reserved_qty - ticket_categories.sold_qty AS remaining, ($state) AS availability", false)
            ->where('events.status', 'published')->where('events.deleted_at', null)->getCompiledSelect();
        $sales = <<<SQL
            SELECT event_id, MIN(CASE WHEN availability = 'on_sale' THEN price END) lowest_price,
               SUM(CASE WHEN availability = 'on_sale' THEN remaining ELSE 0 END) available_qty,
               MAX(availability = 'upcoming') opens_later,
               MAX(availability = 'sold_out') sale_open,
               MAX(availability = 'ended') sale_closed
            FROM ($states) ticket_state GROUP BY event_id
            SQL;
        $events = $this->visible($now);
        if ($category !== null) {
            $events->where('events.category_id', $category);
        }
        if ($search !== '') {
            $events->groupStart()->like('events.event_name', $search)->orLike('events.venue', $search)->orLike('events.address', $search)->groupEnd();
        }
        if ($upcoming) {
            $events->where("TIMESTAMP(events.event_date, events.start_time) > $boundary", null, false);
        }
        $total = $events->countAllResults(false);
        $page = min(max(1, (int) ceil($total / 12)), $page);
        $events->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, ticket_sales.*')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join("($sales) AS ticket_sales", 'ticket_sales.event_id = events.id', 'left', false);
        if ($sort === 'recent') {
            $events->orderBy('events.created_at', 'DESC')->orderBy('events.id', 'DESC');
        } elseif (in_array($sort, ['price-low', 'price-high'], true)) {
            $events->orderBy('ticket_sales.lowest_price IS NULL', 'ASC', false)
                ->orderBy('ticket_sales.lowest_price', $sort === 'price-low' ? 'ASC' : 'DESC');
        }
        $events->orderBy('events.event_date')->orderBy('events.start_time')->orderBy('events.id');

        return ['events' => $events->get(12, ($page - 1) * 12)->getResultArray(), 'total' => $total, 'page' => $page];
    }

    public function detail(string $slug, DateTimeImmutable $now): ?array
    {
        return $this->visible($now)->where('events.slug', $slug)
            ->select('events.*, event_categories.category_name, event_categories.slug AS category_slug, event_owners.name AS organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id')
            ->join('event_owners', 'event_owners.id = events.organizer_id')->get()->getRowArray();
    }
}
