<?php

namespace App\Tests\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Service\StockAlertEmailService;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Mailer\MailerInterface;

class StockAlertEmailServiceTest extends TestCase
{
    private StockAlertEmailService $service;
    private MockObject $productRepository;
    private MockObject $mailer;

    protected function setUp(): void
    {
        $this->productRepository = $this->createMock(ProductRepository::class);
        $this->mailer            = $this->createMock(MailerInterface::class);

        $this->service = new StockAlertEmailService(
            $this->productRepository,
            $this->mailer,
            'test@example.com'
        );
    }

    public function testNoEmailWhenAllStockHealthy(): void
    {
        $this->productRepository->method('findLowStockProducts')->willReturn([]);
        $this->productRepository->method('findBetweenQuantity')->willReturn([]);

        $this->mailer->expects($this->never())->method('send');

        $result = $this->service->checkAndSendAlerts();

        $this->assertSame(0, $result['emails_sent']);
        $this->assertSame(0, $result['critical']);
        $this->assertSame(0, $result['low']);
    }

    public function testEmailSentWhenCriticalProductsExist(): void
    {
        $critical = [$this->makeProduct(1, 'Prod Critique', 3)];

        $this->productRepository->method('findLowStockProducts')->willReturn($critical);
        $this->productRepository->method('findBetweenQuantity')->willReturn([]);

        $this->mailer->expects($this->once())->method('send');

        $result = $this->service->checkAndSendAlerts();

        $this->assertSame(1, $result['emails_sent']);
        $this->assertSame(1, $result['critical']);
    }

    public function testEmailSentWhenLowStockProductsExist(): void
    {
        $low = [$this->makeProduct(1, 'Prod Faible', 8)];

        $this->productRepository->method('findLowStockProducts')->willReturn([]);
        $this->productRepository->method('findBetweenQuantity')->willReturn($low);

        $this->mailer->expects($this->once())->method('send');

        $result = $this->service->checkAndSendAlerts();

        $this->assertSame(1, $result['emails_sent']);
        $this->assertSame(0, $result['critical']);
        $this->assertSame(1, $result['low']);
    }

    public function testSingleEmailForBothCriticalAndLow(): void
    {
        $critical = [$this->makeProduct(1, 'Critique', 2)];
        $low      = [$this->makeProduct(2, 'Faible',   7)];

        $this->productRepository->method('findLowStockProducts')->willReturn($critical);
        $this->productRepository->method('findBetweenQuantity')->willReturn($low);

        // Un seul email groupé
        $this->mailer->expects($this->once())->method('send');

        $result = $this->service->checkAndSendAlerts();

        $this->assertSame(1, $result['emails_sent']);
    }

    private function makeProduct(int $id, string $name, int $qty): Product
    {
        $p = new Product();
        $p->setName($name);
        $p->setDescription('Test');
        $p->setPrice('10.00');
        $p->setQuantity($qty);
        $p->setCreatedAt(new \DateTimeImmutable());
        $p->setUpdatedAt(new \DateTimeImmutable());

        $ref  = new \ReflectionClass($p);
        $prop = $ref->getProperty('id');
        $prop->setAccessible(true);
        $prop->setValue($p, $id);

        return $p;
    }
}
