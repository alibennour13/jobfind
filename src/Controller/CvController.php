<?php

namespace App\Controller;

use App\Entity\Candidature;
use App\Security\Voter\CandidatureVoter;
use App\Service\FileUploader;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Les CV sont stockés hors de public/ : ils ne sont servis qu'après contrôle d'accès. */
final class CvController extends AbstractController
{
    #[Route('/candidatures/{id}/cv', name: 'app_candidature_cv', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted(CandidatureVoter::VIEW, subject: 'candidature')]
    public function candidature(Candidature $candidature, FileUploader $uploader): BinaryFileResponse
    {
        $chemin = $uploader->getChemin(FileUploader::CV, (string) $candidature->getCvFilename());
        if (!is_file($chemin)) {
            throw $this->createNotFoundException('CV introuvable.');
        }

        $nom = \sprintf('CV-%s.pdf', $candidature->getCandidat()?->getNomComplet() ?? 'candidat');

        return $this->file($chemin, $nom, ResponseHeaderBag::DISPOSITION_INLINE);
    }
}
