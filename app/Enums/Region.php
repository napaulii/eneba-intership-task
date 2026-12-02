<?php

namespace App\Enums;

enum Region: string
{
    case Global = 'Global';
    case Europe = 'Europe';
    case NorthAmerica = 'North America';
    case UnitedKingdom = 'United Kingdom';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
