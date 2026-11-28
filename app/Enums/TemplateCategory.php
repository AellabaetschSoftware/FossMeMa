<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TemplateCategory: string
{
    use HasOptions;

    case Welcome = 'welcome';
    case Exit = 'exit';
    case Reminder = 'reminder';
    case General = 'general';
    case Billing = 'billing';

    public function label(): string
    {
        return match ($this) {
            self::Welcome => 'Willkommen',
            self::Exit => 'Austritt',
            self::Reminder => 'Mahnung',
            self::General => 'Allgemein',
            self::Billing => 'Abrechnung',
        };
    }
}
