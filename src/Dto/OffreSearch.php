<?php

namespace App\Dto;

use App\Entity\Categorie;
use App\Enum\TypeContrat;
use Symfony\Component\Validator\Constraints as Assert;

/** Critères de recherche d'offres (formulaire GET, sans persistance). */
final class OffreSearch
{
    public const TRIS = ['Plus récentes' => 'recent', 'Salaire le plus élevé' => 'salaire', 'Date limite proche' => 'expiration'];

    #[Assert\Length(max: 100)]
    public ?string $q = null;

    #[Assert\Length(max: 100)]
    public ?string $ville = null;

    public ?Categorie $categorie = null;

    public ?TypeContrat $typeContrat = null;

    #[Assert\PositiveOrZero]
    public ?int $salaireMin = null;

    #[Assert\PositiveOrZero]
    public ?int $experienceMax = null;

    public bool $teletravail = false;

    #[Assert\Choice(choices: self::TRIS)]
    public string $tri = 'recent';

    public function estVide(): bool
    {
        return null === $this->q && null === $this->ville && null === $this->categorie
            && null === $this->typeContrat && null === $this->salaireMin
            && null === $this->experienceMax && !$this->teletravail;
    }
}
