<?php

use App\Services\Accounts;
use App\Services\BookingLedger;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\PortalData;
use App\Services\Reporting;
use App\Services\ReportPeriod;
use App\Services\TicketCheckIn;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\StageOneDatabaseCase;

final class StageSixTest extends StageOneDatabaseCase
{
    use FeatureTestTrait;

    public function testCanonicalSettlementSnapshotsAndProviderBreakdown(): void
    {
        $customer = $this->actor('customer1');
        [$sale,$ticket] = $this->book($customer, 'gema-panggung-surabaya', 2);
        $this->settle($customer, $sale, retry: true);
        $this->db->table('ticket_categories')->where('id',$ticket)->update(['price'=>'777777.00']);
        [$pending] = $this->book($customer, 'gema-panggung-surabaya');
        (new PaymentService())->initiate($customer, (int) $pending['id'], 'va', false);
        $this->book($customer, 'temu-sepeda-kota');
        [$sandbox] = $this->book($customer, 'forum-kreator-digital');
        $this->settle($customer, $sandbox);
        // Represent a verified Sandbox settlement in this isolated database fixture.
        $this->db->table('bookings')->where('id',$sandbox['id'])->update(['payment_provider'=>'midtrans']);
        $this->db->table('payments')->where('booking_id',$sandbox['id'])->update(['provider'=>'midtrans']);
        $reports = new Reporting($this->admin());
        $period = new ReportPeriod([]);
        $saleTotal = $reports->result('sales', $period)['totals'];
        self::assertSame(4, (int) $saleTotal['units']);
        self::assertSame('375000.00', $saleTotal['amount']);
        $providers = array_column($reports->result('revenue', $period)['rows'], 'amount','provider');
        self::assertSame(['midtrans'=>'75000.00','simulation'=>'300000.00','free'=>'0.00'], $providers);
        $attempts = $reports->result('payments', $period)['totals'];
        self::assertSame(5, (int) $attempts['attempts']);
        self::assertSame(3, (int) $attempts['paid']);
        self::assertSame($saleTotal['amount'], $attempts['amount']);
        $failed = $reports->result('payments', new ReportPeriod(['status'=>'failed']))['totals'];
        self::assertSame(1, (int) $failed['attempts']);
        self::assertEquals(0, $failed['amount']);
        $dashboard = $reports->dashboard($period);
        self::assertSame(1, $dashboard['pending']);
        self::assertSame(4, (int) $dashboard['attendance']['issued']);
    }

    public function testDateBoundaryPaginationAndFilters(): void
    {
        $customer = $this->actor('customer1');
        $event = $this->event();
        for ($i=0;$i<14;$i++) {
            [$booking] = $this->book($customer, 'gema-panggung-surabaya');
            $day = $i === 13 ? '2026-12-02 00:00:00' : '2026-12-01 23:59:59';
            $this->db->table('bookings')->where('id',$booking['id'])->update(['booking_date'=>$day]);
            $item = $this->db->table('booking_items')->where('booking_id',$booking['id'])->get()->getRowArray();
            $this->db->table('booking_attendees')->where('booking_item_id',$item['id'])->update(['attendee_name'=>'Peserta ' . $i]);
            $this->settle($customer, $booking);
            $this->db->table('e_tickets')->where('booking_attendee_id IN (SELECT id FROM booking_attendees WHERE booking_item_id=' . (int) $item['id'] . ')', null, false)
                ->update(['issued_at'=>$day]);
        }
        $reports = new Reporting($this->admin());
        $period = new ReportPeriod(['from'=>'2026-12-01','to'=>'2026-12-01','event'=>(string)$event['id']]);
        $first = $reports->result('participants',$period,1);
        $last = $reports->result('participants',$period,2);
        self::assertCount(12,$first['rows']);
        self::assertCount(1,$last['rows']);
        self::assertSame(13,(int)$last['totals']['issued']);
        self::assertSame($last['totals'],$first['totals']);
        self::assertSame(13,(int)$reports->result('bookings',$period)['totals']['bookings']);
        $empty = $reports->result('sales',new ReportPeriod(['from'=>'2002-01-02','to'=>'2002-01-02']));
        self::assertSame([], $empty['rows']);
        self::assertEquals(0, $empty['totals']['amount']);
        self::assertSame('0,0%',Reporting::percent(0,0));
    }

    public function testOrganizerScopeOnTablesExportsAndForgedFilters(): void
    {
        $customer = $this->actor('customer1');
        [$one] = $this->book($customer, 'gema-panggung-surabaya');
        $this->settle($customer,$one);
        [$two,$foreignTicket] = $this->book($customer,'forum-kreator-digital');
        $this->settle($customer,$two);
        $organizer = $this->actor('organizer1');
        $reports = new Reporting($organizer);
        self::assertSame(['Gema Panggung Surabaya'],array_column($reports->result('sales',new ReportPeriod([]))['rows'],'event_name'));
        $this->withSession($this->identity($organizer))->get('/organizer/reports/sales')->assertDontSee('Forum Kreator Digital');
        foreach ([['event'=>(string)$two['event_id']], ['ticket'=>(string)$foreignTicket]] as $forged) {
            try {
                $this->withSession($this->identity($organizer))->get('/organizer/reports/sales/csv',$forged);
                self::fail('Filter asing seharusnya ditolak.');
            } catch (PageNotFoundException $exception) {
                self::assertSame(404,$exception->getCode());
            }
        }
        $this->withSession($this->identity($customer))->get('/admin/reports/sales/pdf')->assertStatus(403);
        $this->withSession($this->identity($organizer))->get('/organizer/reports/sales',['from'=>'2026-02-30'])->assertStatus(422);
        $this->withSession($this->identity($organizer))->get('/organizer/reports/sales',['provider'=>['invalid']])->assertStatus(422);
    }

