<?php

namespace App\Entity;

use App\Enum\StatutOffre;
use App\Enum\TypeContrat;
use App\Repository\OffreRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OffreRepository::class)]
#[ORM\Index(name: 'idx_offre_recherche', columns: ['statut', 'date_expiration'])]
#[ORM\Index(name: 'idx_offre_ville', columns: ['ville'])]
#[ORM\HasLifecycleCallbacks]
#[Assert\Expression(
    'this.getSalaireMin() === null or this.getSalaireMax() === null or this.getSalaireMax() >= this.getSalaireMin()',
    message: 'Le salaire maximum doit être supérieur ou égal au salaire minimum.',
)]
class Offre
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 5, max: 150)]
    private ?string $titre = null;

    #[ORM\Column(length: 180)]
    private ?string $slug = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 50, minMessage: 'Décrivez le poste en au moins {{ limit }} caractères.')]
    private ?string $description = null;

    #[ORM\Column(length: 20, enumType: TypeContrat::class)]
    #[Assert\NotNull]
    private ?TypeContrat $typeContrat = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    private ?string $ville = null;

    /** Salaire mensuel brut, en dinars (TND). */
    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    private ?int $salaireMin = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive]
    private ?int $salaireMax = null;

    /** Années d'expérience requises. */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $experienceRequise = 0;

    #[ORM\Column]
    private bool $teletravail = false;

    #[ORM\Column(length: 20, enumType: StatutOffre::class)]
    private StatutOffre $statut = StatutOffre::BROUILLON;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $datePublication = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $dateExpiration = null;

    #[ORM\Column]
    private int $nbVues = 0;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    #[ORM\ManyToOne(inversedBy: 'offres')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Entreprise $entreprise = null;

    #[ORM\ManyToOne(inversedBy: 'offres')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Recruteur $auteur = null;

    #[ORM\ManyToOne(inversedBy: 'offres')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez une catégorie.')]
    private ?Categorie $categorie = null;

    /** @var Collection<int, Competence> */
    #[ORM\ManyToMany(targetEntity: Competence::class)]
    #[ORM\JoinTable(name: 'offre_competence')]
    private Collection $competences;

    /** @var Collection<int, Candidature> */
    #[ORM\OneToMany(targetEntity: Candidature::class, mappedBy: 'offre', cascade: ['remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['datePostulation' => 'DESC'])]
    private Collection $candidatures;

    /** @var Collection<int, Favori> */
    #[ORM\OneToMany(targetEntity: Favori::class, mappedBy: 'offre', cascade: ['remove'], orphanRemoval: true)]
    private Collection $favoris;

    /** @var Collection<int, Signalement> */
    #[ORM\OneToMany(targetEntity: Signalement::class, mappedBy: 'offre', cascade: ['remove'], orphanRemoval: true)]
    private Collection $signalements;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->dateExpiration = new \DateTimeImmutable('+30 days');
        $this->competences = new ArrayCollection();
        $this->candidatures = new ArrayCollection();
        $this->favoris = new ArrayCollection();
        $this->signalements = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    // ---------------------------------------------------------------
    // Méthodes métier
    // ---------------------------------------------------------------

    public function publier(): void
    {
        if (StatutOffre::ARCHIVEE === $this->statut) {
            throw new \DomainException('Une offre archivée ne peut pas être republiée.');
        }
        if ($this->estExpiree()) {
            throw new \DomainException('Repoussez la date limite avant de publier l\'offre.');
        }
        $this->statut = StatutOffre::PUBLIEE;
        $this->datePublication ??= new \DateTimeImmutable();
    }

    public function archiver(): void
    {
        $this->statut = StatutOffre::ARCHIVEE;
    }

    public function estExpiree(): bool
    {
        return null !== $this->dateExpiration
            && $this->dateExpiration < new \DateTimeImmutable('today');
    }

    /** Une offre est ouverte si elle est publiée et que sa date limite n'est pas passée. */
    public function estOuverte(): bool
    {
        return StatutOffre::PUBLIEE === $this->statut && !$this->estExpiree();
    }

    /** Statut affiché : une offre publiée dont la date est passée apparaît « expirée ». */
    public function getStatutEffectif(): StatutOffre
    {
        return StatutOffre::PUBLIEE === $this->statut && $this->estExpiree()
            ? StatutOffre::EXPIREE
            : $this->statut;
    }

    public function incrementerVues(): void
    {
        ++$this->nbVues;
    }

    public function getNbCandidatures(): int
    {
        return $this->candidatures->count();
    }

    public function getFourchetteSalaire(): ?string
    {
        $fmt = static fn (int $v): string => number_format($v, 0, ',', ' ');

        return match (true) {
            null !== $this->salaireMin && null !== $this->salaireMax => $fmt($this->salaireMin).' – '.$fmt($this->salaireMax).' TND',
            null !== $this->salaireMin => 'À partir de '.$fmt($this->salaireMin).' TND',
            null !== $this->salaireMax => 'Jusqu\'à '.$fmt($this->salaireMax).' TND',
            default => null,
        };
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getTypeContrat(): ?TypeContrat
    {
        return $this->typeContrat;
    }

    public function setTypeContrat(TypeContrat $typeContrat): static
    {
        $this->typeContrat = $typeContrat;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getSalaireMin(): ?int
    {
        return $this->salaireMin;
    }

    public function setSalaireMin(?int $salaireMin): static
    {
        $this->salaireMin = $salaireMin;

        return $this;
    }

    public function getSalaireMax(): ?int
    {
        return $this->salaireMax;
    }

    public function setSalaireMax(?int $salaireMax): static
    {
        $this->salaireMax = $salaireMax;

        return $this;
    }

    public function getExperienceRequise(): int
    {
        return $this->experienceRequise;
    }

    public function setExperienceRequise(int $experienceRequise): static
    {
        $this->experienceRequise = $experienceRequise;

        return $this;
    }

    public function isTeletravail(): bool
    {
        return $this->teletravail;
    }

    public function setTeletravail(bool $teletravail): static
    {
        $this->teletravail = $teletravail;

        return $this;
    }

    public function getStatut(): StatutOffre
    {
        return $this->statut;
    }

    public function setStatut(StatutOffre $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDatePublication(): ?\DateTimeImmutable
    {
        return $this->datePublication;
    }

    public function setDatePublication(?\DateTimeImmutable $datePublication): static
    {
        $this->datePublication = $datePublication;

        return $this;
    }

    public function getDateExpiration(): ?\DateTimeImmutable
    {
        return $this->dateExpiration;
    }

    public function setDateExpiration(?\DateTimeImmutable $dateExpiration): static
    {
        $this->dateExpiration = $dateExpiration;

        return $this;
    }

    public function getNbVues(): int
    {
        return $this->nbVues;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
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

    public function getAuteur(): ?Recruteur
    {
        return $this->auteur;
    }

    public function setAuteur(?Recruteur $auteur): static
    {
        $this->auteur = $auteur;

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

    /** @return Collection<int, Competence> */
    public function getCompetences(): Collection
    {
        return $this->competences;
    }

    public function addCompetence(Competence $competence): static
    {
        if (!$this->competences->contains($competence)) {
            $this->competences->add($competence);
        }

        return $this;
    }

    public function removeCompetence(Competence $competence): static
    {
        $this->competences->removeElement($competence);

        return $this;
    }

    /** @return Collection<int, Candidature> */
    public function getCandidatures(): Collection
    {
        return $this->candidatures;
    }

    public function addCandidature(Candidature $candidature): static
    {
        if (!$this->candidatures->contains($candidature)) {
            $this->candidatures->add($candidature);
            $candidature->setOffre($this);
        }

        return $this;
    }

    /** @return Collection<int, Favori> */
    public function getFavoris(): Collection
    {
        return $this->favoris;
    }

    /** @return Collection<int, Signalement> */
    public function getSignalements(): Collection
    {
        return $this->signalements;
    }

    public function __toString(): string
    {
        return (string) $this->titre;
    }
}
