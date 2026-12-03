<?php

use App\Models\EventModel;
use App\Services\Accounts;
use App\Services\EventManagement;
use App\Services\PosterStorage;
use App\Services\TicketAvailability;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\StageOneDatabaseCase;

final class EventManagementTest extends StageOneDatabaseCase
{
    use FeatureTestTrait;

    public function testCategoriesAreUniqueAndReferencedCategoriesAreProtected(): void
    {
        $admin = $this->manager();
        $admin->category(null, ['category_name' => 'Kategori Uji', 'description' => 'Deskripsi']);
        $row = $this->db->table('event_categories')->getWhere(['category_name' => 'Kategori Uji'])->getRowArray();
        $admin->category((int) $row['id'], ['category_name' => 'Kategori Baru']);
        self::assertSame($row['slug'], $this->db->table('event_categories')->getWhere(['id' => $row['id']])->getRow()->slug);
        $this->reject(fn () => $admin->category(null, ['category_name' => 'Kategori Baru']));
        $this->reject(fn () => $admin->category((int) $this->event()['category_id'], [], true));
        $admin->category((int) $row['id'], [], true);
        self::assertSame(0, $this->db->table('event_categories')->where('id', $row['id'])->countAllResults());
    }

    public function testEventOwnershipSchedulesAndStableSlugs(): void
    {
        $organizer = $this->manager('organizer1');
        $other = $this->manager('organizer2');
        $input = $this->eventInput();
        $id = $organizer->saveEvent(null, $input + ['organizer_id' => (string) $this->actor('organizer2')['id'], 'status' => 'published'], null);
        $event = $organizer->event($id);
        self::assertSame($this->actor('organizer1')['id'], $event['organizer_id']);
        self::assertSame('draft', $event['status']);
        $duplicate = $organizer->saveEvent(null, $input, null);
        self::assertNotSame($event['slug'], $organizer->event($duplicate)['slug']);
        $organizer->saveEvent($id, ['event_name' => 'Nama Baru'] + $input, null);
        self::assertSame($event['slug'], $organizer->event($id)['slug']);
        $this->reject(fn () => $organizer->saveEvent($id, ['event_date' => '2028-02-31'] + $input, null));
        $this->reject(fn () => $organizer->saveEvent($id, ['end_time' => '01:00'] + $input, null));
        $this->reject(fn () => $other->saveEvent($id, $input, null), PageNotFoundException::class);
        $admin = $this->manager();
        $own = $admin->saveEvent(null, $input + ['organizer_id' => (string) $this->actor('organizer2')['id']], null);
        self::assertSame($this->actor('organizer2')['id'], $admin->event($own)['organizer_id']);
    }

    public function testPublicationAndArchivalDrivePublicDetail(): void
    {
        $service = $this->manager('organizer1');
        $id = $service->saveEvent(null, ['description' => '<b>Contoh aman</b>'] + $this->eventInput(), null);
        $event = $service->event($id);
        $model = new EventModel();
        self::assertNull($model->detail($event['slug'], new DateTimeImmutable()));
        $this->reject(fn () => $service->transition($id, 'publish'));
        $service->saveTicket($id, null, ['price' => '0'] + $this->ticketInput());
        $service->transition($id, 'publish');
        $page = $this->get('/events/' . $event['slug']);
        $page->assertStatus(200);
        $page->assertSee('Gratis');
        $page->assertSee('Tersedia');
        $page->assertSee('&lt;b&gt;Contoh aman&lt;/b&gt;');
        $this->reject(fn () => $service->transition($id, 'delete'));
        $service->transition($id, 'archive');
        self::assertNull($model->detail($event['slug'], new DateTimeImmutable()));
        self::assertSame('archived', $service->event($id)['status']);
    }

