<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Charge;
use App\Models\Clearance;
use App\Models\Ledger;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Term;

/**
 * The Treasury Office's business rules — everything that changes a student's balance goes through here:
 * recording payments (with a unique OR number), voiding, assessing fees and discounts, and clearances.
 */
final class TreasuryService
{
    private Payment $payments;
    private Charge $charges;
    private Clearance $clearances;
    private Ledger $ledger;
    private Setting $settings;
    private Notification $notifications;

    public function __construct()
    {
        $this->payments = new Payment();
        $this->charges = new Charge();
        $this->clearances = new Clearance();
        $this->ledger = new Ledger();
        $this->settings = new Setting();
        $this->notifications = new Notification();
    }

    /**
     * Records a payment and issues the next Official Receipt number (atomic).
     * @param array{student:array, term:array, fee_id:?int, amount:float, method:string, reference_no:?string, remarks:?string} $d
     * @return array{payment_id:int, or_number:string}
     */
    public function postPayment(array $d, int $cashierId): array
    {
        $result = $this->payments->transaction(function () use ($d, $cashierId): array {
            $seq = $this->settings->takeNext('or_next');
            $prefix = preg_replace('/[^A-Za-z0-9-]/', '', $this->settings->get('or_prefix', 'OR')) ?: 'OR';
            $or = sprintf('%s%s-%06d', $prefix, date('Y'), $seq);
            $id = $this->payments->create([
                'or_number' => $or,
                'student_id' => (int) $d['student']['student_id'],
                'term_id' => (int) $d['term']['term_id'],
                'fee_id' => $d['fee_id'],
                'amount' => number_format($d['amount'], 2, '.', ''),
                'payment_method' => $d['method'],
                'reference_no' => $d['reference_no'],
                'remarks' => $d['remarks'],
                'received_by' => $cashierId,
                'paid_at' => date('Y-m-d H:i:s'),
            ]);
            return ['payment_id' => $id, 'or_number' => $or];
        });

        $summary = $this->ledger->termSummary((int) $d['student']['student_id'], $d['term']);
        $this->notifications->send(
            (int) $d['student']['user_id'],
            'Payment received — ' . $result['or_number'],
            sprintf('The Treasury Office recorded your payment of PHP %s for %s. Your remaining balance is PHP %s.',
                number_format($d['amount'], 2), term_label($d['term']), number_format(max(0, $summary['balance']), 2)),
            'student/payments'
        );
        return $result;
    }

    /**
     * Voids a posted payment. If that leaves the student owing money, clearances that depended on it are revoked.
     * @return string[] messages about revoked clearances
     */
    public function voidPayment(array $payment, string $reason, int $userId): array
    {
        $notes = [];
        $this->payments->transaction(function () use ($payment, $reason, $userId): void {
            $this->payments->void((int) $payment['payment_id'], $userId, $reason);
        });
        $notes = $this->recheckClearances((int) $payment['student_id'], (int) $payment['term_id'], $userId,
            'Payment ' . $payment['or_number'] . ' was voided');

        $this->notifications->send(
            (int) $payment['student_user_id'],
            'Payment voided — ' . $payment['or_number'],
            'Official Receipt ' . $payment['or_number'] . ' (PHP ' . number_format((float) $payment['amount'], 2) . ') was voided by the Treasury Office. Reason: ' . $reason,
            'student/statement'
        );
        return $notes;
    }

    /** Adds an assessment or a discount to a student's account for a term. */
    public function addCharge(array $student, array $term, ?int $feeId, string $type, string $description, float $amount, int $userId): int
    {
        $id = $this->charges->create([
            'student_id' => (int) $student['student_id'],
            'term_id' => (int) $term['term_id'],
            'fee_id' => $feeId,
            'entry_type' => $type,
            'description' => $description,
            'amount' => number_format($amount, 2, '.', ''),
            'created_by' => $userId,
        ]);
        if ($type === 'assessment') {
            $this->recheckClearances((int) $student['student_id'], (int) $term['term_id'], $userId, 'New assessment: ' . $description);
            $this->notifications->send((int) $student['user_id'], 'New fee assessed',
                sprintf('%s (PHP %s) was added to your account for %s.', $description, number_format($amount, 2), term_label($term)), 'student/statement');
        } else {
            $this->notifications->send((int) $student['user_id'], 'Discount applied',
                sprintf('%s (PHP %s) was credited to your account for %s.', $description, number_format($amount, 2), term_label($term)), 'student/statement');
        }
        return $id;
    }

    /** Cancels a charge or discount (kept for the audit trail). */
    public function cancelCharge(array $charge, string $reason, int $userId): array
    {
        $this->charges->cancel((int) $charge['charge_id'], $userId, $reason);
        if ($charge['entry_type'] === 'discount') {
            return $this->recheckClearances((int) $charge['student_id'], (int) $charge['term_id'], $userId, 'Discount cancelled: ' . $charge['description']);
        }
        return [];
    }

