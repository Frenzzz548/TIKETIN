<?php

namespace App\Controllers\PublicSite;

use App\Controllers\BaseController;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Services\Accounts;
use App\Services\PortalData;
use App\Services\PosterStorage;
use App\Services\TicketAvailability;
use CodeIgniter\Exceptions\PageNotFoundException;
use DateTimeImmutable;
use DateTimeZone;

final class HomeController extends BaseController
{
    protected $helpers = ['url'];

    public function index(): string
    {
        $search = $this->request->getGet('q');
        $search = is_string($search) && strlen($search) <= 400
            && preg_match('/^[^\p{C}]{0,100}$/uD', $search) === 1 ? trim($search) : '';

        $selected = $this->request->getGet('kategori');
        $categories = (new EventCategoryModel())->orderBy('id')->findAll();
        $categoryIds = array_column($categories, 'id', 'slug');
        $selected = is_string($selected) && isset($categoryIds[$selected]) ? $selected : '';
        $currentTime = new DateTimeImmutable('now', new DateTimeZone(config('App')->appTimezone));

        $catalog = $this->request->getUri()->getRoutePath() === 'events';
        $sort = $this->request->getGet('sort');
        $sort = in_array($sort, ['recent', 'price-low', 'price-high'], true) ? $sort : 'date';
        $upcoming = $this->request->getGet('upcoming') === '1';
        $page = $this->request->getGet('page');
        $page = is_string($page) && ctype_digit($page) ? max(1, (int) $page) : 1;
        $results = (new EventModel())->catalog($search, $selected === '' ? null : (int) $categoryIds[$selected], $currentTime, $sort, $upcoming, $page);

        return view('public/home', $results + [
            'title' => 'TIKETIN | Jelajahi Event di Surabaya dan Sekitarnya',
            'search' => $search,
            'selected' => $selected,
            'categories' => $categories,
            'catalog' => $catalog, 'sort' => $sort, 'upcoming' => $upcoming,
            'year' => $currentTime->format('Y'),
        ]);
    }

    public function detail(string $slug): string
    {
        $now = new DateTimeImmutable();
        $event = (new EventModel())->detail($slug, $now) ?? throw PageNotFoundException::forPageNotFound();
        $tickets = TicketAvailability::tickets(db_connect(), $now)->where('ticket_categories.event_id', $event['id'])
            ->where('ticket_categories.status', 'active')->orderBy('ticket_categories.price')->orderBy('ticket_categories.id')->get()->getResultArray();

        return view('public/event_detail', [
            'title' => $event['event_name'] . ' | TIKETIN', 'event' => $event, 'tickets' => $tickets,
            'year' => $now->format('Y'), 'outsideHome' => true,
        ]);
    }

    public function poster(string $name, string $variant = '')
    {
        $path = 'uploads/posters/' . $name;
        $file = $variant === 'thumbnail' ? PosterStorage::thumbnail($name) : PosterStorage::disk($name);
        if (! PosterStorage::filename($path) || ! is_file($file)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $visible = (new EventModel())->visible(new DateTimeImmutable())->where('events.poster', $path)->countAllResults() > 0;
        $actor = $visible ? null : (new Accounts())->actor();
        if (! $visible && (! $actor || !(new PortalData())->eventsFor($actor)->where('events.poster', $path)->countAllResults())) {
            throw PageNotFoundException::forPageNotFound();
        }

        $content = @file_get_contents($file);
        if ($content === false) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->setContentType('image/webp')->setHeader('Cache-Control', 'private, no-store')->setBody($content);
    }
}
