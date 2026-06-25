<?php

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;

/**
 * Listener de limitation de débit (rate limiting) sur les requêtes HTTP.
 *
 * Intercepte kernel.request pour appliquer deux politiques distinctes :
 *   - Endpoints /api/* : max 100 requêtes/minute par IP (api_limiter)
 *   - POST /login      : max 5 tentatives/15 minutes par IP (login_limiter)
 *
 * @note Ce listener est actuellement DÉSACTIVÉ (#[AsEventListener] retiré).
 *       Pour l'activer, décommenter l'attribut et la définition dans services.yaml.
 *       Les limiters sont nullable pour éviter un Fatal Error si injectés à null.
 */
class RateLimiterListener
{
    /**
     * @param RateLimiterFactory|null $apiLimiterFactory   Factory pour le limiter /api/* (configuré dans rate_limiter.yaml)
     * @param RateLimiterFactory|null $loginLimiterFactory Factory pour le limiter POST /login
     */
    public function __construct(
        private ?RateLimiterFactory $apiLimiterFactory = null,
        private ?RateLimiterFactory $loginLimiterFactory = null
    ) {}

    // #[AsEventListener(priority: 10)] // Désactivé — décommenter + configurer services.yaml pour activer
    /**
     * Point d'entrée du listener sur l'événement kernel.request.
     *
     * Applique le rate limiting selon le chemin de la requête.
     * Les requêtes OPTIONS (preflight CORS) sont toujours ignorées.
     *
     * @param RequestEvent $event Événement Symfony portant la requête HTTP
     */
    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        
        // Ignore les requêtes OPTIONS (preflight CORS — ne pas limiter)
        if ($request->getMethod() === 'OPTIONS') {
            return;
        }
        
        // Applique la limite sur tous les endpoints /api/*
        if (str_starts_with($request->getPathInfo(), '/api/')) {
            $this->limitApiRequests($request);
        }
        
        // Applique la limite stricte sur les tentatives de connexion
        if ($request->getPathInfo() === '/login' && $request->isMethod('POST')) {
            $this->limitLoginAttempts($request);
        }
    }

    /**
     * Applique la politique de rate limiting sur les endpoints /api/*.
     *
     * Consomme 1 jeton par requête. Si la limite est dépassée, lève une
     * TooManyRequestsHttpException (HTTP 429). Stocke les métadonnées
     * (tokens restants, reset time) dans les attributs de la requête pour
     * qu'un ResponseListener puisse les injecter dans les headers.
     *
     * @param Request $request La requête HTTP courante
     * @throws TooManyRequestsHttpException si la limite est dépassée
     */
    private function limitApiRequests(Request $request): void
    {
        // Guard : ne rien faire si le limiter factory n'est pas injecté
        if ($this->apiLimiterFactory === null) {
            return;
        }

        // Crée un jeton par IP client pour isoler les compteurs par utilisateur
        $limiter = $this->apiLimiterFactory->create($request->getClientIp());
        $limit   = $limiter->consume(1);
        
        if (!$limit->isAccepted()) {
            throw new TooManyRequestsHttpException(
                $limit->getRetryAfter()->getTimestamp() - time(),
                'Trop de requêtes. Réessayez plus tard.'
            );
        }
        
        // Expose les métadonnées de limite pour injection dans les headers HTTP de réponse
        $request->attributes->set('rate_limit_remaining', $limit->getRemainingTokens());
        $request->attributes->set('rate_limit_reset', $limit->getRetryAfter()->getTimestamp());
    }

    /**
     * Applique la politique de rate limiting sur les tentatives de connexion.
     *
     * Plus restrictive que l'API : 5 tentatives max sur 15 minutes par IP.
     * Protège contre les attaques par force brute sur le formulaire de login.
     *
     * @param Request $request La requête POST /login
     * @throws TooManyRequestsHttpException si trop de tentatives consécutives
     */
    private function limitLoginAttempts(Request $request): void
    {
        // Guard : ne rien faire si le limiter factory n'est pas injecté
        if ($this->loginLimiterFactory === null) {
            return;
        }

        $limiter = $this->loginLimiterFactory->create($request->getClientIp());
        $limit   = $limiter->consume(1);
        
        if (!$limit->isAccepted()) {
            // Calcule le délai d'attente restant en secondes pour le message d'erreur
            $retryAfterSeconds = $limit->getRetryAfter()->getTimestamp() - time();
            throw new TooManyRequestsHttpException(
                $retryAfterSeconds,
                'Trop de tentatives de connexion. Réessayez dans ' . $retryAfterSeconds . ' secondes.'
            );
        }
    }
}
