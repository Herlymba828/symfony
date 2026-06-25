<?php

namespace App\Tests\Entity;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\Tenant;
use App\Entity\Ticket;
use App\Entity\TicketCategory;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use PHPUnit\Framework\TestCase;

class TicketEntityTest extends TestCase
{
    private function makeTicket(): Ticket
    {
        $tenant = new Tenant();
        $tenant->setName('Test Tenant');
        
        $user = new User();
        $user->setEmail('test@example.com');
        
        $ticket = new Ticket();
        $ticket->setTenant($tenant);
        $ticket->setReference('TST-001');
        $ticket->setTitle('Test Ticket');
        $ticket->setDescription('Test description');
        $ticket->setStatus(TicketStatus::OPEN);
        $ticket->setPriority(TicketPriority::MEDIUM);
        $ticket->setReporter($user);
        $ticket->setCreatedAt(new \DateTimeImmutable());
        $ticket->setUpdatedAt(new \DateTimeImmutable());
        
        return $ticket;
    }

    public function testGettersAndSetters(): void
    {
        $ticket = $this->makeTicket();

        $this->assertSame('TST-001', $ticket->getReference());
        $this->assertSame('Test Ticket', $ticket->getTitle());
        $this->assertSame('Test description', $ticket->getDescription());
        $this->assertSame(TicketStatus::OPEN, $ticket->getStatus());
        $this->assertSame(TicketPriority::MEDIUM, $ticket->getPriority());
        $this->assertNotNull($ticket->getTenant());
        $this->assertNotNull($ticket->getReporter());
        $this->assertNull($ticket->getId());
    }

    public function testStatusTransition(): void
    {
        $ticket = $this->makeTicket();
        $ticket->setStatus(TicketStatus::IN_PROGRESS);
        $this->assertSame(TicketStatus::IN_PROGRESS, $ticket->getStatus());
        
        $ticket->setStatus(TicketStatus::RESOLVED);
        $this->assertSame(TicketStatus::RESOLVED, $ticket->getStatus());
    }

    public function testTimestamps(): void
    {
        $now = new \DateTimeImmutable();
        $ticket = $this->makeTicket();
        $ticket->setCreatedAt($now);
        $ticket->setUpdatedAt($now);

        $this->assertSame($now, $ticket->getCreatedAt());
        $this->assertSame($now, $ticket->getUpdatedAt());
    }
}
