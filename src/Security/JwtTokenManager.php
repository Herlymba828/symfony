<?php

namespace App\Security;

use App\Entity\User;
use Lcobucci\Clock\SystemClock;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Constraint\ValidAt;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Gestionnaire de tokens JWT pour l'authentification API.
 *
 * Permet de créer, parser et valider des tokens JWT utilisés pour authentifier les utilisateurs sur l'API.
 */
class JwtTokenManager
{
    private Configuration $configuration;

    /**
     * Constructeur : initialise la configuration JWT avec la clé secrète.
     *
     * @param string $jwtSecret Clé secrète pour signer les tokens JWT
     */
    public function __construct(private string $jwtSecret)
    {
        $this->configuration = Configuration::forSymmetricSigner(
            new Sha256(), // Algorithme de signature HMAC-SHA256
            InMemory::plainText($this->jwtSecret)
        );
    }

    /**
     * Crée un nouveau token JWT pour un utilisateur.
     *
     * @param UserInterface $user Utilisateur pour qui générer le token
     * @param int $ttlSeconds Durée de validité du token en secondes (défaut : 3600 = 1h)
     * @return string Token JWT sous forme de chaîne de caractères
     */
    public function createToken(UserInterface $user, int $ttlSeconds = 3600): string
    {
        $now = new \DateTimeImmutable();
        $expiration = $now->modify(sprintf('+%d seconds', $ttlSeconds));

        $token = $this->configuration
            ->builder()
            ->issuedAt($now) // Date et heure d'émission
            ->canOnlyBeUsedAfter($now) // Date et heure d'activation
            ->expiresAt($expiration) // Date et heure d'expiration
            ->withClaim('email', $user->getUserIdentifier()) // Claim : email de l'utilisateur
            ->withClaim('roles', $user->getRoles()) // Claim : rôles de l'utilisateur
            ->withClaim('user_id', method_exists($user, 'getId') ? $user->getId() : null) // Claim : ID de l'utilisateur (si disponible)
            ->getToken($this->configuration->signer(), $this->configuration->signingKey());

        return $token->toString();
    }

    /**
     * Parse une chaîne de caractères en token JWT.
     *
     * @param string $jwtToken Chaîne de caractères représentant le token JWT
     * @return Plain Token JWT parsé
     */
    public function parseToken(string $jwtToken): Plain
    {
        return $this->configuration->parser()->parse($jwtToken);
    }

    /**
     * Valide un token JWT (signature et date d'expiration).
     *
     * @param Plain $token Token JWT à valider
     * @throws \RuntimeException Si le token est invalide ou expiré
     */
    public function validateToken(Plain $token): void
    {
        $constraints = [
            new SignedWith($this->configuration->signer(), $this->configuration->signingKey()), // Vérification de la signature
            new ValidAt(new SystemClock(new \DateTimeZone('UTC'))), // Vérification de la date d'expiration
        ];

        if (!$this->configuration->validator()->validate($token, ...$constraints)) {
            throw new \RuntimeException('JWT invalide ou expiré.');
        }
    }
}
