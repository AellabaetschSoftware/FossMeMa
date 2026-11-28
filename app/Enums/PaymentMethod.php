<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum PaymentMethod: string
{
    use HasOptions;

    case SepaDebit = 'sepa_debit';
    case BankTransfer = 'bank_transfer';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::SepaDebit => 'SEPA-Lastschrift',
            self::BankTransfer => 'Überweisung',
            self::Cash => 'Bar',
        };
    }
}
