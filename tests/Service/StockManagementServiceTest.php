<?php

namespace App\Tests\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Service\AuditLogService;
use App\Service\StockManagementService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class StockManagementServiceTest extends TestCase
{
    private StockManagementService $service;
    private MockObject $productRepository;
    private MockObject $entityManager;
    private MockObject $auditLogService;

    protected function setUp(): void
    {
        $this->productRepository = $this->createMock(ProductRepository::class);
        $this->entityManager     = $this->createMock(EntityManagerInterface::class);
        $this->auditLogService   = $this->createMock(AuditLogService::class);

        $this->service = new StockManagementService(
            $this->productRepository,
            $this->entityManager,
            $this->auditLogService
        );
    }

    // -------------------------------------------------------------------
    // getStockAlerts()
    // -------------------------------------------------------------------

    public function testGetStockAlertsEmpty(): void
    {
        $this->productRepository->method('findByQuantityBelow')->willReturn([]);

        $alerts = $this->service->getStockAlerts();

        $this->assertArrayHasKey('low_stock', $alerts);
        $this->assertArrayHasKey('critical_stock', $alerts);
        $this->assertSame(0, $alerts['total_low_stock']);
        $this->assertSame(0, $alerts['total_critical_stock']);
    }

    public function testGetStockAlertsCriticalCount(): void
    {
        $critical = [$this->makeProduct(1, 'Prod A', 3)];
        $lowAll   = array_merge($critical, [$this->makeProduct(2, 'Prod B', 7)]);

        $this->productRepository
            ->method('findByQuantityBelow')
            ->willReturnCallback(function(int $threshold) use ($critical, $lowAll) {
                return $threshold === StockManagementService::CRITICAL_STOCK_THRESHOLD
                    ? $critical
                    : $lowAll;
            });

        $alerts = $this->service->getStockAlerts();

        $this->assertSame(1, $alerts['total_critical_stock']);
        $this->assertSame(2, $alerts['total_low_stock']);
    }

    // -------------------------------------------------------------------
    // getStockStatistics()
    // -------------------------------------------------------------------

    public function testGetStockStatisticsWithMixedProducts(): void
    {
        $products = [
            $this->makeProduct(1, 'OutOfStock',  0),
            $this->makeProduct(2, 'Critical',    3),
            $this->makeProduct(3, 'LowStock',    7),
            $this->makeProduct(4, 'Healthy',    30),
        ];

        $this->productRepository->method('findAll')->willReturn($products);

        $stats = $this->service->getStockStatistics();

        $this->assertSame(4, $stats['total_products']);
        $this->assertSame(1, $stats['out_of_stock_count']);
        $this->assertSame(1, $stats['critical_stock_count']);
        $this->assertSame(1, $stats['low_stock_count']);
        $this->assertSame(1, $stats['healthy_stock_count']);
        $this->assertSame(40, $stats['total_stock']);
    }

    public function testGetStockStatisticsAllHealthy(): void
    {
        $products = [
            $this->makeProduct(1, 'A', 20),
            $this->makeProduct(2, 'B', 50),
        ];

        $this->productRepository->method('findAll')->willReturn($products);

        $stats = $this->service->getStockStatistics();

        $this->assertSame(0, $stats['out_of_stock_count']);
        $this->assertSame(0, $stats['critical_stock_count']);
        $this->assertSame(0, $stats['low_stock_count']);
        $this->assertSame(2, $stats['healthy_stock_count']);
    }

    // -------------------------------------------------------------------
    // predictStockOut()
    // -------------------------------------------------------------------

    public function testPredictStockOutForHighPriceProductIsStable(): void
    {
        $product = $this->makeProduct(1, 'Expensive', 100);
        $product->setPrice('500.00'); // > 100 → rate = 0.2

        $prediction = $this->service->predictStockOut($product);

        $this->assertSame(100, $prediction['current_stock']);
        $this->assertSame('stable', $prediction['status']);
        $this->assertNotNull($prediction['predicted_stock_out_date']);
    }

    public function testPredictStockOutForZeroStockIsOutOfStock(): void
    {
        $product = $this->makeProduct(1, 'Empty', 0);
        $product->setPrice('5.00'); // cheap → rate = 2.0

        $prediction = $this->service->predictStockOut($product);

        $this->assertSame('out_of_stock', $prediction['status']);
        $this->assertSame(0, $prediction['days_until_stock_out']);
    }

    // -------------------------------------------------------------------
    // updateStock()
    // -------------------------------------------------------------------

    public function testUpdateStockChangesQuantity(): void
    {
        $product = $this->makeProduct(1, 'Produit', 20);

        $this->entityManager->expects($this->once())->method('flush');
        $this->auditLogService->expects($this->once())->method('log');

        $updated = $this->service->updateStock($product, 50, 'test');

        $this->assertSame(50, $updated->getQuantity());
    }

    public function testUpdateStockGeneratesCriticalAlert(): void
    {
        $product = $this->makeProduct(1, 'Produit', 20);

        // Log appelé 2x : une pour stock_update, une pour stock_alert
        $this->auditLogService->expects($this->exactly(2))->method('log');

        $this->service->updateStock($product, 3); // <= CRITICAL_STOCK_THRESHOLD (5)
    }

    public function testUpdateStockGeneratesLowAlert(): void
    {
        $product = $this->makeProduct(1, 'Produit', 20);

        $this->auditLogService->expects($this->exactly(2))->method('log');

        $this->service->updateStock($product, 7); // > 5 et < 10
    }

    public function testUpdateStockNoAlertForHealthyStock(): void
    {
        $product = $this->makeProduct(1, 'Produit', 5);

        // Un seul log : stock_update
        $this->auditLogService->expects($this->exactly(1))->method('log');

        $this->service->updateStock($product, 20);
    }

    // -------------------------------------------------------------------
    // adjustStock()
    // -------------------------------------------------------------------

    public function testAdjustStockAdds(): void
    {
        $product = $this->makeProduct(1, 'Produit', 10);

        $this->auditLogService->method('log');

        $updated = $this->service->adjustStock($product, +5);

        $this->assertSame(15, $updated->getQuantity());
    }

    public function testAdjustStockRemoves(): void
    {
        $product = $this->makeProduct(1, 'Produit', 10);

        $this->auditLogService->method('log');

        $updated = $this->service->adjustStock($product, -4);

        $this->assertSame(6, $updated->getQuantity());
    }

    public function testAdjustStockCannotGoBelowZero(): void
    {
        $product = $this->makeProduct(1, 'Produit', 3);

        $this->auditLogService->method('log');

        $updated = $this->service->adjustStock($product, -10);

        $this->assertSame(0, $updated->getQuantity());
    }

    // -------------------------------------------------------------------
    // generateReplenishmentRecommendations()
    // -------------------------------------------------------------------

    public function testReplenishmentRecommendationsHavePriority(): void
    {
        $critical = [$this->makeProduct(1, 'Urgent', 2)];
        $low      = [$this->makeProduct(2, 'Bientôt', 7)];
        $all      = array_merge($critical, $low);

        $this->productRepository
            ->method('findByQuantityBelow')
            ->willReturnCallback(fn($t) => $t === 5 ? $critical : $all);

        $recs = $this->service->generateReplenishmentRecommendations();

        $this->assertNotEmpty($recs);
        $this->assertSame('urgent', $recs[0]['priority']);
    }

    // -------------------------------------------------------------------
    // Helper
    // -------------------------------------------------------------------

    private function makeProduct(int $id, string $name, int $qty): Product
    {
        $product = new Product();
        $product->setName($name);
        $product->setDescription('Description');
        $product->setPrice('10.00');
        $product->setQuantity($qty);
        $product->setCreatedAt(new \DateTimeImmutable());
        $product->setUpdatedAt(new \DateTimeImmutable());

        $ref = new \ReflectionClass($product);
        $prop = $ref->getProperty('id');
        $prop->setAccessible(true);
        $prop->setValue($product, $id);

        return $product;
    }
}
