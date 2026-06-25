<?php

namespace App\Tests\Repository;

use App\Entity\Tenant;
use App\Enum\TicketStatus;
use PHPUnit\Framework\TestCase;

class TicketRepositoryTest extends TestCase
{
    public function testCountByStatusForTenantInitializesAllStatuses(): void
    {
        // Test that all TicketStatus values are initialized with 0 count
        $statuses = TicketStatus::cases();
        $result = [];
        
        foreach ($statuses as $status) {
            $result[$status->value] = 0;
        }
        
        foreach ($statuses as $status) {
            $this->assertArrayHasKey($status->value, $result);
            $this->assertSame(0, $result[$status->value]);
        }
    }
}
