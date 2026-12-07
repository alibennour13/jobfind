<?php

namespace App\Enum;

enum StatutCandidature: string
{
    case EN_ATTENTE = 'en_attente';
    case EN_COURS = 'en_cours';
    case ENTRETIEN = 'entretien';
    case ACCEPTEE = 'acceptee';
    case REFUSEE = 'refusee';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::EN_COURS => 'En cours d\'étude',
            self::ENTRETIEN => 'Entretien',
            self::ACCEPTEE => 'Acceptée',
            self::REFUSEE => 'Refusée',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'neutral',
            self::EN_COURS => 'info',
            self::ENTRETIEN => 'primary',
            self::ACCEPTEE => 'success',
            self::REFUSEE => 'danger',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'bi-hourglass-split',
            self::EN_COURS => 'bi-search',
            self::ENTRETIEN => 'bi-calendar-event',
            self::ACCEPTEE => 'bi-check-circle',
            self::REFUSEE => 'bi-x-circle',
        };
    }

    /** Une candidature acceptée ou refusée est clôturée. */
    public function estFinal(): bool
    {
        return \in_array($this, [self::ACCEPTEE, self::REFUSEE], true);
    }
}
