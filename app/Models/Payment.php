<?php
declare(strict_types=1);

namespace App\Models;

/** Payments received by the Treasury Office (one Official Receipt each). */
final class Payment extends Model
{
    public const METHODS = ['Cash', 'GCash', 'Bank Transfer', 'Check'];

    protected string $table = 'payments';
    protected string $primaryKey = 'payment_id';
    protected array $fillable = ['or_number', 'student_id', 'term_id', 'fee_id', 'amount', 'payment_method', 'reference_no', 'remarks', 'received_by', 'paid_at'];

    private const SELECT = "SELECT p.*, s.student_no, s.first_name, s.middle_name, s.last_name, s.year_level, s.user_id AS student_user_id,
                                   c.course_code, c.course_name, t.school_year, t.semester,
                                   f.fee_name, f.fee_code, r.full_name AS cashier_name, v.full_name AS voided_by_name
                            FROM payments p
                            JOIN students s ON s.student_id = p.student_id
                            JOIN courses c ON c.course_id = s.course_id
                            JOIN terms t ON t.term_id = p.term_id
                            LEFT JOIN fee_types f ON f.fee_id = p.fee_id
                            JOIN users r ON r.user_id = p.received_by
                            LEFT JOIN users v ON v.user_id = p.voided_by";

    public function findFull(int $id): ?array
    {
        return $this->fetchOne(self::SELECT . " WHERE p.payment_id = ?", [$id]);
    }

    /** A payment only if it belongs to this student (students can never open someone else's receipt). */
    public function findForStudent(int $id, int $studentId): ?array
    {
        return $this->fetchOne(self::SELECT . " WHERE p.payment_id = ? AND p.student_id = ?", [$id, $studentId]);
    }

    /** @return array{0:string,1:array} */
    private function where(array $f): array
    {
        $cond = ['1=1'];
        $params = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $cond[] = "(p.or_number LIKE ? OR p.reference_no LIKE ? OR s.student_no LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR CONCAT(s.last_name, ', ', s.first_name) LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($f['from'])) {
            $cond[] = 'p.paid_at >= ?';
            $params[] = $f['from'] . ' 00:00:00';
        }
        if (!empty($f['to'])) {
            $cond[] = 'p.paid_at <= ?';
            $params[] = $f['to'] . ' 23:59:59';
        }
        if (in_array($f['method'] ?? '', self::METHODS, true)) {
            $cond[] = 'p.payment_method = ?';
            $params[] = $f['method'];
        }
        if (in_array($f['status'] ?? '', ['posted', 'void'], true)) {
            $cond[] = 'p.status = ?';
            $params[] = $f['status'];
        }
        if (!empty($f['term_id'])) {
            $cond[] = 'p.term_id = ?';
            $params[] = (int) $f['term_id'];
        }
        if (!empty($f['cashier'])) {
            $cond[] = 'p.received_by = ?';
            $params[] = (int) $f['cashier'];
        }
        if (!empty($f['student_id'])) {
            $cond[] = 'p.student_id = ?';
            $params[] = (int) $f['student_id'];
        }
        return [' WHERE ' . implode(' AND ', $cond), $params];
    }

    /** Count, and posted total, for the filters. @return array{count:int,total:float} */
    public function summary(array $f): array
    {
        [$where, $params] = $this->where($f);
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(CASE WHEN p.status = 'posted' THEN p.amount ELSE 0 END), 0) AS total
             FROM payments p JOIN students s ON s.student_id = p.student_id $where",
            $params
        );
        return ['count' => (int) $row['cnt'], 'total' => (float) $row['total']];
    }

    public function page(array $f, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($f);
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        return $this->fetchAll(self::SELECT . $where . " ORDER BY p.paid_at DESC, p.payment_id DESC LIMIT $limit OFFSET $offset", $params);
    }

    /** All rows for the filters (oldest first) — for PDF reports. Capped at 5000 rows. */
    public function listAll(array $f): array
    {
        [$where, $params] = $this->where($f);
        return $this->fetchAll(self::SELECT . $where . " ORDER BY p.paid_at, p.payment_id LIMIT 5000", $params);
    }

    public function forStudentTerm(int $studentId, int $termId): array
    {
        return $this->fetchAll(self::SELECT . " WHERE p.student_id = ? AND p.term_id = ? ORDER BY p.paid_at, p.payment_id", [$studentId, $termId]);
    }

    public function forStudent(int $studentId, int $limit = 500): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(self::SELECT . " WHERE p.student_id = ? ORDER BY p.paid_at DESC, p.payment_id DESC LIMIT $limit", [$studentId]);
    }

    public function recent(int $limit = 8): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(self::SELECT . " ORDER BY p.paid_at DESC, p.payment_id DESC LIMIT $limit");
    }

    public function void(int $id, int $userId, string $reason): bool
    {
        return $this->run(
            "UPDATE payments SET status = 'void', void_reason = ?, voided_by = ?, voided_at = NOW() WHERE payment_id = ? AND status = 'posted'",
            [$reason, $userId, $id]
        )->rowCount() > 0;
    }

    /** Posted collections between two dates. @return array{count:int,total:float} */
    public function totalsBetween(string $from, string $to, ?int $cashier = null): array
    {
        $params = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $extra = '';
        if ($cashier) {
            $extra = ' AND received_by = ?';
            $params[] = $cashier;
        }
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total FROM payments WHERE status = 'posted' AND paid_at BETWEEN ? AND ?$extra",
            $params
        );
        return ['count' => (int) $row['cnt'], 'total' => (float) $row['total']];
    }

    /** Treasury personnel who have received payments (for the Cashier filter). */
    public function cashiers(): array
    {
        return $this->fetchAll(
            "SELECT DISTINCT u.user_id, u.full_name FROM users u WHERE u.role = 'treasury' OR u.user_id IN (SELECT received_by FROM payments) ORDER BY u.full_name"
        );
    }
}
