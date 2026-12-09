<?php

use App\Services\Accounts;
use App\Services\BookingLedger;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketCheckIn;
use App\Services\TicketIssuance;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\StageOneDatabaseCase;

final class StageFiveTest extends StageOneDatabaseCase
{
    use FeatureTestTrait;

    public function testPaidAndFreeIssuanceWithMultipleParticipantsAndReplay(): void
    {
        $actor = $this->actor('customer1');
        $booking = $this->book($actor, 'gema-panggung-surabaya', ['Indah Uji', 'Rudi Uji']);
        self::assertSame(0, $this->db->table('e_tickets')->countAllResults());
        self::assertSame(0, (new TicketIssuance())->recover((int) $booking['id']));
        [$payment, $service] = $this->pay($actor, $booking);
        self::assertSame('paid', $service->simulate($actor, (int) $booking['id'], $payment, true));
        $tickets = $this->db->table('e_tickets t')->select('t.*, a.attendee_name')
            ->join('booking_attendees a', 'a.id=t.booking_attendee_id')->orderBy('a.unit_number')->get()->getResultArray();
        self::assertSame(['Indah Uji', 'Rudi Uji'], array_column($tickets, 'attendee_name'));
        self::assertCount(2, array_unique(array_column($tickets, 'ticket_code')));
        foreach ($tickets as $ticket) {
            self::assertMatchesRegularExpression('/\AET-[0-9A-F]{32}\z/', $ticket['ticket_code']);
            self::assertSame(hash('sha256', TicketIssuance::payload($ticket['ticket_code'])), $ticket['qr_token']);
        }

        $free = $this->book($actor, 'temu-sepeda-kota');
        self::assertSame('paid', $free['status']);
        self::assertSame(3, $this->db->table('e_tickets')->countAllResults());
        self::assertSame(0, (new TicketIssuance())->recover((int) $free['id']));
    }

    public function testRecoverMissingTicketWithoutSecondSettlement(): void
    {
        $actor = $this->actor('customer1');
        $booking = $this->book($actor, 'gema-panggung-surabaya');
        $this->pay($actor, $booking);
        $first = $this->ticket();
        $this->db->table('e_tickets')->where('id', $first['id'])->delete();
        self::assertSame(1, (new TicketIssuance())->recover((int) $booking['id']));
        self::assertSame(0, (new TicketIssuance())->recover((int) $booking['id']));
        self::assertSame($first['booking_attendee_id'], $this->ticket()['booking_attendee_id']);
        self::assertSame(1, $this->db->table('payments')->where('payment_status','paid')->countAllResults());
    }

    public function testCustomerListingPrivateQrAndPdfOwnership(): void
    {
        $owner = $this->actor('customer1');
        $guest = $this->actor('customer2');
        $this->book($owner, 'temu-sepeda-kota', ['Eka Uji']);
        $id = (int) $this->ticket()['id'];
        $this->withSession($this->identity($owner))->get('/customer/tickets')->assertSee('Eka Uji');
        $this->withSession($this->identity($guest))->get('/customer/tickets')->assertDontSee('Eka Uji');
        $this->withSession($this->identity($owner))->get("/customer/tickets/$id")->assertSee('QR Check-in');
        $png = $this->withSession($this->identity($owner))->get("/customer/tickets/$id/qr")->response();
        self::assertStringContainsString('image/png', $png->getHeaderLine('Content-Type'));
        self::assertStringStartsWith("\x89PNG\r\n\x1A\n", $png->getBody());
        self::assertStringContainsString('no-store', $png->getHeaderLine('Cache-Control'));
        $pdf = $this->withSession($this->identity($owner))->get("/customer/tickets/$id/pdf")->response();
        self::assertStringStartsWith('%PDF-', $pdf->getBody());
        self::assertStringContainsString('attachment', $pdf->getHeaderLine('Content-Disposition'));
        foreach (['', '/qr', '/pdf'] as $suffix) {
            try {
                $this->withSession($this->identity($guest))->get("/customer/tickets/$id$suffix");
                self::fail('Resource owner scope did not reject access.');
            } catch (PageNotFoundException $error) {
                self::assertSame(404, $error->getCode());
            }
        }
    }

    public function testOfficerRulesForQrManualRepeatAndWrongEvent(): void
    {
        $actor = $this->actor('customer1');
        $booking = $this->book($actor, 'gema-panggung-surabaya', ['Peserta Manual', 'Peserta QR']);
        $this->pay($actor, $booking);
        $event = $this->event();
        $officer = $this->actor('officer1');
        $otherOfficer = $this->actor('officer2');
        $gate = $this->gate($event);
        $eventId = (int) $event['id'];
        $otherEvent = $this->event('temu-sepeda-kota');
        $this->db->table('event_officers')->ignore(true)->insert(['event_id' => $otherEvent['id'], 'officer_id' => $officer['id'], 'assigned_at' => date('Y-m-d H:i:s')]);
        $tickets = $this->db->table('e_tickets')->orderBy('id')->get()->getResultArray();
        $payload = TicketIssuance::payload($tickets[1]['ticket_code']);
        $altered = substr($payload, 0, -1) . (str_ends_with($payload, '0') ? '1' : '0');
        self::assertSame('invalid_payload', $gate->check($officer, $eventId, 'arbitrary')['code']);
        self::assertSame('not_found', $gate->check($officer, $eventId, $altered)['code']);
        self::assertSame('wrong_event', $gate->check($officer, (int) $otherEvent['id'], $payload)['code']);
        try {
            $gate->check($otherOfficer, $eventId, $payload);
            self::fail('Unassigned officer admitted a ticket.');
        } catch (PageNotFoundException $error) {
            self::assertSame(404, $error->getCode());
        }

        self::assertSame('unavailable', (new TicketCheckIn())->check($officer, $eventId, $payload)['code']);
        self::assertSame('accepted', $gate->check($officer, $eventId, strtolower($tickets[0]['ticket_code']))['code']);
        $accepted = $gate->check($officer, $eventId, $payload);
        self::assertSame('accepted', $accepted['code']);
        self::assertSame(['code' => 'used', 'time' => $accepted['time']], $gate->check($officer, $eventId, $payload));
        self::assertSame(2, $this->db->table('check_ins')->countAllResults());
        self::assertSame(2, $this->db->table('e_tickets')->where('status','used')->countAllResults());
    }

