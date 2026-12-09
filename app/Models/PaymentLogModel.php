<?php

namespace App\Models;

use CodeIgniter\Model;

final class PaymentLogModel extends Model
{
    protected $table = 'payment_logs';
    protected $returnType = 'array';
    protected $allowedFields = [
        'payment_id', 'gateway_event_id', 'payload', 'signature_valid', 'received_at', 'processed_at',
    ];
}
