<?php

namespace App\Enum;

enum TypeContrat: string
{
    case CDI = 'cdi';
    case CDD = 'cdd';
    case STAGE = 'stage';
    case ALTERNANCE = 'alternance';
    case FREELANCE = 'freelance';
    case INTERIM = 'interim';

    public function label(): string
    {
        return match ($this) {
            self::CDI => 'CDI',
            self::CDD => 'CDD',
            self::STAGE => 'Stage',
            self::ALTERNANCE => 'Alternance',
            self::FREELANCE => 'Freelance',
            self::INTERIM => 'Intérim',
        };
    }
}
