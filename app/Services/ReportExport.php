<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

final class ReportExport
{
    public static function cell(string $key, array $row, string $type): string
    {
        return match ($key) {
            'amount' => Rupiah::label((string) ($row[$key] ?? '0.00')),
            'provider' => TransactionRead::PROVIDERS[$row[$key] ?? ''] ?? '—',
            'status' => Reporting::statuses($type)[$row[$key] ?? ''] ?? '—',
            'rate' => Reporting::percent((int) $row['checked'], (int) $row['eligible']),
            default => (string) ($row[$key] ?? '—'),
        };
    }

    public static function total(string $key, array $totals, string $type): string
    {
        if ($key === 'event_name') {
            return 'Total periode';
        }
        if (array_key_exists($key, $totals) || $key === 'rate') {
            return self::cell($key, $totals, $type);
        }

        return '';
    }

    public function csv(array $data): string
    {
        $file = fopen('php://temp', 'w+b');
        fwrite($file, "\xEF\xBB\xBF");
        $write = static function (array $cells) use ($file): void {
            $safe = array_map(static fn ($cell) => preg_match('/\A(?:[\p{Z}\x00-\x20\x{FEFF}]*[=+@-]|[\t\r\n])/u', $cell)
                ? "'" . $cell : $cell, $cells);
            fputcsv($file, $safe, ',', '"', '', "\r\n");
        };
        $write(['TIKETIN · ' . $data['title']]);
        $write(['Periode WIB', $data['period']->from . ' sampai ' . $data['period']->to, $data['dateLabel']]);
        $write(['Dibuat WIB', $data['created']]);
        $write(['Filter', $data['filterLabel']]);
        $write(['Nilai mencakup transaksi demo. Midtrans Sandbox adalah transaksi uji.']);
        $write(array_values($data['columns']));
        $keys = array_keys($data['columns']);
        foreach ($data['rows'] as $row) {
            $write(array_map(static fn ($key) => self::cell($key, $row, $data['type']), $keys));
        }
        $write(array_map(static fn ($key) => self::total($key, $data['totals'], $data['type']), $keys));
        rewind($file);
        $content = stream_get_contents($file);
        fclose($file);

        return $content;
    }

    public function pdf(array $data): string
    {
        $pdf = new Dompdf(new Options(['isRemoteEnabled'=>false, 'isPhpEnabled'=>false,
            'isJavascriptEnabled'=>false, 'defaultFont'=>'DejaVu Sans']));
        $pdf->setPaper('A4', 'landscape');
        $pdf->loadHtml(view('reports/pdf', $data), 'UTF-8');
        $pdf->render();

        return $pdf->output();
    }
}
