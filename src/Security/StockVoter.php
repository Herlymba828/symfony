<?php

namespace App\Security;

use App\Entity\Product;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter d'autorisation sur les opérations de stock.
 *
 * Hiérarchie des rôles (security.yaml) :
 *   ROLE_ADMIN > ROLE_MANAGER > ROLE_AGENT > ROLE_SUPPORT > ROLE_USER
 *
 * Matrice des permissions :
 * ┌──────────────┬────────┬─────────┬───────┬─────────┬───────────┐
 * │ Attribut     │ USER   │ SUPPORT │ AGENT │ MANAGER │ ADMIN     │
 * ├──────────────┼────────┼─────────┼───────┼─────────┼───────────┤
 * │ VIEW         │ ✓      │ ✓       │ ✓     │ ✓       │ ✓         │
 * │ MANAGE       │ ✗      │ ✗       │ ✓     │ ✓       │ ✓         │
 * │ REPORT       │ ✗      │ ✗       │ ✓     │ ✓       │ ✓         │
 * └──────────────┴────────┴─────────┴───────┴─────────┴───────────┘
 */
class StockVoter extends Voter
{
    public const VIEW   = 'VIEW';
    public const MANAGE = 'MANAGE';
    public const REPORT = 'REPORT';

    private const SUPPORTED_ATTRIBUTES = [
        self::VIEW, self::MANAGE, self::REPORT,
    ];

    public function __construct(
        private readonly AuthorizationCheckerInterface $authChecker
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!in_array($attribute, self::SUPPORTED_ATTRIBUTES, true)) {
            return false;
        }

        return $subject instanceof Product || $subject === Product::class;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        if (!$user->isActive()) {
            return false;
        }

        return match ($attribute) {
            self::VIEW   => $this->canView(),
            self::MANAGE => $this->canManage(),
            self::REPORT => $this->canReport(),
            default      => false,
        };
    }

    private function canView(): bool
    {
        return $this->authChecker->isGranted('ROLE_USER');
    }

    private function canManage(): bool
    {
        return $this->authChecker->isGranted('ROLE_AGENT');
    }

    private function canReport(): bool
    {
        return $this->authChecker->isGranted('ROLE_AGENT');
    }
}
