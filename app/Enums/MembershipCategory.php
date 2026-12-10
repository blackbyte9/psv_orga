<?php

namespace App\Enums;

enum MembershipCategory: string
{
    case ActiveYouth = 'active_youth';
    case ActiveAdult = 'active_adult';
    case PassiveYouth = 'passive_youth';
    case PassiveAdult = 'passive_adult';
    case Supporting = 'supporting';
    case Honorary = 'honorary';

    public function label(): string
    {
        return match ($this) {
            self::ActiveYouth => 'Aktiv – Kinder/Jugendliche',
            self::ActiveAdult => 'Aktiv – Erwachsene',
            self::PassiveYouth => 'Passiv – Jugendliche',
            self::PassiveAdult => 'Passiv – Erwachsene',
            self::Supporting => 'Fördermitglied',
            self::Honorary => 'Ehrenmitglied',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
