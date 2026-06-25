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

    $users = $conn->fetchAllAssociative('SELECT id, email FROM user');

    echo "=== Réinitialisation des mots de passe des utilisateurs:\n";
    echo str_repeat("-", 80) . "\n";
    
    foreach ($users as $user) {
        $email = $user['email'];
        $newPassword = match(true) {
            str_contains($email, 'admin') => 'admin123',
            str_contains($email, 'manager') => 'manager123',
            str_contains($email, 'support') => 'support123',
            str_contains($email, 'agent') => 'agent123',
            default => 'user123',
        };
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $conn->executeStatement(
            'UPDATE user SET password = ? WHERE id = ?',
            [$hashedPassword, $user['id']]
        );
        
        echo "✅ Utilisateur: $email\n";
        echo "   Nouveau mot de passe: $newPassword\n";
        echo str_repeat("-", 80) . "\n";
    }
    
    echo "\n✅ Tous les mots de passe ont été réinitialisés avec succès!\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
