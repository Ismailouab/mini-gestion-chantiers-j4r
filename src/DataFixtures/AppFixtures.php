<?php

namespace App\DataFixtures;

use App\Entity\Chantier;
use App\Entity\Equipement;
use App\Enum\StatutChantier;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $echafaudage10m = (new Equipement())
            ->setNom('Échafaudage 10 m')
            ->setQuantite(4);

        $echafaudageRoulant = (new Equipement())
            ->setNom('Échafaudage roulant')
            ->setQuantite(2);

        $gardeCorps = (new Equipement())
            ->setNom('Garde-corps')
            ->setQuantite(20);

        $plancherAcier = (new Equipement())
            ->setNom('Plancher acier')
            ->setQuantite(15);

        $verinPied = (new Equipement())
            ->setNom('Vérin de pied')
            ->setQuantite(12);

        $manager->persist($echafaudage10m);
        $manager->persist($echafaudageRoulant);
        $manager->persist($gardeCorps);
        $manager->persist($plancherAcier);
        $manager->persist($verinPied);

        $chantier1 = (new Chantier())
            ->setNom('Ravalement façade immeuble')
            ->setAdresse('12 rue de la République, Paris')
            ->setDateDebut(new \DateTimeImmutable('2026-08-01'))
            ->setStatut(StatutChantier::EN_COURS)
            ->addEquipement($echafaudage10m)
            ->addEquipement($gardeCorps)
            ->addEquipement($plancherAcier);

        $chantier2 = (new Chantier())
            ->setNom('Réfection toiture')
            ->setAdresse('8 avenue Victor Hugo, Lyon')
            ->setDateDebut(new \DateTimeImmutable('2026-08-20'))
            ->setStatut(StatutChantier::EN_ATTENTE)
            ->addEquipement($echafaudageRoulant)
            ->addEquipement($gardeCorps);

        $chantier3 = (new Chantier())
            ->setNom('Isolation thermique extérieure')
            ->setAdresse('25 boulevard de Nantes, Rennes')
            ->setDateDebut(new \DateTimeImmutable('2026-07-10'))
            ->setStatut(StatutChantier::TERMINE)
            ->addEquipement($echafaudage10m)
            ->addEquipement($plancherAcier)
            ->addEquipement($verinPied);

        $manager->persist($chantier1);
        $manager->persist($chantier2);
        $manager->persist($chantier3);

        $manager->flush();
    }
}
