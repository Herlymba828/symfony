<?php

namespace App\Security;

use App\Entity\Conversation;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter d'autorisation sur les conversations et messages.
 *
 * Hiérarchie des rôles (security.yaml) :
 *   ROLE_ADMIN > ROLE_MANAGER > ROLE_AGENT > ROLE_SUPPORT > ROLE_USER
 *
 * Matrice des permissions :
 * ┌──────────────┬────────┬─────────┬───────┬─────────┬───────────┐
 * │ Attribut     │ USER   │ SUPPORT │ AGENT │ MANAGER │ ADMIN     │
 * ├──────────────┼────────┼─────────┼───────┼─────────┼───────────┤
 * │ VIEW         │ own    │ own     │ own   │ own     │ own       │
 * │ CREATE       │ ✓      │ ✓       │ ✓     │ ✓       │ ✓         │
 * │ MESSAGE      │ own    │ own     │ own   │ own     │ own       │
 * └──────────────┴────────┴─────────┴───────┴─────────┴───────────┘
 */
class ConversationVoter extends Voter
{
    public const VIEW    = 'VIEW';
    public const CREATE  = 'CREATE';
    public const MESSAGE = 'MESSAGE';

    private const SUPPORTED_ATTRIBUTES = [
        self::VIEW, self::CREATE, self::MESSAGE,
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

        return $subject instanceof Conversation || $subject === Conversation::class;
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

        $conversation = $subject instanceof Conversation ? $subject : null;

        return match ($attribute) {
            self::VIEW    => $conversation !== null && $this->canView($conversation, $user),
            self::CREATE  => $this->canCreate(),
            self::MESSAGE => $conversation !== null && $this->canMessage($conversation, $user),
            default       => false,
        };
    }

    private function canView(Conversation $conversation, User $user): bool
    {
        // Check if user is a participant in the conversation
        foreach ($conversation->getParticipants() as $participant) {
            if ($participant->getUser() === $user) {
                return true;
            }
        }
        return false;
    }

    private function canCreate(): bool
    {
        return $this->authChecker->isGranted('ROLE_USER');
    }

    private function canMessage(Conversation $conversation, User $user): bool
    {
        // Same as view: user must be a participant
        return $this->canView($conversation, $user);
    }
}
