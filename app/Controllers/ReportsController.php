<?php

namespace App\Controllers;

use App\Services\Accounts;
use App\Services\BookingLedger;
use App\Services\Reporting;
use App\Services\ReportExport;
use App\Services\ReportPeriod;
use App\Services\TransactionRead;
use DomainException;

final class ReportsController extends BaseController
{
    protected $helpers = ['url'];

    public function index()
    {
        return redirect()->to(site_url((new Accounts())->actor()['role_name'] . '/reports/sales'));
    }

    public function show(string $type, ?string $format = null)
    {
        $actor = (new Accounts())->actor();
        $reports = new Reporting($actor);
        $path = $actor['role_name'] . '/reports/' . $type;
        try {
            $period = new ReportPeriod($this->request->getGet());
            $pageInput = $this->request->getGet('page');
            $page = is_string($pageInput) && ctype_digit($pageInput) ? (int) $pageInput : 1;
            $results = $reports->result($type, $period, $page, $format);
        } catch (DomainException $error) {
            return $this->response->setStatusCode(422)->setBody(view('reports/error', [
                'title'=>'Filter laporan', 'actor'=>$actor, 'path'=>$path, 'message'=>$error->getMessage(),
            ]));
        }

        [$title, $dateLabel, $columns] = Reporting::TYPES[$type];
        $options = $reports->options();
        $data = $results + $options + compact('actor','path','period','type','title','dateLabel','columns')
            + ['created'=>(new BookingLedger())->stamp(), 'filterLabel'=>$this->describe($period, $options, $type)];
        $this->response->setHeader('Cache-Control', 'private, no-store');
        if (!$format) {
            return $this->response->setBody(view('reports/index', $data));
        }
        $export = new ReportExport();

        return $this->response->setHeader('Content-Disposition', "attachment; filename=\"TIKETIN-$type-$period->from.$format\"")
            ->setContentType($format === 'pdf' ? 'application/pdf' : 'text/csv')
            ->setBody($format === 'pdf' ? $export->pdf($data) : $export->csv($data));
    }

    private function describe(ReportPeriod $period, array $options, string $type): string
    {
        $labels = [
            array_column($options['events'], 'event_name', 'id')[$period->event] ?? null,
            array_column($options['categories'], 'category_name', 'id')[$period->category] ?? null,
            array_column($options['tickets'], 'ticket_name', 'id')[$period->ticket] ?? null,
            TransactionRead::PROVIDERS[$period->provider] ?? null,
            Reporting::statuses($type)[$period->status] ?? null,
        ];

        return implode(' · ', array_filter($labels)) ?: 'Semua yang diizinkan';
    }
}
