<?php

namespace App\Controller;

use App\Enum\StatutChantier;
use App\Repository\ChantierRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ChantierController extends AbstractController
{
    // Affiche la liste des chantiers avec leurs équipements.
    #[Route('/', name: 'app_chantier', methods: ['GET'])]
    public function index(ChantierRepository $chantierRepository): Response
    {
        return $this->render('chantier/index.html.twig', [
            'chantiers' => $chantierRepository->findAll(),
        ]);
    }

    // Change le statut d'un chantier depuis une requête AJAX.
    #[Route('/chantier/{id}/statut', name: 'app_chantier_statut', methods: ['POST'])]
    public function changerStatut(
        int $id,
        Request $request,
        ChantierRepository $chantierRepository,
        EntityManagerInterface $entityManager,
        LoggerInterface $logger,
    ): JsonResponse {
        // Le chantier est cherché à la main : l'EntityValueResolver répondrait une page HTML.
        $chantier = $chantierRepository->find($id);

        if (null === $chantier) {
            return $this->erreur('Ce chantier n’existe plus. Rechargez la page.', Response::HTTP_NOT_FOUND);
        }

        if (!$this->isCsrfTokenValid('chantier_statut_' . $id, $request->headers->get('X-CSRF-TOKEN'))) {
            return $this->erreur('Votre session a expiré. Rechargez la page puis réessayez.', Response::HTTP_FORBIDDEN);
        }

        $statut = $this->statutDemande($request);

        if (null === $statut) {
            return $this->erreur('Statut demandé inconnu.', Response::HTTP_BAD_REQUEST);
        }

        $chantier->setStatut($statut);

        try {
            $entityManager->flush();
        } catch (\Throwable $exception) {
            // Base injoignable ou écriture refusée : message lisible ici, détail dans les logs.
            $logger->error('Échec de la mise à jour du chantier {id}.', ['id' => $id, 'exception' => $exception]);

            return $this->erreur(
                'La mise à jour n’a pas pu être enregistrée. Réessayez dans un instant.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }

        return $this->json([
            'success' => true,
            'statut' => $statut->value,
            'message' => sprintf('« %s » est désormais au statut « %s ».', $chantier->getNom(), $statut->value),
        ]);
    }

    // Retourne le statut envoyé dans le corps JSON, ou null s'il est absent ou invalide.
    private function statutDemande(Request $request): ?StatutChantier
    {
        try {
            $statut = $request->getPayload()->get('statut');
        } catch (\Throwable) {
            return null;
        }

        return \is_string($statut) ? StatutChantier::tryFrom($statut) : null;
    }

    private function erreur(string $message, int $statusCode): JsonResponse
    {
        return $this->json([
            'success' => false,
            'message' => $message,
        ], $statusCode);
    }
}
