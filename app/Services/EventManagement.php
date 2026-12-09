<?php

namespace App\Services;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use DateTimeImmutable;
use DomainException;
use Throwable;

final class EventManagement
{
    public const STATUSES = ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Arsip'];
    public const ORIGINAL_CATEGORIES = ['seminar-workshop', 'konser-pertunjukan', 'pendidikan', 'festival-pameran', 'komunitas'];
    private $db;

    public function __construct(private readonly array $actor, private readonly string $ip)
    {
        $this->db = db_connect();
    }

    public function event(int $id, bool $lock = false): array
    {
        $query = $this->events()->select('events.*')->where('events.id', $id);
        $row = $lock ? $this->db->query($query->getCompiledSelect() . ' FOR UPDATE')->getRowArray() : $query->get()->getRowArray();

        return $row ?? throw PageNotFoundException::forPageNotFound();
    }

    public function events()
    {
        return (new PortalData())->eventsFor($this->actor);
    }

    public function saveEvent(?int $id, array $input, ?UploadedFile $file): int
    {
        $date = $this->date($input['event_date'] ?? '', 'Y-m-d');
        $start = $this->date($input['start_time'] ?? '', 'H:i');
        $end = $this->date($input['end_time'] ?? '', 'H:i');
        if ($end <= $start) {
            throw new DomainException('Waktu selesai harus setelah waktu mulai pada hari yang sama.');
        }
        $data = [
            'event_name' => $this->required($input, 'event_name', 160, 'Nama event'),
            'description' => $this->required($input, 'description', 8000, 'Deskripsi'),
            'venue' => $this->required($input, 'venue', 150, 'Venue'),
            'address' => $this->required($input, 'address', 255, 'Alamat'),
            'event_date' => $date->format('Y-m-d'), 'start_time' => $start->format('H:i:s'), 'end_time' => $end->format('H:i:s'),
            'category_id' => $this->integer($input['category_id'] ?? '', PHP_INT_MAX),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $storage = new PosterStorage();
        $new = $old = null;
        try {
            $saved = $this->write(function () use ($id, $input, $file, $storage, $data, &$new, &$old) {
                $event = $id === null ? null : $this->editableEvent($id);
                $category = $this->db->query('SELECT id FROM event_categories WHERE id = ? LOCK IN SHARE MODE', [$data['category_id']])->getRowArray();
                if (! $category) {
                    throw new DomainException('Kategori event tidak tersedia.');
                }
                if ($event === null) {
                    $owner = $this->actor['role_name'] === 'admin'
                        ? $this->integer($input['organizer_id'] ?? '', PHP_INT_MAX) : (int) $this->actor['id'];
                    $this->eligible($owner, 'organizer');
                    $data += ['organizer_id' => $owner, 'slug' => $this->slug($data['event_name'], 160),
                        'status' => 'draft', 'created_at' => $data['updated_at']];
                } elseif ($event['event_date'] !== $data['event_date'] || $event['start_time'] !== $data['start_time']
                    || $event['end_time'] !== $data['end_time']) {
                    if ($this->db->table('bookings')->where('event_id', $id)->whereIn('status', ['pending', 'paid'])->countAllResults()) {
                        throw new DomainException('Jadwal tidak dapat diubah selama ada pemesanan tertahan atau lunas.');
                    }
                    if ($this->db->table('ticket_categories')->where('event_id', $id)
                        ->where('sale_end >', $data['event_date'] . ' ' . $data['start_time'])->countAllResults()) {
                        throw new DomainException('Sesuaikan jadwal penjualan tiket sebelum memajukan waktu mulai event.');
                    }
                }
                if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                    $new = $storage->save($file);
                    $old = $event['poster'] ?? null;
                    $data['poster'] = $new;
                    $data['poster_alt'] = 'Poster ' . mb_substr($data['event_name'], 0, 160);
                }
                $table = $this->db->table('events');
                if ($id === null) {
                    $table->insert($data);
                    $target = (int) $this->db->insertID();
                } else {
                    $table->where('id', $id)->update($data);
                    $target = $id;
                }
                $this->audit($id === null ? 'event.create' : 'event.update', 'events', $target);
                if ($new !== null) {
                    $this->audit('event.poster', 'events', $target);
                }

                return $target;
            });
        } catch (Throwable $error) {
            $storage->remove($new);
            throw $error;
        }
        if ($old && ! $this->db->table('events')->where('poster', $old)->countAllResults()) {
            $storage->remove($old);
        }

        return $saved;
    }

