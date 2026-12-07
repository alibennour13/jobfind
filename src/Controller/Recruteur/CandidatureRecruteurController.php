<?php

namespace App\Controller\Recruteur;

use App\Entity\Candidature;
use App\Entity\Entretien;
use App\Entity\Recruteur;
use App\Enum\StatutCandidature;
use App\Form\ChangerStatutType;
use App\Form\EntretienType;
use App\Form\MessageType;
use App\Pagination\Paginator;
use App\Repository\CandidatureRepository;
use App\Repository\OffreRepository;
use App\Security\Voter\CandidatureVoter;
use App\Service\CandidatureManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** UC-13 à UC-16 côté recruteur : consulter, changer le statut, planifier un entretien, échanger. */
#[Route('/recruteur/candidatures')]
#[IsGranted('ROLE_RECRUTEUR')]
final class CandidatureRecruteurController extends AbstractController
{
    #[Route('', name: 'app_recruteur_candidatures', methods: ['GET'])]
    public function index(
        Request $request,
        #[CurrentUser] Recruteur $recruteur,
        CandidatureRepository $candidatures,
        OffreRepository $offres,
    ): Response {
        if (null === $entreprise = $recruteur->getEntreprise()) {
            return $this->redirectToRoute('app_recruteur_entreprise');
        }

        $offre = $request->query->getInt('offre') ? $offres->findOneBy(['id' => $request->query->getInt('offre'), 'entreprise' => $entreprise]) : null;
        $statut = StatutCandidature::tryFrom($request->query->getString('statut'));
        $qb = $candidatures->createEntrepriseQueryBuilder($entreprise, $offre, $statut);

        return $this->render('recruteur/candidature/index.html.twig', [
            'pager' => (new Paginator($qb, $request->query->getInt('page', 1), 20))->paginate(),
            'offres' => $offres->createEntrepriseQueryBuilder($entreprise)->getQuery()->getResult(),
            'offreActive' => $offre,
            'statutActif' => $statut,
            'stats' => $candidatures->countParStatut($entreprise),
        ]);
    }

    #[Route('/{id}', name: 'app_recruteur_candidature_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(CandidatureVoter::VIEW, subject: 'candidature')]
    public function show(Candidature $candidature, Request $request, #[CurrentUser] Recruteur $recruteur, CandidatureManager $manager): Response
    {
        $manager->marquerMessagesLus($candidature, $recruteur);
        $retour = fn (string $fragment = '') => $this->redirectToRoute('app_recruteur_candidature_show', array_filter(['id' => $candidature->getId(), '_fragment' => $fragment]));

        // Formulaire 1 : changement de statut
        $statutForm = $this->container->get('form.factory')->createNamed('statut', ChangerStatutType::class);
        $statutForm->handleRequest($request);
        if ($statutForm->isSubmitted() && $statutForm->isValid()) {
            $this->denyAccessUnlessGranted(CandidatureVoter::MANAGE, $candidature);
            $manager->changerStatut($candidature, $statutForm->get('statut')->getData());
            $this->addFlash('success', 'Statut mis à jour, le candidat a été notifié.');

            return $retour();
        }

        // Formulaire 2 : planifier un entretien
        $entretien = new Entretien();
        $entretienForm = $this->container->get('form.factory')->createNamed('entretien', EntretienType::class, $entretien);
        $entretienForm->handleRequest($request);
        if ($entretienForm->isSubmitted() && $entretienForm->isValid()) {
            $this->denyAccessUnlessGranted(CandidatureVoter::MANAGE, $candidature);
            try {
                $manager->planifierEntretien($candidature, $entretien);
                $this->addFlash('success', 'Entretien planifié, le candidat a été notifié.');

                return $retour();
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        // Formulaire 3 : message
        $messageForm = $this->container->get('form.factory')->createNamed('message', MessageType::class);
        $messageForm->handleRequest($request);
        if ($messageForm->isSubmitted() && $messageForm->isValid()) {
            $this->denyAccessUnlessGranted(CandidatureVoter::MESSAGE, $candidature);
            $manager->envoyerMessage($candidature, $recruteur, (string) $messageForm->get('contenu')->getData());

            return $retour('messages');
        }

        return $this->render('recruteur/candidature/show.html.twig', [
            'candidature' => $candidature,
            'statutForm' => $statutForm,
            'entretienForm' => $entretienForm,
            'messageForm' => $messageForm,
        ]);
    }
}
