<?php

namespace App\Controller\Api;

use App\Service\DashboardStatisticsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/dashboard')]
#[IsGranted('ROLE_USER')]
class DashboardApiController extends AbstractController
{
    public function __construct(private DashboardStatisticsService $dashboardStatisticsService)
    {
    }

    #[Route('/summary', name: 'api_dashboard_summary', methods: ['GET'])]
    public function summary(): JsonResponse
    {
        $stats = $this->dashboardStatisticsService->getDashboardStats();

        return $this->json($stats);
    }

    #[Route('/graphs', name: 'api_dashboard_graphs', methods: ['GET'])]
    public function graphs(Request $request): JsonResponse
    {
        $period = $request->query->get('period', '30d');
        $graphData = $this->dashboardStatisticsService->getGraphData($period);

        return $this->json($graphData);
    }
}
