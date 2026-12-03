<?php

namespace App\Models;

use CodeIgniter\Model;

final class PaymentModel extends Model
{
    protected $table = 'payments';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'booking_id', 'payment_reference', 'payment_method', 'amount', 'payment_status', 'paid_at',
        'provider', 'provider_state', 'external_transaction_id', 'checkout_url', 'reconciliation_reason', 'reconciled_at',
    ];
}