    public function testExportsMatchPageTotalsAndNeutralizeFormula(): void
    {
        $customer = $this->actor('customer1');
        [$booking,$ticket] = $this->book($customer, 'gema-panggung-surabaya');
        $this->settle($customer,$booking);
        $this->db->table('ticket_categories')->where('id',$ticket)->update(['ticket_name'=>'=1+2']);
        $admin = $this->admin();
        $path = '/admin/reports/sales';
        $this->withSession($this->identity($admin))->get($path)->assertSee('Rp 150.000');
        $csv = $this->withSession($this->identity($admin))->get("$path/csv")->response();
        self::assertStringContainsString('text/csv',$csv->getHeaderLine('Content-Type'));
        self::assertStringContainsString('private, no-store',$csv->getHeaderLine('Cache-Control'));
        $temp = fopen('php://temp','w+b');
        fwrite($temp,substr($csv->getBody(),3));
        rewind($temp);
        $records = [];
        while (($record=fgetcsv($temp, escape:'')) !== false) {
            $records[] = $record;
        }
        fclose($temp);
        self::assertContains(['Gema Panggung Surabaya',"'=1+2",'1','Rp 150.000'], $records);
        self::assertSame(['Total periode','','1','Rp 150.000'],end($records));
        $pdf = $this->withSession($this->identity($admin))->get("$path/pdf")->response();
        self::assertStringStartsWith('%PDF-',$pdf->getBody());
        self::assertStringContainsString('attachment',$pdf->getHeaderLine('Content-Disposition'));
    }

    public function testOfficerAndCustomerDashboardsStayInScope(): void
    {
        $owner = $this->actor('customer1');
        $other = $this->actor('customer2');
        [$booking] = $this->book($owner, 'gema-panggung-surabaya',2);
        $this->settle($owner,$booking);
        [$foreign] = $this->book($other,'forum-kreator-digital');
        $this->settle($other,$foreign);
        $officer = $this->actor('officer1');
        $event = $this->event();
        $ledger = new BookingLedger(clock: new DateTimeImmutable($event['event_date'].' '.$event['start_time'],new DateTimeZone('Asia/Jakarta')));
        $ticket = $this->db->table('e_tickets')->where('event_id',$event['id'])->orderBy('id')->get()->getRowArray();
        self::assertSame('accepted',(new TicketCheckIn($ledger))->check($officer,(int)$event['id'],$ticket['ticket_code'])['code']);
        $data = (new PortalData())->collect($owner);
        self::assertSame(2,$data['metrics']['E-Ticket Saya']);
        self::assertSame(1,$data['customerMetrics']['E-Ticket Aktif']);
        self::assertSame(1,$data['customerMetrics']['E-Ticket Terpakai']);
        self::assertSame(['Gema Panggung Surabaya'],array_column($data['upcomingBooked'],'event_name'));
        $this->withSession($this->identity($officer))->get('/officer/dashboard',['event'=>(string)$event['id']])->assertSee('Pindai atau Masukkan Kode');
        try {
            $this->withSession($this->identity($officer))->get('/officer/dashboard',['event'=>(string)$foreign['event_id']]);
            self::fail('Officer dapat melihat event di luar penugasan.');
        } catch (PageNotFoundException $exception) {
            self::assertSame(404,$exception->getCode());
        }
        $reports = new Reporting($this->admin());
        $totals = $reports->result('attendance',new ReportPeriod(['event'=>(string)$event['id']]))['totals'];
        self::assertSame(2,(int)$totals['eligible']);
        self::assertSame(1,(int)$totals['checked']);
        self::assertSame('50,0%',Reporting::percent((int)$totals['checked'],(int)$totals['eligible']));
    }

    private function actor(string $name): array
    {
        $email = "$name@tiketin.example.test";
        $this->db->table('users')->where('email',$email)->update(['status'=>'active']);

        return (new Accounts())->query()->where('users.email',$email)->get()->getRowArray();
    }

    private function admin(): array
    {
        $actor = $this->actor('officer2');
        $role = $this->db->table('roles')->where('role_name','admin')->get()->getRowArray();
        $this->db->table('users')->where('id',$actor['id'])->update(['role_id'=>$role['id']]);

        return $this->actor('officer2');
    }

    private function identity(array $actor): array
    {
        return ['identity'=>['id'=>(int)$actor['id'],'version'=>(string)$actor['session_version']]];
    }

    private function book(array $actor, string $slug, int $quantity=1): array
    {
        $event = $this->event($slug);
        $ticket = $this->db->table('ticket_categories')->where('event_id',$event['id'])->orderBy('id')->get()->getRowArray();
        $id = (int) $ticket['id'];
        $service = new BookingService();
        $selection = [$id=>$quantity];
        $quote = $service->quote($event,$selection);

        return [$service->book($actor,(int)$event['id'],bin2hex(random_bytes(16)),$selection,$quote['prices'],
            [$id=>array_fill(0,$quantity,['name'=>'Peserta Laporan Uji','email'=>''])]),$id];
    }

    private function settle(array $actor, array $booking, bool $retry=false): void
    {
        $service = new PaymentService();
        $id = (int) $booking['id'];
        $service->initiate($actor,$id,'va',false);
        $payments = $this->db->table('payments');
        $attempt = $payments->where('booking_id',$id)->orderBy('id','DESC')->get()->getRowArray();
        if ($retry) {
            $service->simulate($actor,$id,(int)$attempt['id'],false);
            $service->initiate($actor,$id,'va',false);
            $attempt = $payments->where('booking_id',$id)->orderBy('id','DESC')->get()->getRowArray();
        }
        self::assertSame('paid',$service->simulate($actor,$id,(int)$attempt['id'],true));
    }
}
