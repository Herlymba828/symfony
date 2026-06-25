<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Kernel;
use App\Repository\UserRepository;
use App\Security\JwtTokenManager;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

$dotenv = new Dotenv();
$dotenv->loadEnv(dirname(__DIR__) . '/.env');

$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'dev', (bool) ($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();
$container = $kernel->getContainer();

try {
    echo "=== Test de l'authentification ===\n\n";
    
    $userRepository = $container->get(UserRepository::class);
    $tokenManager = $container->get(JwtTokenManager::class);
    
    // Test avec admin@example.com
    $testEmail = 'admin@example.com';
    $testPassword = 'admin123';
    
    echo "1. Recherche de l'utilisateur: $testEmail\n";
    $user = $userRepository->findOneBy(['email' => $testEmail]);
    
    if (!$user) {
        echo "❌ Utilisateur non trouvé!\n";
        exit(1);
    }
    
    echo "✅ Utilisateur trouvé!\n";
    echo "   ID: " . $user->getId() . "\n";
    echo "   Nom: " . $user->getFullName() . "\n";
    echo "   Rôles: " . implode(', ', $user->getRoles()) . "\n\n";
    
    // Test du password hasher
    echo "2. Test du password hasher\n";
    $passwordHasher = $container->get('security.password_hasher_factory')->getPasswordHasher($user);
    $isValid = $passwordHasher->verify($user->getPassword(), $testPassword);
    
    if (!$isValid) {
        echo "❌ Mot de passe invalide!\n";
        exit(1);
    }
    echo "✅ Mot de passe valide!\n\n";
    
    // Test de création de token JWT
    echo "3. Création du token JWT\n";
    $token = $tokenManager->createToken($user);
    echo "✅ Token créé avec succès!\n";
    echo "   Token: " . substr($token, 0, 80) . "...\n\n";
    
    // Test du parsing et validation
    echo "4. Parsing et validation du token\n";
    $parsedToken = $tokenManager->parseToken($token);
    $tokenManager->validateToken($parsedToken);
    echo "✅ Token valide!\n";
    echo "   Claims:\n";
    foreach ($parsedToken->claims()->all() as $key => $value) {
        echo "     - $key: " . (is_array($value) ? json_encode($value) : $value) . "\n";
    }
    
    echo "\n🎉 Tous les tests ont réussi!\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
