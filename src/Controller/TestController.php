<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Contrôleur de diagnostic et de vérification technique.
 *
 * Regroupe des endpoints utiles en développement pour vérifier
 * la connexion à la base de données, le bon démarrage de l'application,
 * et l'affichage du formulaire de connexion de test.
 *
 * @warning Ces routes ne doivent pas être exposées en production.
 */
class TestController extends AbstractController
{
    /**
     * Vérifie la connexion à la base de données et retourne un échantillon de données.
     *
     * Retourne le nombre de produits et d'utilisateurs, ainsi que 3 produits
     * en échantillon. En cas d'exception Doctrine, retourne une réponse 500.
     *
     * @param ProductRepository $productRepository Accès aux produits (injecté par Symfony)
     * @param UserRepository    $userRepository    Accès aux utilisateurs
     * @return JsonResponse Résultat du test : status OK ou message d'erreur
     */
    #[Route('/test/db', name: 'test_db')]
    public function testDatabase(ProductRepository $productRepository, UserRepository $userRepository): JsonResponse
    {
        try {
            $products = $productRepository->findAll();
            $users    = $userRepository->findAll();

            return $this->json([
                'status'              => 'success',
                'database_connection' => 'OK',
                'products' => [
                    'count'   => count($products),
                    // Limite à 3 échantillons pour ne pas surcharger la réponse
                    'samples' => array_map(
                        fn($p) => ['id' => $p->getId(), 'name' => $p->getName(), 'price' => $p->getPrice()],
                        array_slice($products, 0, 3)
                    ),
                ],
                'users' => [
                    'count'   => count($users),
                    'samples' => array_map(
                        fn($u) => ['id' => $u->getId(), 'email' => $u->getEmail()],
                        $users
                    ),
                ],
            ]);
        } catch (\Exception $e) {
            // Capture toute erreur Doctrine (connexion, timeout, etc.)
            return $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint de liveness : vérifie que l'application répond correctement.
     *
     * Ne nécessite pas d'authentification. Utilisé pour des health-checks basiques.
     *
     * @return JsonResponse Status, timestamp courant, et environnement Symfony
     */
    #[Route('/test/simple', name: 'test_simple')]
    public function testSimple(): JsonResponse
    {
        return $this->json([
            'status'      => 'success',
            'message'     => 'L\'application Symfony fonctionne correctement!',
            'timestamp'   => date('Y-m-d H:i:s'),
            'environment' => $this->getParameter('kernel.environment'),
        ]);
    }

    /**
     * Affiche un formulaire de connexion de test (sans comportement Symfony Security).
     *
     * Utile pour vérifier le rendu du template indépendamment du pare-feu.
     *
     * @return Response Rendu de test/login_test.html.twig
     */
    #[Route('/test/login', name: 'test_login')]
    public function testLogin(): Response
    {
        return $this->render('test/login_test.html.twig', [
            'last_username' => '',
            'error'         => null,
        ]);
    }
}