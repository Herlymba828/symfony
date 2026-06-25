<?php

namespace App\Security;

use App\Repository\UserRepository;
use Lcobucci\JWT\Token\Plain;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Authentificateur JWT pour l'API sécurisée.
 *
 * Intercepte les requêtes avec un en-tête Authorization "Bearer" et vérifie la validité du token JWT.
 */
class JwtAuthenticator extends AbstractAuthenticator
{
    public function __construct(private JwtTokenManager $tokenManager, private UserRepository $userRepository)
    {
    }

    /**
     * Vérifie si la requête est prise en charge (doit avoir un en-tête Authorization "Bearer").
     *
     * @param Request $request La requête HTTP
     * @return bool|null True si la requête est prise en charge
     */
    public function supports(Request $request): ?bool
    {
        return str_starts_with((string) $request->headers->get('Authorization', ''), 'Bearer ');
    }

    /**
     * Authentifie l'utilisateur via le token JWT.
     *
     * @param Request $request La requête HTTP
     * @return Passport Passeport d'authentification
     * @throws AuthenticationException Si le token est invalide ou manquant
     */
    public function authenticate(Request $request): Passport
    {
        $header = $request->headers->get('Authorization', '');
        $jwt = trim(str_replace('Bearer', '', $header));

        if ($jwt === '') {
            throw new AuthenticationException('Token JWT manquant.');
        }

        try {
            $token = $this->tokenManager->parseToken($jwt);
            $this->tokenManager->validateToken($token);
        } catch (\Throwable $exception) {
            throw new AuthenticationException('Token JWT invalide : ' . $exception->getMessage());
        }

        $email = $token->claims()->get('email');

        return new SelfValidatingPassport(new UserBadge($email, function (string $userIdentifier) {
            return $this->userRepository->loadUserByIdentifier($userIdentifier);
        }));
    }

    /**
     * Traite l'authentification réussie (ne fait rien, laisse la requête continuer).
     *
     * @param Request $request La requête HTTP
     * @param TokenInterface $token Le token d'authentification
     * @param string $firewallName Nom du pare-feu
     * @return JsonResponse|null Toujours null, pas de réponse
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?JsonResponse
    {
        return null;
    }

    /**
     * Traite l'authentification échouée (renvoie une réponse JSON d'erreur 401).
     *
     * @param Request $request La requête HTTP
     * @param AuthenticationException $exception Exception d'authentification
     * @return JsonResponse Réponse JSON d'erreur 401 Unauthorized
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): JsonResponse
    {
        return new JsonResponse(['error' => $exception->getMessageKey()], JsonResponse::HTTP_UNAUTHORIZED);
    }
}
