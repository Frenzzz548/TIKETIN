<?php

namespace App\Services;

use CodeIgniter\Database\Exceptions\DatabaseException;
use DomainException;

final class BookingService
{
    private const MAX_UNITS = 50;

    public function __construct(private readonly BookingLedger $ledger = new BookingLedger())
    {
    }

    public function selection(mixed $input): array
    {
        if (!is_array($input) || count($input) > self::MAX_UNITS) {
            throw new DomainException('Pilih jumlah tiket yang valid.');
        }
        $selected = [];
        foreach ($input as $id => $quantity) {
            if (!ctype_digit((string) $id) || (int) $id < 1 || !is_scalar($quantity)
                || !preg_match('/\A[0-9]{1,2}\z/D', (string) $quantity)) {
                throw new DomainException('Jumlah atau kategori tiket tidak valid.');
            }
            if ((int) $quantity > 0) {
                $selected[(int) $id] = (int) $quantity;
            }
        }
        if (!$selected || array_sum($selected) > self::MAX_UNITS) {
            throw new DomainException('Pilih 1–50 tiket untuk satu pemesanan.');
        }
        ksort($selected, SORT_NUMERIC);

        return $selected;
    }

    public function quote(array $event, array $selected, bool $lock = false): array
    {
        $selected = $this->selection($selected);
        $now = $this->ledger->now();
        if ($event['status'] !== 'published' || $event['deleted_at'] !== null
            || $event['event_date'] . ' ' . $event['start_time'] <= $now->format('Y-m-d H:i:s')) {
            throw new DomainException('Event ini belum dapat dipesan.');
        }
        $db = $this->ledger->db;
        $builder = TicketAvailability::tickets($db, $now)->where('ticket_categories.event_id', $event['id'])
            ->whereIn('ticket_categories.id', array_keys($selected))->orderBy('ticket_categories.id');
        // Event management and stock mutations serialize on the parent event row.
        $rows = $lock ? $db->query($builder->getCompiledSelect() . ' FOR UPDATE')->getResultArray() : $builder->get()->getResultArray();
        if (count($rows) !== count($selected)) {
            throw new DomainException('Kategori tiket tidak sesuai dengan event.');
        }
        $total = 0;
        $deadline = min($now->modify('+' . max(1, min(1440, config('Tiketin')->bookingExpiryMinutes)) . ' minutes')->format('Y-m-d H:i:s'),
            $event['event_date'] . ' ' . $event['start_time']);
        $prices = [];
        foreach ($rows as &$row) {
            $quantity = $selected[$row['id']];
            if ($row['availability'] !== 'on_sale' || $quantity > (int) $row['remaining'] || $quantity > (int) $row['max_per_order']) {
                throw new DomainException('Tiket ' . $row['ticket_name'] . ' tidak tersedia dalam jumlah yang dipilih.');
            }
            $price = Rupiah::cents($row['price']);
            $prices[$row['id']] = $price;
            $total += $price * $quantity;
            $row['quantity'] = $quantity;
            $row['line_total'] = Rupiah::decimal($price * $quantity);
            $deadline = min($deadline, $row['sale_end']);
        }
        unset($row);

        return ['items' => $rows, 'prices' => $prices, 'total' => Rupiah::decimal($total), 'deadline' => $deadline];
    }

