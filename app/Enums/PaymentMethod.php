<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case DirectDebit = 'direct_debit';
    case BankTransfer = 'bank_transfer';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::DirectDebit => 'Lastschrift',
            self::BankTransfer => 'Überweisung',
            self::Cash => 'Bar',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $method): array => [$method->value => $method->label()])->all();
    }
}
