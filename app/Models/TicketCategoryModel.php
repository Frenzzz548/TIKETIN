<?php

namespace App\Models;

use CodeIgniter\Model;

final class TicketCategoryModel extends Model
{
    protected $table = 'ticket_categories';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'event_id', 'ticket_name', 'price', 'quota', 'reserved_qty', 'sold_qty', 'max_per_order',
        'sale_start', 'sale_end', 'status',
    ];
}
