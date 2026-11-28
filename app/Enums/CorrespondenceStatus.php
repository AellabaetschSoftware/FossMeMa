<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CorrespondenceStatus: string
{
    use HasOptions;

    case Draft = 'draft';
    case Processing = 'processing';
    case Sent = 'sent';
    case PartiallySent = 'partially_sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Entwurf',
            self::Processing => 'Wird verarbeitet',
            self::Sent => 'Versendet',
            self::PartiallySent => 'Teilweise versendet',
            self::Failed => 'Fehlgeschlagen',
        };
    }

    /**
     * Color of the badge (see the `x-badge` component).
     */
    public function badgeColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Processing => 'yellow',
            self::Sent => 'green',
            self::PartiallySent => 'orange',
            self::Failed => 'red',
        };
    }

    /**
     * The status after a send run: everything went through, nothing did, or only some recipients.
     */
    public static function forResults(int $sent, int $failed): self
    {
        return match (true) {
            $failed === 0 => self::Sent,
            $sent === 0 => self::Failed,
            default => self::PartiallySent,
        };
    }
}
