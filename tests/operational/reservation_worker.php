<?php

use App\Services\Accounts;
use App\Services\BookingLedger;
use App\Services\BookingService;
use App\Services\EventManagement;
use App\Services\PaymentService;
use App\Services\TicketCheckIn;
use App\Services\TicketIssuance;
use CodeIgniter\Database\Query;
use CodeIgniter\Events\Events;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require 'vendor/codeigniter4/framework/system/Test/bootstrap.php';
$db = db_connect();
if ($db->query('SELECT DATABASE() name')->getRow()->name !== 'db_tiketin_test') {
    exit(2);
}

$job = json_decode(fgets(STDIN), true, flags: JSON_THROW_ON_ERROR);
config('Payment')->provider = 'simulation';
config('Payment')->simulationEnabled = true;

if ($job['type'] === 'gate') {
    $db->transBegin();
    (new BookingLedger())->lockEvent((int) $job['event']);
    echo "ready\n";
    fflush(STDOUT);
    fgets(STDIN);
    $db->transCommit();
    exit(0);
}

$actor = (new Accounts())->query()->where('users.email', $job['actor'])->get()->getRowArray();
$ledger = new BookingLedger($db, isset($job['clock']) ? new DateTimeImmutable($job['clock']) : null);
if ($job['type'] === 'rollback') {
    Events::on('DBQuery', static function (Query $query): void {
        if (str_contains($query->getOriginalQuery(), 'SET reserved_qty = reserved_qty +')) {
            throw new DomainException('Gangguan uji setelah reservasi pertama.');
        }
    });
}
if ($job['type'] === 'settle_rollback') {
    Events::on('DBQuery', static function (Query $query): void {
        if (str_contains($query->getOriginalQuery(), 'INSERT INTO `e_tickets`')) {
            throw new DomainException('Gangguan uji setelah tiket ditulis.');
        }
    });
}
echo "ready\n";
fflush(STDOUT);
fgets(STDIN);

$started = hrtime(true);
try {
    $result = match ($job['type']) {
        'book', 'rollback' => (new BookingService($ledger))->book($actor, $job['event'], $job['key'], $job['selection'], $job['prices'], $job['participants'])['booking_code'],
        'simulate', 'settle_rollback' => (new PaymentService($ledger))->simulate($actor, $job['booking'], $job['payment'], true),
        'expire' => (new PaymentService($ledger))->close($job['booking'], 'expired'),
        'cancel' => (new PaymentService($ledger))->close($job['booking'], 'cancelled', $actor),
        'issue' => (new TicketIssuance($ledger))->recover($job['booking']),
        'checkin' => (new TicketCheckIn($ledger))->check($actor, $job['event'], $job['credential']),
        'quota' => (function () use ($actor, $job) {
            (new EventManagement($actor, '127.0.0.1'))->saveTicket($job['event'], $job['ticket'], $job['data']);
            return 'quota';
        })(),
    };
    $response = ['ok'=>true,'result'=>$result];
} catch (DomainException $error) {
    $response = ['ok'=>false,'result'=>$error->getMessage()];
}
echo json_encode($response + ['started'=>$started,'ended'=>hrtime(true)], JSON_THROW_ON_ERROR) . PHP_EOL;
