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
    
    $users = $conn->fetchAllAssociative('SELECT id, email, first_name, last_name, roles, is_active, created_at FROM user');
    
    echo "Liste des utilisateurs:\n";
    echo str_repeat("-", 100) . "\n";
    foreach ($users as $user) {
        echo "ID: {$user['id']}\n";
        echo "Email: {$user['email']}\n";
        echo "Nom: {$user['first_name']} {$user['last_name']}\n";
        echo "Rôles: {$user['roles']}\n";
        echo "Actif: " . ($user['is_active'] ? 'Oui' : 'Non') . "\n";
        echo "Créé le: {$user['created_at']}\n";
        echo str_repeat("-", 100) . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
