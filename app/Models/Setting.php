<?php
declare(strict_types=1);

namespace App\Models;

/** Key/value settings: office details printed on PDFs, and the OR / clearance number series. */
final class Setting extends Model
{
    public const EDITABLE = ['school_name', 'school_address', 'office_name', 'treasurer_name', 'treasurer_title', 'or_prefix'];

    protected string $table = 'settings';
    protected string $primaryKey = 'setting_key';

    private static ?array $cache = null;

    public function allValues(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach ($this->fetchAll("SELECT setting_key, setting_value FROM settings") as $r) {
                self::$cache[$r['setting_key']] = $r['setting_value'];
            }
        }
        return self::$cache;
    }

    public function get(string $key, string $default = ''): string
    {
        return $this->allValues()[$key] ?? $default;
    }

    public function set(string $key, string $value): void
    {
        $this->run(
            "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            [$key, $value]
        );
        self::$cache = null;
    }

    /**
     * Takes the next number of a series and moves the counter on. MUST run inside a transaction:
     * the row lock (FOR UPDATE) makes two cashiers posting at the same moment get different numbers.
     */
    public function takeNext(string $key): int
    {
        $n = (int) ($this->scalar("SELECT setting_value FROM settings WHERE setting_key = ? FOR UPDATE", [$key]) ?? 1);
        $n = max(1, $n);
        $this->run("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [(string) ($n + 1), $key]);
        self::$cache = null;
        return $n;
    }
}
