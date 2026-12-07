<?php

namespace App\Service;

use App\Entity\Candidat;
use App\Entity\Candidature;
use App\Entity\Entretien;
use App\Entity\Offre;
use App\Entity\Recruteur;
use App\Entity\User;
use App\Enum\StatutCandidature;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Cas d'utilisation autour de la candidature (UC-07, UC-14, UC-15, UC-16).
 * Les règles métier vivent dans les entités ; ce service orchestre
 * persistance, fichiers et notifications.
 */
final class CandidatureManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FileUploader $uploader,
        private readonly Notifier $notifier,
    ) {
    }

    /** @throws \DomainException si l'offre est fermée, déjà postulée ou sans CV */
    public function postuler(Candidat $candidat, Offre $offre, string $lettre, ?UploadedFile $cv): Candidature
    {
        $cvFilename = $cv ? $this->uploader->upload($cv, FileUploader::CV) : $candidat->getCvFilename();
        if (null === $cvFilename) {
            throw new \DomainException('Ajoutez un CV au format PDF pour postuler.');
        }

        $candidature = $candidat->postuler($offre, $lettre, $cvFilename);
        $this->em->persist($candidature);
        $this->em->flush(); // id nécessaire pour les liens des notifications

        $this->notifier->notifier(
            $candidat,
            'Candidature envoyée',
            \sprintf('Votre candidature au poste « %s » chez %s a bien été transmise.', $offre->getTitre(), $offre->getEntreprise()?->getNom()),
            'app_candidat_candidature_show',
            ['id' => $candidature->getId()],
        );
        foreach ($offre->getEntreprise()?->getRecruteurs() ?? [] as $recruteur) {
            $this->notifier->notifier(
                $recruteur,
                'Nouvelle candidature',
                \sprintf('%s a postulé à l\'offre « %s ».', $candidat->getNomComplet(), $offre->getTitre()),
                'app_recruteur_candidature_show',
                ['id' => $candidature->getId()],
            );
        }
        $this->em->flush();

        return $candidature;
    }

    public function changerStatut(Candidature $candidature, StatutCandidature $statut): void
    {
        $ancien = $candidature->getStatut();
        $candidature->changerStatut($statut);
        if ($ancien === $statut) {
            return;
        }

        $this->notifier->notifier(
            $candidature->getCandidat(),
            'Votre candidature a évolué',
            \sprintf('Votre candidature « %s » est maintenant : %s.', $candidature->getOffre()?->getTitre(), $statut->label()),
            'app_candidat_candidature_show',
            ['id' => $candidature->getId()],
        );
        $this->em->flush();
    }

    public function planifierEntretien(Candidature $candidature, Entretien $entretien): void
    {
        $candidature->planifierEntretien($entretien);
        $this->em->persist($entretien);

        $this->notifier->notifier(
            $candidature->getCandidat(),
            'Entretien planifié',
            \sprintf(
                'Entretien pour « %s » le %s (%s).',
                $candidature->getOffre()?->getTitre(),
                $entretien->getDateHeure()?->format('d/m/Y à H\hi'),
                $entretien->getTypeLibelle(),
            ),
            'app_candidat_candidature_show',
            ['id' => $candidature->getId()],
        );
        $this->em->flush();
    }

    public function envoyerMessage(Candidature $candidature, User $expediteur, string $contenu): void
    {
        $candidature->ajouterMessage($expediteur, $contenu);

        if ($expediteur instanceof Recruteur) {
            $this->notifier->notifier(
                $candidature->getCandidat(),
                'Nouveau message d\'un recruteur',
                \sprintf('%s vous a écrit au sujet de « %s ».', $expediteur->getEntreprise()?->getNom(), $candidature->getOffre()?->getTitre()),
                'app_candidat_candidature_show',
                ['id' => $candidature->getId()],
            );
        } else {
            foreach ($candidature->getOffre()?->getEntreprise()?->getRecruteurs() ?? [] as $recruteur) {
                $this->notifier->notifier(
                    $recruteur,
                    'Nouveau message d\'un candidat',
                    \sprintf('%s vous a écrit au sujet de « %s ».', $expediteur->getNomComplet(), $candidature->getOffre()?->getTitre()),
                    'app_recruteur_candidature_show',
                    ['id' => $candidature->getId()],
                    email: false,
                );
            }
        }
        $this->em->flush();
    }

    /** Marque comme lus les messages reçus par l'utilisateur sur cette candidature. */
    public function marquerMessagesLus(Candidature $candidature, User $lecteur): void
    {
        $modifie = false;
        foreach ($candidature->getMessages() as $message) {
            if (!$message->isLu() && $message->getExpediteur() !== $lecteur) {
                $message->marquerLu();
                $modifie = true;
            }
        }
        if ($modifie) {
            $this->em->flush();
        }
    }
}