    public function transition(int $id, string $action): void
    {
        $this->write(function () use ($id, $action) {
            $event = $this->editableEvent($id);
            $changes = ['updated_at' => date('Y-m-d H:i:s')];
            if ($action === 'publish' && $event['status'] === 'draft') {
                $this->eligible((int) $event['organizer_id'], 'organizer');
                $start = $event['event_date'] . ' ' . $event['start_time'];
                $sale = $this->db->table('ticket_categories')->where(['event_id' => $id, 'status' => 'active'])
                    ->where('quota >', 0)->where('max_per_order <= quota', null, false)->where('sale_end <=', $start)
                    ->where('sale_end >', date('Y-m-d H:i:s'))->countAllResults();
                if (! $sale || $start <= date('Y-m-d H:i:s')
                    || $event['end_time'] <= $event['start_time']
                    || in_array('', array_map('trim', [$event['event_name'], $event['description'], $event['venue'], $event['address']]), true)) {
                    throw new DomainException('Lengkapi informasi event, jadwal mendatang, dan minimal satu tiket aktif dengan periode penjualan yang masih berlaku.');
                }
                $changes['status'] = 'published';
            } elseif ($action === 'archive') {
                $changes['status'] = 'archived';
            } elseif ($action === 'delete' && $event['status'] === 'draft'
                && ! $this->db->table('bookings')->where('event_id', $id)->countAllResults()) {
                $changes['deleted_at'] = $changes['updated_at'];
            } else {
                throw new DomainException('Tindakan tidak tersedia untuk status atau histori event ini.');
            }
            $this->db->table('events')->where('id', $id)->update($changes);
            $this->audit('event.' . $action, 'events', $id);
        });
    }

    public function ticket(int $eventId, int $id, bool $lock = false): array
    {
        if (! $lock) {
            $this->event($eventId);
        }
        $query = $this->db->table('ticket_categories')->where(['event_id' => $eventId, 'id' => $id]);
        $ticket = $lock ? $this->db->query($query->getCompiledSelect() . ' FOR UPDATE')->getRowArray() : $query->get()->getRowArray();

        return $ticket ?? throw PageNotFoundException::forPageNotFound();
    }

    public function saveTicket(int $eventId, ?int $id, array $input): void
    {
        $this->write(function () use ($eventId, $id, $input) {
            $event = $this->editableEvent($eventId);
            $old = $id === null ? null : $this->ticket($eventId, $id, true);
            $price = $input['price'] ?? '';
            $quota = $this->integer($input['quota'] ?? '', 4294967295);
            $maximum = $this->integer($input['max_per_order'] ?? '', $quota);
            $start = $this->date($input['sale_start'] ?? '', 'Y-m-d\TH:i');
            $end = $this->date($input['sale_end'] ?? '', 'Y-m-d\TH:i');
            $status = $input['status'] ?? '';
            if (! preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', $price) || ! in_array($status, ['active', 'inactive'], true)) {
                throw new DomainException('Harga atau status tiket tidak valid. Gunakan titik untuk maksimal dua angka desimal.');
            }
            if ($end <= $start || $end->format('Y-m-d H:i:s') > $event['event_date'] . ' ' . $event['start_time']) {
                throw new DomainException('Akhir penjualan harus setelah awal penjualan dan paling lambat saat event dimulai.');
            }
            if ($old && $quota < $old['reserved_qty'] + $old['sold_qty']) {
                throw new DomainException('Kuota tidak boleh lebih kecil dari jumlah tiket dipesan dan terjual.');
            }
            $data = [
                'ticket_name' => $this->required($input, 'ticket_name', 100, 'Nama tiket'), 'price' => $price,
                'quota' => $quota, 'max_per_order' => $maximum, 'sale_start' => $start->format('Y-m-d H:i:s'),
                'sale_end' => $end->format('Y-m-d H:i:s'), 'status' => $status, 'updated_at' => date('Y-m-d H:i:s'),
            ];
            $duplicate = $this->db->table('ticket_categories')->where(['event_id' => $eventId, 'ticket_name' => $data['ticket_name']]);
            if ($id !== null) {
                $duplicate->where('id !=', $id);
            }
            if ($duplicate->countAllResults()) {
                throw new DomainException('Nama kategori tiket sudah digunakan untuk event ini.');
            }
            $table = $this->db->table('ticket_categories');
            if ($old) {
                $table->where(['id' => $id, 'event_id' => $eventId])->update($data);
                foreach (['price', 'quota', 'status'] as $field) {
                    $changed = $field === 'status' ? $old[$field] !== $data[$field] : $old[$field] != $data[$field];
                    if ($changed) {
                        $this->audit('ticket.' . $field, 'ticket_categories', $id);
                    }
                }
            } else {
                $table->insert($data + ['event_id' => $eventId, 'created_at' => $data['updated_at']]);
            }
            $this->audit($old ? 'ticket.update' : 'ticket.create', 'ticket_categories', $id ?? (int) $this->db->insertID());
        });
    }

