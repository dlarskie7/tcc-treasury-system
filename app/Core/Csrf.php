<?php
declare(strict_types=1);

namespace App\Core;

/** CSRF protection: one random token per session, required on every POST form. */
final class Csrf
{
    public static function token(): string
    {
        if (!Session::get('_csrf')) {
            Session::set('_csrf', bin2hex(random_bytes(32)));
        }
        return (string) Session::get('_csrf');
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function verify(Request $request): bool
    {
        $sent = $request->post('csrf_token', '');
        return is_string($sent) && $sent !== '' && hash_equals(self::token(), $sent);
    }
}
