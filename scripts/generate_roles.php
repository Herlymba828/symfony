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
    
    $roles = [
        ['email' => 'admin@example.com', 'password' => 'admin123', 'roles' => ['ROLE_ADMIN'], 'firstName' => 'Admin', 'lastName' => 'User'],
        ['email' => 'manager@example.com', 'password' => 'manager123', 'roles' => ['ROLE_MANAGER'], 'firstName' => 'Manager', 'lastName' => 'User'],
        ['email' => 'support@example.com', 'password' => 'support123', 'roles' => ['ROLE_SUPPORT'], 'firstName' => 'Support', 'lastName' => 'Agent'],
        ['email' => 'agent@example.com', 'password' => 'agent123', 'roles' => ['ROLE_AGENT'], 'firstName' => 'Agent', 'lastName' => 'User'],
        ['email' => 'user@example.com', 'password' => 'user123', 'roles' => ['ROLE_USER'], 'firstName' => 'Regular', 'lastName' => 'User'],
    ];
    
    echo "Création des utilisateurs pour différents rôles...\n\n";
    
    foreach ($roles as $userData) {
        $existingUser = $conn->fetchOne('SELECT COUNT(*) FROM user WHERE email = ?', [$userData['email']]);
        if ($existingUser > 0) {
            echo "⚠️  Utilisateur {$userData['email']} existe déjà, sauté.\n";
            continue;
        }
        
        $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
        $rolesJson = json_encode($userData['roles']);
        $createdAt = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
        
        $conn->executeStatement(
            'INSERT INTO user (email, roles, password, first_name, last_name, created_at, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userData['email'], $rolesJson, $hashedPassword, $userData['firstName'], $userData['lastName'], $createdAt, 1]
        );
        
        echo "✅ Utilisateur créé: {$userData['email']} (rôles: " . implode(', ', $userData['roles']) . ")\n";
        echo "   Mot de passe: {$userData['password']}\n\n";
    }
    
    echo "Terminé!\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