    public function testOfficerRejectsMismatchInvalidatedAndStaleAccount(): void
    {
        $actor = $this->actor('customer1');
        $booking = $this->book($actor, 'gema-panggung-surabaya');
        [$payment] = $this->pay($actor, $booking);
        $officer = $this->actor('officer1');
        $event = $this->event();
        $gate = $this->gate($event);
        $ticket = $this->ticket();
        $this->db->table('payments')->where('id', $payment)->update(['amount' => '1.00']);
        self::assertSame('not_settled', $gate->check($officer, (int) $event['id'], $ticket['ticket_code'])['code']);
        $this->db->table('e_tickets')->where('id', $ticket['id'])->update(['status'=>'cancelled']);
        self::assertSame('cancelled', $gate->check($officer, (int) $event['id'], $ticket['ticket_code'])['code']);
        $this->db->table('users')->where('id', $officer['id'])->update(['status'=>'inactive']);
        self::assertSame(0, $this->db->table('check_ins')->countAllResults());
        $this->expectException(DomainException::class);
        $gate->check($officer, (int) $event['id'], $ticket['ticket_code']);
    }

    public function testAttendancePortalsAndCheckInCsrf(): void
    {
        $owner = $this->actor('organizer1');
        $outsider = $this->actor('organizer2');
        $officer = $this->actor('officer1');
        $customer = $this->actor('customer1');
        $this->book($customer, 'temu-sepeda-kota', ['Peserta Portal Uji']);
        $eventId = (int) $this->event('temu-sepeda-kota')['id'];
        $role = $this->db->table('roles')->where('role_name', 'admin')->get()->getRowArray();
        $admin = $this->actor('customer2');
        $this->db->table('users')->where('id', $admin['id'])->update(['role_id' => $role['id']]);
        $admin = $this->actor('customer2');
        $this->withSession($this->identity($admin))->get("/admin/attendance/$eventId")->assertSee('Peserta Portal Uji');
        $this->withSession($this->identity($owner))->get("/organizer/attendance/$eventId")->assertSee('Peserta Portal Uji');
        try {
            $this->withSession($this->identity($outsider))->get("/organizer/attendance/$eventId");
            self::fail('An organizer could view another organizer’s attendance.');
        } catch (PageNotFoundException $error) {
            self::assertSame(404, $error->getCode());
        }
        $this->withSession($this->identity($customer))->get("/officer/attendance/$eventId")->assertStatus(403);
        $this->expectException(SecurityException::class);
        $this->withSession($this->identity($officer))->post("/officer/attendance/$eventId/check", ['credential' => $this->ticket()['ticket_code']]);
    }

    private function actor(string $name): array
    {
        $email = "$name@tiketin.example.test";
        $this->db->table('users')->where('email', $email)->update(['status' => 'active']);

        return (new Accounts())->query()->where('users.email', $email)->get()->getRowArray();
    }

    private function identity(array $actor): array
    {
        return ['identity' => ['id' => (int) $actor['id'], 'version' => (string) $actor['session_version']]];
    }

    private function book(array $actor, string $slug, array $names = ['Peserta Uji']): array
    {
        $event = $this->event($slug);
        $category = $this->db->table('ticket_categories')->where('event_id', $event['id'])->orderBy('id')->get()->getRowArray();
        $service = new BookingService();
        $selection = [(int) $category['id'] => count($names)];
        $quote = $service->quote($event, $selection);
        $participants = [(int) $category['id'] => array_map(static fn ($name) => ['name' => $name, 'email' => ''], $names)];

        return $service->book($actor, (int) $event['id'], bin2hex(random_bytes(16)), $selection, $quote['prices'], $participants);
    }

    private function pay(array $actor, array $booking): array
    {
        $service = new PaymentService();
        $service->initiate($actor, (int) $booking['id'], 'va', false);
        $payment = $this->db->table('payments')->where('booking_id', $booking['id'])->get()->getRowArray();
        self::assertSame('paid', $service->simulate($actor, (int) $booking['id'], (int) $payment['id'], true));

        return [(int) $payment['id'], $service];
    }

    private function ticket(): array
    {
        return $this->db->table('e_tickets')->get()->getRowArray();
    }

    private function gate(array $event): TicketCheckIn
    {
        $now = new DateTimeImmutable($event['event_date'] . ' ' . $event['start_time'], new DateTimeZone('Asia/Jakarta'));

        return new TicketCheckIn(new BookingLedger(clock: $now));
    }
}
