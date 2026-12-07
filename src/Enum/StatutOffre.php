<?php

namespace App\Enum;

enum StatutOffre: string
{
    case BROUILLON = 'brouillon';
    case PUBLIEE = 'publiee';
    case EXPIREE = 'expiree';
    case ARCHIVEE = 'archivee';

    public function label(): string
    {
        return match ($this) {
            self::BROUILLON => 'Brouillon',
            self::PUBLIEE => 'Publiée',
            self::EXPIREE => 'Expirée',
            self::ARCHIVEE => 'Archivée',
        };
    }

    /** Variante de badge du design system (voir assets/styles/app.css). */
    public function badge(): string
    {
        return match ($this) {
            self::BROUILLON => 'neutral',
            self::PUBLIEE => 'success',
            self::EXPIREE => 'warning',
            self::ARCHIVEE => 'muted',
        };
    }
}
