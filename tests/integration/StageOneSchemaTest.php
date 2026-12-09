<?php

use CodeIgniter\CLI\CLI;
use CodeIgniter\Test\Mock\MockInputOutput;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\StageOneDatabaseCase;

final class StageOneSchemaTest extends StageOneDatabaseCase
{
    public function testModelFieldsMatchEveryMigratedTable(): void
    {
        $models = [
            'Role' => 'roles', 'User' => 'users', 'EventCategory' => 'event_categories', 'Event' => 'events',
            'TicketCategory' => 'ticket_categories', 'Booking' => 'bookings', 'BookingItem' => 'booking_items',
            'BookingAttendee' => 'booking_attendees', 'Payment' => 'payments', 'ETicket' => 'e_tickets',
            'EventOfficer' => 'event_officers', 'CheckIn' => 'check_ins', 'PaymentLog' => 'payment_logs',
            'ActivityLog' => 'activity_logs',
        ];
        foreach ($models as $name => $table) {
            $class = "App\\Models\\{$name}Model";
            $model = new $class();
            $fields = $this->db->getFieldNames($table);
            self::assertSame($table, $model->builder()->getTable());
            self::assertContains('id', $fields);
            self::assertSame([], array_diff($this->getPrivateProperty($model, 'allowedFields'), $fields));
            self::assertIsArray($model->findAll());
        }
    }

    public function testSeedCountsRolesCategoriesAndIdempotency(): void
    {
        $roles = $this->db->table('roles')->orderBy('id')->get()->getResultArray();
        $cats = $this->db->table('event_categories')->orderBy('id')->get()->getResultArray();
        self::assertSame(['admin', 'organizer', 'officer', 'customer'], array_column($roles, 'role_name'));
        self::assertSame(['Seminar & Workshop', 'Konser & Pertunjukan', 'Pendidikan', 'Festival & Pameran', 'Komunitas'], array_column($cats, 'category_name'));
        $counts = ['users' => 7, 'events' => 10, 'ticket_categories' => 16, 'event_officers' => 10];
        $before = $this->db->table('users')->get()->getResultArray();
        $event = $this->event();
        $this->seedDemo();
        foreach ($counts as $table => $expected) {
            self::assertSame($expected, $this->db->table($table)->countAllResults(), $table);
        }
        self::assertEquals($before, $this->db->table('users')->get()->getResultArray());
        self::assertSame($event, $this->event());
        self::assertSame(['inactive'], array_values(array_unique(array_column($before, 'status'))));
        self::assertNotSame('unknown', password_get_info($before[0]['password'])['algoName']);
    }

    public function testProvisioningHashesPasswordAndRefusesDuplicateEmail(): void
    {
        $variable = 'TIKETIN_ADMIN_PASSWORD';
        $previous = getenv($variable);
        $secret = bin2hex(random_bytes(24));
        $email = 'stage1-admin@tiketin.example.test';
        $output = new MockInputOutput();
        CLI::setInputOutput($output);
        putenv($variable . '=' . $secret);
        try {
            self::assertSame(EXIT_SUCCESS, service('commands')->run('tiketin:admin', [$email]));
            $admin = $this->db->table('users')
                ->join('roles', 'roles.id = users.role_id')
                ->getWhere(['email' => $email])->getRowArray();
            self::assertSame('admin', $admin['role_name']);
            self::assertSame('active', $admin['status']);
            self::assertTrue(password_verify($secret, $admin['password']));
            self::assertSame(EXIT_ERROR, service('commands')->run('tiketin:admin', [$email]));
            self::assertSame(1, $this->db->table('users')->where('email', $email)->countAllResults());
            self::assertStringNotContainsString($secret, $output->getOutput());
            self::assertStringNotContainsString($admin['password'], $output->getOutput());
        } finally {
            putenv($previous === false ? $variable : $variable . '=' . $previous);
            CLI::resetInputOutput();
        }
    }

    #[DataProvider('invalidWrites')]
    public function testDatabaseRejectsInvalidWrites(string $statement, int $error): void
    {
        $this->reject($statement, $error);
    }

    public static function invalidWrites(): array
    {
        return [
            'duplicate role' => ["INSERT INTO roles (role_name,description) VALUES ('admin','Duplicate')", 1062],
            'orphan category' => ["UPDATE events SET category_id=999999 WHERE slug='gema-panggung-surabaya'", 1452],
            'oversold inventory' => ["UPDATE ticket_categories SET reserved_qty = quota, sold_qty = 1", 4025],
            'duplicate officer assignment' => ["INSERT INTO event_officers (event_id,officer_id,assigned_at) SELECT event_id,officer_id,assigned_at FROM event_officers LIMIT 1", 1062],
            'protected organizer' => ["DELETE FROM users WHERE id IN (SELECT organizer_id FROM events)", 1451],
        ];
    }

