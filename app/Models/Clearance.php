<?php
declare(strict_types=1);

namespace App\Models;

/** Treasury clearances (one per student per term). */
final class Clearance extends Model
{
    protected string $table = 'clearances';
    protected string $primaryKey = 'clearance_id';
    protected array $fillable = ['control_no', 'student_id', 'term_id', 'status', 'cleared_by'];

    private const SELECT = "SELECT cl.*, s.student_no, s.first_name, s.middle_name, s.last_name, s.year_level, s.user_id AS student_user_id,
                                   c.course_code, c.course_name, t.school_year, t.semester, t.sort_key,
                                   u.full_name AS cleared_by_name, ru.full_name AS revoked_by_name
                            FROM clearances cl
                            JOIN students s ON s.student_id = cl.student_id
                            JOIN courses c ON c.course_id = s.course_id
                            JOIN terms t ON t.term_id = cl.term_id
                            JOIN users u ON u.user_id = cl.cleared_by
                            LEFT JOIN users ru ON ru.user_id = cl.revoked_by";

    public function findFull(int $id): ?array
    {
        return $this->fetchOne(self::SELECT . " WHERE cl.clearance_id = ?", [$id]);
    }

    public function findForStudent(int $id, int $studentId): ?array
    {
        return $this->fetchOne(self::SELECT . " WHERE cl.clearance_id = ? AND cl.student_id = ?", [$id, $studentId]);
    }

    public function forStudentTerm(int $studentId, int $termId): ?array
    {
        return $this->fetchOne(self::SELECT . " WHERE cl.student_id = ? AND cl.term_id = ?", [$studentId, $termId]);
    }

    public function forStudent(int $studentId): array
    {
        return $this->fetchAll(self::SELECT . " WHERE cl.student_id = ? ORDER BY t.sort_key DESC", [$studentId]);
    }

    /** Issue (or re-issue after a revocation) — the row keeps one per student per term. */
    public function issue(int $studentId, int $termId, string $controlNo, int $userId): int
    {
        $existing = $this->fetchOne("SELECT clearance_id FROM clearances WHERE student_id = ? AND term_id = ?", [$studentId, $termId]);
        if ($existing) {
            $this->run(
                "UPDATE clearances SET status = 'cleared', control_no = ?, cleared_by = ?, cleared_at = NOW(), revoked_by = NULL, revoked_at = NULL, revoke_reason = NULL
                 WHERE clearance_id = ?",
                [$controlNo, $userId, (int) $existing['clearance_id']]
            );
            return (int) $existing['clearance_id'];
        }
        return $this->create(['control_no' => $controlNo, 'student_id' => $studentId, 'term_id' => $termId, 'status' => 'cleared', 'cleared_by' => $userId]);
    }

    public function revoke(int $id, int $userId, string $reason): bool
    {
        return $this->run(
            "UPDATE clearances SET status = 'revoked', revoked_by = ?, revoked_at = NOW(), revoke_reason = ? WHERE clearance_id = ? AND status = 'cleared'",
            [$userId, $reason, $id]
        )->rowCount() > 0;
    }

    /**
     * Cleared clearances of this student for this term and every later term — all of them depend on
     * nothing being owed for this term, so they are affected when a balance re-appears here.
     */
    public function clearedFrom(int $studentId, int $sortKey): array
    {
        return $this->fetchAll(
            "SELECT cl.* FROM clearances cl JOIN terms t ON t.term_id = cl.term_id
             WHERE cl.student_id = ? AND cl.status = 'cleared' AND t.sort_key >= ?",
            [$studentId, $sortKey]
        );
    }

    public function countForTerm(int $termId): int
    {
        return (int) $this->scalar("SELECT COUNT(*) FROM clearances WHERE term_id = ? AND status = 'cleared'", [$termId]);
    }
}
