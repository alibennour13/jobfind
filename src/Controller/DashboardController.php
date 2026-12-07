<?php

namespace App\Controller;

use App\Entity\Administrateur;
use App\Entity\Recruteur;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Aiguille l'utilisateur connecté vers l'espace de son profil. */
final class DashboardController extends AbstractController
{
    #[Route('/tableau-de-bord', name: 'app_dashboard', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function __invoke(): Response
    {
        return match (true) {
            $this->getUser() instanceof Administrateur => $this->redirectToRoute('app_admin_dashboard'),
            $this->getUser() instanceof Recruteur => $this->redirectToRoute('app_recruteur_dashboard'),
            default => $this->redirectToRoute('app_candidat_dashboard'),
        };
    }
}
