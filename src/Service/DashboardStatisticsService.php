<?php

namespace App\Service;

use App\Entity\Tenant;
use App\Repository\ProductRepository;
use App\Repository\StockMovementRepository;
use App\Repository\TicketRepository;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class DashboardStatisticsService
{
    public function __construct(
        private ProductRepository $productRepository,
        private StockMovementRepository $stockMovementRepository,
        private TicketRepository $ticketRepository,
        private CacheInterface $dashboardCache,
        private CacheInterface $stockCache
    ) {}

    public function getDashboardStats(): array
    {
        $cacheKey = 'dashboard_stats';
        
        return $this->dashboardCache->get($cacheKey, function (ItemInterface $item) {
            $item->expiresAfter(600); // 10 minutes
            
            $productStats = $this->getProductStats();
            $stockStats = $this->getStockStats();

            return [
                'totalProducts' => $productStats['totalProducts'],
                'totalValue' => $productStats['totalValue'],
                'lowStock' => $productStats['lowStock'],
                'todayMovements' => $stockStats['movementsToday'],
            ];
        });
    }

    private function getProductStats(): array
    {
        $totalProducts = $this->productRepository->count([]);
        $totalValue = $this->productRepository->calculateTotalValue();
        $lowStock = $this->productRepository->countLowStock();
        $criticalStock = $this->productRepository->countCriticalStock();

        return [
            'totalProducts' => $totalProducts,
            'totalValue' => $totalValue,
            'lowStock' => $lowStock,
            'criticalStock' => $criticalStock
        ];
    }

    private function getStockStats(): array
    {
        $cacheKey = 'stock_stats';
        
        return $this->stockCache->get($cacheKey, function (ItemInterface $item) {
            $item->expiresAfter(300); // 5 minutes
            
            $movementsToday = $this->stockMovementRepository->countMovementsToday();
            $totalIn = $this->stockMovementRepository->countIn();
            $totalOut = $this->stockMovementRepository->countOut();

            return [
                'movementsToday' => $movementsToday,
                'totalIn' => $totalIn,
                'totalOut' => $totalOut
            ];
        });
    }

    private function getTicketStats(): array
    {
        $byStatus = $this->ticketRepository->countByStatus();
        $open = ($byStatus['OPEN'] ?? 0) + ($byStatus['ASSIGNED'] ?? 0)
            + ($byStatus['IN_PROGRESS'] ?? 0) + ($byStatus['PENDING'] ?? 0);

        return [
            'totalTickets' => array_sum($byStatus),
            'openTickets' => $open,
            'resolvedToday' => $this->ticketRepository->countResolvedToday(),
            'criticalOpen' => $this->ticketRepository->countOpenCritical(),
            'byStatus' => $byStatus
        ];
    }

    private function getRecentActivity(int $limit = 10): array
    {
        $movements = $this->stockMovementRepository->findRecentWithDetails($limit);

        return array_map(function ($movement) {
            return [
                'id' => $movement->getId(),
                'type' => $movement->getType(),
                'productName' => $movement->getProduct()?->getName(),
                'quantity' => $movement->getQuantity(),
                'userEmail' => $movement->getUser()?->getEmail(),
                'createdAt' => $movement->getCreatedAt()->format(\DateTimeInterface::ATOM)
            ];
        }, $movements);
    }

    public function getGraphData(string $period = '30d'): array
    {
        $cacheKey = 'graph_data_' . $period;
        
        return $this->dashboardCache->get($cacheKey, function (ItemInterface $item) use ($period) {
            $item->expiresAfter(600); // 10 minutes
            
            $from = new \DateTimeImmutable("-{$period}");
            $to = new \DateTimeImmutable();

            $valueByDay = $this->productRepository->getValueByDay($from, $to);

            return array_map(function ($item) {
                return [
                    'name' => $item['day'],
                    'value' => (float)$item['value']
                ];
            }, $valueByDay);
        });
    }
}
