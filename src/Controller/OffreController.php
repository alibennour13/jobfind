<?php

namespace App\Controller;

use App\Dto\OffreSearch;
use App\Entity\Candidat;
use App\Entity\Candidature;
use App\Entity\Entreprise;
use App\Entity\Offre;
use App\Entity\Signalement;
use App\Entity\User;
use App\Form\CandidatureType;
use App\Form\OffreSearchType;
use App\Form\SignalementType;
use App\Repository\OffreRepository;
use App\Security\Voter\OffreVoter;
use App\Service\CandidatureManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Partie publique des offres : recherche (UC-01/02), détail, candidature (UC-07), favoris, signalement. */
final class OffreController extends AbstractController
{
    #[Route('/offres', name: 'app_offre_index', methods: ['GET'])]
    public function index(Request $request, OffreRepository $offres): Response
    {
        $search = new OffreSearch();
        $form = $this->createForm(OffreSearchType::class, $search);
        $form->handleRequest($request);

        if ($form->isSubmitted() && !$form->isValid()) {
            $search = new OffreSearch(); // critères invalides : on affiche tout plutôt qu'une page vide
        }

        return $this->render('offre/index.html.twig', [
            'form' => $form,
            'search' => $search,
            'pager' => $offres->search($search, $request->query->getInt('page', 1)),
        ]);
    }

    /**
     * Fragment HTML des premiers résultats, pour la recherche instantanée de l'accueil.
     * Mêmes critères que /offres ; la page complète reste la référence (et fonctionne sans JavaScript).
     */
    #[Route('/offres/apercu', name: 'app_offre_apercu', methods: ['GET'])]
    public function apercu(Request $request, OffreRepository $offres): Response
    {
        $search = new OffreSearch();
        $form = $this->createForm(OffreSearchType::class, $search);
        $form->handleRequest($request);
        if ($form->isSubmitted() && !$form->isValid()) {
            $search = new OffreSearch();
        }

        $response = $this->render('offre/_apercu.html.twig', [
            'pager' => $offres->search($search, 1, 6),
            'search' => $search,
            'params' => array_filter($request->query->all(), fn ($v) => '' !== $v && null !== $v),
        ]);
        // Résultats identiques pour tous les visiteurs : cache navigateur / proxy de 60 s.
        $response->setPublic()->setMaxAge(60);
        $response->setVary(['Accept-Encoding']);

        return $response;
    }

    #[Route('/offres/{id}', name: 'app_offre_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Offre $offre, Request $request, OffreRepository $offres, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted(OffreVoter::VIEW, $offre);

        // Un préchargement du navigateur (Speculation Rules) n'est pas une vraie consultation.
        $prechargement = str_contains((string) $request->headers->get('Sec-Purpose'), 'prefetch');

        $user = $this->getUser();
        if (!$prechargement && (!$user instanceof User || !$this->isGranted(OffreVoter::EDIT, $offre))) {
            $offre->incrementerVues();
            $em->flush();
        }

        return $this->render('offre/show.html.twig', [
            'offre' => $offre,
            'similaires' => $offres->findSimilaires($offre),
            'dejaPostule' => $user instanceof Candidat && $user->aDejaPostule($offre),
            'estFavori' => $user instanceof Candidat && $user->estFavori($offre),
        ]);
    }

    #[Route('/offres/{id}/postuler', name: 'app_offre_postuler', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_CANDIDAT')]
    public function postuler(Offre $offre, Request $request, #[CurrentUser] Candidat $candidat, CandidatureManager $manager): Response
    {
        if (!$this->isGranted(OffreVoter::APPLY, $offre)) {
            $this->addFlash('warning', $candidat->aDejaPostule($offre)
                ? 'Vous avez déjà postulé à cette offre.'
                : 'Cette offre n\'accepte plus de candidatures.');

            return $this->redirectToRoute('app_offre_show', ['id' => $offre->getId()]);
        }

        $form = $this->createForm(CandidatureType::class, new Candidature(), [
            'cv_existant' => null !== $candidat->getCvFilename(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $candidature = $manager->postuler(
                    $candidat,
                    $offre,
                    (string) $form->get('lettreMotivation')->getData(),
                    $form->get('cv')->getData(),
                );
                $this->addFlash('success', 'Votre candidature a été envoyée. Vous serez notifié à chaque étape.');

                return $this->redirectToRoute('app_candidat_candidature_show', ['id' => $candidature->getId()]);
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('offre/postuler.html.twig', [
            'offre' => $offre,
            'form' => $form,
            'candidat' => $candidat,
        ]);
    }

    #[Route('/offres/{id}/favori', name: 'app_offre_favori', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_CANDIDAT')]
    public function favori(Offre $offre, Request $request, #[CurrentUser] Candidat $candidat, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('favori'.$offre->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($candidat->estFavori($offre)) {
            $candidat->retirerFavori($offre);
            $this->addFlash('info', 'Offre retirée de vos favoris.');
        } elseif ($favori = $candidat->ajouterFavori($offre)) {
            $em->persist($favori);
            $this->addFlash('success', 'Offre ajoutée à vos favoris.');
        }
        $em->flush();

        return $this->redirect($this->cibleSure($request, $this->generateUrl('app_offre_show', ['id' => $offre->getId()])));
    }

    #[Route('/offres/{id}/signaler', name: 'app_offre_signaler', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function signaler(Offre $offre, Request $request, #[CurrentUser] User $user, EntityManagerInterface $em): Response
    {
        $signalement = (new Signalement())->setOffre($offre)->setAuteur($user);
        $form = $this->createForm(SignalementType::class, $signalement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($signalement);
            $em->flush();
            $this->addFlash('success', 'Merci, votre signalement a été transmis à l\'équipe de modération.');

            return $this->redirectToRoute('app_offre_show', ['id' => $offre->getId()]);
        }

        return $this->render('offre/signaler.html.twig', ['offre' => $offre, 'form' => $form]);
    }

    #[Route('/entreprises/{slug}', name: 'app_entreprise_show', methods: ['GET'])]
    public function entreprise(#[MapEntity(mapping: ['slug' => 'slug'])] Entreprise $entreprise): Response
    {
        return $this->render('offre/entreprise.html.twig', [
            'entreprise' => $entreprise,
            'offres' => $entreprise->getOffres()->filter(fn (Offre $o) => $o->estOuverte()),
        ]);
    }

    /** Évite les redirections ouvertes : seules les URL relatives au site sont acceptées. */
    private function cibleSure(Request $request, string $defaut): string
    {
        $cible = $request->getPayload()->getString('_redirect');

        return str_starts_with($cible, '/') && !str_starts_with($cible, '//') ? $cible : $defaut;
    }
}
