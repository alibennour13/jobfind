<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/notifications')]
#[IsGranted('ROLE_USER')]
final class NotificationController extends AbstractController
{
    #[Route('', name: 'app_notifications', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, NotificationRepository $notifications): Response
    {
        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications->findRecentes($user),
        ]);
    }

    #[Route('/{id}/ouvrir', name: 'app_notification_ouvrir', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function ouvrir(Notification $notification, Request $request, #[CurrentUser] User $user, EntityManagerInterface $em): Response
    {
        if ($notification->getDestinataire() !== $user
            || !$this->isCsrfTokenValid('notification'.$notification->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $notification->marquerLue();
        $em->flush();

        return $this->redirect($notification->getLien() ?? $this->generateUrl('app_notifications'));
    }

    #[Route('/tout-lire', name: 'app_notifications_tout_lire', methods: ['POST'])]
    public function toutLire(Request $request, #[CurrentUser] User $user, NotificationRepository $notifications): Response
    {
        if ($this->isCsrfTokenValid('notifications-tout-lire', $request->getPayload()->getString('_token'))) {
            $notifications->marquerToutesLues($user);
        }

        return $this->redirectToRoute('app_notifications');
    }
}
