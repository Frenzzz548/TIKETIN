<?php

namespace App\Models;

use CodeIgniter\Model;

final class BookingItemModel extends Model
{
    protected $table = 'booking_items';
    protected $returnType = 'array';
    protected $allowedFields = [
        'booking_id', 'ticket_category_id', 'event_id', 'quantity', 'unit_price', 'subtotal',
    ];
}
