<?php
/**
 * Script pour créer des utilisateurs de test avec tous les rôles
 * Usage: php scripts/create_test_users.php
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

$testUsers = [
    [
        'email' => 'admin@symphony.com',
        'password' => 'admin123',
        'roles' => ['ROLE_ADMIN', 'ROLE_USER'],
        'description' => 'Administrateur'
    ],
    [
        'email' => 'manager@symphony.com',
        'password' => 'manager123',
        'roles' => ['ROLE_MANAGER', 'ROLE_USER'],
        'description' => 'Manager'
    ],
    [
        'email' => 'agent@symphony.com',
        'password' => 'agent123',
        'roles' => ['ROLE_AGENT', 'ROLE_USER'],
        'description' => 'Agent'
    ],
    [
        'email' => 'support@symphony.com',
        'password' => 'support123',
        'roles' => ['ROLE_SUPPORT', 'ROLE_USER'],
        'description' => 'Support'
    ],
    [
        'email' => 'user@symphony.com',
        'password' => 'user123',
        'roles' => ['ROLE_USER'],
        'description' => 'Utilisateur standard'
    ]
];

try {
    $conn = $container->get('doctrine')->getConnection();

    foreach ($testUsers as $userData) {
        $email = $userData['email'];
        $password = $userData['password'];
        $roles = $userData['roles'];
        $description = $userData['description'];

        // Vérification si l'utilisateur existe déjà
        $existingUser = $conn->fetchOne('SELECT COUNT(*) FROM user WHERE email = ?', [$email]);
        if ($existingUser > 0) {
            echo "⚠️  Utilisateur $email existe déjà, skipping...\n";
            continue;
        }

        // Hash du mot de passe avec le algorithme par défaut
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insertion en base (SQLite compatible)
        $conn->executeStatement(
            'INSERT INTO user (email, roles, password, is_active, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)',
            [$email, json_encode($roles), $hashedPassword, true]
        );

        echo "✅ Créé utilisateur $email ($description) avec mot de passe: $password\n";
    }

    echo "\n🎉 Tous les utilisateurs de test créés avec succès!\n";

} catch (Exception $e) {
    echo "❌ Erreur lors de la création des utilisateurs: " . $e->getMessage() . "\n";
    exit(1);
}
