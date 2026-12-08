<?php
declare(strict_types=1);

namespace App\Models;

/** School year + semester ("2026-2027 · 1st Semester"). Exactly one term is the current one. */
final class Term extends Model
{
    public const SEMESTERS = ['1st Semester', '2nd Semester', 'Summer'];

    protected string $table = 'terms';
    protected string $primaryKey = 'term_id';
    protected array $fillable = ['school_year', 'semester', 'sort_key', 'is_current'];

    /** Newest first. */
    public function allOrdered(): array
    {
        return $this->fetchAll(
            "SELECT t.*,
                (SELECT COUNT(*) FROM charges c WHERE c.term_id = t.term_id) +
                (SELECT COUNT(*) FROM payments p WHERE p.term_id = t.term_id) AS usage_count
             FROM terms t ORDER BY t.sort_key DESC"
        );
    }

    public function current(): ?array
    {
        return $this->fetchOne("SELECT * FROM terms WHERE is_current = 1 LIMIT 1")
            ?? $this->fetchOne("SELECT * FROM terms ORDER BY sort_key DESC LIMIT 1");
    }

    public static function sortKey(string $schoolYear, string $semester): int
    {
        return (int) substr($schoolYear, 0, 4) * 10 + (array_search($semester, self::SEMESTERS, true) + 1);
    }

    public function exists(string $schoolYear, string $semester): bool
    {
        return (bool) $this->scalar("SELECT COUNT(*) FROM terms WHERE school_year = ? AND semester = ?", [$schoolYear, $semester]);
    }

    public function setCurrent(int $id): void
    {
        $this->transaction(function () use ($id): void {
            $this->run("UPDATE terms SET is_current = 0");
            $this->run("UPDATE terms SET is_current = 1 WHERE term_id = ?", [$id]);
        });
    }

    public function isUsed(int $id): bool
    {
        return (bool) $this->scalar(
            "SELECT (SELECT COUNT(*) FROM charges WHERE term_id = ?) + (SELECT COUNT(*) FROM payments WHERE term_id = ?) + (SELECT COUNT(*) FROM clearances WHERE term_id = ?)",
            [$id, $id, $id]
        );
    }

    /** Terms in which this student has any charge or payment (newest first), plus the current term. */
    public function forStudent(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT * FROM terms t
             WHERE t.is_current = 1
                OR EXISTS (SELECT 1 FROM charges c WHERE c.term_id = t.term_id AND c.student_id = ?)
                OR EXISTS (SELECT 1 FROM payments p WHERE p.term_id = t.term_id AND p.student_id = ?)
             ORDER BY t.sort_key DESC",
            [$studentId, $studentId]
        );
    }
}
