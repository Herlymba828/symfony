<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\ProductRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminApiController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
        private TicketRepository $ticketRepository,
        private ProductRepository $productRepository
    ) {
    }

    #[Route('/stats', name: 'api_admin_stats', methods: ['GET'])]
    public function getStats(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();
        $tenant = $user->getTenant();

        // User stats
        $userStats = $this->userRepository->getUserStatistics();
        
        // Ticket stats (open/active tickets)
        $ticketStats = $tenant ? $this->ticketRepository->countByStatusForTenant($tenant) : [];
        $activeTickets = 0;
        foreach ($ticketStats as $status => $count) {
            if (!in_array($status, ['CLOSED', 'REJECTED'])) {
                $activeTickets += $count;
            }
        }
        
        // If no tenant, use global count
        if (!$tenant) {
            $globalStats = $this->ticketRepository->getTicketStatistics();
            $activeTickets = $globalStats['open'];
        }

        // Product stats
        $productCount = $tenant ? $this->productRepository->countByTenant($tenant) : $this->productRepository->count([]);

        return $this->json([
            'totalUsers' => $userStats['total'],
            'activeTickets' => $activeTickets,
            'totalProducts' => $productCount,
        ]);
    }
}