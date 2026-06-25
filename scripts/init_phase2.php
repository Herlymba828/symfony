<?php
/**
 * Script d'initialisation Phase 2
 * Crée des catégories et produits de démonstration
 * 
 * Usage: php scripts/init_phase2.php
 */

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
    
    echo "🚀 Initialisation de la Phase 2...\n\n";
    
    // Vérifier si la table category existe
    $tables = $conn->fetchFirstColumn("SHOW TABLES LIKE 'category'");
    
    if (empty($tables)) {
        echo "❌ Erreur: La table 'category' n'existe pas.\n";
        echo "➡️  Exécutez d'abord: php bin/console doctrine:migrations:migrate\n";
        exit(1);
    }
    
    echo "1️⃣  Création des catégories...\n";
    
    $categories = [
        [
            'name' => 'Électronique',
            'slug' => 'electronique',
            'description' => 'Smartphones, tablettes, ordinateurs et accessoires électroniques',
            'color' => '#667eea',
            'icon' => 'laptop',
            'position' => 1
        ],
        [
            'name' => 'Audio',
            'slug' => 'audio',
            'description' => 'Écouteurs, enceintes et équipements audio',
            'color' => '#764ba2',
            'icon' => 'headphones',
            'position' => 2
        ],
        [
            'name' => 'Accessoires',
            'slug' => 'accessoires',
            'description' => 'Claviers, souris et autres accessoires',
            'color' => '#f093fb',
            'icon' => 'mouse',
            'position' => 3
        ],
        [
            'name' => 'Maison connectée',
            'slug' => 'maison-connectee',
            'description' => 'Apple TV, HomePod et appareils connectés',
            'color' => '#4facfe',
            'icon' => 'house',
            'position' => 4
        ]
    ];
    
    $categoryIds = [];
    $now = date('Y-m-d H:i:s');
    
    foreach ($categories as $category) {
        // Vérifier si la catégorie existe déjà
        $existing = $conn->fetchOne(
            'SELECT id FROM category WHERE slug = ?',
            [$category['slug']]
        );
        
        if ($existing) {
            echo "   ⏭️  Catégorie '{$category['name']}' existe déjà\n";
            $categoryIds[$category['slug']] = $existing;
            continue;
        }
        
        $conn->executeStatement(
            'INSERT INTO category (name, slug, description, color, icon, active, position, created_at, updated_at) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $category['name'],
                $category['slug'],
                $category['description'],
                $category['color'],
                $category['icon'],
                1,
                $category['position'],
                $now,
                $now
            ]
        );
        
        $categoryIds[$category['slug']] = $conn->lastInsertId();
        echo "   ✅ Catégorie '{$category['name']}' créée\n";
    }
    
    echo "\n2️⃣  Mise à jour des produits existants avec catégories...\n";
    
    $productCategoryMapping = [
        'iPhone' => 'electronique',
        'iPad' => 'electronique',
        'MacBook' => 'electronique',
        'Mac Studio' => 'electronique',
        'AirPods' => 'audio',
        'Magic Keyboard' => 'accessoires',
        'Apple TV' => 'maison-connectee',
        'Apple Watch' => 'electronique'
    ];
    
    $products = $conn->fetchAllAssociative('SELECT id, name FROM product');
    $updated = 0;
    
    foreach ($products as $product) {
        $productName = $product['name'];
        $categorySlug = null;
        
        // Trouver la catégorie appropriée
        foreach ($productCategoryMapping as $keyword => $slug) {
            if (stripos($productName, $keyword) !== false) {
                $categorySlug = $slug;
                break;
            }
        }
        
        if ($categorySlug && isset($categoryIds[$categorySlug])) {
            $conn->executeStatement(
                'UPDATE product SET category_id = ? WHERE id = ?',
                [$categoryIds[$categorySlug], $product['id']]
            );
            $updated++;
            echo "   ✅ Produit '{$productName}' → Catégorie '{$categorySlug}'\n";
        }
    }
    
    echo "\n3️⃣  Résumé:\n";
    echo "   • Catégories créées: " . count($categoryIds) . "\n";
    echo "   • Produits mis à jour: {$updated}\n";
    
    // Afficher les statistiques
    $stats = $conn->fetchAllAssociative('
        SELECT 
            c.name as category_name,
            COUNT(p.id) as product_count,
            SUM(p.quantity) as total_quantity,
            SUM(p.price * p.quantity) as total_value
        FROM category c
        LEFT JOIN product p ON p.category_id = c.id
        GROUP BY c.id
        ORDER BY c.position
    ');
    
    echo "\n4️⃣  Statistiques par catégorie:\n";
    echo "   " . str_repeat('-', 70) . "\n";
    printf("   %-25s | %8s | %8s | %12s\n", "Catégorie", "Produits", "Stock", "Valeur");
    echo "   " . str_repeat('-', 70) . "\n";
    
    foreach ($stats as $stat) {
        printf(
            "   %-25s | %8d | %8d | %10.2f €\n",
            $stat['category_name'],
            $stat['product_count'] ?: 0,
            $stat['total_quantity'] ?: 0,
            (float) ($stat['total_value'] ?: 0)
        );
    }
    echo "   " . str_repeat('-', 70) . "\n";
    
    echo "\n✅ Initialisation de la Phase 2 terminée avec succès!\n\n";
    echo "📝 Prochaines étapes:\n";
    echo "   1. Accédez à http://localhost:8000/products\n";
    echo "   2. Testez le filtrage par catégorie\n";
    echo "   3. Créez de nouveaux produits avec catégories\n";
    echo "   4. Consultez les statistiques par catégorie\n\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}