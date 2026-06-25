<?php
/**
 * Script pour réinitialiser le mot de passe d'un utilisateur
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Entity\User;
use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

$email = 'admin@symphony.local';
$password = 'admin123';

// Chargement de l'environnement
$dotenv = new Dotenv();
$dotenv->loadEnv(dirname(__DIR__) . '/.env');

// Démarrage de Symfony
$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'dev', (bool) ($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();
$container = $kernel->getContainer();

try {
    $entityManager = $container->get('doctrine.orm.entity_manager');
    
    // Récupération du hasher de mot de passe
    $passwordHasher = $container->get('security.password_hasher');
    
    // Recherche de l'utilisateur
    $userRepository = $entityManager->getRepository(User::class);
    $user = $userRepository->findOneBy(['email' => $email]);
    
    if (!$user) {
        echo "❌ Utilisateur non trouvé: $email\n";
        exit(1);
    }
    
    // Hash du mot de passe avec Symfony
    $hashedPassword = $passwordHasher->hashPassword($user, $password);
    $user->setPassword($hashedPassword);
    
    $entityManager->flush();

    echo "✅ Mot de passe réinitialisé avec succès!\n";
    echo "Email: $email\n";
    echo "Nouveau mot de passe: $password\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
