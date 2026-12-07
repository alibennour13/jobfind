<?php

namespace App\Security\Voter;

use App\Entity\Administrateur;
use App\Entity\Candidat;
use App\Entity\Candidature;
use App\Entity\Recruteur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, Candidature> */
final class CandidatureVoter extends Voter
{
    public const VIEW = 'CANDIDATURE_VIEW';
    public const MANAGE = 'CANDIDATURE_MANAGE';
    public const MESSAGE = 'CANDIDATURE_MESSAGE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::MANAGE, self::MESSAGE], true)
            && $subject instanceof Candidature;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        /** @var Candidature $candidature */
        $candidature = $subject;
        $offre = $candidature->getOffre();

        $estCandidat = $user instanceof Candidat && $candidature->getCandidat() === $user;
        $estRecruteur = $user instanceof Recruteur && null !== $offre && $user->peutGerer($offre);

        return match ($attribute) {
            self::VIEW => $estCandidat || $estRecruteur || $user instanceof Administrateur,
            self::MANAGE => $estRecruteur && !$candidature->estCloturee(),
            self::MESSAGE => $estCandidat || $estRecruteur,
            default => false,
        };
    }
}
