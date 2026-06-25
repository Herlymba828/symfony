<?php

use App\Entity\Product;
use App\Entity\User;
use DateTimeImmutable;

require __DIR__.'/../vendor/autoload.php';

(new Symfony\Component\Dotenv\Dotenv())
    ->bootEnv(__DIR__.'/../.env');

$kernel = new App\Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();
$entityManager = $container->get('doctrine')->getManager();

// Get a test user (admin) to get tenant
$userRepository = $entityManager->getRepository(User::class);
/** @var User $adminUser */
$adminUser = $userRepository->findOneByEmail('admin@symphony.com');
if (!$adminUser) {
    echo "Admin user not found!\n";
    exit(1);
}

$tenant = $adminUser->getTenant();
if (!$tenant) {
    echo "Tenant not found!\n";
    exit(1);
}

// Check if products already exist
$productRepository = $entityManager->getRepository(Product::class);
if (count($productRepository->findAll()) > 0) {
    echo "Test products already exist!\n";
    exit(0);
}

$productsData = [
    [
        'name' => 'Ordinateur Portable Pro',
        'brand' => 'TechBrand',
        'model' => 'TB-PRO-15',
        'description' => 'Ordinateur portable haute performance avec écran 15 pouces, 16 Go RAM et SSD 512 Go',
        'price' => '1299.99',
        'quantity' => 10,
    ],
    [
        'name' => 'Souris Sans Fil Pro',
        'brand' => 'PeripheralsCo',
        'model' => 'PW-SF-2024',
        'description' => 'Souris ergonomique sans fil avec capteur optique 1600 DPI',
        'price' => '49.99',
        'quantity' => 50,
    ],
    [
        'name' => 'Écran 27 Pouces 4K',
        'brand' => 'DisplayTech',
        'model' => 'DT-274K',
        'description' => 'Écran 27 pouces 4K UHD avec résolution 3840x2160 et HDR 10',
        'price' => '399.99',
        'quantity' => 8,
    ],
    [
        'name' => 'Clavier Mécanique RGB',
        'brand' => 'TypeMaster',
        'model' => 'TM-RGB-PRO',
        'description' => 'Clavier mécanique avec switchs Cherry MX et éclairage RGB par touche',
        'price' => '149.99',
        'quantity' => 25,
    ],
    [
        'name' => 'Webcam HD 1080p',
        'brand' => 'VideoTech',
        'model' => 'VT-HD-1080',
        'description' => 'Webcam Full HD avec micro intégré et correction automatique de lumière',
        'price' => '79.99',
        'quantity' => 30,
    ],
];

foreach ($productsData as $data) {
    $product = new Product();
    $product->setName($data['name']);
    $product->setBrand($data['brand']);
    $product->setModel($data['model']);
    $product->setDescription($data['description']);
    $product->setPrice($data['price']);
    $product->setQuantity($data['quantity']);
    $product->setTenant($tenant);
    $product->setCreatedAt(new DateTimeImmutable());
    $product->setUpdatedAt(new DateTimeImmutable());
    $entityManager->persist($product);
}

$entityManager->flush();
echo "Successfully added ".count($productsData)." test products!\n";
