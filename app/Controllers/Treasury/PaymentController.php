<?php
declare(strict_types=1);

namespace App\Controllers\Treasury;

use App\Core\Controller;
use App\Core\Response;
use App\Models\FeeType;
use App\Models\Ledger;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Term;
use App\Services\TreasuryService;

/**
 * The cashier counter: find a student, record a payment, issue the Official Receipt.
 *
 *   GET  treasury/payments/new               search for a student (?q=)
 *   GET  treasury/payments/new?student=ID    the payment form for that student
 *   POST treasury/payments                   record the payment
 */
final class PaymentController extends Controller
{
    public function create(): Response
    {
        $students = new Student();
        $q = $this->request->string('q');
        $student = $this->request->int('student') > 0 ? $students->findFull($this->request->int('student')) : null;

        $data = ['q' => $q, 'student' => null, 'results' => $q !== '' ? $students->search($q) : []];
        if ($student) {
            $term = $this->selectedTerm();
            $ledger = new Ledger();
            $summary = $ledger->termSummary((int) $student['student_id'], $term);
            $data += [
                'student' => $student,
                'term' => $term,
                'terms' => (new Term())->forStudent((int) $student['student_id']),
                'summary' => $summary,
                'fees' => (new FeeType())->active(),
                'methods' => Payment::METHODS,
                'recent' => array_slice((new Payment())->forStudentTerm((int) $student['student_id'], (int) $term['term_id']), -5),
            ];
        }
        return $this->view('treasury/payments/new', $data, 'Accept Payment', 'accept');
    }

    public function store(): Response
    {
        $students = new Student();
        $student = $students->findFull($this->request->int('student_id'));
        $term = (new Term())->find($this->request->int('term_id'));
        $back = 'treasury/payments/new?student=' . $this->request->int('student_id') . '&term=' . $this->request->int('term_id');
        if (!$student || !$term) {
            return $this->redirectWith('treasury/payments/new', 'Please choose a student first.', 'error');
        }
        if ($student['account_status'] !== 'active') {
            return $this->redirectWithInput($back, 'This student account is inactive. Ask the administrator to re-activate it before accepting payments.');
        }

        $amount = $this->money('amount');
        if ($amount === null || $amount <= 0) {
            return $this->redirectWithInput($back, 'Enter a valid amount greater than zero (for example 1,500.00).');
        }
        if ($amount > 5000000) {
            return $this->redirectWithInput($back, 'That amount is too large. Please check it.');
        }

        $method = $this->request->string('payment_method');
        if (!in_array($method, Payment::METHODS, true)) {
            return $this->redirectWithInput($back, 'Choose how the payment was made.');
        }
        $reference = mb_substr($this->request->string('reference_no'), 0, 60);
        if ($method !== 'Cash' && $reference === '') {
            return $this->redirectWithInput($back, 'A reference number is required for ' . $method . ' payments.');
        }

        $feeId = $this->request->int('fee_id') ?: null;
        if ($feeId !== null && !(new FeeType())->find($feeId)) {
            return $this->redirectWithInput($back, 'That fee type does not exist.');
        }

        $summary = (new Ledger())->termSummary((int) $student['student_id'], $term);
        // a payment larger than the balance must be confirmed on purpose (stops a mistyped extra zero)
        if ($amount > max(0, $summary['balance']) + 0.001 && $this->request->string('confirm_over') !== '1') {
            return $this->redirectWithInput($back, sprintf(
                'The amount (PHP %s) is more than the balance (PHP %s). Tick "Accept the overpayment" to confirm it is correct.',
                number_format($amount, 2), number_format(max(0, $summary['balance']), 2)));
        }

        $result = (new TreasuryService())->postPayment([
            'student' => $student, 'term' => $term, 'fee_id' => $feeId, 'amount' => $amount, 'method' => $method,
            'reference_no' => $reference !== '' ? $reference : null,
            'remarks' => mb_substr($this->request->string('remarks'), 0, 250) ?: null,
        ], $this->auth->id());

        $this->log('post_payment', sprintf('%s — PHP %s from %s (%s) via %s', $result['or_number'], number_format($amount, 2), student_name($student), $student['student_no'], $method));
        return $this->redirect('treasury/payments/' . $result['payment_id'] . '/done');
    }

    /** GET treasury/payments/{id}/done — the "payment recorded" page with the receipt buttons. */
    public function done(int $id): Response
    {
        $p = (new Payment())->findFull($id);
        if (!$p) {
            return $this->notFound('Receipt not found');
        }
        $term = (new Term())->find((int) $p['term_id']);
        return $this->view('treasury/payments/done', [
            'p' => $p,
            'after' => (new Ledger())->termSummary((int) $p['student_id'], $term),
        ], 'Payment Recorded', 'accept');
    }
}
