<?php

namespace App\Tests\Entity;

use App\Entity\AuditLog;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class AuditLogEntityTest extends TestCase
{
    private function makeAuditLog(): AuditLog
    {
        $user = new User();
        $user->setEmail('user@example.com');
        
        $log = new AuditLog();
        $log->setAction('create');
        $log->setEntityType('Product');
        $log->setEntityId(1);
        $log->setChanges(json_encode(['name' => 'Test']));
        $log->setUserId('1');
        $log->setUserEmail('user@example.com');
        $log->setIpAddress('127.0.0.1');
        $log->setCreatedAt(new \DateTimeImmutable());
        
        return $log;
    }

    public function testGettersAndSetters(): void
    {
        $log = $this->makeAuditLog();

        $this->assertSame('create', $log->getAction());
        $this->assertSame('Product', $log->getEntityType());
        $this->assertSame(1, $log->getEntityId());
        $this->assertIsString($log->getChanges());
        $this->assertSame('1', $log->getUserId());
        $this->assertSame('user@example.com', $log->getUserEmail());
        $this->assertSame('127.0.0.1', $log->getIpAddress());
        $this->assertNull($log->getId());
    }
}
