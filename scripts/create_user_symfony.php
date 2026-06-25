<?php
/**
 * Script pour créer un utilisateur avec le bon hash Symfony
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Entity\User;
use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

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
    $passwordHasher = $container->get('security.user_password_hasher');

    // Vérification si l'utilisateur existe déjà
    $userRepository = $entityManager->getRepository(User::class);
    $existingUser = $userRepository->findOneBy(['email' => $email]);
    
    if ($existingUser) {
        echo "Suppression de l'utilisateur existant...\n";
        $entityManager->remove($existingUser);
        $entityManager->flush();
    }

    // Création d'un nouvel utilisateur
    $user = new User();
    $user->setEmail($email);
    $user->setRoles(['ROLE_USER']);

    // Hash du mot de passe avec Symfony
    $hashedPassword = $passwordHasher->hashPassword($user, $password);
    $user->setPassword($hashedPassword);

    $entityManager->persist($user);
    $entityManager->flush();

    echo "✅ Utilisateur créé avec succès!\n";
    echo "Email: $email\n";
    echo "Mot de passe: $password\n";
    echo "Hash généré: $hashedPassword\n";

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}