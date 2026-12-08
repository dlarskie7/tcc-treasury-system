<?php
declare(strict_types=1);

namespace App\Models;

/** Degree programs offered by the college. */
final class Course extends Model
{
    protected string $table = 'courses';
    protected string $primaryKey = 'course_id';
    protected array $fillable = ['course_code', 'course_name'];

    public function allWithCounts(): array
    {
        return $this->fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.course_id = c.course_id) AS student_count
             FROM courses c ORDER BY c.course_code"
        );
    }

    public function codeTaken(string $code, int $exceptId = 0): bool
    {
        return (bool) $this->scalar("SELECT COUNT(*) FROM courses WHERE course_code = ? AND course_id <> ?", [$code, $exceptId]);
    }

    public function hasStudents(int $id): bool
    {
        return (bool) $this->scalar("SELECT COUNT(*) FROM students WHERE course_id = ?", [$id]);
    }

    public function findByCode(string $code): ?array
    {
        return $this->fetchOne("SELECT * FROM courses WHERE course_code = ?", [$code]);
    }
}
