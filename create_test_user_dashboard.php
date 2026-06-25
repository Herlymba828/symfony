<?php
require 'vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;

$kernel = require 'bin/bootstrap.php';
$container = $kernel->getContainer();
$em = $container->get(EntityManagerInterface::class);
$passwordHasher = $container->get('security.password_hasher');

// Create test user
$user = new User();
$user->setEmail('admin@symphony.local');
$user->setPassword($passwordHasher->hashPassword($user, 'password123'));
$user->setRoles(['ROLE_ADMIN']);
$user->setIsActive(true);

$em->persist($user);
$em->flush();

echo "User created: admin@symphony.local / password123\n";
