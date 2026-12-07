<?php

namespace App\Twig;

use App\Entity\User;
use App\Repository\NotificationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class AppExtension extends AbstractExtension
{
    private ?int $nbNotifications = null;

    public function __construct(
        private readonly Security $security,
        private readonly NotificationRepository $notifications,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('nb_notifications', $this->nbNotifications(...)),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('il_y_a', $this->ilYA(...)),
        ];
    }

    /** Nombre de notifications non lues (une seule requête par page). */
    public function nbNotifications(): int
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return 0;
        }

        return $this->nbNotifications ??= $this->notifications->countNonLues($user);
    }

    /** « il y a 3 jours », « il y a 2 h »… */
    public function ilYA(\DateTimeInterface $date): string
    {
        $diff = (new \DateTimeImmutable())->getTimestamp() - $date->getTimestamp();

        return match (true) {
            $diff < 60 => 'à l\'instant',
            $diff < 3600 => \sprintf('il y a %d min', intdiv($diff, 60)),
            $diff < 86400 => \sprintf('il y a %d h', intdiv($diff, 3600)),
            $diff < 2 * 86400 => 'hier',
            $diff < 30 * 86400 => \sprintf('il y a %d jours', intdiv($diff, 86400)),
            default => 'le '.$date->format('d/m/Y'),
        };
    }
}
