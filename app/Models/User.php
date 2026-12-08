<?php
declare(strict_types=1);

namespace App\Models;

/** Login accounts (users table): administrators, treasury personnel and students. */
final class User extends Model
{
    protected string $table = 'users';
    protected string $primaryKey = 'user_id';
    protected array $fillable = ['username', 'password_hash', 'role', 'full_name', 'position', 'email', 'status', 'must_change_password'];

    public function findByUsername(string $username): ?array
    {
        return $this->fetchOne("SELECT * FROM users WHERE username = ?", [$username]);
    }

    public function usernameTaken(string $username, int $exceptId = 0): bool
    {
        return (bool) $this->scalar("SELECT COUNT(*) FROM users WHERE username = ? AND user_id <> ?", [$username, $exceptId]);
    }

    public function createAccount(array $data, string $plainPassword): int
    {
        $data['password_hash'] = password_hash($plainPassword, PASSWORD_DEFAULT);
        return $this->create($data);
    }

    public function setPassword(int $userId, string $plainPassword, bool $mustChange = false): void
    {
        $this->run(
            "UPDATE users SET password_hash = ?, must_change_password = ? WHERE user_id = ?",
            [password_hash($plainPassword, PASSWORD_DEFAULT), $mustChange ? 1 : 0, $userId]
        );
    }

    /** Flips active <-> inactive; returns the new status (null if not found). */
    public function toggleStatus(int $userId): ?string
    {
        $current = $this->scalar("SELECT status FROM users WHERE user_id = ?", [$userId]);
        if ($current === null) {
            return null;
        }
        $new = $current === 'active' ? 'inactive' : 'active';
        $this->run("UPDATE users SET status = ? WHERE user_id = ?", [$new, $userId]);
        return $new;
    }

    public function recordLogin(int $userId, string $ip, string $status): void
    {
        $this->run("INSERT INTO login_logs (user_id, ip_address, status) VALUES (?, ?, ?)", [$userId, $ip, $status]);
        if ($status === 'success') {
            $this->run("UPDATE users SET last_login_at = NOW() WHERE user_id = ?", [$userId]);
        }
    }

    /** Failed logins since the last successful one, within the last $seconds. */
    public function recentFailures(int $userId, int $seconds): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM login_logs
             WHERE user_id = ? AND status = 'failed' AND created_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)
               AND created_at > COALESCE((SELECT MAX(created_at) FROM login_logs WHERE user_id = ? AND status = 'success'), '1970-01-01')",
            [$userId, $seconds, $userId]
        );
    }

    /** Admin + treasury accounts. */
    public function staff(): array
    {
        return $this->fetchAll(
            "SELECT u.*, (SELECT COUNT(*) FROM payments p WHERE p.received_by = u.user_id AND p.status = 'posted') AS receipts
             FROM users u WHERE u.role IN ('admin','treasury') ORDER BY u.role, u.full_name"
        );
    }

    public function findStaff(int $id): ?array
    {
        return $this->fetchOne("SELECT * FROM users WHERE user_id = ? AND role IN ('admin','treasury')", [$id]);
    }

    public function countByRole(string $role, bool $activeOnly = true): int
    {
        return (int) $this->scalar(
            "SELECT COUNT(*) FROM users WHERE role = ?" . ($activeOnly ? " AND status = 'active'" : ''),
            [$role]
        );
    }

    /** user_ids of active accounts of these roles. @return int[] */
    public function activeIdsByRoles(array $roles): array
    {
        if (!$roles) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($roles), '?'));
        return array_map('intval', array_column(
            $this->fetchAll("SELECT user_id FROM users WHERE status = 'active' AND role IN ($marks)", array_values($roles)),
            'user_id'
        ));
    }

    public function hasHistory(int $userId): bool
    {
        return (bool) $this->scalar(
            "SELECT (SELECT COUNT(*) FROM payments WHERE received_by = ?) + (SELECT COUNT(*) FROM charges WHERE created_by = ?)
                  + (SELECT COUNT(*) FROM activity_logs WHERE user_id = ? AND action NOT IN ('login','logout'))",
            [$userId, $userId, $userId]
        );
    }
}
