<?php

namespace App\Security;

use App\Entity\TicketComment;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter d'autorisation sur les ressources TicketComment.
 *
 * Attributs supportés :
 *   - VIEW   : lire un commentaire
 *   - CREATE : écrire un commentaire (délégué au TicketVoter via COMMENT)
 *   - EDIT   : modifier un commentaire
 *   - DELETE : supprimer un commentaire
 *
 * Règle spécifique aux notes internes (isInternal = true) :
 *   Les commentaires internes sont réservés au staff (ROLE_SUPPORT+).
 *   Un utilisateur standard ne peut ni les lire ni en créer.
 *
 * Matrice des permissions :
 * ┌────────────┬────────┬─────────┬───────┬─────────┬───────────┐
 * │ Attribut   │ USER   │ SUPPORT │ AGENT │ MANAGER │ ADMIN     │
 * ├────────────┼────────┼─────────┼───────┼─────────┼───────────┤
 * │ VIEW       │ own*   │ tenant  │ all   │ all     │ all       │
 * │ EDIT       │ own    │ own     │ own   │ ✓       │ ✓         │
 * │ DELETE     │ ✗      │ ✗       │ own   │ ✓       │ ✓         │
 * └────────────┴────────┴─────────┴───────┴─────────┴───────────┘
 *  * own = l'auteur du commentaire uniquement (commentaires publics seulement)
 */
class TicketCommentVoter extends Voter
{
    public const VIEW   = 'VIEW';
    public const EDIT   = 'EDIT';
    public const DELETE = 'DELETE';

    private const SUPPORTED_ATTRIBUTES = [self::VIEW, self::EDIT, self::DELETE];

    public function __construct(
        private readonly AuthorizationCheckerInterface $authChecker
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, self::SUPPORTED_ATTRIBUTES, true)
            && $subject instanceof TicketComment;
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

        /** @var TicketComment $comment */
        $comment = $subject;

        return match ($attribute) {
            self::VIEW   => $this->canView($comment, $user),
            self::EDIT   => $this->canEdit($comment, $user),
            self::DELETE => $this->canDelete($comment, $user),
            default      => false,
        };
    }

    // -------------------------------------------------------------------------
    // Règles métier
    // -------------------------------------------------------------------------

    /**
     * Visibilité d'un commentaire :
     *
     *  Commentaire PUBLIC :
     *   - Tout utilisateur pouvant voir le ticket parent peut lire le commentaire.
     *
     *  Commentaire INTERNE (isInternal = true) :
     *   - Réservé au staff (ROLE_SUPPORT et au-dessus).
     *   - Les utilisateurs ROLE_USER ne voient jamais les notes internes.
     *     (Ex: notes de diagnostic, informations sensibles de support)
     */
    private function canView(TicketComment $comment, User $user): bool
    {
        // Les notes internes sont réservées au staff
        if ($comment->isInternal() && !$this->isSupport()) {
            return false;
        }

        // Délègue la vérification d'accès au ticket parent au TicketVoter
        $ticket = $comment->getTicket();
        if ($ticket === null) {
            return false;
        }

        return $this->authChecker->isGranted(TicketVoter::VIEW, $ticket);
    }

    /**
     * Modification d'un commentaire :
     *  - ROLE_MANAGER / ROLE_ADMIN : peuvent modifier tout commentaire
     *  - Auteur du commentaire    : peut modifier son propre commentaire
     *  - Ticket terminal          : aucune modification possible
     */
    private function canEdit(TicketComment $comment, User $user): bool
    {
        $ticket = $comment->getTicket();

        // Ticket terminal → commentaire immuable
        if ($ticket !== null && $ticket->getStatus()->isReadOnly()) {
            return false;
        }

        // Managers et admins peuvent tout modifier
        if ($this->isManager()) {
            return true;
        }

        // L'auteur peut modifier son propre commentaire
        return $comment->getAuthor()?->getId() === $user->getId();
    }

    /**
     * Suppression d'un commentaire :
     *  - ROLE_MANAGER / ROLE_ADMIN : suppression libre
     *  - ROLE_AGENT                : peut supprimer ses propres commentaires
     *  - ROLE_SUPPORT / ROLE_USER  : ne peuvent pas supprimer (même les leurs)
     *
     * Justification : la suppression détruit l'historique d'audit ; seul le
     * staff senior peut prendre cette responsabilité.
     */
    private function canDelete(TicketComment $comment, User $user): bool
    {
        if ($this->isManager()) {
            return true;
        }

        // Agent : uniquement ses propres commentaires
        if ($this->isAgent()) {
            return $comment->getAuthor()?->getId() === $user->getId();
        }

        return false;
    }

    // -------------------------------------------------------------------------
    // Helpers de rôle
    // -------------------------------------------------------------------------

    private function isManager(): bool
    {
        return $this->authChecker->isGranted('ROLE_MANAGER');
    }

    private function isAgent(): bool
    {
        return $this->authChecker->isGranted('ROLE_AGENT');
    }

    private function isSupport(): bool
    {
        return $this->authChecker->isGranted('ROLE_SUPPORT');
    }
}