    public function testTicketAtomicQuotaAndCrossEventRules(): void
    {
        $service = $this->manager('organizer1');
        $id = $service->saveEvent(null, $this->eventInput(), null);
        $second = $service->saveEvent(null, $this->eventInput(), null);
        $input = $this->ticketInput();
        foreach ([['price'=>'-1'],['price'=>'1.001'],['quota'=>'0'],['max_per_order'=>'101'],['sale_end'=>$input['sale_start']],['sale_end'=>date('Y-m-d\TH:i', strtotime('+31 days'))]] as $invalid) {
            $this->reject(fn () => $service->saveTicket($id, null, $invalid + $input));
        }
        $service->saveTicket($id, null, ['reserved_qty' => '90', 'sold_qty' => '90'] + $input);
        $ticket = $this->db->table('ticket_categories')->where('event_id', $id)->get()->getRowArray();
        $ticketId = (int) $ticket['id'];
        self::assertSame(0, (int) $ticket['reserved_qty']);
        self::assertSame(0, (int) $ticket['sold_qty']);
        $this->db->table('ticket_categories')->where('id', $ticketId)->update(['reserved_qty'=>8,'sold_qty'=>5]);
        $this->reject(fn () => $service->saveTicket($id, $ticketId, ['quota'=>'12'] + $input));
        $this->reject(fn () => $service->saveTicket($second, $ticketId, $input), PageNotFoundException::class);
        $this->reject(fn () => $service->changeTicket($id, $ticketId, 'delete'));
        $service->saveTicket($id, $ticketId, ['quota'=>'13', 'reserved_qty'=>'0', 'sold_qty'=>'0'] + $input);
        $service->changeTicket($id, $ticketId, 'inactive');
        $stored = $service->ticket($id, $ticketId);
        self::assertSame('inactive', $stored['status']);
        self::assertSame(8, (int) $stored['reserved_qty']);
        self::assertSame(5, (int) $stored['sold_qty']);
        $service->changeTicket($id, $ticketId, 'active');
        self::assertSame('active', $service->ticket($id, $ticketId)['status']);
    }

    public function testTicketAndCatalogShareAvailabilityAtJakartaBoundaries(): void
    {
        $event = $this->event();
        $id = $event['id'];
        $now = new DateTimeImmutable($event['event_date'] . ' 12:00:00', new DateTimeZone('Asia/Jakarta'));
        foreach ([
            'Aktif' => ['on_sale','active',-1,1,10,0,0],
            'Buka nanti' => ['upcoming','active',1,2,10,0,0],
            'Selesai' => ['ended','active',-2,0,10,0,0],
            'Habis' => ['sold_out','active',-1,1,10,1,9],
            'Nonaktif' => ['inactive','inactive',-1,1,10,0,0],
        ] as $name => [$expected,$status,$start,$end,$quota,$reserved,$sold]) {
            $this->db->table('ticket_categories')->insert([
                'event_id'=>$id,'ticket_name'=>$name,'price'=>12345,'quota'=>$quota,'max_per_order'=>1,
                'reserved_qty'=>$reserved,'sold_qty'=>$sold,'status'=>$status,
                'sale_start'=>$now->modify("$start hours")->format('Y-m-d H:i:s'),
                'sale_end'=>$now->modify("$end hours")->format('Y-m-d H:i:s'),
                'created_at'=>$now->format('Y-m-d H:i:s'),'updated_at'=>$now->format('Y-m-d H:i:s'),
            ]);
            $ticket = TicketAvailability::tickets($this->db, $now)->where('ticket_categories.ticket_name',$name)->get()->getRowArray();
            self::assertSame($expected, $ticket['availability']);
        }
        $model = new EventModel();
        $catalog = $model->catalog('Gema Panggung', null, $now, 'price-low', false, 1);
        self::assertSame('12345.00', $catalog['events'][0]['lowest_price']);
        $started = new DateTimeImmutable($event['event_date'] . ' ' . $event['start_time']);
        self::assertNull($model->catalog('Gema Panggung', null, $started, 'date', false, 1)['events'][0]['lowest_price']);
        $this->db->table('events')->where('id',$id)->update(['status'=>'archived']);
        self::assertSame([], $model->catalog('Gema Panggung', null, $now, 'date', false, 1)['events']);
    }

    public function testOfficerAssignmentPolicyAndScopedRead(): void
    {
        $organizer = $this->manager('organizer1');
        $officer = $this->actor('officer1');
        $eventId = $organizer->saveEvent(null, $this->eventInput(), null);
        $this->reject(fn () => $organizer->assignment($eventId, (int) $this->actor('organizer2')['id'], false));
        $inactive = $this->db->table('users')->getWhere(['email'=>'officer2@tiketin.example.test'])->getRowArray();
        $this->reject(fn () => $organizer->assignment($eventId, (int) $inactive['id'], false));
        $organizer->assignment($eventId, (int) $officer['id'], false);
        $this->reject(fn () => $organizer->assignment($eventId, (int) $officer['id'], false));
        $assignment = $this->db->table('event_officers')->getWhere(['event_id'=>$eventId])->getRowArray();
        $officerReader = new EventManagement($officer, '127.0.0.2');
        self::assertSame($eventId, (int) $officerReader->event($eventId)['id']);
        $this->reject(fn () => $this->manager('organizer2')->assignment($eventId, (int) $assignment['id'], true), PageNotFoundException::class);
        $organizer->assignment($eventId, (int) $assignment['id'], true);
        $this->reject(fn () => $officerReader->event($eventId), PageNotFoundException::class);
    }

