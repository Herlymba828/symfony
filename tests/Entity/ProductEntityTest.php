<?php

namespace App\Tests\Entity;

use App\Entity\Category;
use App\Entity\Product;
use PHPUnit\Framework\TestCase;

class ProductEntityTest extends TestCase
{
    private function makeProduct(): Product
    {
        $p = new Product();
        $p->setName('Test Produit');
        $p->setDescription('Une description');
        $p->setPrice('49.99');
        $p->setQuantity(10);
        $p->setCreatedAt(new \DateTimeImmutable());
        $p->setUpdatedAt(new \DateTimeImmutable());
        return $p;
    }

    public function testGettersAndSetters(): void
    {
        $p = $this->makeProduct();

        $this->assertSame('Test Produit', $p->getName());
        $this->assertSame('Une description', $p->getDescription());
        $this->assertSame('49.99', $p->getPrice());
        $this->assertSame(10, $p->getQuantity());
        $this->assertNull($p->getId());
        $this->assertNull($p->getImageFilename());
        $this->assertNull($p->getCategory());
    }

    public function testSetName(): void
    {
        $p = $this->makeProduct();
        $p->setName('Nouveau Nom');
        $this->assertSame('Nouveau Nom', $p->getName());
    }

    public function testSetPrice(): void
    {
        $p = $this->makeProduct();
        $p->setPrice('199.99');
        $this->assertSame('199.99', $p->getPrice());
    }

    public function testSetQuantityZero(): void
    {
        $p = $this->makeProduct();
        $p->setQuantity(0);
        $this->assertSame(0, $p->getQuantity());
    }

    public function testImageFilename(): void
    {
        $p = $this->makeProduct();
        $p->setImageFilename('image.jpg');
        $this->assertSame('image.jpg', $p->getImageFilename());
        $p->setImageFilename(null);
        $this->assertNull($p->getImageFilename());
    }

    public function testCategoryRelation(): void
    {
        $p = $this->makeProduct();
        $cat = new Category();
        $cat->setName('Électronique');
        $cat->setSlug('electronique');

        $p->setCategory($cat);
        $this->assertSame($cat, $p->getCategory());
        $this->assertSame('Électronique', $p->getCategory()->getName());
    }

    public function testSetCategoryNull(): void
    {
        $p = $this->makeProduct();
        $p->setCategory(null);
        $this->assertNull($p->getCategory());
    }

    public function testTimestamps(): void
    {
        $now = new \DateTimeImmutable();
        $p   = $this->makeProduct();
        $p->setCreatedAt($now);
        $p->setUpdatedAt($now);

        $this->assertSame($now, $p->getCreatedAt());
        $this->assertSame($now, $p->getUpdatedAt());
    }
}
