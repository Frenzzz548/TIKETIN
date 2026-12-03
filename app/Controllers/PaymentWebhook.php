<?php

namespace App\Controllers;

use App\Services\PaymentService;
use DomainException;
use JsonException;
use RuntimeException;

final class PaymentWebhook extends BaseController
{
    public function midtrans()
    {
        if (!preg_match('~\Aapplication/json(?:\s*;|$)~i', $this->request->getHeaderLine('Content-Type'))) {
            return $this->response->setStatusCode(415)->setJSON(['received' => false]);
        }
        $raw = $this->request->getBody();
        if (!is_string($raw) || strlen($raw) > 16384) {
            return $this->response->setStatusCode(413)->setJSON(['received' => false]);
        }
        try {
            $body = json_decode($raw, true, 12, JSON_THROW_ON_ERROR);
            $accepted = is_array($body) && (new PaymentService())->notification($body);

            return $this->response->setStatusCode($accepted ? 200 : 400)->setJSON(['received' => $accepted]);
        } catch (JsonException | DomainException) {
            return $this->response->setStatusCode(400)->setJSON(['received' => false]);
        } catch (RuntimeException) {
            return $this->response->setStatusCode(503)->setJSON(['received' => false]);
        }
    }
}
