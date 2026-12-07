<?php

namespace App\Entity;

use App\Enum\StatutCandidature;
use App\Repository\CandidatureRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CandidatureRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_candidature_candidat_offre', columns: ['candidat_id', 'offre_id'])]
#[ORM\Index(name: 'idx_candidature_statut', columns: ['statut'])]
class Candidature
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Rédigez une lettre de motivation.')]
    #[Assert\Length(min: 100, max: 5000, minMessage: 'Votre lettre doit contenir au moins {{ limit }} caractères.')]
    private ?string $lettreMotivation = null;

    /** CV joint à cette candidature (copie figée au moment de l'envoi). */
    #[ORM\Column(length: 255)]
    private ?string $cvFilename = null;

    #[ORM\Column(length: 20, enumType: StatutCandidature::class)]
    private StatutCandidature $statut = StatutCandidature::EN_ATTENTE;

    #[ORM\Column]
    private \DateTimeImmutable $datePostulation;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateMiseAJour = null;

    #[ORM\ManyToOne(inversedBy: 'candidatures')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Candidat $candidat = null;

    #[ORM\ManyToOne(inversedBy: 'candidatures')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Offre $offre = null;

    #[ORM\OneToOne(mappedBy: 'candidature', cascade: ['persist', 'remove'])]
    private ?Entretien $entretien = null;

    /** @var Collection<int, Message> */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'candidature', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['dateEnvoi' => 'ASC'])]
    private Collection $messages;

    public function __construct()
    {
        $this->datePostulation = new \DateTimeImmutable();
        $this->messages = new ArrayCollection();
    }

    // ---------------------------------------------------------------
    // Méthodes métier
    // ---------------------------------------------------------------

    public function changerStatut(StatutCandidature $nouveau): void
    {
        if ($this->estCloturee()) {
            throw new \DomainException('Cette candidature est déjà clôturée.');
        }
        if ($nouveau === $this->statut) {
            return;
        }
        $this->statut = $nouveau;
        $this->dateMiseAJour = new \DateTimeImmutable();
    }

    public function estCloturee(): bool
    {
        return $this->statut->estFinal();
    }

    public function planifierEntretien(Entretien $entretien): void
    {
        $this->changerStatut(StatutCandidature::ENTRETIEN);
        $entretien->setCandidature($this);
        $this->entretien = $entretien;
    }

    public function ajouterMessage(User $expediteur, string $contenu): Message
    {
        $message = (new Message())
            ->setExpediteur($expediteur)
            ->setContenu($contenu)
            ->setCandidature($this);
        $this->messages->add($message);

        return $message;
    }

    public function getNbMessagesNonLusPour(User $user): int
    {
        return $this->messages
            ->filter(fn (Message $m) => !$m->isLu() && $m->getExpediteur() !== $user)
            ->count();
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLettreMotivation(): ?string
    {
        return $this->lettreMotivation;
    }

    public function setLettreMotivation(?string $lettreMotivation): static
    {
        $this->lettreMotivation = $lettreMotivation;

        return $this;
    }

    public function getCvFilename(): ?string
    {
        return $this->cvFilename;
    }

    public function setCvFilename(string $cvFilename): static
    {
        $this->cvFilename = $cvFilename;

        return $this;
    }

    public function getStatut(): StatutCandidature
    {
        return $this->statut;
    }

    public function getDatePostulation(): \DateTimeImmutable
    {
        return $this->datePostulation;
    }

    public function getDateMiseAJour(): ?\DateTimeImmutable
    {
        return $this->dateMiseAJour;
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

    public function getOffre(): ?Offre
    {
        return $this->offre;
    }

    public function setOffre(?Offre $offre): static
    {
        $this->offre = $offre;

        return $this;
    }

    public function getEntretien(): ?Entretien
    {
        return $this->entretien;
    }

    /** @return Collection<int, Message> */
    public function getMessages(): Collection
    {
        return $this->messages;
    }
}
