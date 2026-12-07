<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Alerte;
use App\Entity\Offre;
use App\Enum\TypeContrat;
use PHPUnit\Framework\TestCase;

final class AlerteTest extends TestCase
{
    private function offre(): Offre
    {
        $offre = (new Offre())
            ->setTitre('Stage PFE robotique')
            ->setDescription('Robot mobile autonome sous ROS')
            ->setVille('Sousse')
            ->setTypeContrat(TypeContrat::STAGE)
            ->setDateExpiration(new \DateTimeImmutable('+5 days'));
        $offre->publier();

        return $offre;
    }

    public function testUneAlerteSansCritereCorrespondATouteOffreOuverte(): void
    {
        self::assertTrue((new Alerte())->correspond($this->offre()));
    }

    public function testTousLesCriteresDoiventCorrespondre(): void
    {
        $alerte = (new Alerte())->setMotsCles('robot ROS')->setVille('sousse')->setTypeContrat(TypeContrat::STAGE);
        self::assertTrue($alerte->correspond($this->offre()));

        $alerte->setTypeContrat(TypeContrat::CDI);
        self::assertFalse($alerte->correspond($this->offre()));
    }

    public function testFrequenceDEnvoi(): void
    {
        $alerte = (new Alerte())->setFrequence('hebdomadaire');
        self::assertTrue($alerte->estDue(), 'jamais envoyée : due');

        $alerte->setDernierEnvoi(new \DateTimeImmutable('-2 days'));
        self::assertFalse($alerte->estDue());

        $alerte->setDernierEnvoi(new \DateTimeImmutable('-8 days'));
        self::assertTrue($alerte->estDue());
    }
}
