<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Payment;
use App\Models\Report;

/** Financial reports (collections for a period, by fee / mode / cashier / course) — {panel}/reports. */
final class ReportController extends Controller
{
    /** @return array{0:string,1:string} from, to (default: this month so far) */
    private function period(): array
    {
        $from = $this->date('from', date('Y-m-01')) ?? date('Y-m-01');
        $to = $this->date('to', date('Y-m-d')) ?? date('Y-m-d');
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        return [$from, $to];
    }

    public function index(): Response
    {
        [$from, $to] = $this->period();
        $r = new Report();
        $payments = new Payment();
        return $this->view('staff/reports/index', [
            'from' => $from,
            'to' => $to,
            'totals' => $payments->totalsBetween($from, $to),
            'voided' => $r->voidedBetween($from, $to),
            'byCategory' => $r->byCategory($from, $to),
            'byFee' => $r->byFee($from, $to),
            'byMethod' => $r->byMethod($from, $to),
            'byCashier' => $r->byCashier($from, $to),
            'byCourse' => $r->byCourse($from, $to),
            'daily' => $r->dailyCollections(14),
        ], 'Financial Reports', 'reports');
    }

    /** GET {panel}/reports/pdf — Collection Report for the period (every receipt + breakdowns). */
    public function pdf(): Response
    {
        [$from, $to] = $this->period();
        $r = new Report();
        $rows = (new Payment())->listAll(['from' => $from, 'to' => $to]);
        $subtitle = 'For the period ' . date('F j, Y', strtotime($from)) . ' to ' . date('F j, Y', strtotime($to));
        $bytes = $this->documents()->collectionReport('Collection Report', $subtitle, $rows, [
            'Collections by Fee Category' => $r->byCategory($from, $to),
            'Collections by Fee' => $r->byFee($from, $to),
            'Collections by Mode of Payment' => $r->byMethod($from, $to),
            'Collections by Cashier' => $r->byCashier($from, $to),
            'Collections by Course' => $r->byCourse($from, $to),
        ]);
        return Response::pdf($bytes, "collection-report-$from-to-$to.pdf", $this->request->query('download') !== null);
    }
}
