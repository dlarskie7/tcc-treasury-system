<?php
declare(strict_types=1);

namespace App\Core;

use App\Domain\Role;
use App\Models\ActivityLog;
use App\Models\User;

/**
 * Authentication: logging in/out and "who is the current user?".
 * The session only stores the user's id; the role and status are re-read from the database on every request,
 * so a deactivated account loses access immediately.
 */
final class Auth
{
    private const MAX_FAILED = 5;       // failed attempts within …
    private const LOCK_WINDOW = 900;    // … 15 minutes lock the account for the rest of that window

    private User $users;
    private ?array $cachedUser = null;
    private bool $loaded = false;

    public function __construct(?User $users = null)
    {
        $this->users = $users ?? new User();
    }

    /** @return array{ok:bool, error:string, role:?Role} */
    public function attempt(string $username, string $password, string $ip): array
    {
        if ($username === '' || $password === '') {
            return ['ok' => false, 'error' => 'Please enter both username and password.', 'role' => null];
        }

        $user = $this->users->findByUsername($username);
        if (!$user) {
            return ['ok' => false, 'error' => 'Invalid username or password.', 'role' => null];
        }
        if ($this->users->recentFailures((int) $user['user_id'], self::LOCK_WINDOW) >= self::MAX_FAILED) {
            return ['ok' => false, 'error' => 'Too many failed attempts. Please wait 15 minutes and try again.', 'role' => null];
        }
        if (!password_verify($password, $user['password_hash'])) {
            $this->users->recordLogin((int) $user['user_id'], $ip, 'failed');
            return ['ok' => false, 'error' => 'Invalid username or password.', 'role' => null];
        }
        if ($user['status'] !== 'active') {
            return ['ok' => false, 'error' => 'This account has been deactivated. Please contact the administrator.', 'role' => null];
        }

        Session::regenerate();
        Session::set('user_id', (int) $user['user_id']);
        Session::set('last_activity', time());
        $this->loaded = false;

        $this->users->recordLogin((int) $user['user_id'], $ip, 'success');
        (new ActivityLog())->record((int) $user['user_id'], 'login', null, $ip);

        return ['ok' => true, 'error' => '', 'role' => Role::from($user['role'])];
    }

    public function logout(string $ip): void
    {
        $id = Session::get('user_id');
        if ($id) {
            (new ActivityLog())->record((int) $id, 'logout', null, $ip);
        }
        Session::destroy();
        $this->cachedUser = null;
        $this->loaded = false;
    }

    /** The logged-in, still-active user row, or null. */
    public function user(): ?array
    {
        if (!$this->loaded) {
            $this->loaded = true;
            $id = Session::get('user_id');
            $row = $id ? $this->users->find((int) $id) : null;
            $this->cachedUser = ($row && $row['status'] === 'active') ? $row : null;
        }
        return $this->cachedUser;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): int
    {
        return (int) ($this->user()['user_id'] ?? 0);
    }

    public function role(): ?Role
    {
        $user = $this->user();
        return $user ? Role::tryFrom($user['role']) : null;
    }

    /** Logs the user out after SESSION_TIMEOUT seconds without activity; true when this request timed out. */
    public function enforceTimeout(): bool
    {
        $last = Session::get('last_activity');
        if ($last !== null && (time() - (int) $last) > SESSION_TIMEOUT) {
            Session::destroy();
            $this->cachedUser = null;
            $this->loaded = false;
            return true;
        }
        if (Session::get('user_id')) {
            Session::set('last_activity', time());
        }
        return false;
    }
}
