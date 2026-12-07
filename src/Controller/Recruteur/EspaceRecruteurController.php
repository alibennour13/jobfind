<?php

namespace App\Controller\Recruteur;

use App\Entity\Entreprise;
use App\Entity\Recruteur;
use App\Form\EntrepriseType;
use App\Repository\CandidatureRepository;
use App\Repository\OffreRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/** Tableau de bord recruteur et fiche entreprise (UC-11). */
#[Route('/recruteur')]
#[IsGranted('ROLE_RECRUTEUR')]
final class EspaceRecruteurController extends AbstractController
{
    #[Route('', name: 'app_recruteur_dashboard', methods: ['GET'])]
    public function dashboard(#[CurrentUser] Recruteur $recruteur, OffreRepository $offres, CandidatureRepository $candidatures): Response
    {
        $entreprise = $recruteur->getEntreprise();
        if (null === $entreprise) {
            $this->addFlash('info', 'Bienvenue ! Commencez par présenter votre entreprise.');

            return $this->redirectToRoute('app_recruteur_entreprise');
        }

        return $this->render('recruteur/dashboard.html.twig', [
            'entreprise' => $entreprise,
            'statsOffres' => $offres->countParStatut($entreprise),
            'statsCandidatures' => $candidatures->countParStatut($entreprise),
            'dernieres' => $candidatures->createEntrepriseQueryBuilder($entreprise)->setMaxResults(6)->getQuery()->getResult(),
            'offresActives' => $offres->createEntrepriseQueryBuilder($entreprise, \App\Enum\StatutOffre::PUBLIEE)->setMaxResults(5)->getQuery()->getResult(),
        ]);
    }

    #[Route('/entreprise', name: 'app_recruteur_entreprise', methods: ['GET', 'POST'])]
    public function entreprise(
        Request $request,
        #[CurrentUser] Recruteur $recruteur,
        EntityManagerInterface $em,
        FileUploader $uploader,
        SluggerInterface $slugger,
    ): Response {
        $entreprise = $recruteur->getEntreprise() ?? new Entreprise();
        $form = $this->createForm(EntrepriseType::class, $entreprise);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($logo = $form->get('logo')->getData()) {
                $uploader->supprimer(FileUploader::LOGO, $entreprise->getLogoFilename());
                $entreprise->setLogoFilename($uploader->upload($logo, FileUploader::LOGO));
            }
            if (null === $entreprise->getId()) {
                $entreprise->setSlug($slugger->slug((string) $entreprise->getNom())->lower().'-'.bin2hex(random_bytes(3)));
                $entreprise->addRecruteur($recruteur);
                $em->persist($entreprise);
            }
            $em->flush();
            $this->addFlash('success', 'Fiche entreprise enregistrée.');

            return $this->redirectToRoute('app_recruteur_dashboard');
        }

        return $this->render('recruteur/entreprise.html.twig', ['form' => $form, 'entreprise' => $entreprise]);
    }
}
