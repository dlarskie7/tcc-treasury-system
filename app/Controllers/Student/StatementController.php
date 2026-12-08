<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Response;
use App\Models\Charge;
use App\Models\Ledger;
use App\Models\Payment;
use App\Models\Term;

/** The student's Statement of Account (balance, fees, payments) per term, as a page and as a PDF. */
final class StatementController extends StudentBaseController
{
    public function index(): Response
    {
        if (!$this->student) {
            return $this->noProfile();
        }
        $sid = (int) $this->student['student_id'];
        $term = $this->selectedTerm();
        $ledger = new Ledger();
        return $this->view('student/statement/index', [
            'student' => $this->student,
            'term' => $term,
            'terms' => (new Term())->forStudent($sid),
            'summary' => $ledger->termSummary($sid, $term),
            'lines' => $ledger->statement($sid, $term),
            'charges' => (new Charge())->forStudentTerm($sid, (int) $term['term_id'], false),
        ], 'Statement of Account', 'statement');
    }

    public function pdf(): Response
    {
        if (!$this->student) {
            return $this->noProfile();
        }
        $sid = (int) $this->student['student_id'];
        $term = $this->selectedTerm();
        $ledger = new Ledger();
        $bytes = $this->documents()->statement(
            $this->student, $term, $ledger->statement($sid, $term), $ledger->termSummary($sid, $term),
            (new Charge())->forStudentTerm($sid, (int) $term['term_id']),
            (new Payment())->forStudentTerm($sid, (int) $term['term_id'])
        );
        return Response::pdf($bytes, 'SOA-' . $this->student['student_no'] . '.pdf', $this->request->query('download') !== null);
    }
}
