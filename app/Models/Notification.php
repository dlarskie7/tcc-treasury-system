<?php
declare(strict_types=1);

namespace App\Models;

/** In-app notifications (the bell): e.g. "Payment received — OR2026-000012". */
final class Notification extends Model
{
    protected string $table = 'notifications';
    protected string $primaryKey = 'notification_id';
    protected array $fillable = ['user_id', 'title', 'body', 'link'];

    public function send(int $userId, string $title, string $body, ?string $link = null): void
    {
        if ($userId > 0) {
            $this->create(['user_id' => $userId, 'title' => mb_substr($title, 0, 150), 'body' => mb_substr($body, 0, 500), 'link' => $link]);
        }
    }

    /** @param int[] $userIds */
    public function sendMany(array $userIds, string $title, string $body, ?string $link = null): void
    {
        foreach (array_unique($userIds) as $id) {
            $this->send((int) $id, $title, $body, $link);
        }
    }

    public function unreadCount(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        return (int) $this->scalar("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0", [$userId]);
    }

    public function listFor(int $userId, int $limit = 50): array
    {
        $limit = max(1, $limit);
        return $this->fetchAll("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, notification_id DESC LIMIT $limit", [$userId]);
    }

    public function findFor(int $id, int $userId): ?array
    {
        return $this->fetchOne("SELECT * FROM notifications WHERE notification_id = ? AND user_id = ?", [$id, $userId]);
    }

    public function markRead(int $id, int $userId): void
    {
        $this->run("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?", [$id, $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $this->run("UPDATE notifications SET is_read = 1 WHERE user_id = ?", [$userId]);
    }
}
