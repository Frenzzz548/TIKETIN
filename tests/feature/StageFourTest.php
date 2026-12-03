<?php

use App\Services\Accounts;
use App\Services\BookingLedger;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\Payments\MidtransSandboxPaymentProvider;
use App\Services\TransactionRead;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\StageOneDatabaseCase;

final class StageFourTest extends StageOneDatabaseCase
{
    use FeatureTestTrait;

    public function testReserveAttendeesAndReplayExactlyOnce(): void
    {
        $actor = $this->customer();
        $event = $this->event();
        $tickets = $this->db->table('ticket_categories')->getWhere(['event_id'=>$event['id']])->getResultArray();
        $selected = [(int)$tickets[0]['id']=>2, (int)$tickets[1]['id']=>1];
        $service = new BookingService();
        $quote = $service->quote($event, $selected);
        $participants = $this->participants($selected);
        $key = bin2hex(random_bytes(16));
        $booking = $service->book($actor,(int)$event['id'],$key,$selected,$quote['prices'],$participants);
        self::assertSame('pending',$booking['status']);
        self::assertSame($quote['total'],$booking['total_amount']);
        $replay = $service->book($actor,(int)$event['id'],$key,$selected,$quote['prices'],$participants);
        self::assertSame((int)$booking['id'],(int)$replay['id']);
        self::assertCount(3,(new TransactionRead($actor))->participants((int)$booking['id']));
        self::assertSame(2,(int)$this->ticket((int)$tickets[0]['id'])['reserved_qty']);
        self::assertSame(1,(int)$this->ticket((int)$tickets[1]['id'])['reserved_qty']);
        $different = $participants;
        $different[$tickets[0]['id']][0]['name'] = 'Peserta berbeda';
        $this->reject(fn () => $service->book($actor,(int)$event['id'],$key,$selected,$quote['prices'],$different));
        self::assertSame(1,$this->db->table('bookings')->countAllResults());
        $first = (new PaymentService())->items((int) $booking['id'])[0];
        $this->db->table('ticket_categories')->where('id', $first['ticket_category_id'])->update(['price' => '1.23']);
        self::assertSame($first['unit_price'], (new PaymentService())->items((int) $booking['id'])[0]['unit_price']);
    }

    public function testCheckoutUsesEarliestSaleDeadline(): void
    {
        $event = $this->event();
        $tickets = $this->db->table('ticket_categories')->getWhere(['event_id' => $event['id']])->getResultArray();
        $clock = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $earliest = $clock->modify('+2 minutes')->format('Y-m-d H:i:s');
        $this->db->table('ticket_categories')->where('id', $tickets[1]['id'])->update(['sale_end' => $earliest]);
        $service = new BookingService(new BookingLedger($this->db, $clock));
        $selected = [(int) $tickets[0]['id'] => 1, (int) $tickets[1]['id'] => 1];
        $quote = $service->quote($event, $selected);
        $booking = $service->book($this->customer(), (int) $event['id'], bin2hex(random_bytes(16)), $selected, $quote['prices'], $this->participants($selected));
        self::assertSame($earliest, $this->booking((int) $booking['id'])['expired_at']);
    }


    public function testCheckoutRejectsInvalidStockRoleAndUnconfirmedPrices(): void
    {
        $actor = $this->customer();
        $event = $this->event();
        $ticket = $this->db->table('ticket_categories')->getWhere(['event_id'=>$event['id']])->getRowArray();
        $id = (int)$ticket['id'];
        $service = new BookingService();
        $quote = $service->quote($event,[$id=>1]);
        $other = $this->db->table('ticket_categories')->where('event_id !=',$event['id'])->get()->getRowArray();
        $this->reject(fn () => $service->quote($event,[$other['id']=>1]));
        $this->reject(fn () => $service->quote($event,[$id=>99]));
        $this->reject(fn () => $service->selection([$id=>-1]));
        foreach (['draft','archived'] as $state) {
            $this->reject(fn () => $service->quote(['status'=>$state] + $event,[$id=>1]));
        }
        $this->reject(fn () => $service->book(['role_name'=>'officer']+$actor,(int)$event['id'],bin2hex(random_bytes(16)),[$id=>1],$quote['prices'],$this->participants([$id=>1])));
        $this->reject(fn () => $service->book($actor,(int)$event['id'],bin2hex(random_bytes(16)),[$id=>1],$quote['prices'],[]));
        $this->db->table('ticket_categories')->where('id',$id)->update(['price'=>'123456.78']);
        $this->reject(fn () => $service->book($actor,(int)$event['id'],bin2hex(random_bytes(16)),[$id=>1],$quote['prices'],$this->participants([$id=>1])));
        foreach ([['status'=>'inactive'],['status'=>'active','sale_start'=>date('Y-m-d H:i:s',strtotime('+1 day'))],
            ['sale_start'=>$ticket['sale_start'],'sold_qty'=>$ticket['quota']]] as $data) {
            $this->db->table('ticket_categories')->where('id',$id)->update($data);
            $this->reject(fn () => $service->quote($event,[$id=>1]));
        }
        self::assertSame(0,$this->db->table('bookings')->countAllResults());
    }

