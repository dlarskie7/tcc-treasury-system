<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Response;
use App\Models\Announcement;
use App\Models\Clearance;
use App\Models\Ledger;
use App\Models\Payment;

/** The student's home: how much they still owe, clearance status, latest payments and announcements. */
final class DashboardController extends StudentBaseController
{
    public function index(): Response
    {
        if (!$this->student) {
            return $this->noProfile();
        }
        $sid = (int) $this->student['student_id'];
        $term = $this->selectedTerm();
        $ledger = new Ledger();
        $summary = $term ? $ledger->termSummary($sid, $term) : null;

        return $this->view('student/dashboard/index', [
            'student' => $this->student,
            'term' => $term,
            'summary' => $summary,
            'outstanding' => $ledger->totalOutstanding($sid),
            'clearance' => $term ? (new Clearance())->forStudentTerm($sid, (int) $term['term_id']) : null,
            'payments' => array_slice((new Payment())->forStudent($sid, 5), 0, 5),
            'announcements' => (new Announcement())->forRole('student', 3),
        ], 'My Dashboard', 'dashboard');
    }
}
