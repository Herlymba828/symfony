<?php
/**
 * Script pour créer un utilisateur administrateur
 * Usage: php scripts/create_user.php <email> <password>
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

if ($argc < 3) {
    echo "Usage: php scripts/create_user.php <email> <password>\n";
    echo "Exemple: php scripts/create_user.php admin@example.com motdepasse123\n";
    exit(1);
}

$email = $argv[1];
$password = $argv[2];

// Validation basique de l'email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "Erreur: L'email fourni n'est pas valide.\n";
    exit(1);
}

// Validation du mot de passe
if (strlen($password) < 6) {
    echo "Erreur: Le mot de passe doit faire au moins 6 caractères.\n";
    exit(1);
}

// Chargement de l'environnement
$dotenv = new Dotenv();
$dotenv->loadEnv(dirname(__DIR__) . '/.env');

// Démarrage de Symfony
$kernel = new Kernel($_SERVER['APP_ENV'] ?? 'dev', (bool) ($_SERVER['APP_DEBUG'] ?? true));
$kernel->boot();
$container = $kernel->getContainer();

try {
    $conn = $container->get('doctrine')->getConnection();
    
    // Vérification si l'utilisateur existe déjà
    $existingUser = $conn->fetchOne('SELECT COUNT(*) FROM user WHERE email = ?', [$email]);
    if ($existingUser > 0) {
        echo "Erreur: Un utilisateur avec cet email existe déjà.\n";
        exit(1);
    }

    // Hash du mot de passe avec le algorithme par défaut
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $roles = json_encode(['ROLE_USER']);

    // Insertion en base
    $conn->executeStatement(
        'INSERT INTO user (email, roles, password) VALUES (?, ?, ?)',
        [$email, $roles, $hashedPassword]
    );

    echo "✅ Utilisateur créé avec succès!\n";
    echo "Email: $email\n";
    echo "Vous pouvez maintenant vous connecter avec ces identifiants.\n";

} catch (Exception $e) {
    echo "❌ Erreur lors de la création de l'utilisateur: " . $e->getMessage() . "\n";
    exit(1);
}