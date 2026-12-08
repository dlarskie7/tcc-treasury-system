<?php
declare(strict_types=1);

namespace App\Models;

/** Student profiles (each has a login account in users). */
final class Student extends Model
{
    protected string $table = 'students';
    protected string $primaryKey = 'student_id';
    protected array $fillable = ['user_id', 'student_no', 'first_name', 'middle_name', 'last_name', 'course_id', 'year_level', 'contact_no', 'email'];

    private const SELECT = "SELECT s.*, c.course_code, c.course_name, u.username, u.status AS account_status, u.last_login_at
                            FROM students s
                            JOIN courses c ON c.course_id = s.course_id
                            JOIN users u ON u.user_id = s.user_id";

    public function findFull(int $id): ?array
    {
        return $this->fetchOne(self::SELECT . " WHERE s.student_id = ?", [$id]);
    }

    public function findByUser(int $userId): ?array
    {
        return $this->fetchOne(self::SELECT . " WHERE s.user_id = ?", [$userId]);
    }

    public function findByNumber(string $no): ?array
    {
        return $this->fetchOne(self::SELECT . " WHERE s.student_no = ?", [$no]);
    }

    public function numberTaken(string $no, int $exceptId = 0): bool
    {
        return (bool) $this->scalar("SELECT COUNT(*) FROM students WHERE student_no = ? AND student_id <> ?", [$no, $exceptId]);
    }

    /** @return array{0:string,1:array} */
    private function where(array $f): array
    {
        $cond = ['1=1'];
        $params = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $cond[] = "(s.student_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR CONCAT(s.last_name, ', ', s.first_name) LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (!empty($f['course_id'])) {
            $cond[] = 's.course_id = ?';
            $params[] = (int) $f['course_id'];
        }
        if (!empty($f['year_level'])) {
            $cond[] = 's.year_level = ?';
            $params[] = (int) $f['year_level'];
        }
        if (in_array($f['status'] ?? '', ['active', 'inactive'], true)) {
            $cond[] = 'u.status = ?';
            $params[] = $f['status'];
        }
        return [' WHERE ' . implode(' AND ', $cond), $params];
    }

    public function countFiltered(array $f): int
    {
        [$where, $params] = $this->where($f);
        return (int) $this->scalar("SELECT COUNT(*) FROM students s JOIN users u ON u.user_id = s.user_id $where", $params);
    }

    public function page(array $f, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($f);
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        return $this->fetchAll(self::SELECT . $where . " ORDER BY s.last_name, s.first_name LIMIT $limit OFFSET $offset", $params);
    }

    /** Quick search for the payment counter (by number or name), max 15. */
    public function search(string $q): array
    {
        if (trim($q) === '') {
            return [];
        }
        [$where, $params] = $this->where(['q' => $q]);
        return $this->fetchAll(self::SELECT . $where . " ORDER BY s.last_name, s.first_name LIMIT 15", $params);
    }

    /** Students matching course/year (for bulk fee assessment). Active accounts only. */
    public function idsFor(?int $courseId, ?int $yearLevel): array
    {
        $f = ['course_id' => $courseId, 'year_level' => $yearLevel, 'status' => 'active'];
        [$where, $params] = $this->where($f);
        return array_map('intval', array_column(
            $this->fetchAll("SELECT s.student_id FROM students s JOIN users u ON u.user_id = s.user_id $where", $params),
            'student_id'
        ));
    }

    public function hasTransactions(int $id): bool
    {
        return (bool) $this->scalar(
            "SELECT (SELECT COUNT(*) FROM charges WHERE student_id = ?) + (SELECT COUNT(*) FROM payments WHERE student_id = ?) + (SELECT COUNT(*) FROM clearances WHERE student_id = ?)",
            [$id, $id, $id]
        );
    }

    public function total(): int
    {
        return (int) $this->scalar("SELECT COUNT(*) FROM students s JOIN users u ON u.user_id = s.user_id WHERE u.status = 'active'");
    }
}
