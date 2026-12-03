<?php

namespace App\Models;

use CodeIgniter\Model;

final class ETicketModel extends Model
{
    protected $table = 'e_tickets';
    protected $returnType = 'array';
    protected $allowedFields = [
        'booking_attendee_id', 'event_id', 'ticket_code', 'qr_token', 'status', 'issued_at',
        'updated_at',
    ];
}
