<?php

namespace App\Entity;

use App\Repository\AdministrateurRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AdministrateurRepository::class)]
class Administrateur extends User
{
    #[ORM\Column]
    private int $niveauAcces = 1;

    public function getRolePrincipal(): string
    {
        return 'ROLE_ADMIN';
    }

    public function getTypeLibelle(): string
    {
        return 'Administrateur';
    }

    public function bloquerUtilisateur(User $user): void
    {
        if ($user === $this) {
            throw new \DomainException('Vous ne pouvez pas bloquer votre propre compte.');
        }
        $user->setIsActive(false);
    }

    public function modererOffre(Offre $offre): void
    {
        $offre->archiver();
    }

    public function getNiveauAcces(): int
    {
        return $this->niveauAcces;
    }

    public function setNiveauAcces(int $niveauAcces): static
    {
        $this->niveauAcces = $niveauAcces;

        return $this;
    }
}
