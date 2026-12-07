<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Point d'entrée unique des notifications : notification in-app + e-mail.
 * Les e-mails partent en asynchrone via Messenger (SendEmailMessage routé vers « async »).
 * L'appelant est responsable du flush().
 */
final class Notifier
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire('%app.mailer_from%')] private readonly string $expediteur,
    ) {
    }

    /** @param array<string, mixed> $params */
    public function notifier(
        User $destinataire,
        string $titre,
        string $contenu,
        ?string $route = null,
        array $params = [],
        bool $email = true,
    ): Notification {
        $notification = (new Notification())
            ->setTitre($titre)
            ->setContenu($contenu)
            ->setLien($route ? $this->urlGenerator->generate($route, $params) : null);
        $destinataire->addNotification($notification);
        $this->em->persist($notification);

        if ($email) {
            $this->mailer->send((new TemplatedEmail())
                ->from(new Address($this->expediteur, 'JobFind'))
                ->to(new Address((string) $destinataire->getEmail(), $destinataire->getNomComplet()))
                ->subject($titre.' – JobFind')
                ->htmlTemplate('emails/notification.html.twig')
                ->context([
                    'destinataire' => $destinataire,
                    'titre' => $titre,
                    'contenu' => $contenu,
                    'lien' => $route ? $this->urlGenerator->generate($route, $params, UrlGeneratorInterface::ABSOLUTE_URL) : null,
                ]));
        }

        return $notification;
    }
}
