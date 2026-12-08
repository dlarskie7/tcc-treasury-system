<?php
declare(strict_types=1);

namespace App\Models;

/** Announcements from the Admin or the Treasury Office (e.g. payment deadlines). */
final class Announcement extends Model
{
    public const AUDIENCES = ['all' => 'Everyone', 'students' => 'Students', 'treasury' => 'Treasury Personnel'];

    protected string $table = 'announcements';
    protected string $primaryKey = 'announcement_id';
    protected array $fillable = ['title', 'body', 'audience', 'posted_by'];

    public function allWithAuthor(): array
    {
        return $this->fetchAll(
            "SELECT a.*, u.full_name AS author, u.role AS author_role FROM announcements a JOIN users u ON u.user_id = a.posted_by ORDER BY a.created_at DESC"
        );
    }

    /** Latest announcements a role may see. */
    public function forRole(string $role, int $limit = 5): array
    {
        $limit = max(1, $limit);
        $audiences = match ($role) {
            'student' => ['all', 'students'],
            'treasury' => ['all', 'treasury'],
            default => ['all', 'students', 'treasury'],
        };
        $marks = implode(',', array_fill(0, count($audiences), '?'));
        return $this->fetchAll(
            "SELECT a.*, u.full_name AS author FROM announcements a JOIN users u ON u.user_id = a.posted_by
             WHERE a.audience IN ($marks) ORDER BY a.created_at DESC LIMIT $limit",
            $audiences
        );
    }
}
