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
    
    echo "=== Checking Users ===\n";
    $users = $conn->fetchAllAssociative('SELECT id, email, tenant_id FROM user');
    foreach ($users as $user) {
        echo "  User {$user['id']}: {$user['email']}, tenant_id: " . ($user['tenant_id'] ?? 'null') . "\n";
    }
    
    echo "\n=== Checking Products ===\n";
    $products = $conn->fetchAllAssociative('SELECT id, name, quantity, tenant_id FROM product');
    foreach ($products as $product) {
        echo "  Product {$product['id']}: {$product['name']}, qty: {$product['quantity']}, tenant_id: " . ($product['tenant_id'] ?? 'null') . "\n";
    }
    
    echo "\n=== Checking Tenants ===\n";
    $tenants = $conn->fetchAllAssociative('SELECT * FROM tenant');
    foreach ($tenants as $tenant) {
        echo "  Tenant {$tenant['id']}: {$tenant['name']}\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
