<?php

namespace App\Controller\Admin;

use App\Entity\Administrateur;
use App\Entity\Candidat;
use App\Entity\Categorie;
use App\Entity\Offre;
use App\Entity\Recruteur;
use App\Entity\Signalement;
use App\Entity\User;
use App\Enum\StatutOffre;
use App\Form\CategorieType;
use App\Pagination\Paginator;
use App\Repository\CandidatureRepository;
use App\Repository\CategorieRepository;
use App\Repository\EntrepriseRepository;
use App\Repository\OffreRepository;
use App\Repository\SignalementRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/** Back-office : UC-17 (utilisateurs), UC-18 (modération), UC-19 (référentiels), UC-20 (statistiques). */
#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    private const TYPES = ['candidat' => Candidat::class, 'recruteur' => Recruteur::class, 'admin' => Administrateur::class];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_admin_dashboard', methods: ['GET'])]
    public function dashboard(
        UserRepository $users,
        OffreRepository $offres,
        CandidatureRepository $candidatures,
        EntrepriseRepository $entreprises,
        SignalementRepository $signalements,
    ): Response {
        return $this->render('admin/dashboard.html.twig', [
            'kpis' => [
                'candidats' => $users->countByType(Candidat::class),
                'recruteurs' => $users->countByType(Recruteur::class),
                'entreprises' => $entreprises->count([]),
                'offresOuvertes' => $offres->countOuvertes(),
                'candidatures' => $candidatures->count([]),
                'signalements' => $signalements->countOuverts(),
            ],
            'offresParStatut' => $offres->countParStatut(),
            'offresParCategorie' => $offres->countParCategorie(),
            'candidaturesParStatut' => $candidatures->countParStatut(),
            'candidaturesParJour' => $candidatures->countParJour(30),
        ]);
    }

    #[Route('/utilisateurs', name: 'app_admin_utilisateurs', methods: ['GET'])]
    public function utilisateurs(Request $request, UserRepository $users): Response
    {
        $type = self::TYPES[$request->query->getString('type')] ?? null;
        $q = $request->query->getString('q');

        return $this->render('admin/utilisateurs.html.twig', [
            'pager' => (new Paginator($users->createAdminQueryBuilder($type, $q), $request->query->getInt('page', 1), 25))->paginate(),
            'typeActif' => $request->query->getString('type'),
            'q' => $q,
        ]);
    }

    #[Route('/utilisateurs/{id}/basculer', name: 'app_admin_utilisateur_toggle', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function basculerUtilisateur(User $user, Request $request, #[CurrentUser] Administrateur $admin): Response
    {
        $this->verifierCsrf('user-toggle'.$user->getId(), $request);
        try {
            if ($user->isActive()) {
                $admin->bloquerUtilisateur($user);
                $this->addFlash('info', \sprintf('Le compte de %s est suspendu.', $user->getNomComplet()));
            } else {
                $user->setIsActive(true);
                $this->addFlash('success', \sprintf('Le compte de %s est réactivé.', $user->getNomComplet()));
            }
            $this->em->flush();
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_admin_utilisateurs', $request->query->all());
    }

    #[Route('/offres', name: 'app_admin_offres', methods: ['GET'])]
    public function offres(Request $request, OffreRepository $offres): Response
    {
        $statut = StatutOffre::tryFrom($request->query->getString('statut'));
        $qb = $offres->createQueryBuilder('o')->addSelect('e')->join('o.entreprise', 'e')->orderBy('o.createdAt', 'DESC');
        if ($statut) {
            $qb->where('o.statut = :s')->setParameter('s', $statut);
        }

        return $this->render('admin/offres.html.twig', [
            'pager' => (new Paginator($qb, $request->query->getInt('page', 1), 25))->paginate(),
            'statutActif' => $statut,
        ]);
    }

    #[Route('/offres/{id}/archiver', name: 'app_admin_offre_archiver', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function archiverOffre(Offre $offre, Request $request, #[CurrentUser] Administrateur $admin): Response
    {
        $this->verifierCsrf('admin-archiver'.$offre->getId(), $request);
        $admin->modererOffre($offre);
        $this->em->flush();
        $this->addFlash('info', \sprintf('« %s » a été retirée de la publication.', $offre->getTitre()));

        return $this->redirect($request->headers->get('referer') && str_contains((string) $request->headers->get('referer'), '/admin/')
            ? (string) $request->headers->get('referer')
            : $this->generateUrl('app_admin_offres'));
    }

    #[Route('/signalements', name: 'app_admin_signalements', methods: ['GET'])]
    public function signalements(SignalementRepository $signalements): Response
    {
        return $this->render('admin/signalements.html.twig', ['signalements' => $signalements->findOuverts()]);
    }

    #[Route('/signalements/{id}/traiter', name: 'app_admin_signalement_traiter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function traiterSignalement(Signalement $signalement, Request $request, #[CurrentUser] Administrateur $admin): Response
    {
        $this->verifierCsrf('signalement'.$signalement->getId(), $request);
        if ('archiver' === $request->getPayload()->getString('decision') && $signalement->getOffre()) {
            $admin->modererOffre($signalement->getOffre());
        }
        $signalement->traiter();
        $this->em->flush();
        $this->addFlash('success', 'Signalement traité.');

        return $this->redirectToRoute('app_admin_signalements');
    }

    #[Route('/categories', name: 'app_admin_categories', methods: ['GET', 'POST'])]
    public function categories(Request $request, CategorieRepository $categories, SluggerInterface $slugger): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $categorie->setSlug($slugger->slug((string) $categorie->getNom())->lower()->toString());
            $this->em->persist($categorie);
            $this->em->flush();
            $this->addFlash('success', 'Catégorie ajoutée.');

            return $this->redirectToRoute('app_admin_categories');
        }

        return $this->render('admin/categories.html.twig', [
            'categories' => $categories->findAvecNbOffres(),
            'form' => $form,
        ]);
    }

    #[Route('/categories/{id}/supprimer', name: 'app_admin_categorie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimerCategorie(Categorie $categorie, Request $request): Response
    {
        $this->verifierCsrf('categorie'.$categorie->getId(), $request);
        if (!$categorie->getOffres()->isEmpty()) {
            $this->addFlash('warning', 'Cette catégorie contient des offres : réaffectez-les avant de la supprimer.');
        } else {
            $this->em->remove($categorie);
            $this->em->flush();
            $this->addFlash('info', 'Catégorie supprimée.');
        }

        return $this->redirectToRoute('app_admin_categories');
    }

    private function verifierCsrf(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid($id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
