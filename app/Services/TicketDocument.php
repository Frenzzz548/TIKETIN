<?php

namespace App\Services;

use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

final class TicketDocument
{
    public function png(array $ticket): string
    {
        $payload = TicketIssuance::payload($ticket['ticket_code']);
        if (!hash_equals($ticket['qr_token'], hash('sha256', $payload))) {
            throw new RuntimeException('QR tiket tidak dapat diverifikasi.');
        }
        $options = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG, 'outputBase64' => false,
            'scale' => 8, 'addQuietzone' => true, 'quietzoneSize' => 4, 'imageTransparent' => false,
        ]);

        return (new QRCode($options))->render($payload);
    }

    public function pdf(array $ticket): string
    {
        $options = new Options(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans']);
        $pdf = new Dompdf($options);
        $pdf->setPaper('A5');
        $qr = TicketRead::state($ticket) === 'valid' ? base64_encode($this->png($ticket)) : '';
        $pdf->loadHtml(view('tickets/pdf', compact('ticket', 'qr')), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }
}
