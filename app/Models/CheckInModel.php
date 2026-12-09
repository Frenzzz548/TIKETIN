<?php

namespace App\Models;

use CodeIgniter\Model;

final class CheckInModel extends Model
{
    protected $table = 'check_ins';
    protected $returnType = 'array';
    protected $allowedFields = [
        'e_ticket_id', 'event_id', 'officer_id', 'checkin_time',
    ];
}
