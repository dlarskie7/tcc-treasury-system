<?php
declare(strict_types=1);

namespace App\Models;

/** The audit trail: who did what, when, and from which IP address. */
final class ActivityLog extends Model
{
    protected string $table = 'activity_logs';
    protected string $primaryKey = 'log_id';
    protected array $fillable = ['user_id', 'action', 'details', 'ip_address'];

    public function record(int $userId, string $action, ?string $details, string $ip): void
    {
        if ($userId <= 0) {
            return;
        }
        $this->create(['user_id' => $userId, 'action' => $action, 'details' => $details, 'ip_address' => $ip]);
    }

    /** @return array{0:string,1:array} */
    private function where(array $f): array
    {
        $cond = ['1=1'];
        $params = [];
        if (in_array($f['role'] ?? '', ['admin', 'treasury', 'student'], true)) {
            $cond[] = 'u.role = ?';
            $params[] = $f['role'];
        }
        if (($f['action'] ?? '') !== '') {
            $cond[] = 'al.action = ?';
            $params[] = $f['action'];
        }
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $cond[] = '(u.username LIKE ? OR u.full_name LIKE ? OR REPLACE(al.action, \'_\', \' \') LIKE ? OR al.details LIKE ? OR al.ip_address LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($f['from'] ?? ''))) {
            $cond[] = 'al.created_at >= ?';
            $params[] = $f['from'] . ' 00:00:00';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($f['to'] ?? ''))) {
            $cond[] = 'al.created_at <= ?';
            $params[] = $f['to'] . ' 23:59:59';
        }
        return ['WHERE ' . implode(' AND ', $cond), $params];
    }

    public function countFiltered(array $filters): int
    {
        [$where, $params] = $this->where($filters);
        return (int) $this->scalar("SELECT COUNT(*) FROM activity_logs al JOIN users u ON u.user_id = al.user_id $where", $params);
    }

    public function page(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->where($filters);
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        return $this->fetchAll(
            "SELECT al.*, u.username, u.full_name, u.role
             FROM activity_logs al JOIN users u ON u.user_id = al.user_id
             $where ORDER BY al.created_at DESC, al.log_id DESC LIMIT $limit OFFSET $offset",
            $params
        );
    }

    /** @return string[] */
    public function distinctActions(): array
    {
        return array_column($this->fetchAll("SELECT DISTINCT action FROM activity_logs ORDER BY action"), 'action');
    }

    public function recent(int $limit = 8): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll(
            "SELECT al.*, u.username, u.full_name, u.role FROM activity_logs al JOIN users u ON u.user_id = al.user_id
             WHERE al.action NOT IN ('login','logout') ORDER BY al.created_at DESC, al.log_id DESC LIMIT $limit"
        );
    }
}
