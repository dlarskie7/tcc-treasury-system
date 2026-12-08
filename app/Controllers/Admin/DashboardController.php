<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\ActivityLog;
use App\Models\Ledger;
use App\Models\Payment;
use App\Models\Report;
use App\Models\Student;
use App\Models\User;

/** Admin home: system-wide totals, collections trend, collections by fee category, and recent activity. */
final class DashboardController extends Controller
{
    public function index(): Response
    {
        $term = $this->selectedTerm();
        $ledger = new Ledger();
        $payments = new Payment();
        $users = new User();
        $today = date('Y-m-d');
        $report = new Report();

        return $this->view('admin/dashboard/index', [
            'term' => $term,
            'students' => (new Student())->total(),
            'staff' => $users->countByRole('treasury'),
            'totals' => $term ? $ledger->accountTotals($term, []) : [],
            'today' => $payments->totalsBetween($today, $today),
            'month' => $payments->totalsBetween(date('Y-m-01'), $today),
            'daily' => $report->dailyCollections(14),
            'byCategory' => $report->byCategory(date('Y-m-01'), $today),
            'recentPayments' => $payments->recent(6),
            'recentActivity' => (new ActivityLog())->recent(7),
        ], 'Admin Dashboard', 'dashboard');
    }
}
