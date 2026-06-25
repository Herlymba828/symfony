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
    
    echo "=== Adding tenant_id column to product table ===\n";
    $conn->executeStatement('ALTER TABLE product ADD COLUMN tenant_id INTEGER DEFAULT NULL');
    echo "✅ Column added!\n";
    
    echo "\n=== Getting default tenant ===\n";
    $tenant = $conn->fetchAssociative('SELECT * FROM tenant LIMIT 1');
    print_r($tenant);
    
    echo "\n=== Updating all products to use this tenant ===\n";
    $conn->executeStatement('UPDATE product SET tenant_id = ?', [$tenant['id']]);
    echo "✅ " . $conn->rowCount() . " products updated!\n";
    
    echo "\n=== Verifying update ===\n";
    $products = $conn->fetchAllAssociative('SELECT id, name, tenant_id FROM product LIMIT 5');
    foreach ($products as $p) {
        echo "  - {$p['name']} (ID: {$p['id']}, tenant: {$p['tenant_id']})\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
