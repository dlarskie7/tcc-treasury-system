<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Response;
use App\Models\Clearance;
use App\Models\Ledger;
use App\Models\Term;

/** The student's treasury clearance per term (and the certificate when cleared). */
final class ClearanceController extends StudentBaseController
{
    public function index(): Response
    {
        if (!$this->student) {
            return $this->noProfile();
        }
        $sid = (int) $this->student['student_id'];
        $ledger = new Ledger();
        $clearances = new Clearance();
        $rows = [];
        foreach ((new Term())->forStudent($sid) as $t) {
            $rows[] = ['term' => $t, 'summary' => $ledger->termSummary($sid, $t), 'clearance' => $clearances->forStudentTerm($sid, (int) $t['term_id'])];
        }
        return $this->view('student/clearance/index', ['rows' => $rows], 'Clearance', 'clearance');
    }

    public function pdf(int $id): Response
    {
        if (!$this->student) {
            return $this->noProfile();
        }
        $c = (new Clearance())->findForStudent($id, (int) $this->student['student_id']);
        if (!$c || $c['status'] !== 'cleared') {
            return $this->notFound('No valid clearance found');
        }
        return Response::pdf($this->documents()->clearance($c), $c['control_no'] . '.pdf', $this->request->query('download') !== null);
    }
}
