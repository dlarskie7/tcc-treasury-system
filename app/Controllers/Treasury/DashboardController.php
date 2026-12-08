<?php
declare(strict_types=1);

namespace App\Controllers\Treasury;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Announcement;
use App\Models\Ledger;
use App\Models\Payment;
use App\Models\Report;

/** Treasury personnel's home: today's collections, receivables for the current term, recent receipts. */
final class DashboardController extends Controller
{
    public function index(): Response
    {
        $term = $this->selectedTerm();
        $payments = new Payment();
        $ledger = new Ledger();
        $today = date('Y-m-d');
        $me = $this->auth->id();

        $totals = $term ? $ledger->accountTotals($term, []) : [];
        return $this->view('treasury/dashboard/index', [
            'term' => $term,
            'todayAll' => $payments->totalsBetween($today, $today),
            'todayMine' => $payments->totalsBetween($today, $today, $me),
            'month' => $payments->totalsBetween(date('Y-m-01'), $today),
            'totals' => $totals,
            'eligible' => $term ? $ledger->countAccounts($term, ['standing' => 'eligible']) : 0,
            'daily' => (new Report())->dailyCollections(14),
            'recent' => $payments->recent(8),
            'topDebtors' => $term ? $ledger->accounts($term, ['standing' => 'with_balance'], 5, 0, 'balance') : [],
            'announcements' => (new Announcement())->forRole('treasury', 3),
        ], 'Treasury Dashboard', 'dashboard');
    }
}
