<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Thin wrapper around PHP sessions: values, one-time (flash) messages,
 * old form input, and the CSRF token.
 */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Read a value once, then remove it. */
    public static function pull(string $key, $default = null)
    {
        $v = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);
        return $v;
    }

    /** New session id after login (prevents session fixation). */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    // ---- flash messages (shown once, usually after a redirect) ----

    public static function flash(string $message, string $type = 'success'): void
    {
        $_SESSION['_flash'] = ['message' => $message, 'type' => $type];
    }

    /** @return array{message:string,type:string}|null */
    public static function takeFlash(): ?array
    {
        return self::pull('_flash');
    }

    // ---- old input (so a form keeps what the user typed after a validation error) ----

    public static function flashInput(array $input): void
    {
        $_SESSION['_old'] = $input;
    }

    public static function takeOldInput(): array
    {
        return self::pull('_old', []);
    }
}
