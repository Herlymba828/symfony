<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Kernel;
use App\Entity\User;
use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->loadEnv(dirname(__DIR__) . '/.env');

$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'dev', (bool) ($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();
$container = $kernel->getContainer();

try {
    $entityManager = $container->get('doctrine')->getManager();
    $userRepository = $entityManager->getRepository(User::class);
    $passwordHasher = $container->get('security.user_password_hasher');

    $users = $userRepository->findAll();

    echo "=== Réinitialisation des mots de passe des utilisateurs:\n";
    echo str_repeat("-", 80) . "\n";
    
    foreach ($users as $user) {
        $email = $user->getEmail();
        $newPassword = match(true) {
            str_contains($email, 'admin') => 'admin123',
            str_contains($email, 'manager') => 'manager123',
            str_contains($email, 'support') => 'support123',
            str_contains($email, 'agent') => 'agent123',
            default => 'user123',
        };
        
        $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
        $entityManager->persist($user);
        
        echo "✅ Utilisateur: $email\n";
        echo "   Nouveau mot de passe: $newPassword\n";
        echo str_repeat("-", 80) . "\n";
    }
    
    $entityManager->flush();
    echo "\n✅ Tous les mots de passe ont été réinitialisés avec succès!\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
