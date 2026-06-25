<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->loadEnv(dirname(__DIR__) . '/.env');

$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'dev', (bool) ($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();
$container = $kernel->getContainer();

try {
    $conn = $container->get('doctrine')->getConnection();
    
    // First, let's get a user
    $user = $conn->fetchAssociative('SELECT * FROM user LIMIT 1');
    echo "=== Using User ===\n";
    print_r($user);

    // Now let's get all products
    $products = $conn->fetchAllAssociative('SELECT * FROM product');
    echo "\n=== Products from Database (" . count($products) . ") ===\n";
    foreach ($products as $p) {
        echo "  - {$p['name']} (ID: {$p['id']})\n";
        print_r($p);
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
