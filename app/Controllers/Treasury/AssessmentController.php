<?php
declare(strict_types=1);

namespace App\Controllers\Treasury;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Charge;
use App\Models\Course;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\Term;
use App\Services\TreasuryService;

/**
 * Fee assessment: charge fees (or give a discount / scholarship) to one student, or assess a whole course / year level at once.
 *
 *   GET  treasury/assessment                    bulk form + student search for single charges
 *   POST treasury/assessment/bulk               assess fees to many students
 *   POST treasury/assessment/charge             add one charge / discount to a student
 *   POST treasury/assessment/charge/{id}/cancel cancel a charge / discount (kept in the history)
 */
final class AssessmentController extends Controller
{
    public function index(): Response
    {
        $term = $this->selectedTerm();
        $q = $this->request->string('q');
        return $this->view('treasury/assessment/index', [
            'term' => $term,
            'terms' => (new Term())->allOrdered(),
            'fees' => (new FeeType())->active(),
            'courses' => (new Course())->all('course_code'),
            'q' => $q,
            'results' => $q !== '' ? (new Student())->search($q) : [],
        ], 'Fee Assessment', 'assessment');
    }

    public function bulk(): Response
    {
        $term = (new Term())->find($this->request->int('term_id'));
        if (!$term) {
            return $this->redirectWithInput('treasury/assessment', 'Choose the school term.');
        }
        $courseId = $this->request->int('course_id') ?: null;
        $year = $this->request->int('year_level') ?: null;

        $feeModel = new FeeType();
        $fees = [];
        $feeRows = [];
        foreach ($this->request->array('fee') as $feeId => $on) {
            $feeId = (int) $feeId;
            $row = $feeModel->find($feeId);
            if (!$row || !$row['is_active']) {
                continue;
            }
            $raw = str_replace(',', '', (string) ($this->request->array('amount')[$feeId] ?? ''));
            if (!preg_match('/^\d{1,9}(\.\d{1,2})?$/', $raw) || (float) $raw <= 0) {
                return $this->redirectWithInput('treasury/assessment', 'Enter a valid amount for ' . $row['fee_name'] . '.');
            }
            $fees[$feeId] = round((float) $raw, 2);
            $feeRows[$feeId] = $row;
        }
        if (!$fees) {
            return $this->redirectWithInput('treasury/assessment', 'Tick at least one fee to assess.');
        }

        $ids = (new Student())->idsFor($courseId, $year);
        if (!$ids) {
            return $this->redirectWithInput('treasury/assessment', 'No active students match that course and year level.');
        }

        $r = (new TreasuryService())->bulkAssess($term, $ids, $fees, $feeRows, $this->auth->id());
        $this->log('bulk_assess', sprintf('%d fee(s) for %s — %d charge(s) added to %d student(s), %d already assessed', count($fees), term_label($term), $r['created'], $r['students'], $r['skipped']));
        return $this->redirectWith('treasury/assessment?term=' . $term['term_id'], sprintf(
            'Done: %d charge(s) added to %d student(s) for %s.%s',
            $r['created'], $r['students'], term_label($term), $r['skipped'] ? ' ' . $r['skipped'] . ' charge(s) were skipped because the student already had that fee.' : ''));
    }

    public function charge(): Response
    {
        $student = (new Student())->findFull($this->request->int('student_id'));
        $term = (new Term())->find($this->request->int('term_id'));
        $back = $student ? 'treasury/balances/' . $student['student_id'] . '?term=' . $this->request->int('term_id') : 'treasury/assessment';
        if (!$student || !$term) {
            return $this->redirectWith('treasury/assessment', 'Student or term not found.', 'error');
        }
        $type = $this->request->string('entry_type') === 'discount' ? 'discount' : 'assessment';
        $amount = $this->money('amount');
        if ($amount === null || $amount <= 0) {
            return $this->redirectWithInput($back, 'Enter a valid amount greater than zero.');
        }

        $feeId = null;
        $description = $this->request->string('description');
        if ($type === 'assessment' && $this->request->int('fee_id') > 0) {
            $fee = (new FeeType())->find($this->request->int('fee_id'));
            if ($fee) {
                $feeId = (int) $fee['fee_id'];
                $description = $description !== '' ? $description : $fee['fee_name'];
            }
        }
        $description = mb_substr($description, 0, 180);
        if ($description === '') {
            return $this->redirectWithInput($back, 'Describe the ' . ($type === 'discount' ? 'discount' : 'charge') . ' (for example "Academic Scholarship").');
        }

        (new TreasuryService())->addCharge($student, $term, $feeId, $type, $description, $amount, $this->auth->id());
        $this->log($type === 'discount' ? 'add_discount' : 'add_charge', sprintf('%s: PHP %s for %s (%s), %s', $description, number_format($amount, 2), student_name($student), $student['student_no'], term_label($term)));
        return $this->redirectWith($back, ($type === 'discount' ? 'Discount' : 'Charge') . ' added to the student\'s account.');
    }

    public function cancel(int $id): Response
    {
        $charge = (new Charge())->find($id);
        if (!$charge || $charge['status'] !== 'active') {
            return $this->redirectWith('treasury/assessment', 'That entry was not found or is already cancelled.', 'error');
        }
        $back = 'treasury/balances/' . $charge['student_id'] . '?term=' . $charge['term_id'];
        $reason = mb_substr($this->request->string('reason'), 0, 250);
        if (mb_strlen($reason) < 5) {
            return $this->redirectWith($back, 'Please give a reason (at least 5 characters) for cancelling.', 'error');
        }
        $notes = (new TreasuryService())->cancelCharge($charge, $reason, $this->auth->id());
        $this->log('cancel_charge', sprintf('Cancelled "%s" PHP %s (student #%d) — %s', $charge['description'], number_format((float) $charge['amount'], 2), $charge['student_id'], $reason));
        return $this->redirectWith($back, 'Entry cancelled.' . ($notes ? ' ' . implode(' ', $notes) : ''));
    }
}
