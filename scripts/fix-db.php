<?php

$dbPath = __DIR__ . '/../var/data/symphony.db';
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
    // Check if tenant_id column exists
    $stmt = $pdo->query("PRAGMA table_info(product)");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $hasTenantId = false;
    foreach ($columns as $col) {
        if ($col['name'] === 'tenant_id') {
            $hasTenantId = true;
            break;
        }
    }

    if (!$hasTenantId) {
        echo "Adding tenant_id column to product table...\n";
        $pdo->exec("ALTER TABLE product ADD COLUMN tenant_id INTEGER");
        echo "✅ Column added!\n";
    } else {
        echo "tenant_id column already exists!\n";
    }

    // Get first tenant
    $tenant = $pdo->query("SELECT * FROM tenant LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($tenant) {
        echo "Updating products with tenant_id = " . $tenant['id'] . "...\n";
        $count = $pdo->exec("UPDATE product SET tenant_id = " . $tenant['id'] . " WHERE tenant_id IS NULL");
        echo "✅ Updated $count products!\n";
    }

    // Check results
    echo "\nProducts (first 5):\n";
    $stmt = $pdo->query("SELECT id, name, tenant_id FROM product LIMIT 5");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "  - {$row['name']} (tenant: {$row['tenant_id']})\n";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
