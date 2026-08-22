<?php

namespace App\Tests\Controller;

use App\Entity\Chantier;
use App\Enum\StatutChantier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

// Vérifie que l'endpoint AJAX enregistre bien le nouveau statut du chantier.
final class ChantierControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private int $chantierId;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        // Sans redémarrage du noyau, la session du client survit d'une requête à l'autre.
        $this->client->disableReboot();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Le test crée son chantier : il ne dépend pas des fixtures.
        $chantier = (new Chantier())
            ->setNom('Chantier de test')
            ->setAdresse('1 rue des Tests, Rennes')
            ->setDateDebut(new \DateTimeImmutable('2026-08-01'))
            ->setStatut(StatutChantier::EN_COURS);

        $this->entityManager->persist($chantier);
        $this->entityManager->flush();

        $this->chantierId = $chantier->getId();
    }

    protected function tearDown(): void
    {
        $chantier = $this->entityManager->find(Chantier::class, $this->chantierId);

        if (null !== $chantier) {
            $this->entityManager->remove($chantier);
            $this->entityManager->flush();
        }

        parent::tearDown();
    }

    public function testLeStatutEstEnregistre(): void
    {
        // Le token est lu sur le bouton, comme le fait le navigateur.
        $token = $this->client->request('GET', '/')
            ->filter(sprintf('button[data-chantier-id="%d"]', $this->chantierId))
            ->attr('data-csrf-token');

        $this->client->request(
            'POST',
            sprintf('/chantier/%d/statut', $this->chantierId),
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_CSRF_TOKEN' => $token,
            ],
            content: json_encode(['statut' => 'Terminé'], \JSON_THROW_ON_ERROR)
        );

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        $donnees = json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertTrue($donnees['success']);
        self::assertSame('Terminé', $donnees['statut']);

        // Le conteneur est réinitialisé après chaque requête : l'entité doit être relue.
        self::assertSame(
            StatutChantier::TERMINE,
            $this->entityManager->find(Chantier::class, $this->chantierId)->getStatut()
        );
    }
}
