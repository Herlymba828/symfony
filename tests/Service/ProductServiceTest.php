<?php

namespace App\Tests\Service;

use App\Entity\Product;
use App\Entity\Category;
use App\Repository\ProductRepository;
use App\Service\AuditLogService;
use App\Service\ProductService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class ProductServiceTest extends TestCase
{
    private ProductService $productService;
    private MockObject $productRepository;
    private MockObject $entityManager;
    private MockObject $auditLogService;
    private MockObject $eventDispatcher;

    protected function setUp(): void
    {
        $this->productRepository = $this->createMock(ProductRepository::class);
        $this->entityManager     = $this->createMock(EntityManagerInterface::class);
        $this->auditLogService   = $this->createMock(AuditLogService::class);
        $this->eventDispatcher   = $this->createMock(EventDispatcherInterface::class);

        $this->productService = new ProductService(
            $this->productRepository,
            $this->entityManager,
            $this->auditLogService,
            $this->eventDispatcher
        );
    }

    // -------------------------------------------------------------------
    // getStatistics()
    // -------------------------------------------------------------------

    public function testGetStatisticsWithNoProducts(): void
    {
        $this->productRepository->method('getStatistics')->willReturn([
            'total_products' => 0,
            'total_value' => 0.0,
            'total_quantity' => 0,
            'average_price' => 0.0,
            'min_price' => 0.0,
            'max_price' => 0.0,
            'low_stock_products' => 0
        ]);

        $stats = $this->productService->getStatistics();

        $this->assertSame(0, $stats['total_products']);
        $this->assertSame(0, $stats['low_stock_products']);
        $this->assertSame(0, $stats['total_quantity']);
        $this->assertEqualsWithDelta(0.0, (float)$stats['total_value'], 0.001);
        $this->assertEqualsWithDelta(0.0, (float)$stats['average_price'], 0.001);
    }

    public function testGetStatisticsWithProducts(): void
    {
        $this->productRepository->method('getStatistics')->willReturn([
            'total_products' => 3,
            'total_value' => 6280.0,
            'total_quantity' => 58,
            'average_price' => 345.0,
            'min_price' => 10.0,
            'max_price' => 1000.0,
            'low_stock_products' => 2
        ]);

        $stats = $this->productService->getStatistics();

        $this->assertSame(3, $stats['total_products']);
        $this->assertEqualsWithDelta(6280.0, $stats['total_value'], 0.01);
        $this->assertSame(58, $stats['total_quantity']);
        $this->assertSame(2, $stats['low_stock_products']);
    }

    public function testGetStatisticsLowStockPercentage(): void
    {
        $this->productRepository->method('getStatistics')->willReturn([
            'total_products' => 4,
            'total_value' => 2040.0,
            'total_quantity' => 104,
            'average_price' => 10.0,
            'min_price' => 10.0,
            'max_price' => 10.0,
            'low_stock_products' => 2
        ]);

        $stats = $this->productService->getStatistics();

        $this->assertEqualsWithDelta(50.0, $stats['low_stock_percentage'], 0.01);
    }

    // -------------------------------------------------------------------
    // getLowStockProducts()
    // -------------------------------------------------------------------

    public function testGetLowStockProducts(): void
    {
        $lowStock = [$this->makeProduct(1, 'Cable', '5.00', 3)];

        $this->productRepository
            ->expects($this->once())
            ->method('findByQuantityBelow')
            ->with(10)
            ->willReturn($lowStock);

        $result = $this->productService->getLowStockProducts();

        $this->assertCount(1, $result);
    }

    public function testGetLowStockProductsCustomThreshold(): void
    {
        $this->productRepository
            ->expects($this->once())
            ->method('findByQuantityBelow')
            ->with(5)
            ->willReturn([]);

        $result = $this->productService->getLowStockProducts(5);

        $this->assertEmpty($result);
    }

    // -------------------------------------------------------------------
    // canDeleteProduct()
    // -------------------------------------------------------------------

    public function testCanDeleteProductAlwaysTrue(): void
    {
        $product = $this->makeProduct(1, 'Test', '10.00', 0);
        $this->assertTrue($this->productService->canDeleteProduct($product));
    }

    public function testCanDeleteProductWithStock(): void
    {
        $product = $this->makeProduct(1, 'Test', '10.00', 100);
        $this->assertTrue($this->productService->canDeleteProduct($product));
    }

    // -------------------------------------------------------------------
    // createProduct()
    // -------------------------------------------------------------------

    public function testCreateProductPersistsAndFlushes(): void
    {
        $this->entityManager->expects($this->once())->method('persist');
        $this->entityManager->expects($this->once())->method('flush');
        $this->auditLogService->expects($this->once())->method('logCreate');

        $product = $this->productService->createProduct([
            'name'        => 'Nouveau Produit',
            'description' => 'Description test',
            'price'       => '99.99',
            'quantity'    => 10,
        ]);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertSame('Nouveau Produit', $product->getName());
        $this->assertSame('99.99', $product->getPrice());
        $this->assertSame(10, $product->getQuantity());
        $this->assertNotNull($product->getCreatedAt());
        $this->assertNotNull($product->getUpdatedAt());
    }

    public function testCreateProductSetsTimestamps(): void
    {
        $this->entityManager->method('persist');
        $this->entityManager->method('flush');

        $before = new \DateTimeImmutable();

        $product = $this->productService->createProduct([
            'name'        => 'Produit TS',
            'description' => 'Test timestamps',
            'price'       => '10.00',
            'quantity'    => 5,
        ]);

        $after = new \DateTimeImmutable();

        $this->assertGreaterThanOrEqual($before->getTimestamp(), $product->getCreatedAt()->getTimestamp());
        $this->assertLessThanOrEqual($after->getTimestamp(), $product->getCreatedAt()->getTimestamp());
    }

    // -------------------------------------------------------------------
    // updateProduct()
    // -------------------------------------------------------------------

    public function testUpdateProductLogsChanges(): void
    {
        $product = $this->makeProduct(1, 'Ancien Nom', '50.00', 10);

        $this->entityManager->expects($this->once())->method('flush');
        $this->auditLogService->expects($this->once())->method('logUpdate');

        $updated = $this->productService->updateProduct($product, [
            'name'        => 'Nouveau Nom',
            'description' => $product->getDescription(),
            'price'       => '50.00',
            'quantity'    => 10,
        ]);

        $this->assertSame('Nouveau Nom', $updated->getName());
    }

    public function testUpdateProductNoLogWhenNoChanges(): void
    {
        $product = $this->makeProduct(1, 'Même Nom', '50.00', 10);

        $this->auditLogService->expects($this->never())->method('logUpdate');

        $this->productService->updateProduct($product, [
            'name'        => 'Même Nom',
            'description' => $product->getDescription(),
            'price'       => '50.00',
            'quantity'    => 10,
        ]);
    }

    // -------------------------------------------------------------------
    // deleteProduct()
    // -------------------------------------------------------------------

    public function testDeleteProductRemovesAndFlushes(): void
    {
        $product = $this->makeProduct(1, 'A supprimer', '10.00', 0);

        $this->entityManager->expects($this->once())->method('remove')->with($product);
        $this->entityManager->expects($this->once())->method('flush');
        $this->auditLogService->expects($this->once())->method('logDelete');

        $result = $this->productService->deleteProduct($product);

        $this->assertTrue($result);
    }

    // -------------------------------------------------------------------
    // exportProducts()
    // -------------------------------------------------------------------

    public function testExportProductsReturnsArray(): void
    {
        $p1 = $this->makeProduct(1, 'Export Test', '15.00', 10);

        $this->productRepository->method('findAll')->willReturn([$p1]);

        $export = $this->productService->exportProducts();

        $this->assertIsArray($export);
        $this->assertCount(1, $export);
        $this->assertArrayHasKey('id', $export[0]);
        $this->assertArrayHasKey('name', $export[0]);
        $this->assertArrayHasKey('price', $export[0]);
        $this->assertArrayHasKey('quantity', $export[0]);
        $this->assertArrayHasKey('total_value', $export[0]);
        $this->assertSame(150.0, $export[0]['total_value']);
    }

    public function testExportProductsEmpty(): void
    {
        $this->productRepository->method('findAll')->willReturn([]);

        $export = $this->productService->exportProducts();

        $this->assertIsArray($export);
        $this->assertEmpty($export);
    }

    // -------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------

    private function makeProduct(int $id, string $name, string $price, int $qty): Product
    {
        $product = new Product();
        $product->setName($name);
        $product->setDescription('Description de ' . $name);
        $product->setPrice($price);
        $product->setQuantity($qty);
        $product->setCreatedAt(new \DateTimeImmutable());
        $product->setUpdatedAt(new \DateTimeImmutable());

        // Injecter l'id via ReflectionClass
        $ref = new \ReflectionClass($product);
        $prop = $ref->getProperty('id');
        $prop->setAccessible(true);
        $prop->setValue($product, $id);

        return $product;
    }
}
