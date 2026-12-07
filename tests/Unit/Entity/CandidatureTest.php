<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Candidat;
use App\Entity\Entretien;
use App\Entity\Offre;
use App\Enum\StatutCandidature;
use PHPUnit\Framework\TestCase;

final class CandidatureTest extends TestCase
{
    private function offreOuverte(): Offre
    {
        $offre = (new Offre())->setDateExpiration(new \DateTimeImmutable('+10 days'));
        $offre->publier();

        return $offre;
    }

    public function testPostulerCreeUneCandidatureEnAttente(): void
    {
        $candidat = new Candidat();
        $offre = $this->offreOuverte();

        $candidature = $candidat->postuler($offre, 'lettre', 'cv.pdf');

        self::assertSame(StatutCandidature::EN_ATTENTE, $candidature->getStatut());
        self::assertTrue($candidat->aDejaPostule($offre));
        self::assertSame(1, $offre->getNbCandidatures());
    }

    public function testOnNePostulePasDeuxFoisALaMemeOffre(): void
    {
        $candidat = new Candidat();
        $offre = $this->offreOuverte();
        $candidat->postuler($offre, 'lettre', 'cv.pdf');

        $this->expectException(\DomainException::class);
        $candidat->postuler($offre, 'lettre', 'cv.pdf');
    }

    public function testOnNePostulePasAUneOffreFermee(): void
    {
        $this->expectException(\DomainException::class);
        (new Candidat())->postuler(new Offre(), 'lettre', 'cv.pdf'); // brouillon
    }

    public function testPlanifierUnEntretienPasseLeStatutAEntretien(): void
    {
        $candidature = (new Candidat())->postuler($this->offreOuverte(), 'lettre', 'cv.pdf');
        $candidature->planifierEntretien((new Entretien())->setDateHeure(new \DateTimeImmutable('+3 days')));

        self::assertSame(StatutCandidature::ENTRETIEN, $candidature->getStatut());
        self::assertSame($candidature, $candidature->getEntretien()?->getCandidature());
    }

    public function testUneCandidatureClotureeNeChangePlusDeStatut(): void
    {
        $candidature = (new Candidat())->postuler($this->offreOuverte(), 'lettre', 'cv.pdf');
        $candidature->changerStatut(StatutCandidature::REFUSEE);

        self::assertTrue($candidature->estCloturee());
        $this->expectException(\DomainException::class);
        $candidature->changerStatut(StatutCandidature::ACCEPTEE);
    }
}