    public function testSimulationFailureRetrySettlementAndScope(): void
    {
        [$actor,$booking,$ticket] = $this->reservation();
        $service = new PaymentService();
        $id = (int)$booking['id'];
        $service->initiate($actor,$id,'va',false);
        $service->initiate($actor,$id,'qris',false);
        $first = $this->attempt($id);
        self::assertSame('va',$first['payment_method']);
        self::assertSame(1,$this->db->table('payments')->countAllResults());
        self::assertSame('failed',$service->simulate($actor,$id,(int)$first['id'],false));
        self::assertSame(1,(int)$this->ticket($ticket)['reserved_qty']);
        $service->initiate($actor,$id,'ewallet',false);
        $second = $this->attempt($id);
        $foreign = $this->customer('customer2');
        $this->reject(fn () => $service->simulate($foreign,$id,(int)$second['id'],true),PageNotFoundException::class);
        self::assertSame('paid',$service->simulate($actor,$id,(int)$second['id'],true));
        self::assertSame('paid',$service->simulate($actor,$id,(int)$second['id'],true));
        self::assertSame(0,(int)$this->ticket($ticket)['reserved_qty']);
        self::assertSame(1,(int)$this->ticket($ticket)['sold_qty']);
        self::assertSame($booking['expired_at'],$this->booking($id)['expired_at']);
        self::assertSame('paid',$service->close($id,'cancelled',$actor));
        $afterDeadline = new PaymentService(new BookingLedger(null, new DateTimeImmutable($booking['expired_at'])));
        self::assertSame('paid', $afterDeadline->close($id, 'expired'));
        self::assertSame(1,$this->db->table('payments')->where('payment_status','paid')->countAllResults());
        self::assertSame(0,$this->db->table('e_tickets')->countAllResults());
        $this->withSession($this->identity($actor))->get('/customer/bookings/'.$booking['booking_code'].'/receipt')->assertSee('BUKTI TRANSAKSI SIMULASI');
        try {
            $this->withSession($this->identity($foreign))->get('/customer/bookings/'.$booking['booking_code'].'/receipt');
            self::fail('Receipt exposed');
        } catch (PageNotFoundException $error) {
            self::assertSame(404,$error->getCode());
        }
    }

    public function testExpiryCancellationAndFreeSettlement(): void
    {
        [$actor,$booking,$ticket] = $this->reservation();
        $id = (int)$booking['id'];
        self::assertSame('pending',(new PaymentService())->close($id,'expired'));
        (new PaymentService())->initiate($actor, $id, 'va', false);
        $attempt = $this->attempt($id);
        $service = new PaymentService(new BookingLedger(null,new DateTimeImmutable($booking['expired_at'])));
        $this->reject(fn () => $service->initiate($actor,$id,'qris',false));
        $this->reject(fn () => $service->simulate($actor, $id, (int) $attempt['id'], true));
        self::assertSame('expired',$service->close($id,'expired'));
        self::assertSame('expired',$service->close($id,'expired'));
        self::assertSame(0,(int)$this->ticket($ticket)['reserved_qty']);
        [$actor,$pending,$ticket2] = $this->reservation();
        $this->reject(fn () => $service->close((int)$pending['id'],'cancelled',$this->customer('customer2')),PageNotFoundException::class);
        self::assertSame('cancelled',(new PaymentService())->close((int)$pending['id'],'cancelled',$actor));
        self::assertSame('cancelled',(new PaymentService())->close((int)$pending['id'],'cancelled',$actor));
        self::assertSame(0,(int)$this->ticket($ticket2)['reserved_qty']);
        [$actor,$free,$freeId] = $this->reservation('temu-sepeda-kota');
        self::assertSame('paid',$free['status']);
        self::assertSame('free',$this->attempt((int)$free['id'])['provider']);
        self::assertSame('0.00',$this->attempt((int)$free['id'])['amount']);
        self::assertSame(1,(int)$this->ticket($freeId)['sold_qty']);
        self::assertSame(0,(int)$this->ticket($freeId)['reserved_qty']);
        $freeReplay = (new BookingService())->book($actor, (int) $free['event_id'], $free['request_key'], [$freeId => 1], [$freeId => 0], $this->participants([$freeId => 1]));
        self::assertSame($free['id'], (int) $freeReplay['id']);
        self::assertSame(1, $this->db->table('payments')->where('booking_id', $free['id'])->countAllResults());
    }

