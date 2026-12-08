<?php
declare(strict_types=1);

namespace App\Domain;

/** The kinds of user. The backed value is what is stored in users.role. */
enum Role: string
{
    case Admin = 'admin';
    case Treasury = 'treasury';
    case Student = 'student';

    /** Route a user of this role lands on after login. */
    public function home(): string
    {
        return $this->value . '/dashboard';
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Treasury => 'Treasury Personnel',
            self::Student => 'Student',
        };
    }
}