    public function book(array $actor, int $eventId, string $key, array $selected, array $confirmedPrices, mixed $participants): array
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/D', $key) || $actor['role_name'] !== 'customer') {
            throw new DomainException('Permintaan checkout tidak valid.');
        }
        $selected = $this->selection($selected);
        $attendees = $this->attendees($selected, $participants);
        $fingerprint = hash('sha256', json_encode([$eventId, $selected, $attendees], JSON_THROW_ON_ERROR));
        $db = $this->ledger->db;
        $existing = fn () => $db->table('bookings')->getWhere(['user_id' => $actor['id'], 'request_key' => $key])->getRowArray();

        try {
            return $this->ledger->atomic(function () use ($actor, $eventId, $key, $selected, $confirmedPrices, $fingerprint, $attendees, $db, $existing) {
                $this->ledger->customer($actor);
                $event = $this->ledger->lockEvent($eventId);
                if ($prior = $existing()) {
                    return $this->replay($prior, $fingerprint);
                }
                $quote = $this->quote($event, $selected, true);
                if ($quote['prices'] !== $confirmedPrices) {
                    throw new DomainException('Harga tiket berubah. Periksa total baru sebelum mengonfirmasi kembali.');
                }
                $free = $quote['total'] === '0.00';
                $provider = $free ? 'free' : config('Payment')->mode();
                $now = $this->ledger->stamp();
                if ($quote['deadline'] <= $now) {
                    throw new DomainException('Periode penjualan sudah berakhir.');
                }
                $booking = [
                    'booking_code' => 'TK-' . strtoupper(bin2hex(random_bytes(10))), 'user_id' => $actor['id'], 'event_id' => $eventId,
                    'booking_date' => $now, 'subtotal' => $quote['total'], 'total_amount' => $quote['total'],
                    'status' => 'pending', 'expired_at' => $quote['deadline'], 'request_key' => $key, 'request_fingerprint' => $fingerprint,
                    'payment_provider' => $provider, 'created_at' => $now, 'updated_at' => $now,
                ];
                $db->table('bookings')->insert($booking);
                $booking['id'] = (int) $db->insertID();
                foreach ($quote['items'] as $item) {
                    $db->table('booking_items')->insert([
                        'booking_id' => $booking['id'], 'event_id' => $eventId, 'ticket_category_id' => $item['id'],
                        'quantity' => $item['quantity'], 'unit_price' => $item['price'], 'subtotal' => $item['line_total'],
                    ]);
                    $itemId = $db->insertID();
                    foreach ($attendees[$item['id']] as $number => $person) {
                        $db->table('booking_attendees')->insert($person + [
                            'booking_item_id' => $itemId, 'event_id' => $eventId, 'unit_number' => $number + 1,
                            'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                    $db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ?
                        WHERE id = ? AND event_id = ? AND quota - reserved_qty - sold_qty >= ?',
                        [$item['quantity'], $item['id'], $eventId, $item['quantity']]);
                    if ($db->affectedRows() !== 1) {
                        throw new DomainException('Kuota tiket berubah. Pilih tiket kembali.');
                    }
                }
                $this->ledger->audit((int) $actor['id'], 'booking.reserve', $booking['id']);
                if ($free) {
                    $booking['status'] = (new PaymentService($this->ledger))->settleFree($booking);
                }

                return $booking;
            });
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() === 1062 && ($prior = $existing())) {
                return $this->replay($prior, $fingerprint);
            }
            throw $error;
        }
    }

    private function replay(array $booking, string $fingerprint): array
    {
        if ($booking['request_fingerprint'] === $fingerprint) {
            return $booking;
        }

        throw new DomainException('Referensi checkout telah dipakai dengan data peserta atau pilihan berbeda.');
    }

    private function attendees(array $selected, mixed $input): array
    {
        if (!is_array($input) || count($input) !== count($selected)) {
            throw new DomainException('Isi satu data peserta untuk setiap tiket.');
        }
        $result = [];
        foreach ($selected as $id => $quantity) {
            $group = $input[$id] ?? null;
            if (!is_array($group) || !array_is_list($group) || count($group) !== $quantity) {
                throw new DomainException('Jumlah peserta tidak sesuai dengan jumlah tiket.');
            }
            foreach ($group as $row) {
                $name = is_array($row) && is_string($row['name'] ?? null) ? trim($row['name']) : '';
                $email = is_array($row) && is_string($row['email'] ?? null) ? strtolower(trim($row['email'])) : null;
                if (preg_match('/\A[^\p{C}]{2,120}\z/uD', $name) !== 1 || $email === null
                    || strlen($email) > 254 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
                    throw new DomainException('Isi nama peserta yang valid dan periksa alamat email peserta.');
                }
                $result[$id][] = ['attendee_name' => $name, 'attendee_email' => $email === '' ? null : $email];
            }
        }

        return $result;
    }
}
