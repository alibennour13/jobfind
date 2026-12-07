<?php

namespace App\Entity;

use App\Repository\CandidatRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CandidatRepository::class)]
class Candidat extends User
{
    #[ORM\Column(length: 120, nullable: true)]
    #[Assert\Length(max: 120)]
    private ?string $titreProfil = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $adresse = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $ville = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    #[Assert\LessThan('-16 years', message: 'Vous devez avoir au moins 16 ans.')]
    private ?\DateTimeImmutable $dateNaissance = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $anneesExperience = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $cvFilename = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 3000)]
    private ?string $resume = null;

    /** @var Collection<int, Competence> */
    #[ORM\ManyToMany(targetEntity: Competence::class)]
    #[ORM\JoinTable(name: 'candidat_competence')]
    private Collection $competences;

    /** @var Collection<int, Experience> */
    #[ORM\OneToMany(targetEntity: Experience::class, mappedBy: 'candidat', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateDebut' => 'DESC'])]
    private Collection $experiences;

    /** @var Collection<int, Formation> */
    #[ORM\OneToMany(targetEntity: Formation::class, mappedBy: 'candidat', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['anneeObtention' => 'DESC'])]
    private Collection $formations;

    /** @var Collection<int, Candidature> */
    #[ORM\OneToMany(targetEntity: Candidature::class, mappedBy: 'candidat', cascade: ['remove'])]
    #[ORM\OrderBy(['datePostulation' => 'DESC'])]
    private Collection $candidatures;

    /** @var Collection<int, Favori> */
    #[ORM\OneToMany(targetEntity: Favori::class, mappedBy: 'candidat', cascade: ['remove'], orphanRemoval: true)]
    private Collection $favoris;

    /** @var Collection<int, Alerte> */
    #[ORM\OneToMany(targetEntity: Alerte::class, mappedBy: 'candidat', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $alertes;

    public function __construct()
    {
        parent::__construct();
        $this->competences = new ArrayCollection();
        $this->experiences = new ArrayCollection();
        $this->formations = new ArrayCollection();
        $this->candidatures = new ArrayCollection();
        $this->favoris = new ArrayCollection();
        $this->alertes = new ArrayCollection();
    }

    public function getRolePrincipal(): string
    {
        return 'ROLE_CANDIDAT';
    }

    public function getTypeLibelle(): string
    {
        return 'Candidat';
    }

    // ---------------------------------------------------------------
    // Méthodes métier
    // ---------------------------------------------------------------

    /**
     * Crée une candidature pour l'offre. La persistance et les notifications
     * sont gérées par App\Service\CandidatureManager.
     */
    public function postuler(Offre $offre, string $lettreMotivation, string $cvFilename): Candidature
    {
        if (!$offre->estOuverte()) {
            throw new \DomainException('Cette offre n\'accepte plus de candidatures.');
        }
        if ($this->aDejaPostule($offre)) {
            throw new \DomainException('Vous avez déjà postulé à cette offre.');
        }

        $candidature = (new Candidature())
            ->setCandidat($this)
            ->setOffre($offre)
            ->setLettreMotivation($lettreMotivation)
            ->setCvFilename($cvFilename);

        $this->candidatures->add($candidature);
        $offre->addCandidature($candidature);

        return $candidature;
    }

    public function aDejaPostule(Offre $offre): bool
    {
        foreach ($this->candidatures as $candidature) {
            if ($candidature->getOffre() === $offre) {
                return true;
            }
        }

        return false;
    }

    public function getFavoriPour(Offre $offre): ?Favori
    {
        foreach ($this->favoris as $favori) {
            if ($favori->getOffre() === $offre) {
                return $favori;
            }
        }

        return null;
    }

    public function estFavori(Offre $offre): bool
    {
        return null !== $this->getFavoriPour($offre);
    }

    public function ajouterFavori(Offre $offre): ?Favori
    {
        if ($this->estFavori($offre)) {
            return null;
        }
        $favori = (new Favori())->setCandidat($this)->setOffre($offre);
        $this->favoris->add($favori);

        return $favori;
    }

    public function retirerFavori(Offre $offre): void
    {
        if ($favori = $this->getFavoriPour($offre)) {
            $this->favoris->removeElement($favori);
        }
    }

    /** Pourcentage de complétion du profil (affiché dans le tableau de bord). */
    public function getCompletionProfil(): int
    {
        $criteres = [
            null !== $this->titreProfil,
            null !== $this->ville,
            null !== $this->getTelephone(),
            null !== $this->cvFilename,
            null !== $this->resume,
            !$this->competences->isEmpty(),
        ];

        return (int) round(100 * \count(array_filter($criteres)) / \count($criteres));
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    public function getTitreProfil(): ?string
    {
        return $this->titreProfil;
    }

    public function setTitreProfil(?string $titreProfil): static
    {
        $this->titreProfil = $titreProfil;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): static
    {
        $this->adresse = $adresse;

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

    public function getDateNaissance(): ?\DateTimeImmutable
    {
        return $this->dateNaissance;
    }

    public function setDateNaissance(?\DateTimeImmutable $dateNaissance): static
    {
        $this->dateNaissance = $dateNaissance;

        return $this;
    }

    public function getAnneesExperience(): int
    {
        return $this->anneesExperience;
    }

    public function setAnneesExperience(int $anneesExperience): static
    {
        $this->anneesExperience = $anneesExperience;

        return $this;
    }

    public function getCvFilename(): ?string
    {
        return $this->cvFilename;
    }

    public function setCvFilename(?string $cvFilename): static
    {
        $this->cvFilename = $cvFilename;

        return $this;
    }

    public function getResume(): ?string
    {
        return $this->resume;
    }

    public function setResume(?string $resume): static
    {
        $this->resume = $resume;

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

    /** @return Collection<int, Experience> */
    public function getExperiences(): Collection
    {
        return $this->experiences;
    }

    public function addExperience(Experience $experience): static
    {
        if (!$this->experiences->contains($experience)) {
            $this->experiences->add($experience);
            $experience->setCandidat($this);
        }

        return $this;
    }

    public function removeExperience(Experience $experience): static
    {
        $this->experiences->removeElement($experience);

        return $this;
    }

    /** @return Collection<int, Formation> */
    public function getFormations(): Collection
    {
        return $this->formations;
    }

    public function addFormation(Formation $formation): static
    {
        if (!$this->formations->contains($formation)) {
            $this->formations->add($formation);
            $formation->setCandidat($this);
        }

        return $this;
    }

    public function removeFormation(Formation $formation): static
    {
        $this->formations->removeElement($formation);

        return $this;
    }

    /** @return Collection<int, Candidature> */
    public function getCandidatures(): Collection
    {
        return $this->candidatures;
    }

    /** @return Collection<int, Favori> */
    public function getFavoris(): Collection
    {
        return $this->favoris;
    }

    /** @return Collection<int, Alerte> */
    public function getAlertes(): Collection
    {
        return $this->alertes;
    }

    public function addAlerte(Alerte $alerte): static
    {
        if (!$this->alertes->contains($alerte)) {
            $this->alertes->add($alerte);
            $alerte->setCandidat($this);
        }

        return $this;
    }

    public function removeAlerte(Alerte $alerte): static
    {
        $this->alertes->removeElement($alerte);

        return $this;
    }
}
