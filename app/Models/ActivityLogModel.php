<?php

namespace App\Models;

use CodeIgniter\Model;

final class ActivityLogModel extends Model
{
    protected $table = 'activity_logs';
    protected $returnType = 'array';
    protected $allowedFields = [
        'user_id', 'activity', 'description', 'ip_address', 'created_at',
    ];
}
