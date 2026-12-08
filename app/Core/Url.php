<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Builds URLs that work wherever the app is installed
 * (localhost/grading-system/ on XAMPP, or the root of a domain on a live server).
 */
final class Url
{
    private static string $base = '';

    public static function setBase(string $base): void
    {
        self::$base = rtrim($base, '/');
    }

    /** url('admin/colleges') -> "/grading-system/admin/colleges"; url('') -> "/grading-system/" */
    public static function to(string $path = ''): string
    {
        return self::$base . '/' . ltrim($path, '/');
    }
}
