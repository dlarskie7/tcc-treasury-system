<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal PSR-4 style autoloader (no Composer needed).
 * Class App\Models\Student  ->  app/Models/Student.php
 */
final class Autoloader
{
    public static function register(string $namespacePrefix, string $baseDir): void
    {
        spl_autoload_register(static function (string $class) use ($namespacePrefix, $baseDir): void {
            if (strncmp($class, $namespacePrefix, strlen($namespacePrefix)) !== 0) {
                return;
            }
            $relative = substr($class, strlen($namespacePrefix));
            $file = $baseDir . '/' . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require $file;
            }
        });
    }
}
