<?php
declare(strict_types=1);

namespace App\Models;

/** Fee assessments and discounts on a student's account for a term. */
final class Charge extends Model
{
    protected string $table = 'charges';
    protected string $primaryKey = 'charge_id';
    protected array $fillable = ['student_id', 'term_id', 'fee_id', 'entry_type', 'description', 'amount', 'created_by'];

    public function forStudentTerm(int $studentId, int $termId, bool $includeCancelled = true): array
    {
        return $this->fetchAll(
            "SELECT ch.*, f.fee_code, f.category, u.full_name AS created_by_name, cu.full_name AS cancelled_by_name
             FROM charges ch
             LEFT JOIN fee_types f ON f.fee_id = ch.fee_id
             JOIN users u ON u.user_id = ch.created_by
             LEFT JOIN users cu ON cu.user_id = ch.cancelled_by
             WHERE ch.student_id = ? AND ch.term_id = ?" . ($includeCancelled ? '' : " AND ch.status = 'active'") . "
             ORDER BY ch.entry_type, ch.created_at, ch.charge_id",
            [$studentId, $termId]
        );
    }

    public function findForStudent(int $chargeId, int $studentId): ?array
    {
        return $this->fetchOne("SELECT * FROM charges WHERE charge_id = ? AND student_id = ?", [$chargeId, $studentId]);
    }

    public function hasActiveFee(int $studentId, int $termId, int $feeId): bool
    {
        return (bool) $this->scalar(
            "SELECT COUNT(*) FROM charges WHERE student_id = ? AND term_id = ? AND fee_id = ? AND status = 'active' AND entry_type = 'assessment'",
            [$studentId, $termId, $feeId]
        );
    }

    public function cancel(int $chargeId, int $userId, string $reason): bool
    {
        return $this->run(
            "UPDATE charges SET status = 'cancelled', cancelled_by = ?, cancelled_at = NOW(), cancel_reason = ? WHERE charge_id = ? AND status = 'active'",
            [$userId, $reason, $chargeId]
        )->rowCount() > 0;
    }
}
