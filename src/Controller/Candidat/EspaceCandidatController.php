<?php

namespace App\Controller\Candidat;

use App\Entity\Alerte;
use App\Entity\Candidat;
use App\Entity\Candidature;
use App\Enum\StatutCandidature;
use App\Form\AlerteType;
use App\Form\CandidatProfilType;
use App\Form\MessageType;
use App\Repository\CandidatureRepository;
use App\Repository\OffreRepository;
use App\Security\Voter\CandidatureVoter;
use App\Service\CandidatureManager;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Espace candidat : UC-06 (profil), UC-08 (suivi), UC-09 (favoris), UC-10 (alertes), UC-16 (messages). */
#[Route('/candidat')]
#[IsGranted('ROLE_CANDIDAT')]
final class EspaceCandidatController extends AbstractController
{
    #[Route('', name: 'app_candidat_dashboard', methods: ['GET'])]
    public function dashboard(#[CurrentUser] Candidat $candidat, CandidatureRepository $candidatures, OffreRepository $offres): Response
    {
        return $this->render('candidat/dashboard.html.twig', [
            'candidat' => $candidat,
            'stats' => $candidatures->countParStatut(candidat: $candidat),
            'dernieres' => \array_slice($candidatures->findPourCandidat($candidat), 0, 5),
            'recommandees' => $offres->findRecommandees($candidat, 4),
        ]);
    }

    #[Route('/profil', name: 'app_candidat_profil', methods: ['GET', 'POST'])]
    public function profil(Request $request, #[CurrentUser] Candidat $candidat, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $form = $this->createForm(CandidatProfilType::class, $candidat);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($cv = $form->get('cv')->getData()) {
                // L'ancien fichier est conservé : il peut être joint à des candidatures déjà envoyées.
                $candidat->setCvFilename($uploader->upload($cv, FileUploader::CV));
            }
            $em->flush();
            $this->addFlash('success', 'Profil mis à jour.');

            return $this->redirectToRoute('app_candidat_profil');
        }

        if ($form->isSubmitted()) {
            $em->refresh($candidat); // n'affiche pas un nom invalide dans la barre de navigation
        }

        return $this->render('candidat/profil.html.twig', ['form' => $form, 'candidat' => $candidat]);
    }

    #[Route('/cv', name: 'app_candidat_cv', methods: ['GET'])]
    public function cv(#[CurrentUser] Candidat $candidat, FileUploader $uploader): BinaryFileResponse
    {
        $chemin = $candidat->getCvFilename() ? $uploader->getChemin(FileUploader::CV, $candidat->getCvFilename()) : null;
        if (null === $chemin || !is_file($chemin)) {
            throw $this->createNotFoundException('Aucun CV enregistré.');
        }

        return $this->file($chemin, 'mon-cv.pdf', ResponseHeaderBag::DISPOSITION_INLINE);
    }

    #[Route('/candidatures', name: 'app_candidat_candidatures', methods: ['GET'])]
    public function candidatures(Request $request, #[CurrentUser] Candidat $candidat, CandidatureRepository $candidatures): Response
    {
        $statut = StatutCandidature::tryFrom($request->query->getString('statut'));

        return $this->render('candidat/candidatures.html.twig', [
            'candidatures' => $candidatures->findPourCandidat($candidat, $statut),
            'statutActif' => $statut,
            'stats' => $candidatures->countParStatut(candidat: $candidat),
        ]);
    }

    #[Route('/candidatures/{id}', name: 'app_candidat_candidature_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(CandidatureVoter::VIEW, subject: 'candidature')]
    public function candidature(Candidature $candidature, Request $request, #[CurrentUser] Candidat $candidat, CandidatureManager $manager): Response
    {
        $manager->marquerMessagesLus($candidature, $candidat);

        $messageForm = $this->createForm(MessageType::class);
        $messageForm->handleRequest($request);
        if ($messageForm->isSubmitted() && $messageForm->isValid()) {
            $this->denyAccessUnlessGranted(CandidatureVoter::MESSAGE, $candidature);
            $manager->envoyerMessage($candidature, $candidat, (string) $messageForm->get('contenu')->getData());

            return $this->redirectToRoute('app_candidat_candidature_show', ['id' => $candidature->getId(), '_fragment' => 'messages']);
        }

        return $this->render('candidat/candidature_show.html.twig', [
            'candidature' => $candidature,
            'messageForm' => $messageForm,
        ]);
    }

    #[Route('/favoris', name: 'app_candidat_favoris', methods: ['GET'])]
    public function favoris(#[CurrentUser] Candidat $candidat): Response
    {
        return $this->render('candidat/favoris.html.twig', ['favoris' => $candidat->getFavoris()]);
    }

    #[Route('/alertes', name: 'app_candidat_alertes', methods: ['GET', 'POST'])]
    public function alertes(Request $request, #[CurrentUser] Candidat $candidat, EntityManagerInterface $em): Response
    {
        $alerte = new Alerte();
        // Pré-remplissage depuis une recherche (« Créer une alerte pour cette recherche »).
        $alerte->setMotsCles($request->query->get('q') ?: null)->setVille($request->query->get('ville') ?: null);

        $form = $this->createForm(AlerteType::class, $alerte);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $candidat->addAlerte($alerte);
            $em->persist($alerte);
            $em->flush();
            $this->addFlash('success', 'Alerte créée : vous recevrez les nouvelles offres correspondantes par e-mail.');

            return $this->redirectToRoute('app_candidat_alertes');
        }

        return $this->render('candidat/alertes.html.twig', [
            'alertes' => $candidat->getAlertes(),
            'form' => $form,
        ]);
    }

    #[Route('/alertes/{id}/basculer', name: 'app_candidat_alerte_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function basculerAlerte(Alerte $alerte, Request $request, #[CurrentUser] Candidat $candidat, EntityManagerInterface $em): Response
    {
        $this->verifierAlerte($alerte, $candidat, $request, 'alerte-toggle');
        $alerte->setIsActive(!$alerte->isActive());
        $em->flush();

        return $this->redirectToRoute('app_candidat_alertes');
    }

    #[Route('/alertes/{id}/supprimer', name: 'app_candidat_alerte_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimerAlerte(Alerte $alerte, Request $request, #[CurrentUser] Candidat $candidat, EntityManagerInterface $em): Response
    {
        $this->verifierAlerte($alerte, $candidat, $request, 'alerte-delete');
        $candidat->removeAlerte($alerte);
        $em->flush();
        $this->addFlash('info', 'Alerte supprimée.');

        return $this->redirectToRoute('app_candidat_alertes');
    }

    private function verifierAlerte(Alerte $alerte, Candidat $candidat, Request $request, string $intention): void
    {
        if ($alerte->getCandidat() !== $candidat
            || !$this->isCsrfTokenValid($intention.$alerte->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
    }
}
