<?php

namespace App\Services\Sepa;

/**
 * The finished SEPA file together with the debits it contains.
 */
final readonly class SepaDocument
{
    /**
     * @param  array<int, DirectDebit>  $debits
     */
    public function __construct(
        public string $xml,
        public array $debits,
        public float $totalAmount,
    ) {}

    public function transactionCount(): int
    {
        return count($this->debits);
    }
}
