<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Renders PHP templates from app/Views/. A view only displays data it is given;
 * it never queries the database or changes anything.
 */
final class View
{
    private static ?array $old = null;

    /** Renders app/Views/{$template}.php with $data available as local variables. */
    public static function render(string $template, array $data = []): string
    {
        $file = APP_PATH . '/Views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        $render = static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
            return (string) ob_get_clean();
        };
        return $render($file, $data);
    }

    /** A value the user typed before a validation error (read once per request from the session). */
    public static function old(string $key, $default = '')
    {
        if (self::$old === null) {
            self::$old = Session::takeOldInput();
        }
        return self::$old[$key] ?? $default;
    }
}
