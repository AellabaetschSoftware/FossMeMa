<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum BillingRunStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Preview = 'preview';
    case Confirmed = 'confirmed';
    case Executed = 'executed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::Preview => 'Vorschau',
            self::Confirmed => 'Bestätigt',
            self::Executed => 'Ausgeführt',
            self::Cancelled => 'Storniert',
        };
    }

    /**
     * Color of the badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Preview => 'yellow',
            self::Confirmed => 'blue',
            self::Executed => 'green',
            self::Cancelled => 'red',
        };
    }

    /**
     * The steps of a billing run in the order it goes through them (a cancelled run is outside of this path).
     *
     * @return array<int, self>
     */
    public static function steps(): array
    {
        return [self::Draft, self::Preview, self::Confirmed, self::Executed];
    }

    /**
     * Position in the path of steps, or null for a cancelled run.
     */
    public function stepNumber(): ?int
    {
        $position = array_search($this, self::steps(), true);

        return $position === false ? null : $position + 1;
    }

    /**
     * Executed and cancelled runs cannot change anymore.
     */
    public function isFinished(): bool
    {
        return $this === self::Executed || $this === self::Cancelled;
    }
}
