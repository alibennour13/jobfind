<?php

namespace App\Entity;

use App\Enum\TypeContrat;
use App\Repository\AlerteRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AlerteRepository::class)]
class Alerte
{
    public const FREQUENCES = ['Chaque jour' => 'quotidienne', 'Chaque semaine' => 'hebdomadaire'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $motsCles = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $ville = null;

    #[ORM\Column(length: 20, nullable: true, enumType: TypeContrat::class)]
    private ?TypeContrat $typeContrat = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: self::FREQUENCES)]
    private string $frequence = 'quotidienne';

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** Date du dernier envoi : seules les offres publiées depuis sont envoyées. */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dernierEnvoi = null;

    #[ORM\ManyToOne(inversedBy: 'alertes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Candidat $candidat = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Categorie $categorie = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /** Vrai si l'offre répond à tous les critères renseignés de l'alerte. */
    public function correspond(Offre $offre): bool
    {
        if (!$offre->estOuverte()) {
            return false;
        }
        if (null !== $this->categorie && $offre->getCategorie() !== $this->categorie) {
            return false;
        }
        if (null !== $this->typeContrat && $offre->getTypeContrat() !== $this->typeContrat) {
            return false;
        }
        if (null !== $this->ville && 0 !== strcasecmp(trim($this->ville), (string) $offre->getVille())) {
            return false;
        }
        if (null !== $this->motsCles) {
            $texte = mb_strtolower($offre->getTitre().' '.$offre->getDescription());
            foreach (preg_split('/\s+/', mb_strtolower(trim($this->motsCles))) ?: [] as $mot) {
                if ('' !== $mot && !str_contains($texte, $mot)) {
                    return false;
                }
            }
        }

        return true;
    }

    public function estDue(\DateTimeImmutable $maintenant = new \DateTimeImmutable()): bool
    {
        if (!$this->isActive) {
            return false;
        }
        if (null === $this->dernierEnvoi) {
            return true;
        }
        $intervalle = 'hebdomadaire' === $this->frequence ? '+7 days' : '+1 day';

        return $this->dernierEnvoi->modify($intervalle) <= $maintenant;
    }

    public function getResume(): string
    {
        $parts = array_filter([
            $this->motsCles ? '« '.$this->motsCles.' »' : null,
            $this->categorie?->getNom(),
            $this->typeContrat?->label(),
            $this->ville,
        ]);

        return $parts ? implode(' · ', $parts) : 'Toutes les offres';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMotsCles(): ?string
    {
        return $this->motsCles;
    }

    public function setMotsCles(?string $motsCles): static
    {
        $this->motsCles = $motsCles;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(?string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getTypeContrat(): ?TypeContrat
    {
        return $this->typeContrat;
    }

    public function setTypeContrat(?TypeContrat $typeContrat): static
    {
        $this->typeContrat = $typeContrat;

        return $this;
    }

    public function getFrequence(): string
    {
        return $this->frequence;
    }

    public function setFrequence(string $frequence): static
    {
        $this->frequence = $frequence;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getDernierEnvoi(): ?\DateTimeImmutable
    {
        return $this->dernierEnvoi;
    }

    public function setDernierEnvoi(?\DateTimeImmutable $dernierEnvoi): static
    {
        $this->dernierEnvoi = $dernierEnvoi;

        return $this;
    }

    public function getCandidat(): ?Candidat
    {
        return $this->candidat;
    }

    public function setCandidat(?Candidat $candidat): static
    {
        $this->candidat = $candidat;

        return $this;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }
}
