<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Response;
use App\Models\Ledger;
use App\Models\Payment;
use App\Models\Term;

/** The student's own payment history and Official Receipts. */
final class PaymentController extends StudentBaseController
{
    public function index(): Response
    {
        if (!$this->student) {
            return $this->noProfile();
        }
        $payments = (new Payment())->forStudent((int) $this->student['student_id']);
        $total = 0.0;
        foreach ($payments as $p) {
            if ($p['status'] === 'posted') {
                $total += (float) $p['amount'];
            }
        }
        return $this->view('student/payments/index', ['payments' => $payments, 'total' => $total], 'Payment History', 'payments');
    }

    /** GET student/payments/{id}/pdf — only the student's own receipt (the id is checked against the login). */
    public function receiptPdf(int $id): Response
    {
        if (!$this->student) {
            return $this->noProfile();
        }
        $p = (new Payment())->findForStudent($id, (int) $this->student['student_id']);
        if (!$p) {
            return $this->notFound('Receipt not found');
        }
        $term = (new Term())->find((int) $p['term_id']);
        $bytes = $this->documents()->receipt($p, (new Ledger())->termSummary((int) $p['student_id'], $term));
        return Response::pdf($bytes, $p['or_number'] . '.pdf', $this->request->query('download') !== null);
    }

    public function historyPdf(): Response
    {
        if (!$this->student) {
            return $this->noProfile();
        }
        $bytes = $this->documents()->paymentHistory($this->student, (new Payment())->forStudent((int) $this->student['student_id'], 1000));
        return Response::pdf($bytes, 'payment-history-' . $this->student['student_no'] . '.pdf', $this->request->query('download') !== null);
    }
}