    public function changeTicket(int $eventId, int $id, string $action): void
    {
        $this->write(function () use ($eventId, $id, $action) {
            $event = $this->editableEvent($eventId);
            $ticket = $this->ticket($eventId, $id, true);
            $query = $this->db->table('ticket_categories')->where(['event_id' => $eventId, 'id' => $id]);
            if ($action === 'delete') {
                if ($event['status'] !== 'draft' || $ticket['reserved_qty'] + $ticket['sold_qty'] > 0
                    || $this->db->table('booking_items')->where('ticket_category_id', $id)->countAllResults()) {
                    throw new DomainException('Tiket ini perlu disimpan untuk histori. Nonaktifkan kategori tiket bila diperlukan.');
                }
                $query->delete();
            } else {
                if (! in_array($action, ['active', 'inactive'], true)) {
                    throw new DomainException('Status tiket tidak valid.');
                }
                if ($action === 'active' && ($ticket['quota'] < 1 || $ticket['max_per_order'] > $ticket['quota']
                    || $ticket['sale_end'] > $event['event_date'] . ' ' . $event['start_time'])) {
                    throw new DomainException('Perbaiki kuota, batas pembelian, dan jadwal sebelum mengaktifkan tiket.');
                }
                $query->update(['status' => $action, 'updated_at' => date('Y-m-d H:i:s')]);
            }
            $this->audit('ticket.' . $action, 'ticket_categories', $id);
        });
    }

    public function assignment(int $eventId, int $id, bool $remove): void
    {
        $this->write(function () use ($eventId, $id, $remove) {
            $this->editableEvent($eventId);
            $table = $this->db->table('event_officers');
            if ($remove) {
                $assignment = $table->getWhere(['event_id' => $eventId, 'id' => $id])->getRowArray();
                if (! $assignment) {
                    throw PageNotFoundException::forPageNotFound();
                }
                if ($this->db->table('check_ins')->where(['event_id' => $eventId, 'officer_id' => $assignment['officer_id']])->countAllResults()) {
                    throw new DomainException('Penugasan ini memiliki riwayat check-in.');
                }
                $table->where(['event_id' => $eventId, 'id' => $id])->delete();
            } else {
                $this->eligible($id, 'officer');
                if ($table->where(['event_id' => $eventId, 'officer_id' => $id])->countAllResults()) {
                    throw new DomainException('Petugas sudah ditugaskan untuk event ini.');
                }
                $table->insert(['event_id' => $eventId, 'officer_id' => $id, 'assigned_at' => date('Y-m-d H:i:s')]);
                $id = (int) $this->db->insertID();
            }
            $this->audit($remove ? 'officer.remove' : 'officer.assign', 'event_officers', $id);
        });
    }