    /**
     * Assesses the chosen fees to every active student of a course / year level for a term.
     * A fee the student already has for that term is skipped (no double charging).
     * @param array<int,float> $fees fee_id => amount
     * @param array<int,array> $feeRows fee_id => fee row
     * @return array{students:int, created:int, skipped:int}
     */
    public function bulkAssess(array $term, array $studentIds, array $fees, array $feeRows, int $userId): array
    {
        $created = 0;
        $skipped = 0;
        $touched = [];
        $this->charges->transaction(function () use ($term, $studentIds, $fees, $feeRows, $userId, &$created, &$skipped, &$touched): void {
            foreach ($studentIds as $sid) {
                foreach ($fees as $feeId => $amount) {
                    if ($this->charges->hasActiveFee($sid, (int) $term['term_id'], $feeId)) {
                        $skipped++;
                        continue;
                    }
                    $this->charges->create([
                        'student_id' => $sid,
                        'term_id' => (int) $term['term_id'],
                        'fee_id' => $feeId,
                        'entry_type' => 'assessment',
                        'description' => $feeRows[$feeId]['fee_name'],
                        'amount' => number_format($amount, 2, '.', ''),
                        'created_by' => $userId,
                    ]);
                    $created++;
                    $touched[$sid] = true;
                }
            }
        });

        $students = new Student();
        foreach (array_keys($touched) as $sid) {
            $this->recheckClearances($sid, (int) $term['term_id'], $userId, 'New fees assessed');
            $s = $students->find($sid);
            if ($s) {
                $this->notifications->send((int) $s['user_id'], 'Fees assessed for ' . term_label($term),
                    'The Treasury Office posted your fee assessment for ' . term_label($term) . '. Open your Statement of Account to see the details.', 'student/statement');
            }
        }
        return ['students' => count($touched), 'created' => $created, 'skipped' => $skipped];
    }

    /**
     * Clearance verification: issued only when the student owes nothing up to and including this term.
     * @return array{ok:bool, message:string, clearance_id:?int}
     */
    public function issueClearance(array $student, array $term, int $userId): array
    {
        $summary = $this->ledger->termSummary((int) $student['student_id'], $term);
        if ($summary['balance'] > 0) {
            return ['ok' => false, 'clearance_id' => null,
                'message' => sprintf('%s still has a balance of PHP %s. Clearance can only be issued when the account is fully paid.',
                    student_name($student), number_format($summary['balance'], 2))];
        }
        $existing = $this->clearances->forStudentTerm((int) $student['student_id'], (int) $term['term_id']);
        if ($existing && $existing['status'] === 'cleared') {
            return ['ok' => false, 'clearance_id' => (int) $existing['clearance_id'], 'message' => student_name($student) . ' is already cleared for this term.'];
        }
        $id = $this->clearances->transaction(function () use ($student, $term, $userId): int {
            $control = sprintf('CL%s-%05d', substr((string) $term['school_year'], 0, 4), $this->settings->takeNext('clearance_next'));
            return $this->clearances->issue((int) $student['student_id'], (int) $term['term_id'], $control, $userId);
        });
        $this->notifications->send((int) $student['user_id'], 'Treasury clearance issued',
            'You are cleared by the Treasury Office for ' . term_label($term) . '. You can download your clearance certificate.', 'student/clearance');
        return ['ok' => true, 'clearance_id' => $id, 'message' => student_name($student) . ' is now cleared for ' . term_label($term) . '.'];
    }

    public function revokeClearance(array $clearance, string $reason, int $userId): void
    {
        $this->clearances->revoke((int) $clearance['clearance_id'], $userId, $reason);
        $this->notifications->send((int) $clearance['student_user_id'], 'Treasury clearance revoked',
            'Your treasury clearance for ' . term_label($clearance) . ' was revoked. Reason: ' . $reason, 'student/clearance');
    }

    /**
     * After a balance goes up for a term, any clearance for that term or a later one that no longer
     * qualifies is revoked automatically. @return string[]
     */
    private function recheckClearances(int $studentId, int $termId, int $userId, string $why): array
    {
        $term = (new Term())->find($termId);
        if (!$term) {
            return [];
        }
        $notes = [];
        $terms = new Term();
        foreach ($this->clearances->clearedFrom($studentId, (int) $term['sort_key']) as $cl) {
            $t = $terms->find((int) $cl['term_id']);
            if ($t && $this->ledger->termSummary($studentId, $t)['balance'] > 0) {
                $full = $this->clearances->findFull((int) $cl['clearance_id']);
                $this->revokeClearance($full, 'Automatic: ' . $why . ' and the account now has a balance.', $userId);
                $notes[] = 'Clearance ' . $cl['control_no'] . ' (' . term_label($t) . ') was revoked because the account now has a balance.';
            }
        }
        return $notes;
    }
}
