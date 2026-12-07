<?php

namespace App\Security\Voter;

use App\Entity\Administrateur;
use App\Entity\Candidat;
use App\Entity\Offre;
use App\Entity\Recruteur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, Offre> */
final class OffreVoter extends Voter
{
    public const VIEW = 'OFFRE_VIEW';
    public const EDIT = 'OFFRE_EDIT';
    public const DELETE = 'OFFRE_DELETE';
    public const APPLY = 'OFFRE_APPLY';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT, self::DELETE, self::APPLY], true)
            && $subject instanceof Offre;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        /** @var Offre $offre */
        $offre = $subject;

        return match ($attribute) {
            // Une offre non ouverte n'est visible que par son entreprise et l'administration.
            self::VIEW => $offre->estOuverte()
                || $user instanceof Administrateur
                || ($user instanceof Recruteur && $user->peutGerer($offre)),
            self::EDIT => $user instanceof Administrateur
                || ($user instanceof Recruteur && $user->peutGerer($offre)),
            self::DELETE => $user instanceof Administrateur
                || ($user instanceof Recruteur && $user->peutGerer($offre) && 0 === $offre->getNbCandidatures()),
            self::APPLY => $user instanceof Candidat && $offre->estOuverte() && !$user->aDejaPostule($offre),
            default => false,
        };
    }
}
