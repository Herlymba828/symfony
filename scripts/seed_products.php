<?php
/**
 * Script pour ajouter des produits de démonstration
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

// Chargement de l'environnement
$dotenv = new Dotenv();
$dotenv->loadEnv(dirname(__DIR__) . '/.env');

// Démarrage de Symfony
$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'dev', (bool) ($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();
$container = $kernel->getContainer();

try {
    $conn = $container->get('doctrine')->getConnection();
    
    $products = [
        [
            'name' => 'iPhone 15 Pro Max',
            'description' => 'Le smartphone le plus avancé d\'Apple avec écran Super Retina XDR de 6,7 pouces, puce A17 Pro et système de caméra Pro avec zoom optique 5x.',
            'price' => '1479.00',
            'quantity' => 25
        ],
        [
            'name' => 'MacBook Air M3',
            'description' => 'Ordinateur portable ultra-fin avec puce M3, écran Liquid Retina 13 pouces, jusqu\'à 18 heures d\'autonomie et design entièrement recyclable.',
            'price' => '1399.00',
            'quantity' => 15
        ],
        [
            'name' => 'iPad Pro 12.9"',
            'description' => 'Tablette professionnelle avec écran Liquid Retina XDR, puce M2, compatible Apple Pencil et Magic Keyboard.',
            'price' => '1449.00',
            'quantity' => 8
        ],
        [
            'name' => 'AirPods Pro (2e génération)',
            'description' => 'Écouteurs sans fil avec réduction active du bruit, audio spatial personnalisé et jusqu\'à 6 heures d\'écoute.',
            'price' => '279.00',
            'quantity' => 45
        ],
        [
            'name' => 'Apple Watch Series 9',
            'description' => 'Montre connectée avec écran Always-On Retina, puce S9, capteurs de santé avancés et résistance à l\'eau jusqu\'à 50 mètres.',
            'price' => '449.00',
            'quantity' => 30
        ],
        [
            'name' => 'Mac Studio M2 Max',
            'description' => 'Station de travail compacte avec puce M2 Max, connectivité extensive et performances exceptionnelles pour les créatifs.',
            'price' => '2499.00',
            'quantity' => 5
        ],
        [
            'name' => 'Magic Keyboard',
            'description' => 'Clavier sans fil avec touches ciseaux rétroéclairées, pavé tactile et jusqu\'à 1 mois d\'autonomie.',
            'price' => '179.00',
            'quantity' => 20
        ],
        [
            'name' => 'Apple TV 4K',
            'description' => 'Boîtier multimédia avec puce A15 Bionic, HDR10+, Dolby Vision et télécommande Siri Remote.',
            'price' => '169.00',
            'quantity' => 12
        ]
    ];
    
    $now = new DateTimeImmutable();
    $createdAt = $now->format('Y-m-d H:i:s');
    $updatedAt = $createdAt;
    
    foreach ($products as $product) {
        $conn->executeStatement(
            'INSERT INTO product (name, description, price, quantity, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $product['name'],
                $product['description'],
                $product['price'],
                $product['quantity'],
                $createdAt,
                $updatedAt
            ]
        );
    }
    
    echo "✅ " . count($products) . " produits de démonstration ajoutés avec succès!\n";
    echo "Vous pouvez maintenant tester l'interface avec des données réalistes.\n";
    
} catch (Exception $e) {
    echo "❌ Erreur lors de l'ajout des produits: " . $e->getMessage() . "\n";
    exit(1);
}