    public function testHistoricalBookingAndCheckInPreventDeletion(): void
    {
        $service = $this->manager('organizer1');
        $officer = $this->actor('officer1')['id'];
        $customer = $this->db->table('users')->getWhere(['email'=>'customer1@tiketin.example.test'])->getRow()->id;
        $event = $service->saveEvent(null, $this->eventInput(), null);
        $service->saveTicket($event, null, $this->ticketInput());
        $service->assignment($event, (int) $officer, false);
        $ticket = $this->db->table('ticket_categories')->getWhere(['event_id'=>$event])->getRow()->id;
        $assignment = $this->db->table('event_officers')->getWhere(['event_id'=>$event])->getRow()->id;
        $this->db->query("INSERT INTO bookings (booking_code,user_id,event_id,booking_date,subtotal,total_amount,status,expired_at,created_at,updated_at)
            VALUES ('S3-HISTORY',?,?,NOW(),100,100,'paid',NOW()+INTERVAL 15 MINUTE,NOW(),NOW())", [$customer,$event]);
        $booking = $this->db->insertID();
        $this->db->query('INSERT INTO booking_items (booking_id,ticket_category_id,event_id,quantity,unit_price,subtotal) VALUES (?,?,?,1,100,100)', [$booking,$ticket,$event]);
        $item = $this->db->insertID();
        $this->db->query("INSERT INTO booking_attendees (booking_item_id,event_id,unit_number,attendee_name,created_at,updated_at) VALUES (?,?,1,'Uji',NOW(),NOW())", [$item,$event]);
        $attendee = $this->db->insertID();
        $this->db->query("INSERT INTO e_tickets (booking_attendee_id,event_id,ticket_code,qr_token,status,issued_at,updated_at) VALUES (?,?,'S3-UJI',REPEAT('a',64),'used',NOW(),NOW())", [$attendee,$event]);
        $issued = $this->db->insertID();
        $this->db->query('INSERT INTO check_ins (e_ticket_id,event_id,officer_id,checkin_time) VALUES (?,?,?,NOW())', [$issued,$event,$officer]);
        $this->reject(fn () => $service->assignment($event, (int) $assignment, true));
        $this->reject(fn () => $service->changeTicket($event, (int) $ticket, 'delete'));
        $this->reject(fn () => $service->transition($event, 'delete'));
        $service->saveTicket($event, (int) $ticket, ['price'=>'200000'] + $this->ticketInput());
        self::assertSame('100.00', $this->db->table('booking_items')->getWhere(['id'=>$item])->getRow()->unit_price);
        self::assertSame(1, $this->db->table('check_ins')->where('event_id',$event)->countAllResults());
        $draft = $service->saveEvent(null, $this->eventInput(), null);
        $service->transition($draft, 'delete');
        self::assertNotNull($this->db->table('events')->getWhere(['id'=>$draft])->getRow()->deleted_at);
    }

    public function testCatalogPaginationAndSortAndCombinedFilters(): void
    {
        $event = $this->event();
        $category = (int) $event['category_id'];
        unset($event['id']);
        for ($i = 0; $i < 13; $i++) {
            $this->db->table('events')->insert(['event_name'=>'Katalog Uji ' . $i,'slug'=>'katalog-uji-'.$i] + $event);
        }
        $model = new EventModel();
        $page = $model->catalog('Katalog Uji', $category, new DateTimeImmutable(), 'recent', true, 2);
        self::assertSame(13, $page['total']);
        self::assertSame(2, $page['page']);
        self::assertSame('katalog-uji-0', $page['events'][0]['slug']);
        $sorted = $model->catalog('', null, new DateTimeImmutable(), 'price-low', false, 1);
        self::assertSame('0.00', $sorted['events'][0]['lowest_price']);
        $this->get('/events?sort=price-high')->assertStatus(200);
    }

    public function testRouteRolesAndCsrfRemainEnforced(): void
    {
        $officer = $this->actor('officer1');
        $identity = ['identity' => ['id'=>(int)$officer['id'], 'version'=>(string)$officer['session_version']]];
        $this->withSession($identity)->get('/admin/event-categories')->assertStatus(403);
        $this->withSession($identity)->get('/officer/events')->assertSee('Gema Panggung Surabaya');
        $this->withSession($identity)->get('/officer/events')->assertDontSee('Forum Kreator Digital');
        $admin = $this->actor('admin');
        $credentials = ['identity' => ['id'=>(int)$admin['id'], 'version'=>(string)$admin['session_version']]];
        $this->reject(fn () => $this->withSession($credentials)->post('/admin/event-categories', ['category_name'=>'Injected']), SecurityException::class);
    }

    public function testPosterNormalizationReplacementAndFailurePreserveAssets(): void
    {
        $service = $this->manager('organizer1');
        $event = $this->event();
        $id = (int) $event['id'];
        $first = $second = null;
        try {
            $this->reject(fn () => $service->saveEvent($id, $this->eventInput($event), $this->upload('unsafe.svg')));
            $this->reject(fn () => $service->saveEvent($id, $this->eventInput($event), $this->upload('unsafe.php')));
            $this->reject(fn () => $service->saveEvent($id, $this->eventInput($event), $this->upload('wrong.png')));
            $previousLimit = config('Tiketin')->posterMaxBytes;
            config('Tiketin')->posterMaxBytes = 100;
            try {
                $this->reject(fn () => $service->saveEvent($id, $this->eventInput($event), $this->upload('large.webp')));
            } finally {
                config('Tiketin')->posterMaxBytes = $previousLimit;
            }
            self::assertSame($event['poster'], $service->event($id)['poster']);
            $service->saveEvent($id, $this->eventInput($event), $this->upload('poster.webp'));
            $first = $service->event($id)['poster'];
            $name = PosterStorage::filename($first);
            self::assertNotNull($name);
            self::assertSame('image/webp', getimagesize(PosterStorage::disk($name))['mime']);
            self::assertSame(384, getimagesize(PosterStorage::thumbnail($name))[0]);
            $service->saveEvent($id, $this->eventInput($event), $this->upload('poster.webp'));
            $second = $service->event($id)['poster'];
            self::assertNotSame($first, $second);
            self::assertFileDoesNotExist(PosterStorage::disk($name));
            self::assertFileDoesNotExist(PosterStorage::thumbnail($name));
            self::assertFileExists(FCPATH . $event['poster']);
        } finally {
            $storage = new PosterStorage();
            $storage->remove($first);
            $storage->remove($second);
        }
    }

    private function upload(string $name): UploadedFile
    {
        return new class (FCPATH . 'assets/images/events/gema-panggung-surabaya.webp', $name, 'image/webp', 50000, UPLOAD_ERR_OK) extends UploadedFile {
            public function isValid(): bool
            {
                return true;
            }
        };
    }

    private function actor(string $name): array
    {
        if ($name === 'admin') {
            $exists = $this->db->table('users')->getWhere(['email'=>'event-admin@example.test'])->getRowArray();
            if (!$exists) {
                $role = $this->db->table('roles')->getWhere(['role_name'=>'admin'])->getRow()->id;
                $this->db->table('users')->insert(['role_id'=>$role,'email'=>'event-admin@example.test','name'=>'Admin Uji',
                    'password'=>password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),'status'=>'active',
                    'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]);
            }
            $email = 'event-admin@example.test';
        } else {
            $email = $name . '@tiketin.example.test';
            $this->db->table('users')->where('email',$email)->update(['status'=>'active']);
        }

        return (new Accounts())->query()->where('users.email',$email)->get()->getRowArray();
    }

    private function manager(string $name = 'admin'): EventManagement
    {
        return new EventManagement($this->actor($name), '127.0.0.2');
    }

    private function eventInput(?array $existing = null): array
    {
        return [
            'event_name'=>$existing['event_name'] ?? 'Event Uji', 'description'=>$existing['description'] ?? 'Deskripsi uji',
            'category_id'=>(string) ($existing['category_id'] ?? $this->event()['category_id']),
            'event_date'=>$existing['event_date'] ?? date('Y-m-d', strtotime('+30 days')),
            'start_time'=>substr($existing['start_time'] ?? '18:00', 0, 5), 'end_time'=>substr($existing['end_time'] ?? '21:00', 0, 5),
            'venue'=>$existing['venue'] ?? 'Venue Uji', 'address'=>$existing['address'] ?? 'Surabaya',
        ];
    }

    private function ticketInput(): array
    {
        return ['ticket_name'=>'Reguler Uji','price'=>'100000','quota'=>'100','max_per_order'=>'4','status'=>'active',
            'sale_start'=>date('Y-m-d\TH:i', strtotime('-1 day')), 'sale_end'=>date('Y-m-d\TH:i', strtotime('+29 days'))];
    }

    private function reject(callable $action, string $exception = DomainException::class): void
    {
        try {
            $action();
            self::fail('Operasi seharusnya ditolak.');
        } catch (Throwable $error) {
            self::assertInstanceOf($exception, $error);
        }
    }
}
