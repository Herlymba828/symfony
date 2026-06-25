<?php

namespace App\Tests\Entity;

use App\Entity\Category;
use App\Entity\Product;
use PHPUnit\Framework\TestCase;

class CategoryEntityTest extends TestCase
{
    private function makeCategory(): Category
    {
        $c = new Category();
        $c->setName('Électronique');
        $c->setSlug('electronique');
        return $c;
    }

    public function testDefaultValues(): void
    {
        $c = $this->makeCategory();

        $this->assertNull($c->getId());
        $this->assertTrue($c->isActive());
        $this->assertSame(0, $c->getPosition());
        $this->assertNull($c->getDescription());
        $this->assertNull($c->getColor());
        $this->assertNull($c->getIcon());
        $this->assertNotNull($c->getCreatedAt());
        $this->assertNotNull($c->getUpdatedAt());
    }

    public function testGettersAndSetters(): void
    {
        $c = $this->makeCategory();
        $c->setDescription('Description test');
        $c->setColor('#ff0000');
        $c->setIcon('fa-laptop');
        $c->setPosition(3);
        $c->setActive(false);

        $this->assertSame('Électronique', $c->getName());
        $this->assertSame('electronique', $c->getSlug());
        $this->assertSame('Description test', $c->getDescription());
        $this->assertSame('#ff0000', $c->getColor());
        $this->assertSame('fa-laptop', $c->getIcon());
        $this->assertSame(3, $c->getPosition());
        $this->assertFalse($c->isActive());
    }

    public function testToString(): void
    {
        $c = $this->makeCategory();
        $this->assertSame('Électronique', (string) $c);
    }

    public function testProductsCollection(): void
    {
        $c = $this->makeCategory();
        $this->assertSame(0, $c->getProductsCount());

        $p = new Product();
        $p->setName('Laptop');
        $p->setDescription('Test');
        $p->setPrice('999.00');
        $p->setQuantity(5);
        $p->setCreatedAt(new \DateTimeImmutable());
        $p->setUpdatedAt(new \DateTimeImmutable());

        $c->addProduct($p);

        $this->assertSame(1, $c->getProductsCount());
        $this->assertSame($c, $p->getCategory());
    }

    public function testAddProductIdempotent(): void
    {
        $c = $this->makeCategory();
        $p = new Product();
        $p->setName('A');
        $p->setDescription('B');
        $p->setPrice('1.00');
        $p->setQuantity(1);
        $p->setCreatedAt(new \DateTimeImmutable());
        $p->setUpdatedAt(new \DateTimeImmutable());

        $c->addProduct($p);
        $c->addProduct($p); // doublon

        $this->assertSame(1, $c->getProductsCount());
    }

    public function testRemoveProduct(): void
    {
        $c = $this->makeCategory();
        $p = new Product();
        $p->setName('A');
        $p->setDescription('B');
        $p->setPrice('1.00');
        $p->setQuantity(1);
        $p->setCreatedAt(new \DateTimeImmutable());
        $p->setUpdatedAt(new \DateTimeImmutable());

        $c->addProduct($p);
        $c->removeProduct($p);

        $this->assertSame(0, $c->getProductsCount());
        $this->assertNull($p->getCategory());
    }

    public function testGetTotalValue(): void
    {
        $c = $this->makeCategory();

        $p1 = $this->makeProductWith('100.00', 5);  // 500
        $p2 = $this->makeProductWith('25.00', 10);  // 250

        $c->addProduct($p1);
        $c->addProduct($p2);

        $this->assertEqualsWithDelta(750.0, $c->getTotalValue(), 0.01);
    }

    public function testActiveProductsCount(): void
    {
        $c = $this->makeCategory();

        $c->addProduct($this->makeProductWith('10.00', 5));  // en stock
        $c->addProduct($this->makeProductWith('10.00', 0));  // rupture

        $this->assertSame(2, $c->getProductsCount());
        $this->assertSame(1, $c->getActiveProductsCount()); // qty > 0
    }

    private function makeProductWith(string $price, int $qty): Product
    {
        $p = new Product();
        $p->setName('Produit Test');
        $p->setDescription('Test');
        $p->setPrice($price);
        $p->setQuantity($qty);
        $p->setCreatedAt(new \DateTimeImmutable());
        $p->setUpdatedAt(new \DateTimeImmutable());
        return $p;
    }
}
