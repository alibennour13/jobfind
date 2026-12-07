<?php

namespace App\Controller;

use App\Dto\OffreSearch;
use App\Entity\Candidat;
use App\Form\OffreSearchType;
use App\Repository\CategorieRepository;
use App\Repository\EntrepriseRepository;
use App\Repository\OffreRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(
        OffreRepository $offres,
        CategorieRepository $categories,
        EntrepriseRepository $entreprises,
        UserRepository $users,
    ): Response {
        $searchForm = $this->createForm(OffreSearchType::class, new OffreSearch(), [
            'action' => $this->generateUrl('app_offre_index'),
        ]);

        return $this->render('home/index.html.twig', [
            'searchForm' => $searchForm,
            'dernieresOffres' => $offres->findDernieres(6),
            'categories' => $categories->findAvecNbOffres(),
            'entreprises' => $entreprises->findQuiRecrutent(6),
            'stats' => [
                'offres' => $offres->countOuvertes(),
                'entreprises' => $entreprises->count([]),
                'candidats' => $users->countByType(Candidat::class),
            ],
        ]);
    }
}
