<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Kernel;
use App\Enum\TicketStatus;
use App\Enum\TicketPriority;
use Symfony\Component\Dotenv\Dotenv;

function generateSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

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

    // 1. Tenant - get existing or create
    echo "📦 Checking Tenant...\n";
    $tenantId = $conn->fetchOne('SELECT id FROM tenant LIMIT 1');
    if (!$tenantId) {
        $conn->executeStatement(
            'INSERT INTO tenant (name, slug, is_active, created_at) VALUES (?, ?, ?, ?)',
            ['Symphony Inc.', 'symphony-inc', true, $createdAt]
        );
        $tenantId = $conn->lastInsertId();
        echo "✅ Tenant created (ID: $tenantId)\n";
    } else {
        echo "ℹ️ Tenant exists (ID: $tenantId)\n";
    }

    // 2. Product Categories
    echo "\n📦 Seeding Product Categories...\n";
    $categories = [
        ['name' => 'Smartphones', 'icon' => 'bi-phone', 'color' => '#007AFF'],
        ['name' => 'Ordinateurs', 'icon' => 'bi-laptop', 'color' => '#34C759'],
        ['name' => 'Tablettes', 'icon' => 'bi-tablet', 'color' => '#FF9500'],
        ['name' => 'Accessoires', 'icon' => 'bi-headphones', 'color' => '#AF52DE'],
        ['name' => 'Wearables', 'icon' => 'bi-watch', 'color' => '#FF2D55']
    ];
    foreach ($categories as $index => $cat) {
        $slug = generateSlug($cat['name']);
        $existing = $conn->fetchOne('SELECT id FROM category WHERE slug = ?', [$slug]);
        if (!$existing) {
            $conn->executeStatement(
                'INSERT INTO category (name, slug, description, icon, color, active, position, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$cat['name'], $slug, 'Catégorie ' . $cat['name'], $cat['icon'], $cat['color'], true, $index, $createdAt, $updatedAt]
            );
            echo "✅ Category: {$cat['name']}\n";
        }
    }
    $categoryIds = $conn->fetchFirstColumn('SELECT id FROM category ORDER BY position');

    // 3. Products
    echo "\n📦 Seeding Products...\n";
    $products = [
        [
            'name' => 'iPhone 15 Pro Max', 
            'brand' => 'Apple', 
            'model' => 'A3104', 
            'description' => 'Le smartphone le plus avancé d\'Apple avec écran Super Retina XDR de 6,7 pouces, puce A17 Pro et système de caméra Pro avec zoom optique 5x.',
            'price' => 1479.00, 
            'quantity' => 25,
            'categoryIndex' => 0
        ],
        [
            'name' => 'MacBook Air M3', 
            'brand' => 'Apple', 
            'model' => 'MRXN3LL/A', 
            'description' => 'Ordinateur portable ultra-fin avec puce M3, écran Liquid Retina 13 pouces, jusqu\'à 18 heures d\'autonomie et design entièrement recyclable.',
            'price' => 1399.00, 
            'quantity' => 15,
            'categoryIndex' => 1
        ],
        [
            'name' => 'iPad Pro 12.9"', 
            'brand' => 'Apple', 
            'model' => 'MVVL2LL/A', 
            'description' => 'Tablette professionnelle avec écran Liquid Retina XDR, puce M2, compatible Apple Pencil et Magic Keyboard.',
            'price' => 1449.00, 
            'quantity' => 8,
            'categoryIndex' => 2
        ],
        [
            'name' => 'AirPods Pro (2e génération)', 
            'brand' => 'Apple', 
            'model' => 'MTJV3AM/A', 
            'description' => 'Écouteurs sans fil avec réduction active du bruit, audio spatial personnalisé et jusqu\'à 6 heures d\'écoute.',
            'price' => 279.00, 
            'quantity' => 45,
            'categoryIndex' => 3
        ],
        [
            'name' => 'Apple Watch Series 9', 
            'brand' => 'Apple', 
            'model' => 'MR9A3LL/A', 
            'description' => 'Montre connectée avec écran Always-On Retina, puce S9, capteurs de santé avancés et résistance à l\'eau jusqu\'à 50 mètres.',
            'price' => 449.00, 
            'quantity' => 30,
            'categoryIndex' => 4
        ],
        [
            'name' => 'Mac Studio M2 Max', 
            'brand' => 'Apple', 
            'model' => 'MQH73LL/A', 
            'description' => 'Station de travail compacte avec puce M2 Max, connectivité extensive et performances exceptionnelles pour les créatifs.',
            'price' => 2499.00, 
            'quantity' => 5,
            'categoryIndex' => 1
        ],
        [
            'name' => 'Magic Keyboard', 
            'brand' => 'Apple', 
            'model' => 'MK2A3LL/A', 
            'description' => 'Clavier sans fil avec touches ciseaux rétroéclairées, pavé tactile et jusqu\'à 1 mois d\'autonomie.',
            'price' => 179.00, 
            'quantity' => 20,
            'categoryIndex' => 3
        ],
        [
            'name' => 'Apple TV 4K', 
            'brand' => 'Apple', 
            'model' => 'MN873LL/A', 
            'description' => 'Boîtier multimédia avec puce A15 Bionic, HDR10+, Dolby Vision et télécommande Siri Remote.',
            'price' => 169.00, 
            'quantity' => 12,
            'categoryIndex' => 3
        ]
    ];
    
    foreach ($products as $product) {
        $existing = $conn->fetchOne('SELECT id FROM product WHERE name = ?', [$product['name']]);
        if (!$existing) {
            $categoryId = $categoryIds[$product['categoryIndex']] ?? null;
            $conn->executeStatement(
                'INSERT INTO product (name, brand, model, description, price, quantity, category_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $product['name'], 
                    $product['brand'], 
                    $product['model'], 
                    $product['description'], 
                    number_format($product['price'], 2, '.', ''), 
                    $product['quantity'], 
                    $categoryId,
                    $createdAt, 
                    $updatedAt
                ]
            );
            echo "✅ Product: {$product['name']}\n";
        }
    }
    $productIds = $conn->fetchFirstColumn('SELECT id FROM product ORDER BY id');
    $userIds = $conn->fetchFirstColumn('SELECT id FROM user ORDER BY id');

    // 4. Stock Movements
    echo "\n📦 Seeding Stock Movements...\n";
    if (count($productIds) > 0 && count($userIds) > 0) {
        $stockMovements = [
            ['productIndex' => 0, 'type' => 'in', 'quantity' => 50, 'reason' => 'Réapprovisionnement initial'],
            ['productIndex' => 0, 'type' => 'out', 'quantity' => 25, 'reason' => 'Vente client #1024'],
            ['productIndex' => 1, 'type' => 'in', 'quantity' => 30, 'reason' => 'Réapprovisionnement initial'],
            ['productIndex' => 1, 'type' => 'out', 'quantity' => 15, 'reason' => 'Vente client #1025'],
            ['productIndex' => 3, 'type' => 'in', 'quantity' => 100, 'reason' => 'Réapprovisionnement initial']
        ];
        
        foreach ($stockMovements as $sm) {
            $productId = $productIds[$sm['productIndex']] ?? $productIds[0];
            $userId = $userIds[0];
            $conn->executeStatement(
                'INSERT INTO stock_movement (product_id, user_id, type, quantity, reason, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$productId, $userId, $sm['type'], $sm['quantity'], $sm['reason'], $createdAt]
            );
        }
        echo "✅ Stock movements added\n";
    }

    // 5. SLA Policies (needs tenant_id)
    echo "\n📦 Seeding SLAs...\n";
    $slaData = [
        ['name' => 'Urgent', 'priority' => TicketPriority::URGENT->value, 'responseTimeMinutes' => 60, 'resolutionTimeMinutes' => 240],
        ['name' => 'Haute', 'priority' => TicketPriority::HIGH->value, 'responseTimeMinutes' => 240, 'resolutionTimeMinutes' => 1440],
        ['name' => 'Normale', 'priority' => TicketPriority::MEDIUM->value, 'responseTimeMinutes' => 480, 'resolutionTimeMinutes' => 4320],
        ['name' => 'Basse', 'priority' => TicketPriority::LOW->value, 'responseTimeMinutes' => 1440, 'resolutionTimeMinutes' => 10080]
    ];
    foreach ($slaData as $sla) {
        $existing = $conn->fetchOne('SELECT id FROM sla WHERE tenant_id = ? AND name = ?', [$tenantId, $sla['name']]);
        if (!$existing) {
            $conn->executeStatement(
                'INSERT INTO sla (tenant_id, name, priority, response_time_minutes, resolution_time_minutes, business_hours_only, is_default, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$tenantId, $sla['name'], $sla['priority'], $sla['responseTimeMinutes'], $sla['resolutionTimeMinutes'], true, true, true]
            );
            echo "✅ SLA: {$sla['name']}\n";
        }
    }
    $slaIds = $conn->fetchFirstColumn('SELECT id FROM sla WHERE tenant_id = ? ORDER BY id', [$tenantId]);

    // 6. Ticket Categories
    echo "\n📦 Seeding Ticket Categories...\n";
    $ticketCatData = [
        ['name' => 'Problème technique', 'sortOrder' => 1],
        ['name' => 'Demande d\'information', 'sortOrder' => 2],
        ['name' => 'Réclamation', 'sortOrder' => 3],
        ['name' => 'Demande de retour', 'sortOrder' => 4],
        ['name' => 'Suggestion', 'sortOrder' => 5]
    ];
    foreach ($ticketCatData as $index => $cat) {
        $slug = generateSlug($cat['name']);
        $existing = $conn->fetchOne('SELECT id FROM ticket_category WHERE tenant_id = ? AND slug = ?', [$tenantId, $slug]);
        if (!$existing) {
            $defaultSlaId = $slaIds[array_search('Normale', array_column($slaData, 'name'))] ?? $slaIds[0];
            $conn->executeStatement(
                'INSERT INTO ticket_category (tenant_id, name, slug, description, sort_order, is_active, default_sla_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$tenantId, $cat['name'], $slug, 'Catégorie ' . $cat['name'], $cat['sortOrder'], true, $defaultSlaId]
            );
            echo "✅ Ticket category: {$cat['name']}\n";
        }
    }
    $ticketCatIds = $conn->fetchFirstColumn('SELECT id FROM ticket_category WHERE tenant_id = ? ORDER BY sort_order', [$tenantId]);

    // 7. Ticket Tags
    echo "\n📦 Seeding Ticket Tags...\n";
    $ticketTagData = [
        ['name' => 'iPhone', 'color' => '#007AFF'],
        ['name' => 'iOS', 'color' => '#5856D6'],
        ['name' => 'Retour', 'color' => '#FF9500'],
        ['name' => 'Garantie', 'color' => '#34C759'],
        ['name' => 'Urgent', 'color' => '#FF3B30']
    ];
    foreach ($ticketTagData as $tag) {
        $existing = $conn->fetchOne('SELECT id FROM ticket_tag WHERE name = ?', [$tag['name']]);
        if (!$existing) {
            $conn->executeStatement(
                'INSERT INTO ticket_tag (name, color, created_at, updated_at) VALUES (?, ?, ?, ?)',
                [$tag['name'], $tag['color'], $createdAt, $updatedAt]
            );
            echo "✅ Ticket tag: {$tag['name']}\n";
        }
    }
    $ticketTagIds = $conn->fetchFirstColumn('SELECT id FROM ticket_tag ORDER BY id');

    // 8. Tickets
    echo "\n📦 Seeding Tickets...\n";
    if (count($userIds) >= 3 && count($ticketCatIds) > 0 && count($slaIds) > 0) {
        $ticketData = [
            [
                'title' => 'Problème avec mon iPhone 15',
                'description' => 'Mon iPhone redémarre tout seul depuis la mise à jour iOS 17.5',
                'status' => TicketStatus::OPEN->value,
                'priority' => TicketPriority::HIGH->value,
                'reporterIndex' => count($userIds) - 1,
                'assigneeIndex' => 2,
                'categoryIndex' => 0,
                'slaIndex' => 1
            ],
            [
                'title' => 'Demande de retour MacBook Air',
                'description' => 'Je souhaiterais retourner mon MacBook car il ne répond pas à mes attentes',
                'status' => TicketStatus::IN_PROGRESS->value,
                'priority' => TicketPriority::MEDIUM->value,
                'reporterIndex' => count($userIds) - 1,
                'assigneeIndex' => 3,
                'categoryIndex' => 3,
                'slaIndex' => 2
            ],
            [
                'title' => 'Question sur la garantie',
                'description' => 'Combien de temps dure la garantie sur les AirPods Pro ?',
                'status' => TicketStatus::RESOLVED->value,
                'priority' => TicketPriority::LOW->value,
                'reporterIndex' => count($userIds) - 1,
                'assigneeIndex' => 2,
                'categoryIndex' => 1,
                'slaIndex' => 3
            ]
        ];
        
        foreach ($ticketData as $index => $ticket) {
            $reference = 'TKT-' . str_pad($index + 1, 5, '0', STR_PAD_LEFT);
            $conn->executeStatement(
                'INSERT INTO ticket (tenant_id, reference, title, description, status, priority, reporter_id, assignee_id, category_id, sla_id, created_at, updated_at, sla_breached) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $tenantId,
                    $reference,
                    $ticket['title'],
                    $ticket['description'],
                    $ticket['status'],
                    $ticket['priority'],
                    $userIds[$ticket['reporterIndex']],
                    $userIds[$ticket['assigneeIndex']],
                    $ticketCatIds[$ticket['categoryIndex']],
                    $slaIds[$ticket['slaIndex']],
                    $createdAt,
                    $updatedAt,
                    false
                ]
            );
            $ticketId = $conn->lastInsertId();
            echo "✅ Ticket: $reference\n";

            // Add comments for ticket if resolved or in progress
            if ($ticket['status'] !== TicketStatus::OPEN->value) {
                if (count($ticketTagIds) > 0) {
                    $conn->executeStatement(
                        'INSERT INTO ticket_ticket_tag (ticket_id, ticket_tag_id) VALUES (?, ?)',
                        [$ticketId, $ticketTagIds[0]]
                    );
                }
                
                $conn->executeStatement(
                    'INSERT INTO ticket_comment (ticket_id, author_id, content, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
                    [
                        $ticketId,
                        $userIds[$ticket['assigneeIndex']],
                        $ticket['status'] === TicketStatus::RESOLVED->value 
                            ? 'Bonjour, la garantie sur les AirPods Pro est de 1 an.' 
                            : 'Bonjour, je vais traiter votre demande de retour dans les plus brefs délais.',
                        $createdAt,
                        $updatedAt
                    ]
                );
            }
        }
    }

    echo "\n🎉 Seeding complete! All data has been inserted successfully.\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