    public function testMixedFreeAndPaidItemsRequirePayment(): void
    {
        $event = $this->event();
        $tickets = $this->db->table('ticket_categories')->getWhere(['event_id' => $event['id']])->getResultArray();
        $freeId = (int) $tickets[0]['id'];
        $paidId = (int) $tickets[1]['id'];
        $this->db->table('ticket_categories')->where('id', $freeId)->update(['price' => '0.00']);
        $service = new BookingService();
        $selected = [$freeId => 1, $paidId => 1];
        $quote = $service->quote($event, $selected);
        $booking = $service->book($this->customer(), (int) $event['id'], bin2hex(random_bytes(16)), $selected,
            $quote['prices'], $this->participants($selected));
        self::assertSame($tickets[1]['price'], $booking['total_amount']);
        self::assertSame('pending', $booking['status']);
        self::assertSame('simulation', $booking['payment_provider']);
        self::assertSame(1, (int) $this->ticket($freeId)['reserved_qty']);
        self::assertSame(1, (int) $this->ticket($paidId)['reserved_qty']);
        self::assertSame(0, $this->db->table('payments')->countAllResults());
    }

    public function testProviderContractAndConfirmedWebhookAreIdempotent(): void
    {
        $this->sandbox();
        [$actor,$booking,$ticket] = $this->reservation();
        $ref = '';
        $mock = $this->createMock(CURLRequest::class);
        $mock->expects(self::exactly(3))->method('request')->willReturnCallback(function ($method,$url,$options) use (&$ref,$booking,$ticket) {
            self::assertTrue($options['verify']);
            self::assertFalse($options['allow_redirects']);
            self::assertSame(config('Payment')->serverKey,$options['auth'][0]);
            if ($method === 'POST') {
                self::assertSame('https://app.sandbox.midtrans.com/snap/v1/transactions',$url);
                $payload = $options['json'];
                $ref = $payload['transaction_details']['order_id'];
                self::assertMatchesRegularExpression('/^MT-[A-F0-9]{24}$/',$ref);
                self::assertSame(150000,$payload['transaction_details']['gross_amount']);
                self::assertSame((string)$ticket,$payload['item_details'][0]['id']);
                self::assertGreaterThanOrEqual(5,$payload['page_expiry']['duration']);
                self::assertSame(['bni_va'],$payload['enabled_payments']);
                return $this->response(201,['token'=>'test-token-0001','redirect_url'=>'https://app.sandbox.midtrans.com/snap/v2/vtweb/test-token-0001']);
            }
            self::assertSame("https://api.sandbox.midtrans.com/v2/$ref/status",$url);
            return $this->response(200,$this->external($ref,$booking['total_amount']));
        });
        $service = $this->provider($mock);
        $service->initiate($actor,(int)$booking['id'],'va',false);
        $attempt = $this->attempt((int)$booking['id']);
        self::assertSame('snap_ready',$attempt['provider_state']);
        $this->reject(fn() => $service->simulate($actor,(int)$booking['id'],(int)$attempt['id'],true));
        $hook = $this->hook($ref,$booking['total_amount']);
        self::assertFalse($service->notification(['signature_key'=>str_repeat('a',128)] + $hook));
        self::assertFalse($service->notification($this->hook($ref,'150001.00')));
        self::assertFalse($service->notification($this->hook('MT-UNKNOWN',$booking['total_amount'])));
        self::assertTrue($service->notification($hook));
        self::assertTrue($service->notification($hook));
        self::assertTrue($service->notification($this->hook($ref,$booking['total_amount'],'pending')));
        self::assertSame('paid',$this->booking((int)$booking['id'])['status']);
        self::assertSame(1,(int)$this->ticket($ticket)['sold_qty']);
        self::assertSame(2,$this->db->table('payment_logs')->where('signature_valid',1)->countAllResults());
    }