    public function category(?int $id, array $input, bool $remove = false): void
    {
        $this->write(function () use ($id, $input, $remove) {
            if ($this->actor['role_name'] !== 'admin') {
                throw PageNotFoundException::forPageNotFound();
            }
            $old = $id === null ? null : $this->db->query('SELECT * FROM event_categories WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if ($id !== null && ! $old) {
                throw PageNotFoundException::forPageNotFound();
            }
            $table = $this->db->table('event_categories');
            if ($remove) {
                if (in_array($old['slug'], self::ORIGINAL_CATEGORIES, true) || $this->db->table('events')->where('category_id', $id)->countAllResults()) {
                    throw new DomainException('Kategori bawaan atau kategori yang masih dirujuk event tidak dapat dihapus.');
                }
                $table->where('id', $id)->delete();
            } else {
                $name = $this->required($input, 'category_name', 100, 'Nama kategori');
                $description = trim($input['description'] ?? '');
                if (mb_strlen($description) > 255) {
                    throw new DomainException('Deskripsi kategori maksimal 255 karakter.');
                }
                $data = ['category_name' => $name, 'description' => $description];
                $duplicate = $this->db->table('event_categories')->where('category_name', $name);
                if ($id !== null) {
                    $duplicate->where('id !=', $id);
                }
                if ($duplicate->countAllResults()) {
                    throw new DomainException('Nama kategori event sudah digunakan.');
                }
                if ($id === null) {
                    $table->insert($data + ['slug' => $this->slug($name, 80)]);
                } else {
                    $table->where('id', $id)->update($data);
                }
            }
            $this->audit($remove ? 'category.delete' : ($id ? 'category.update' : 'category.create'), 'event_categories', $id ?? (int) $this->db->insertID());
        });
    }

    private function editableEvent(int $id): array
    {
        $event = $this->event($id, true);
        if ($event['status'] === 'archived') {
            throw new DomainException('Event arsip hanya dapat dilihat.');
        }

        return $event;
    }

    private function eligible(int $id, string $role): void
    {
        $user = $this->db->query('SELECT users.status, roles.role_name FROM users JOIN roles ON roles.id = users.role_id WHERE users.id = ? LOCK IN SHARE MODE', [$id])->getRowArray();
        if (! $user || $user['status'] !== 'active' || $user['role_name'] !== $role) {
            throw new DomainException($role === 'officer' ? 'Pilih petugas tiket aktif.' : 'Pilih penyelenggara aktif.');
        }
    }

    private function required(array $input, string $name, int $limit, string $label): string
    {
        $value = trim($input[$name] ?? '');
        if ($value === '' || mb_strlen($value) > $limit) {
            throw new DomainException("$label wajib diisi dengan maksimal $limit karakter.");
        }

        return $value;
    }

    private function date(string $input, string $format): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!' . $format, $input);
        if (! $date || $date->format($format) !== $input) {
            throw new DomainException('Tanggal atau waktu tidak valid.');
        }

        return $date;
    }

    private function integer(string $value, int $maximum): int
    {
        if (! ctype_digit($value) || (int) $value < 1 || strlen($value) > 19 || (float) $value > $maximum) {
            throw new DomainException('Pilih nilai yang valid dalam batas yang diizinkan.');
        }

        return (int) $value;
    }

    private function slug(string $value, int $length): string
    {
        $base = strtolower((string) transliterator_transliterate('Any-Latin; Latin-ASCII', $value));
        $base = trim(substr((string) preg_replace('/[^a-z0-9]+/', '-', $base), 0, $length - 17), '-') ?: 'event';

        return $base . '-' . bin2hex(random_bytes(8));
    }

    private function audit(string $action, string $resource, int $id): void
    {
        (new Accounts())->audit((int) $this->actor['id'], $action, $id, $this->ip, $resource);
    }

    private function write(callable $operation): mixed
    {
        if (! in_array($this->actor['role_name'], ['admin', 'organizer'], true) || ! $this->db->transException(true)->transBegin()) {
            throw PageNotFoundException::forPageNotFound();
        }
        try {
            $fresh = $this->db->query('SELECT status, role_id, session_version FROM users WHERE id = ? LOCK IN SHARE MODE', [$this->actor['id']])->getRowArray();
            if (! $fresh || $fresh['status'] !== 'active' || $fresh['role_id'] !== $this->actor['role_id']
                || $fresh['session_version'] !== $this->actor['session_version']) {
                throw new DomainException('Sesi berubah. Silakan masuk kembali.');
            }
            $result = $operation();
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new DomainException('Perubahan gagal disimpan.');
            }

            return $result;
        } catch (Throwable $error) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            if ($error instanceof DatabaseException) {
                throw match ((int) $error->getCode()) {
                    1062 => new DomainException('Nama atau penugasan sudah digunakan.'),
                    1451, 1452 => new DomainException('Perubahan dibatasi oleh relasi data.'),
                    1205, 1213 => new DomainException('Data sedang diperbarui. Coba lagi.'),
                    default => $error,
                };
            }
            throw $error;
        }
    }
}
