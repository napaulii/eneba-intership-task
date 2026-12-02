<?php

namespace App\Enums;

enum Platform: string
{
    case Steam = 'Steam';
    case Xbox = 'Xbox';
    case PlayStation = 'PlayStation';
    case Nintendo = 'Nintendo Switch';
    case Epic = 'Epic Games';
    case EA = 'EA App';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
