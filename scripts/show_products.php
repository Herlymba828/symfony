<?php

use App\Entity\Product;
use App\Entity\User;

require __DIR__.'/../vendor/autoload.php';

(new Symfony\Component\Dotenv\Dotenv())
    ->bootEnv(__DIR__.'/../.env');

$kernel = new App\Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();
$entityManager = $container->get('doctrine')->getManager();

$productRepository = $entityManager->getRepository(Product::class);
$products = $productRepository->findAll();

echo "=== " . count($products) . " produits en base de données ===\n";
foreach ($products as $product) {
    echo "- " . $product->getName() . " (quantité: " . $product->getQuantity() . ", prix: " . $product->getPrice() . "€)\n";
}