    public function testBookingTicketCategoryMustBelongToTheSameEvent(): void
    {
        $booking = $this->booking($this->event()['id']);
        $differentEvent = $this->event('pasar-rasa-jatim')['id'];
        $ticket = $this->db->table('ticket_categories')->getWhere(['event_id' => $differentEvent])->getRowArray();
        $event = $this->event()['id'];
        $this->reject("INSERT INTO booking_items (booking_id,ticket_category_id,event_id,quantity,unit_price,subtotal)
            VALUES ({$booking},{$ticket['id']},{$event},1,100,100)", 1452);
    }

    public function testOnlyOneSettlementPerBookingIncludingAfterRefund(): void
    {
        $booking = $this->booking($this->event()['id']);
        $this->db->query("INSERT INTO payments (booking_id,payment_reference,payment_method,amount,payment_status,paid_at,created_at,updated_at)
            VALUES ({$booking},'refunded-first','sandbox',100,'refunded',NOW(),NOW(),NOW()),
                   ({$booking},'pending-second','sandbox',100,'pending',NULL,NOW(),NOW())");
        self::assertSame(2, $this->db->table('payments')->where('booking_id', $booking)->countAllResults());
        $this->reject("UPDATE payments SET payment_status='paid',paid_at=NOW() WHERE payment_reference='pending-second'", 1062);
    }

    public function testAttendeeUnitAndETicketIssuanceAreUnique(): void
    {
        [$attendee, $event, $item] = $this->attendee();
        $ticket = $this->issue($attendee, $event);
        self::assertGreaterThan(0, $ticket);
        $this->reject("INSERT INTO booking_attendees (booking_item_id,event_id,unit_number,attendee_name,created_at,updated_at)
            VALUES ({$item},{$event},1,'Duplikat',NOW(),NOW())", 1062);
        $this->reject("INSERT INTO e_tickets (booking_attendee_id,event_id,ticket_code,qr_token,issued_at,updated_at)
            VALUES ({$attendee},{$event},'DUPLICATE',REPEAT('b',64),NOW(),NOW())", 1062);
    }

    public function testCheckInRequiresAssignedOfficerAndIsUnique(): void
    {
        [$attendee, $event] = $this->attendee();
        $ticket = $this->issue($attendee, $event);
        $assigned = $this->db->table('event_officers')->getWhere(['event_id' => $event])->getRow()->officer_id;
        $other = $this->db->table('users')->getWhere(['email' => 'officer2@tiketin.example.test'])->getRow()->id;
        $this->reject("INSERT INTO check_ins (e_ticket_id,event_id,officer_id,checkin_time) VALUES ({$ticket},{$event},{$other},NOW())", 1452);
        $this->db->query("INSERT INTO check_ins (e_ticket_id,event_id,officer_id,checkin_time) VALUES ({$ticket},{$event},{$assigned},NOW())");
        $this->reject("INSERT INTO check_ins (e_ticket_id,event_id,officer_id,checkin_time) VALUES ({$ticket},{$event},{$assigned},NOW())", 1062);
    }

    private function reject(string $sql, int $error): void
    {
        $this->db->transException(false);
        self::assertFalse($this->db->query($sql));
        self::assertSame($error, $this->db->error()['code']);
        $this->db->resetTransStatus();
    }

    private function booking(int|string $event): int
    {
        $customer = $this->db->table('users')->getWhere(['email' => 'customer1@tiketin.example.test'])->getRow()->id;
        $this->db->query("INSERT INTO bookings (booking_code,user_id,event_id,booking_date,subtotal,total_amount,expired_at,created_at,updated_at)
            VALUES ('TEST-BOOKING',{$customer},{$event},NOW(),100,100,NOW()+INTERVAL 15 MINUTE,NOW(),NOW())");

        return (int) $this->db->insertID();
    }

    private function attendee(): array
    {
        $event = $this->event()['id'];
        $booking = $this->booking($event);
        $ticket = $this->db->table('ticket_categories')->getWhere(['event_id' => $event])->getRow()->id;
        $this->db->query("INSERT INTO booking_items (booking_id,ticket_category_id,event_id,quantity,unit_price,subtotal)
            VALUES ({$booking},{$ticket},{$event},1,100,100)");
        $item = $this->db->insertID();
        $this->db->query("INSERT INTO booking_attendees (booking_item_id,event_id,unit_number,attendee_name,created_at,updated_at)
            VALUES ({$item},{$event},1,'Peserta Demo',NOW(),NOW())");

        return [$this->db->insertID(), $event, $item];
    }

    private function issue(int|string $attendee, int|string $event): int
    {
        $this->db->query("INSERT INTO e_tickets (booking_attendee_id,event_id,ticket_code,qr_token,issued_at,updated_at)
            VALUES ({$attendee},{$event},'T-100',REPEAT('a',64),NOW(),NOW())");

        return (int) $this->db->insertID();
    }
}
