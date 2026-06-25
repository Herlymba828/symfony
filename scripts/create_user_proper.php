<?php
/**
 * Script pour créer un utilisateur avec le bon hash Symfony
 * Utilise l'EntityManager et le PasswordHasher correctement
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Entity\User;
use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\PasswordHasher\Hasher\NativePasswordHasher;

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
    
    // Utilisation du hasher natif compatible avec Symfony
    $hasher = new NativePasswordHasher();
    
    // Recherche de l'utilisateur
    $userRepository = $entityManager->getRepository(User::class);
    $user = $userRepository->findOneBy(['email' => $email]);
    
    if ($user) {
        echo "Utilisateur existant trouvé, mise à jour du mot de passe...\n";
    } else {
        echo "Création d'un nouvel utilisateur...\n";
        $user = new User();
        $user->setEmail($email);
        $user->setRoles(['ROLE_USER']);
    }
    
    // Hash du mot de passe
    $hashedPassword = $hasher->hash($password);
    $user->setPassword($hashedPassword);
    
    if (!$user->getId()) {
        $entityManager->persist($user);
    }
    
    $entityManager->flush();

    echo "✅ Opération réussie!\n";
    echo "Email: $email\n";
    echo "Mot de passe: $password\n";
    echo "Hash: $hashedPassword\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
