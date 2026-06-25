<?php

namespace App\Tests\Service;

use App\Domain\Ticket\TicketReferenceGenerator;
use App\Entity\Tenant;
use App\Repository\TicketRepository;
use PHPUnit\Framework\TestCase;

class TicketReferenceGeneratorTest extends TestCase
{
    public function testGenerate(): void
    {
        $year = (new \DateTimeImmutable())->format('Y');
        $expectedCount = 5;
        
        $ticketRepository = $this->createMock(TicketRepository::class);
        $ticketRepository->expects($this->once())
            ->method('countForTenantAndYear')
            ->willReturn($expectedCount);
        
        $tenant = new Tenant();
        $tenant->setName('Test Tenant');
        
        $generator = new TicketReferenceGenerator($ticketRepository);
        $reference = $generator->generate($tenant);
        
        $this->assertEquals(sprintf('TKT-%s-%05d', $year, $expectedCount + 1), $reference);
    }
}
