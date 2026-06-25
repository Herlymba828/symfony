<?php

namespace App\Tests\Entity;

use App\Entity\Tenant;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserEntityTest extends TestCase
{
    private function makeUser(): User
    {
        $tenant = new Tenant();
        $tenant->setName('Test Tenant');

        $user = new User();
        $user->setEmail('test@example.com');
        $user->setPassword('password');
        $user->setFirstName('John');
        $user->setLastName('Doe');
        $user->setTenant($tenant);
        $user->setRoles(['ROLE_USER']);
        $user->setCreatedAt(new \DateTimeImmutable());

        return $user;
    }

    public function testGettersAndSetters(): void
    {
        $user = $this->makeUser();

        $this->assertSame('test@example.com', $user->getEmail());
        $this->assertSame('John', $user->getFirstName());
        $this->assertSame('Doe', $user->getLastName());
        $this->assertContains('ROLE_USER', $user->getRoles());
        $this->assertNotNull($user->getTenant());
        $this->assertNull($user->getId());
    }

    public function testFullName(): void
    {
        $user = $this->makeUser();
        $this->assertSame('John Doe', $user->getFullName());
    }

    public function testRoles(): void
    {
        $user = $this->makeUser();
        $user->setRoles(['ROLE_ADMIN', 'ROLE_USER']);
        
        $this->assertContains('ROLE_ADMIN', $user->getRoles());
        $this->assertContains('ROLE_USER', $user->getRoles());
    }
}
