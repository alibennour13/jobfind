<?php

namespace App\Controller\Recruteur;

use App\Entity\Offre;
use App\Entity\Recruteur;
use App\Enum\StatutOffre;
use App\Form\OffreType;
use App\Pagination\Paginator;
use App\Repository\OffreRepository;
use App\Security\Voter\OffreVoter;
use App\Service\OffreManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** UC-12 : gérer ses offres (CRUD + publication / archivage). */
#[Route('/recruteur/offres')]
#[IsGranted('ROLE_RECRUTEUR')]
final class OffreRecruteurController extends AbstractController
{
    public function __construct(private readonly OffreManager $manager)
    {
    }

    #[Route('', name: 'app_recruteur_offres', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] Recruteur $recruteur, OffreRepository $offres): Response
    {
        if (null === $entreprise = $recruteur->getEntreprise()) {
            return $this->redirectToRoute('app_recruteur_entreprise');
        }
        $statut = StatutOffre::tryFrom($request->query->getString('statut'));

        return $this->render('recruteur/offre/index.html.twig', [
            'pager' => (new Paginator($offres->createEntrepriseQueryBuilder($entreprise, $statut), $request->query->getInt('page', 1), 15))->paginate(),
            'statutActif' => $statut,
            'stats' => $offres->countParStatut($entreprise),
        ]);
    }

    #[Route('/nouvelle', name: 'app_recruteur_offre_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] Recruteur $recruteur): Response
    {
        if (null === $recruteur->getEntreprise()) {
            $this->addFlash('warning', 'Complétez d\'abord la fiche de votre entreprise.');

            return $this->redirectToRoute('app_recruteur_entreprise');
        }

        return $this->formulaire(new Offre(), $request, $recruteur);
    }

    #[Route('/{id}/modifier', name: 'app_recruteur_offre_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(OffreVoter::EDIT, subject: 'offre')]
    public function edit(Offre $offre, Request $request, #[CurrentUser] Recruteur $recruteur): Response
    {
        return $this->formulaire($offre, $request, $recruteur);
    }

    #[Route('/{id}/publier', name: 'app_recruteur_offre_publier', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(OffreVoter::EDIT, subject: 'offre')]
    public function publier(Offre $offre, Request $request, #[CurrentUser] Recruteur $recruteur): Response
    {
        $this->verifierCsrf('publier', $offre, $request);
        try {
            $this->manager->publier($offre, $recruteur);
            $this->addFlash('success', \sprintf('« %s » est en ligne.', $offre->getTitre()));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_recruteur_offres');
    }

    #[Route('/{id}/archiver', name: 'app_recruteur_offre_archiver', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(OffreVoter::EDIT, subject: 'offre')]
    public function archiver(Offre $offre, Request $request): Response
    {
        $this->verifierCsrf('archiver', $offre, $request);
        $this->manager->archiver($offre);
        $this->addFlash('info', \sprintf('« %s » a été archivée et n\'est plus visible.', $offre->getTitre()));

        return $this->redirectToRoute('app_recruteur_offres');
    }

    #[Route('/{id}/supprimer', name: 'app_recruteur_offre_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Offre $offre, Request $request): Response
    {
        $this->verifierCsrf('supprimer', $offre, $request);
        if (!$this->isGranted(OffreVoter::DELETE, $offre)) {
            $this->addFlash('warning', 'Une offre qui a reçu des candidatures ne peut pas être supprimée : archivez-la.');

            return $this->redirectToRoute('app_recruteur_offres');
        }
        $this->manager->supprimer($offre);
        $this->addFlash('info', 'Offre supprimée.');

        return $this->redirectToRoute('app_recruteur_offres');
    }

    private function formulaire(Offre $offre, Request $request, Recruteur $recruteur): Response
    {
        $form = $this->createForm(OffreType::class, $offre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $publier = 'publier' === $request->getPayload()->getString('action');
            try {
                $this->manager->enregistrer($offre, $recruteur, $publier);
                $this->addFlash('success', $publier ? 'Offre publiée.' : 'Offre enregistrée.');

                return $this->redirectToRoute('app_recruteur_offres');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('recruteur/offre/form.html.twig', ['form' => $form, 'offre' => $offre]);
    }

    private function verifierCsrf(string $intention, Offre $offre, Request $request): void
    {
        if (!$this->isCsrfTokenValid($intention.$offre->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
