<?php

namespace App\Models;

use CodeIgniter\Model;

final class BookingModel extends Model
{
    protected $table = 'bookings';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_code', 'user_id', 'event_id', 'booking_date', 'subtotal', 'admin_fee', 'discount',
        'total_amount', 'status', 'expired_at', 'request_key', 'request_fingerprint', 'payment_provider', 'close_intent',
    ];
}
