<?php

namespace App\Security;

use App\Entity\Category;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter d'autorisation sur les ressources Category.
 *
 * Hiérarchie des rôles (security.yaml) :
 *   ROLE_ADMIN > ROLE_MANAGER > ROLE_AGENT > ROLE_SUPPORT > ROLE_USER
 *
 * Matrice des permissions :
 * ┌──────────────┬────────┬─────────┬───────┬─────────┬───────────┐
 * │ Attribut     │ USER   │ SUPPORT │ AGENT │ MANAGER │ ADMIN     │
 * ├──────────────┼────────┼─────────┼───────┼─────────┼───────────┤
 * │ VIEW         │ ✓      │ ✓       │ ✓     │ ✓       │ ✓         │
 * │ CREATE       │ ✗      │ ✗       │ ✗     │ ✓       │ ✓         │
 * │ EDIT         │ ✗      │ ✗       │ ✗     │ ✓       │ ✓         │
 * │ DELETE       │ ✗      │ ✗       │ ✗     │ ✗       │ ✓         │
 * └──────────────┴────────┴─────────┴───────┴─────────┴───────────┘
 */
class CategoryVoter extends Voter
{
    public const VIEW   = 'VIEW';
    public const CREATE = 'CREATE';
    public const EDIT   = 'EDIT';
    public const DELETE = 'DELETE';

    private const SUPPORTED_ATTRIBUTES = [
        self::VIEW, self::CREATE, self::EDIT, self::DELETE,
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

        return $subject instanceof Category || $subject === Category::class;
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
            self::CREATE => $this->canCreate(),
            self::EDIT   => $this->canEdit(),
            self::DELETE => $this->canDelete(),
            default      => false,
        };
    }

    private function canView(): bool
    {
        return $this->authChecker->isGranted('ROLE_USER');
    }

    private function canCreate(): bool
    {
        return $this->authChecker->isGranted('ROLE_MANAGER');
    }

    private function canEdit(): bool
    {
        return $this->authChecker->isGranted('ROLE_MANAGER');
    }

    private function canDelete(): bool
    {
        return $this->authChecker->isGranted('ROLE_ADMIN');
    }
}
