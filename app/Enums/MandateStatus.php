<?php

namespace App\Enums;

enum MandateStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Unvollständig / nicht freigegeben',
            self::Active => 'Geprüft / aktiv',
            self::Revoked => 'Widerrufen',
        };
    }
}
