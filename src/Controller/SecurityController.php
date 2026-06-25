<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Contrôleur de sécurité : authentification et page d'accueil.
 *
 * Gère les flux de connexion/déconnexion et la redirection initiale :
 *   - '/'        : sert l'application React
 *   - '/login'   : formulaire login avec pré-remplissage du dernier identifiant
 *   - '/logout'  : interceptée automatiquement par le pare-feu Symfony
 */
class SecurityController extends AbstractController
{
    /**
     * Point d'entrée de l'application.
     *
     * Sert l'application React pour toutes les routes non capturées.
     *
     * @param string $url
     * @return Response
     */
    #[Route('/{url}', name: 'app_home', requirements: ['url' => '^(?!api|_profiler|_wdt|build|bundles).*'], defaults: ['url' => null])]
    public function home(): Response
    {
        return $this->render('base.html.twig');
    }

    /**
     * Affiche et gère le formulaire de connexion.
     *
     * Le POST est intercepté par le pare-feu Symfony (form_login) —
     * cette méthode ne traite que le GET (affichage) et la ré-affichage
     * après échec. AuthenticationUtils fournit l'erreur et le dernier identifiant.
     *
     * @param AuthenticationUtils $authenticationUtils Utilitaire Symfony d'authentification
     * @return Response Rendu de security/login.html.twig, ou redirection si déjà connecté
     */
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('base.html.twig');
    }

    /**
     * Point de déconnexion.
     *
     * Le corps de cette méthode ne s'exécute jamais : le pare-feu Symfony
     * intercepte la requête '/logout' avant d'atteindre le contrôleur.
     * La LogicException sert de filet de sécurité en cas de mauvaise configuration.
     *
     * @throws \LogicException Toujours — ne devrait pas être atteint
     */
    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Cette méthode peut être vide - elle sera interceptée par la clé de déconnexion de votre pare-feu.');
    }
}
