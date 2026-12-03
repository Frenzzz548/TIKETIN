<?php

namespace App\Models;

use CodeIgniter\Model;

final class BookingAttendeeModel extends Model
{
    protected $table = 'booking_attendees';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_item_id', 'event_id', 'unit_number', 'attendee_name', 'attendee_email',
    ];
}
