<?php

namespace App\Tests\Unit\Security;

use App\Entity\Candidat;
use App\Entity\Entreprise;
use App\Entity\Offre;
use App\Entity\Recruteur;
use App\Entity\User;
use App\Security\Voter\OffreVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class OffreVoterTest extends TestCase
{
    private function vote(User $user, string $attribut, Offre $offre): int
    {
        return (new OffreVoter())->vote(new UsernamePasswordToken($user, 'main', $user->getRoles()), $offre, [$attribut]);
    }

    public function testSeulUnRecruteurDeLEntrepriseModifieLOffre(): void
    {
        $entreprise = new Entreprise();
        $offre = (new Offre())->setEntreprise($entreprise);
        $recruteur = (new Recruteur())->setEntreprise($entreprise);
        $autre = (new Recruteur())->setEntreprise(new Entreprise());

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($recruteur, OffreVoter::EDIT, $offre));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($autre, OffreVoter::EDIT, $offre));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote(new Candidat(), OffreVoter::EDIT, $offre));
    }

    public function testUnCandidatNePostulePasDeuxFois(): void
    {
        $offre = (new Offre())->setEntreprise(new Entreprise())->setDateExpiration(new \DateTimeImmutable('+3 days'));
        $offre->publier();
        $candidat = new Candidat();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($candidat, OffreVoter::APPLY, $offre));
        $candidat->postuler($offre, 'lettre', 'cv.pdf');
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($candidat, OffreVoter::APPLY, $offre));
    }
}
