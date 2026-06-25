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
    
    $now = new DateTimeImmutable();
    $createdAt = $now->format('Y-m-d H:i:s');
    $updatedAt = $createdAt;

    // 1. Insert Tenant
    echo "📦 Insertion Tenant...\n";
    $tenantId = null;
    $existingTenant = $conn->fetchOne('SELECT id FROM tenant LIMIT 1');
    if (!$existingTenant) {
        $conn->executeStatement(
            'INSERT INTO tenant (name, created_at, updated_at) VALUES (?, ?, ?)',
            ['Symphony Inc.', $createdAt, $updatedAt]
        );
        $tenantId = $conn->lastInsertId();
        echo "✅ Tenant ajouté (ID: $tenantId)\n";
    } else {
        $tenantId = $existingTenant;
        echo "ℹ️ Tenant déjà existant (ID: $tenantId)\n";
    }

    // 2. Insert Categories
    echo "\n📦 Insertion Catégories...\n";
    $categories = [
        ['name' => 'Smartphones', 'description' => 'Téléphones intelligents dernière génération'],
        ['name' => 'Ordinateurs', 'description' => 'MacBooks, iMacs et ordinateurs portables'],
        ['name' => 'Tablettes', 'description' => 'iPad et tablettes professionnelles'],
        ['name' => 'Accessoires', 'description' => 'Écouteurs, claviers et périphériques'],
        ['name' => 'Wearables', 'description' => 'Montres connectées et gadgets portables']
    ];
    
    foreach ($categories as $cat) {
        $existing = $conn->fetchOne('SELECT id FROM category WHERE name = ?', [$cat['name']]);
        if (!$existing) {
            $conn->executeStatement(
                'INSERT INTO category (name, description, created_at, updated_at) VALUES (?, ?, ?, ?)',
                [$cat['name'], $cat['description'], $createdAt, $updatedAt]
            );
            echo "✅ Catégorie ajoutée: {$cat['name']}\n";
        }
    }
    
    $categoryIds = $conn->fetchFirstColumn('SELECT id FROM category ORDER BY id');
    
    // 3. Insert Products
    echo "\n📦 Insertion Produits...\n";
    $products = [
        [
            'name' => 'iPhone 15 Pro Max',
            'description' => 'Le smartphone le plus avancé d\'Apple avec écran Super Retina XDR de 6,7 pouces, puce A17 Pro et système de caméra Pro avec zoom optique 5x.',
            'price' => 1479.00,
            'quantity' => 25,
            'categoryId' => $categoryIds[0]
        ],
        [
            'name' => 'MacBook Air M3',
            'description' => 'Ordinateur portable ultra-fin avec puce M3, écran Liquid Retina 13 pouces, jusqu\'à 18 heures d\'autonomie et design entièrement recyclable.',
            'price' => 1399.00,
            'quantity' => 15,
            'categoryId' => $categoryIds[1]
        ],
        [
            'name' => 'iPad Pro 12.9"',
            'description' => 'Tablette professionnelle avec écran Liquid Retina XDR, puce M2, compatible Apple Pencil et Magic Keyboard.',
            'price' => 1449.00,
            'quantity' => 8,
            'categoryId' => $categoryIds[2]
        ],
        [
            'name' => 'AirPods Pro (2e génération)',
            'description' => 'Écouteurs sans fil avec réduction active du bruit, audio spatial personnalisé et jusqu\'à 6 heures d\'écoute.',
            'price' => 279.00,
            'quantity' => 45,
            'categoryId' => $categoryIds[3]
        ],
        [
            'name' => 'Apple Watch Series 9',
            'description' => 'Montre connectée avec écran Always-On Retina, puce S9, capteurs de santé avancés et résistance à l\'eau jusqu\'à 50 mètres.',
            'price' => 449.00,
            'quantity' => 30,
            'categoryId' => $categoryIds[4]
        ],
        [
            'name' => 'Mac Studio M2 Max',
            'description' => 'Station de travail compacte avec puce M2 Max, connectivité extensive et performances exceptionnelles pour les créatifs.',
            'price' => 2499.00,
            'quantity' => 5,
            'categoryId' => $categoryIds[1]
        ],
        [
            'name' => 'Magic Keyboard',
            'description' => 'Clavier sans fil avec touches ciseaux rétroéclairées, pavé tactile et jusqu\'à 1 mois d\'autonomie.',
            'price' => 179.00,
            'quantity' => 20,
            'categoryId' => $categoryIds[3]
        ],
        [
            'name' => 'Apple TV 4K',
            'description' => 'Boîtier multimédia avec puce A15 Bionic, HDR10+, Dolby Vision et télécommande Siri Remote.',
            'price' => 169.00,
            'quantity' => 12,
            'categoryId' => $categoryIds[3]
        ]
    ];
    
    foreach ($products as $product) {
        $existing = $conn->fetchOne('SELECT id FROM product WHERE name = ?', [$product['name']]);
        if (!$existing) {
            $conn->executeStatement(
                'INSERT INTO product (name, description, price, quantity, category_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$product['name'], $product['description'], $product['price'], $product['quantity'], $product['categoryId'], $createdAt, $updatedAt]
            );
            echo "✅ Produit ajouté: {$product['name']}\n";
        }
    }
    
    $productIds = $conn->fetchFirstColumn('SELECT id FROM product ORDER BY id');
    $userIds = $conn->fetchFirstColumn('SELECT id FROM user ORDER BY id');
    
    // 4. Insert Stock Movements
    echo "\n📦 Insertion Mouvements de Stock...\n";
    if (count($productIds) > 0 && count($userIds) > 0) {
        $stockMovements = [
            ['productId' => $productIds[0], 'type' => 'in', 'quantity' => 50, 'reason' => 'Réapprovisionnement initial'],
            ['productId' => $productIds[0], 'type' => 'out', 'quantity' => 25, 'reason' => 'Vente client'],
            ['productId' => $productIds[1], 'type' => 'in', 'quantity' => 30, 'reason' => 'Réapprovisionnement initial'],
            ['productId' => $productIds[1], 'type' => 'out', 'quantity' => 15, 'reason' => 'Vente client'],
            ['productId' => $productIds[3], 'type' => 'in', 'quantity' => 100, 'reason' => 'Réapprovisionnement initial'],
        ];
        
        foreach ($stockMovements as $sm) {
            $conn->executeStatement(
                'INSERT INTO stock_movement (product_id, type, quantity, reason, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$sm['productId'], $sm['type'], $sm['quantity'], $sm['reason'], $userIds[0], $createdAt]
            );
        }
        echo "✅ " . count($stockMovements) . " mouvements de stock ajoutés\n";
    }
    
    // 5. Insert Ticket Categories
    echo "\n📦 Insertion Catégories de Tickets...\n";
    $ticketCategories = [
        ['name' => 'Problème technique', 'description' => 'Bugs, erreurs et pannes'],
        ['name' => 'Demande d\'information', 'description' => 'Questions sur les produits ou services'],
        ['name' => 'Réclamation', 'description' => 'Insatisfaction client'],
        ['name' => 'Demande de retour', 'description' => 'Retours et remboursements'],
        ['name' => 'Suggestion', 'description' => 'Idées et améliorations']
    ];
    
    foreach ($ticketCategories as $tc) {
        $existing = $conn->fetchOne('SELECT id FROM ticket_category WHERE name = ?', [$tc['name']]);
        if (!$existing) {
            $conn->executeStatement(
                'INSERT INTO ticket_category (name, description, created_at, updated_at) VALUES (?, ?, ?, ?)',
                [$tc['name'], $tc['description'], $createdAt, $updatedAt]
            );
            echo "✅ Catégorie ticket ajoutée: {$tc['name']}\n";
        }
    }
    
    $ticketCategoryIds = $conn->fetchFirstColumn('SELECT id FROM ticket_category ORDER BY id');
    
    // 6. Insert SLA
    echo "\n📦 Insertion SLAs...\n";
    $slas = [
        ['name' => 'Urgent', 'response_time' => 1, 'resolution_time' => 4, 'priority' => 1],
        ['name' => 'Haute', 'response_time' => 4, 'resolution_time' => 24, 'priority' => 2],
        ['name' => 'Normale', 'response_time' => 8, 'resolution_time' => 72, 'priority' => 3],
        ['name' => 'Basse', 'response_time' => 24, 'resolution_time' => 120, 'priority' => 4]
    ];
    
    foreach ($slas as $sla) {
        $existing = $conn->fetchOne('SELECT id FROM sla WHERE name = ?', [$sla['name']]);
        if (!$existing) {
            $conn->executeStatement(
                'INSERT INTO sla (name, response_time, resolution_time, priority, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$sla['name'], $sla['response_time'], $sla['resolution_time'], $sla['priority'], $createdAt, $updatedAt]
            );
            echo "✅ SLA ajouté: {$sla['name']}\n";
        }
    }
    
    $slaIds = $conn->fetchFirstColumn('SELECT id FROM sla ORDER BY id');
    
    // 7. Insert Tickets
    echo "\n📦 Insertion Tickets...\n";
    if (count($userIds) > 2 && count($ticketCategoryIds) > 0 && count($slaIds) > 0) {
        $tickets = [
            [
                'title' => 'Problème avec mon iPhone 15',
                'description' => 'Mon iPhone redémarre tout seul depuis la mise à jour iOS 17',
                'status' => 'open',
                'priority' => 'high',
                'categoryId' => $ticketCategoryIds[0],
                'slaId' => $slaIds[1],
                'authorId' => $userIds[count($userIds)-1],
                'assigneeId' => $userIds[2]
            ],
            [
                'title' => 'Demande de retour MacBook Air',
                'description' => 'Je souhaiterais retourner mon MacBook car il ne répond pas à mes attentes',
                'status' => 'in_progress',
                'priority' => 'medium',
                'categoryId' => $ticketCategoryIds[3],
                'slaId' => $slaIds[2],
                'authorId' => $userIds[count($userIds)-1],
                'assigneeId' => $userIds[3]
            ],
            [
                'title' => 'Question sur la garantie',
                'description' => 'Combien de temps dure la garantie sur les AirPods Pro ?',
                'status' => 'resolved',
                'priority' => 'low',
                'categoryId' => $ticketCategoryIds[1],
                'slaId' => $slaIds[3],
                'authorId' => $userIds[count($userIds)-1],
                'assigneeId' => $userIds[2]
            ]
        ];
        
        foreach ($tickets as $ticket) {
            $conn->executeStatement(
                'INSERT INTO ticket (title, description, status, priority, category_id, sla_id, author_id, assignee_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$ticket['title'], $ticket['description'], $ticket['status'], $ticket['priority'], $ticket['categoryId'], $ticket['slaId'], $ticket['authorId'], $ticket['assigneeId'], $createdAt, $updatedAt]
            );
        }
        echo "✅ " . count($tickets) . " tickets ajoutés\n";
    }
    
    $ticketIds = $conn->fetchFirstColumn('SELECT id FROM ticket ORDER BY id');
    
    // 8. Insert Ticket Comments
    echo "\n📦 Insertion Commentaires de Tickets...\n";
    if (count($ticketIds) > 0 && count($userIds) > 2) {
        $comments = [
            ['ticketId' => $ticketIds[0], 'authorId' => $userIds[2], 'content' => 'Bonjour, pourriez-vous préciser depuis quand ce problème se produit ?'],
            ['ticketId' => $ticketIds[0], 'authorId' => $userIds[count($userIds)-1], 'content' => 'Cela a commencé hier soir après la mise à jour vers iOS 17.5'],
            ['ticketId' => $ticketIds[2], 'authorId' => $userIds[2], 'content' => 'Bonjour, la garantie sur les AirPods Pro est de 1 an.'],
        ];
        
        foreach ($comments as $comment) {
            $conn->executeStatement(
                'INSERT INTO ticket_comment (ticket_id, author_id, content, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
                [$comment['ticketId'], $comment['authorId'], $comment['content'], $createdAt, $updatedAt]
            );
        }
        echo "✅ " . count($comments) . " commentaires ajoutés\n";
    }
    
    // 9. Insert Ticket Tags
    echo "\n📦 Insertion Tags de Tickets...\n";
    $ticketTags = [
        ['name' => 'iPhone', 'color' => '#007AFF'],
        ['name' => 'iOS', 'color' => '#5856D6'],
        ['name' => 'Retour', 'color' => '#FF9500'],
        ['name' => 'Garantie', 'color' => '#34C759'],
        ['name' => 'Urgent', 'color' => '#FF3B30']
    ];
    
    foreach ($ticketTags as $tag) {
        $existing = $conn->fetchOne('SELECT id FROM ticket_tag WHERE name = ?', [$tag['name']]);
        if (!$existing) {
            $conn->executeStatement(
                'INSERT INTO ticket_tag (name, color, created_at, updated_at) VALUES (?, ?, ?, ?)',
                [$tag['name'], $tag['color'], $createdAt, $updatedAt]
            );
            echo "✅ Tag ajouté: {$tag['name']}\n";
        }
    }
    
    echo "\n🎉 Toutes les données ont été insérées avec succès !\n";
    echo "Vous pouvez maintenant tester l'application avec des données complètes.\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
