<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Offre;
use App\Enum\StatutOffre;
use PHPUnit\Framework\TestCase;

final class OffreTest extends TestCase
{
    public function testUneNouvelleOffreEstUnBrouillonNonVisible(): void
    {
        $offre = new Offre();

        self::assertSame(StatutOffre::BROUILLON, $offre->getStatut());
        self::assertFalse($offre->estOuverte());
    }

    public function testPublierRendLOffreOuverteEtDateLaPublication(): void
    {
        $offre = (new Offre())->setDateExpiration(new \DateTimeImmutable('+10 days'));
        $offre->publier();

        self::assertTrue($offre->estOuverte());
        self::assertNotNull($offre->getDatePublication());
    }

    public function testUneOffreDontLaDateEstPasseeEstExpiree(): void
    {
        $offre = (new Offre())->setDateExpiration(new \DateTimeImmutable('+1 day'));
        $offre->publier();
        $offre->setDateExpiration(new \DateTimeImmutable('-1 day'));

        self::assertTrue($offre->estExpiree());
        self::assertFalse($offre->estOuverte());
        self::assertSame(StatutOffre::EXPIREE, $offre->getStatutEffectif());
    }

    public function testOnNePeutPasPublierUneOffreExpiree(): void
    {
        $offre = (new Offre())->setDateExpiration(new \DateTimeImmutable('-2 days'));

        $this->expectException(\DomainException::class);
        $offre->publier();
    }

    public function testOnNePeutPasRepublierUneOffreArchivee(): void
    {
        $offre = new Offre();
        $offre->archiver();

        $this->expectException(\DomainException::class);
        $offre->publier();
    }

    public function testFourchetteDeSalaire(): void
    {
        $offre = (new Offre())->setSalaireMin(2000)->setSalaireMax(3000);
        self::assertSame('2 000 – 3 000 TND', $offre->getFourchetteSalaire());

        $offre->setSalaireMax(null);
        self::assertSame('À partir de 2 000 TND', $offre->getFourchetteSalaire());

        $offre->setSalaireMin(null);
        self::assertNull($offre->getFourchetteSalaire());
    }
}
