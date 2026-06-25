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
    $passwordHasher = $container->get('Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface');
    $userRepository = $container->get('App\Repository\UserRepository');

    $users = $conn->fetchAllAssociative('SELECT id, email, first_name, last_name, roles, password FROM user');

    echo "=== Utilisateurs existants:\n";
    echo str_repeat("-", 80) . "\n";
    foreach ($users as $user) {
        echo "ID: {$user['id']}\n";
        echo "Email: {$user['email']}\n";
        echo "Nom: {$user['first_name']} {$user['last_name']}\n";
        echo "Rôles: {$user['roles']}\n";
        echo "Mot de passe haché: " . substr($user['password'], 0, 50) . "...\n";

        $userEntity = $userRepository->find($user['id']);
        if ($userEntity) {
            echo "Test des mots de passe:\n";
            $testPasswords = ['admin123', 'manager123', 'support123', 'agent123', 'user123', 'password'];
            foreach ($testPasswords as $testPwd) {
                if ($passwordHasher->isPasswordValid($userEntity, $testPwd)) {
                    echo "  ✅ Mot de passe valide: $testPwd\n";
                }
            }
        }
        echo str_repeat("-", 80) . "\n";
    }

} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
