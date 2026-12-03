<?php

namespace App\Models;

use CodeIgniter\Model;

final class EventOfficerModel extends Model
{
    protected $table = 'event_officers';
    protected $returnType = 'array';
    protected $allowedFields = [
        'event_id', 'officer_id', 'assigned_at',
    ];
}
