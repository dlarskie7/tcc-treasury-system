<?php
declare(strict_types=1);

namespace App\Core;

/**
 * The incoming HTTP request: method, path (relative to the app's folder), GET/POST data.
 * Nothing here trusts the browser — controllers must still validate every value.
 */
final class Request
{
    private string $method;
    private string $path;
    private string $basePath;
    private array $query;
    private array $post;

    public function __construct(?array $server = null, ?array $get = null, ?array $post = null)
    {
        $server ??= $_SERVER;
        $this->query = $get ?? $_GET;
        $this->post  = $post ?? $_POST;
        $this->method = strtoupper($server['REQUEST_METHOD'] ?? 'GET');

        // The app can live in a sub-folder (localhost/grading-system/) or at a domain root.
        $script = $server['SCRIPT_NAME'] ?? '/index.php';
        $dir = str_replace('\\', '/', dirname($script));
        $this->basePath = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');

        $uriPath = (string) parse_url($server['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uriPath = rawurldecode($uriPath);
        if ($this->basePath !== '' && strncmp($uriPath, $this->basePath, strlen($this->basePath)) === 0) {
            $uriPath = substr($uriPath, strlen($this->basePath));
        }
        // "admin/students.php" and "admin/students" are the same route (old bookmarks keep working).
        $path = trim($uriPath, '/');
        if (str_ends_with($path, '.php')) {
            $path = substr($path, 0, -4);
        }
        if ($path === 'index') {
            $path = '';
        }
        $this->path = $path;
        $this->ip = $server['REMOTE_ADDR'] ?? 'unknown';
    }

    private string $ip;

    public function method(): string   { return $this->method; }
    public function path(): string     { return $this->path; }
    public function basePath(): string { return $this->basePath; }
    public function ip(): string       { return $this->ip; }
    public function isPost(): bool     { return $this->method === 'POST'; }

    /** A value from the query string (?a=b), or $default. */
    public function query(string $key, $default = null)
    {
        return $this->query[$key] ?? $default;
    }

    /** A value from the POST body, or $default. */
    public function post(string $key, $default = null)
    {
        return $this->post[$key] ?? $default;
    }

    /** POST value first, then query string. */
    public function input(string $key, $default = null)
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function allPost(): array  { return $this->post; }
    public function allQuery(): array { return $this->query; }

    /** A whole-number input, or $default when missing / not digits. */
    public function int(string $key, int $default = 0): int
    {
        $v = $this->input($key);
        return (is_string($v) && ctype_digit($v)) ? (int) $v : (is_int($v) ? $v : $default);
    }

    /** Trimmed string input ('' when missing or not a scalar). */
    public function string(string $key, string $default = ''): string
    {
        $v = $this->input($key);
        return is_scalar($v) ? trim((string) $v) : $default;
    }

    /** An array input (e.g. grade[12]=1.75), or []. */
    public function array(string $key): array
    {
        $v = $this->input($key);
        return is_array($v) ? $v : [];
    }
}
