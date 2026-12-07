<?php

declare(strict_types=1);

namespace App\Modules\Report\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Report\Http\Requests\SalesReportRequest;
use App\Modules\Report\Services\SalesReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sales and GST report (reports.view), with CSV exports of the daily figures and the GST
 * invoice register.
 */
class SalesReportController extends Controller
{
    public function __construct(protected SalesReportService $reports)
    {
    }

    public function index(SalesReportRequest $request): View
    {
        return view('reports.sales', ['report' => $this->reports->report($request->from(), $request->to())]);
    }

    public function daily(SalesReportRequest $request): StreamedResponse
    {
        $report = $this->reports->report($request->from(), $request->to());

        return $this->csv("sales-{$report['from']}-to-{$report['to']}.csv", ['date', 'orders', 'sales', 'refunds', 'net'], $report['days']);
    }

    public function invoices(SalesReportRequest $request): StreamedResponse
    {
        $from = $request->from()->toDateString();
        $to = $request->to()->toDateString();

        return $this->csv(
            "gst-invoices-{$from}-to-{$to}.csv",
            ['invoice_number', 'invoice_date', 'order_number', 'buyer_name', 'buyer_gstin', 'place_of_supply', 'supply_type', 'taxable_value', 'cgst', 'sgst', 'igst', 'invoice_total'],
            $this->reports->invoiceRegister($request->from(), $request->to()),
        );
    }

    /**
     * @param  list<string>  $header
     * @param  iterable<array<string, mixed>>  $rows
     */
    private function csv(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header, escape: '');

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), array_values($row)), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Shopper-entered text could start a spreadsheet formula; prefix it so it stays text.
     */
    private static function cell(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value)
            ? "'".$value
            : $value;
    }
}
