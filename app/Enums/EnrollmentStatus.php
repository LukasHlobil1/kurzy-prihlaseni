<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Enrolled = 'enrolled';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Enrolled => 'Přihlášen',
            self::Cancelled => 'Zrušeno',
            self::Completed => 'Dokončeno',
        };
    }

    /**
     * Stavy, které obsazují místo v kurzu (tzv. aktivní přihlášky).
     * Zrušená přihláška místo uvolňuje.
     *
     * @return list<self>
     */
    public static function occupying(): array
    {
        return [self::Enrolled, self::Completed];
    }

    /** @return list<string> */
    public static function occupyingValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::occupying());
    }

    public function occupiesSeat(): bool
    {
        return in_array($this, self::occupying(), true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