    public function testMidtransTimeoutAndMissingOrderHoldReservation(): void
    {
        $this->sandbox();
        [$actor,$booking,$ticket] = $this->reservation();
        $mock = $this->createMock(CURLRequest::class);
        $mock->expects(self::exactly(2))->method('request')->willReturnCallback(function ($method) {
            if ($method === 'POST') {
                throw new RuntimeException('mock transport timeout');
            }
            return $this->response(404,['status_code'=>'404']);
        });
        $service = $this->provider($mock);
        $id = (int)$booking['id'];
        $this->reject(fn () => $service->initiate($actor,$id,'va',false));
        $service->initiate($actor,$id,'qris',false);
        self::assertSame('pending',$service->close($id,'cancelled',$actor));
        self::assertSame('close_unconfirmed',$this->attempt($id)['reconciliation_reason']);
        self::assertSame(1,(int)$this->ticket($ticket)['reserved_qty']);
        self::assertSame(1,$this->db->table('payments')->countAllResults());
    }

    public function testAuthoritativeCancellationAndLatePaymentRemainSeparate(): void
    {
        $this->sandbox();
        [$actor,$booking,$ticket] = $this->reservation();
        $id = (int)$booking['id'];
        $ref = '';
        $index = 0;
        $mock = $this->createMock(CURLRequest::class);
        $mock->expects(self::exactly(5))->method('request')->willReturnCallback(function ($method,$url,$options) use (&$ref,&$index,$booking) {
            $index++;
            if ($index === 1) {
                $ref = $options['json']['transaction_details']['order_id'];
                return $this->response(201,['token'=>'test-token-0001','redirect_url'=>'https://app.sandbox.midtrans.com/snap/v2/vtweb/test-token-0001']);
            }
            if ($index === 3) {
                self::assertSame("https://api.sandbox.midtrans.com/v2/$ref/cancel",$url);
                self::assertSame('POST',$method);
                return $this->response(200,['status_code'=>'200']);
            }
            $state = [2=>'pending',4=>'cancel',5=>'settlement'][$index];
            return $this->response(200,$this->external($ref,$booking['total_amount'],$state));
        });
        $service = $this->provider($mock);
        $service->initiate($actor,$id,'va',false);
        self::assertSame('cancelled',$service->close($id,'cancelled',$actor));
        self::assertSame(0,(int)$this->ticket($ticket)['reserved_qty']);
        self::assertTrue($service->notification($this->hook($ref,$booking['total_amount'])));
        self::assertSame('cancelled',$this->booking($id)['status']);
        self::assertSame('late_settlement',$this->attempt($id)['reconciliation_reason']);
        self::assertSame('settlement',$this->attempt($id)['provider_state']);
        self::assertSame(0,(int)$this->ticket($ticket)['sold_qty']);
    }

    public function testExactWebhookExceptionAndProtectedCustomerRoutes(): void
    {
        $this->get('/customer/bookings')->assertRedirectTo(site_url('login'));
        $this->withHeaders(['Content-Type'=>'application/json'])->withBodyFormat('json')
            ->post('/webhooks/payment',['unsafe'=>'yes'])->assertStatus(400);
        $this->reject(fn () => $this->post('/customer/bookings', ['checkout_key'=>'fake']),SecurityException::class);
        $actor = $this->customer();
        $this->withSession($this->identity($actor))->get('/admin/payments')->assertStatus(403);
        self::assertSame(0,$this->db->table('payment_logs')->countAllResults());
    }

