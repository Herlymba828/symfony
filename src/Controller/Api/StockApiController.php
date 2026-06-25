<?php

namespace App\Controller\Api;

use App\Entity\StockMovement;
use App\Repository\StockMovementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/stock')]
#[IsGranted('ROLE_USER')]
class StockApiController extends AbstractController
{
    public function __construct(
        private StockMovementRepository $stockMovementRepository
    ) {}

    #[Route('/movements', name: 'api_stock_movements_list', methods: ['GET'])]
    public function movements(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 50);
        $type = $request->query->get('type', '');

        $movements = $this->stockMovementRepository->findRecentWithDetails($limit, $type ?: null);

        return $this->json([
            'data' => $movements,
            'total' => count($movements),
            'page' => $page,
            'limit' => $limit
        ], Response::HTTP_OK, [], ['groups' => ['stock:read']]);
    }

    #[Route('/statistics', name: 'api_stock_statistics', methods: ['GET'])]
    public function statistics(Request $request): JsonResponse
    {
        $from = $request->query->has('from') ? new \DateTimeImmutable($request->query->get('from')) : null;
        $to = $request->query->has('to') ? new \DateTimeImmutable($request->query->get('to')) : null;

        $stats = $this->stockMovementRepository->getEnrichedStatistics($from, $to);

        return $this->json($stats);
    }
}
