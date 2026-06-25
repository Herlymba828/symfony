<?php

namespace App\Tests\Entity;

use App\Entity\Product;
use App\Entity\StockMovement;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

class StockMovementEntityTest extends TestCase
{
    private function makeStockMovement(): StockMovement
    {
        $product = new Product();
        $product->setName('Test Product');
        
        $user = new User();
        $user->setEmail('user@example.com');
        
        $movement = new StockMovement();
        $movement->setProduct($product);
        $movement->setQuantity(5);
        $movement->setType('in');
        $movement->setReason('Test reason');
        $movement->setUser($user);
        $movement->setCreatedAt(new \DateTimeImmutable());
        
        return $movement;
    }

    public function testGettersAndSetters(): void
    {
        $movement = $this->makeStockMovement();

        $this->assertSame(5, $movement->getQuantity());
        $this->assertSame('in', $movement->getType());
        $this->assertSame('Test reason', $movement->getReason());
        $this->assertNotNull($movement->getProduct());
        $this->assertNotNull($movement->getUser());
        $this->assertNull($movement->getId());
    }
}
