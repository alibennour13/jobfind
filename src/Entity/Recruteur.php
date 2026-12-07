<?php

namespace App\Entity;

use App\Repository\RecruteurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RecruteurRepository::class)]
class Recruteur extends User
{
    #[ORM\Column(length: 100, nullable: true)]
    #[Assert\Length(max: 100)]
    private ?string $poste = null;

    /** Nullable : le recruteur crée ou rejoint son entreprise après l'inscription. */
    #[ORM\ManyToOne(inversedBy: 'recruteurs')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Entreprise $entreprise = null;

    /** @var Collection<int, Offre> */
    #[ORM\OneToMany(targetEntity: Offre::class, mappedBy: 'auteur')]
    private Collection $offres;

    public function __construct()
    {
        parent::__construct();
        $this->offres = new ArrayCollection();
    }

    public function getRolePrincipal(): string
    {
        return 'ROLE_RECRUTEUR';
    }

    public function getTypeLibelle(): string
    {
        return 'Recruteur';
    }

    /** Un recruteur gère toutes les offres de son entreprise. */
    public function peutGerer(Offre $offre): bool
    {
        return null !== $this->entreprise && $offre->getEntreprise() === $this->entreprise;
    }

    public function publierOffre(Offre $offre): void
    {
        if (!$this->peutGerer($offre)) {
            throw new \DomainException('Cette offre n\'appartient pas à votre entreprise.');
        }
        $offre->publier();
    }

    public function getPoste(): ?string
    {
        return $this->poste;
    }

    public function setPoste(?string $poste): static
    {
        $this->poste = $poste;

        return $this;
    }

    public function getEntreprise(): ?Entreprise
    {
        return $this->entreprise;
    }

    public function setEntreprise(?Entreprise $entreprise): static
    {
        $this->entreprise = $entreprise;

        return $this;
    }

    /** @return Collection<int, Offre> */
    public function getOffres(): Collection
    {
        return $this->offres;
    }
}
