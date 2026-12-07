<?php

namespace App\Service;

use App\Entity\Offre;
use App\Entity\Recruteur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

/** Cycle de vie d'une offre côté recruteur (UC-12). */
final class OffreManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SluggerInterface $slugger,
    ) {
    }

    public function enregistrer(Offre $offre, Recruteur $recruteur, bool $publier = false): void
    {
        $entreprise = $recruteur->getEntreprise()
            ?? throw new \DomainException('Complétez d\'abord la fiche de votre entreprise.');

        if (null === $offre->getId()) {
            $offre->setAuteur($recruteur);
            $entreprise->addOffre($offre);
            $this->em->persist($offre);
        }
        $offre->setSlug($this->slugger->slug((string) $offre->getTitre())->lower()->toString());

        if ($publier) {
            $recruteur->publierOffre($offre);
        }
        $this->em->flush();
    }

    public function publier(Offre $offre, Recruteur $recruteur): void
    {
        $recruteur->publierOffre($offre);
        $this->em->flush();
    }

    public function archiver(Offre $offre): void
    {
        $offre->archiver();
        $this->em->flush();
    }

    public function supprimer(Offre $offre): void
    {
        $offre->getEntreprise()?->removeOffre($offre);
        $this->em->remove($offre);
        $this->em->flush();
    }
}