    public function testWebhookWaitsForAuthoritativeStatusAndRecordsAmountMismatch(): void
    {
        $this->sandbox();
        [$actor,$booking,$ticket] = $this->reservation();
        $id = (int)$booking['id'];
        $reference = 'MT-CONTRACT-MISMATCH';
        $this->db->table('payments')->insert([
            'booking_id'=>$id,'payment_reference'=>$reference,'payment_method'=>'va','amount'=>$booking['total_amount'],
            'provider'=>'midtrans','provider_state'=>'snap_ready','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s'),
        ]);
        $mock = $this->createMock(CURLRequest::class);
        $mock->expects(self::exactly(2))->method('request')->willReturnOnConsecutiveCalls(
            $this->response(200,$this->external($reference,$booking['total_amount'],'pending')),
            $this->response(200,$this->external($reference,'150001.00'))
        );
        $service = $this->provider($mock);
        $signed = $this->hook($reference,$booking['total_amount']);
        $this->reject(fn () => $service->notification($signed),RuntimeException::class);
        self::assertSame(0,$this->db->table('payment_logs')->where('signature_valid',1)->countAllResults());
        self::assertTrue($service->notification($signed));
        self::assertSame('amount_mismatch',$this->attempt($id)['reconciliation_reason']);
        self::assertSame('pending',$this->booking($id)['status']);
        self::assertSame(1,(int)$this->ticket($ticket)['reserved_qty']);
    }

    public function testSecondExternalSettlementIsRecordedWithoutMovingInventoryTwice(): void
    {
        $this->sandbox();
        [$actor,$booking,$ticket] = $this->reservation();
        $id = (int)$booking['id'];
        foreach (['MT-FIRST'=>'failed','MT-SECOND'=>'pending'] as $reference=>$state) {
            $this->db->table('payments')->insert([
                'booking_id'=>$id,'payment_reference'=>$reference,'payment_method'=>'va','amount'=>$booking['total_amount'],
                'provider'=>'midtrans','payment_status'=>$state,'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s'),
            ]);
        }
        $mock = $this->createMock(CURLRequest::class);
        $mock->expects(self::exactly(2))->method('request')->willReturnOnConsecutiveCalls(
            $this->response(200,$this->external('MT-SECOND',$booking['total_amount'])),
            $this->response(200,$this->external('MT-FIRST',$booking['total_amount']))
        );
        $service = $this->provider($mock);
        self::assertTrue($service->notification($this->hook('MT-SECOND',$booking['total_amount'])));
        self::assertTrue($service->notification($this->hook('MT-FIRST',$booking['total_amount'])));
        self::assertSame(1,$this->db->table('payments')->where('payment_status','paid')->countAllResults());
        self::assertSame('duplicate_settlement',$this->db->table('payments')->getWhere(['payment_reference'=>'MT-FIRST'])->getRow()->reconciliation_reason);
        self::assertSame(1,(int)$this->ticket($ticket)['sold_qty']);
    }

    private function reservation(string $slug='gema-panggung-surabaya'): array
    {
        $actor = $this->customer();
        $event = $this->event($slug);
        $ticket = $this->db->table('ticket_categories')->where('event_id',$event['id'])->orderBy('id')->get()->getRowArray();
        $selected = [(int)$ticket['id']=>1];
        $service = new BookingService();
        $quote = $service->quote($event,$selected);
        return [$actor,$service->book($actor,(int)$event['id'],bin2hex(random_bytes(16)),$selected,$quote['prices'],$this->participants($selected)),(int)$ticket['id']];
    }

    private function customer(string $name='customer1'): array
    {
        $email = $name . '@tiketin.example.test';
        $this->db->table('users')->where('email',$email)->update(['status'=>'active']);
        return (new Accounts())->query()->where('users.email',$email)->get()->getRowArray();
    }
    private function identity(array $actor): array
    {
        return ['identity'=>['id'=>(int)$actor['id'],'version'=>(string)$actor['session_version']]];
    }
    private function participants(array $selected): array
    {
        return array_map(static fn ($n)=>array_fill(0,$n,['name'=>'Peserta Fiktif','email'=>'']),$selected);
    }
    private function booking(int $id): array
    {
        return $this->db->table('bookings')->getWhere(['id'=>$id])->getRowArray();
    }
    private function attempt(int $id): array
    {
        return $this->db->table('payments')->where('booking_id',$id)->orderBy('id','DESC')->get()->getRowArray();
    }
    private function ticket(int $id): array
    {
        return $this->db->table('ticket_categories')->getWhere(['id'=>$id])->getRowArray();
    }
    private function sandbox(): void
    {
        $config = config('Payment');
        $config->provider = 'midtrans';
        $config->serverKey = 'SB-Mid-server-contract-fixture';
        $config->clientKey = 'SB-Mid-client-contract-fixture';
    }
    private function provider(CURLRequest $mock): PaymentService
    {
        return new PaymentService(new BookingLedger(),new MidtransSandboxPaymentProvider(config('Payment'),$mock));
    }
    private function response(int $code,array $body): ResponseInterface
    {
        return service('response',null,false)->setStatusCode($code)->setJSON($body);
    }
    private function external(string $ref,string $amount,string $state='settlement'): array
    {
        return ['order_id'=>$ref,'transaction_status'=>$state,'gross_amount'=>$amount,'transaction_id'=>'mock-txn-01','status_code'=>$state === 'pending' ? '201' : '200','payment_type'=>'bank_transfer'];
    }
    private function hook(string $ref,string $amount,string $state='settlement'): array
    {
        $data = ['order_id'=>$ref,'status_code'=>'200','gross_amount'=>$amount,'transaction_status'=>$state];
        return $data + ['signature_key'=>hash('sha512',$ref . '200' . $amount . config('Payment')->serverKey)];
    }
    private function reject(callable $action,string $expected=DomainException::class): void
    {
        try {
            $action();
            self::fail('Expected rejection');
        } catch (Throwable $error) {
            self::assertInstanceOf($expected,$error);
        }
    }
}
