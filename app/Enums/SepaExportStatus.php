<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SepaExportStatus: string
{
    use HasOptions;

    case Created = 'created';
    case Downloaded = 'downloaded';
    case Submitted = 'submitted';
    case Processed = 'processed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Erstellt',
            self::Downloaded => 'Heruntergeladen',
            self::Submitted => 'Eingereicht',
            self::Processed => 'Verarbeitet',
            self::Rejected => 'Abgelehnt',
        };
    }

    /**
     * The states an export can be moved to from this one.
     *
     * @return array<int, self>
     */
    public function nextStates(): array
    {
        return match ($this) {
            self::Created => [self::Downloaded, self::Submitted],
            self::Downloaded => [self::Submitted],
            self::Submitted => [self::Processed, self::Rejected],
            self::Processed, self::Rejected => [],
        };
    }

    public function canChangeTo(self $next): bool
    {
        return in_array($next, $this->nextStates(), true);
    }
}
