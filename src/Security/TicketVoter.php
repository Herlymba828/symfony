<?php

namespace App\Security;

use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter d'autorisation sur les ressources Ticket.
 *
 * Hiérarchie des rôles (security.yaml) :
 *   ROLE_ADMIN > ROLE_MANAGER > ROLE_AGENT > ROLE_SUPPORT > ROLE_USER
 *
 * Matrice des permissions :
 * ┌────────────┬────────┬─────────┬───────┬─────────┬───────────┐
 * │ Attribut   │ USER   │ SUPPORT │ AGENT │ MANAGER │ ADMIN     │
 * ├────────────┼────────┼─────────┼───────┼─────────┼───────────┤
 * │ VIEW       │ own    │ tenant  │ all   │ all     │ all       │
 * │ CREATE     │ ✓      │ ✓       │ ✓     │ ✓       │ ✓         │
 * │ EDIT       │ own+OPEN│own     │ own   │ ✓       │ ✓         │
 * │ DELETE     │ ✗      │ ✗       │ ✗     │ ✓       │ ✓         │
 * │ ASSIGN     │ ✗      │ ✗       │ ✓     │ ✓       │ ✓         │
 * │ CLOSE      │ own    │ own     │ ✓     │ ✓       │ ✓         │
 * │ TRANSITION │ ✗      │ ✗       │ own   │ ✓       │ ✓         │
 * │ COMMENT    │ own    │ tenant  │ all   │ all     │ all       │
 * └────────────┴────────┴─────────┴───────┴─────────┴───────────┘
 *
 * Règles transversales :
 *  - Compte inactif → toujours refusé.
 *  - Isolation multi-tenant : aucune action inter-tenant (sauf ROLE_ADMIN sans tenant).
 *  - Statuts terminaux CLOSED/REJECTED → bloquent toute mutation.
 */
class TicketVoter extends Voter
{
    // Attributs supportés
    public const VIEW       = 'VIEW';
    public const CREATE     = 'CREATE';
    public const EDIT       = 'EDIT';
    public const DELETE     = 'DELETE';
    public const ASSIGN     = 'ASSIGN';
    public const CLOSE      = 'CLOSE';
    public const TRANSITION = 'TRANSITION';
    public const COMMENT    = 'COMMENT';

    private const SUPPORTED_ATTRIBUTES = [
        self::VIEW, self::CREATE, self::EDIT, self::DELETE,
        self::ASSIGN, self::CLOSE, self::TRANSITION, self::COMMENT,
    ];

    public function __construct(
        private readonly AuthorizationCheckerInterface $authChecker
    ) {
    }

    // -------------------------------------------------------------------------
    // Interface Voter
    // -------------------------------------------------------------------------

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!in_array($attribute, self::SUPPORTED_ATTRIBUTES, true)) {
            return false;
        }

        // Accepte l'instance (opérations sur un objet) et la classe (CREATE)
        return $subject instanceof Ticket || $subject === Ticket::class;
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

        $ticket = $subject instanceof Ticket ? $subject : null;

        return match ($attribute) {
            self::VIEW       => $ticket !== null && $this->canView($ticket, $user),
            self::CREATE     => $this->canCreate($user),
            self::EDIT       => $ticket !== null && $this->canEdit($ticket, $user),
            self::DELETE     => $this->canDelete(),
            self::ASSIGN     => $this->canAssign($ticket),
            self::CLOSE      => $ticket !== null && $this->canClose($ticket, $user),
            self::TRANSITION => $ticket !== null && $this->canTransition($ticket, $user),
            self::COMMENT    => $ticket !== null && $this->canComment($ticket, $user),
            default          => false,
        };
    }

    // -------------------------------------------------------------------------
    // Règles métier
    // -------------------------------------------------------------------------

    /**
     * Règle de visibilité :
     *  - ROLE_MANAGER / ROLE_ADMIN  : tous les tickets du tenant
     *  - ROLE_AGENT / ROLE_SUPPORT  : tous les tickets du tenant
     *  - ROLE_USER                  : seulement ses propres tickets (reporter ou assigné)
     *
     * L'isolation multi-tenant est systématique.
     * Exception : ROLE_ADMIN sans tenant = super-admin global, accès total.
     */
    private function canView(Ticket $ticket, User $user): bool
    {
        // Super-admin sans tenant : accès global
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if (!$this->sameTenant($ticket, $user)) {
            return false;
        }

        // Staff (support et au-dessus) : accès à tout le tenant
        if ($this->isSupport()) {
            return true;
        }

        // Utilisateur standard : uniquement ses tickets
        return $this->isOwnerOrAssignee($ticket, $user);
    }

    /**
     * Tout utilisateur authentifié et actif rattaché à un tenant peut créer un ticket.
     * Les super-admins sans tenant sont aussi autorisés (usage interne).
     */
    private function canCreate(User $user): bool
    {
        return $user->getTenant() !== null || $this->isSuperAdmin($user);
    }

    /**
     * Règle de modification :
     *  - ROLE_MANAGER / ROLE_ADMIN  : peut modifier n'importe quel ticket non terminal
     *  - ROLE_AGENT / ROLE_SUPPORT  : peut modifier les tickets du tenant non terminaux
     *  - ROLE_USER                  : uniquement ses propres tickets ET statut OPEN seulement
     *
     * Un ticket en statut terminal (CLOSED/REJECTED) est immuable pour tous.
     */
    private function canEdit(Ticket $ticket, User $user): bool
    {
        if ($ticket->getStatus()->isReadOnly()) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if (!$this->sameTenant($ticket, $user)) {
            return false;
        }

        // Managers et admins modifient librement
        if ($this->isManager()) {
            return true;
        }

        // Agents et support modifient les tickets du tenant
        if ($this->isSupport()) {
            return true;
        }

        // Utilisateur : uniquement son propre ticket ouvert
        return $ticket->getReporter()?->getId() === $user->getId()
            && $ticket->getStatus() === TicketStatus::OPEN;
    }

    /**
     * La suppression est réservée aux managers (et admins par hiérarchie).
     * C'est une opération irréversible → principe du moindre privilège.
     */
    private function canDelete(): bool
    {
        return $this->isManager();
    }

    /**
     * L'affectation est réservée aux agents (et au-dessus).
     * Un ticket en statut terminal ne peut plus être réassigné.
     */
    private function canAssign(?Ticket $ticket): bool
    {
        if ($ticket !== null && $ticket->getStatus()->isReadOnly()) {
            return false;
        }

        return $this->isAgent();
    }

    /**
     * Fermeture d'un ticket résolu :
     *  - Le ticket DOIT être au statut RESOLVED
     *  - ROLE_MANAGER / ROLE_ADMIN / ROLE_AGENT  : peuvent fermer
     *  - ROLE_USER / ROLE_SUPPORT                : uniquement leur propre ticket
     *
     * Le reporter peut confirmer que son ticket est résolu → fermeture autonome.
     */
    private function canClose(Ticket $ticket, User $user): bool
    {
        if ($ticket->getStatus() !== TicketStatus::RESOLVED) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if (!$this->sameTenant($ticket, $user)) {
            return false;
        }

        // Agents et au-dessus ferment librement les tickets résolus
        if ($this->isAgent()) {
            return true;
        }

        // Reporter/support : uniquement leurs propres tickets
        return $this->isOwnerOrAssignee($ticket, $user);
    }

    /**
     * Transition de statut :
     *  - Ticket terminal  : bloqué pour tous
     *  - ROLE_MANAGER / ROLE_ADMIN : libres
     *  - ROLE_AGENT                : uniquement sur les tickets qui lui sont assignés
     *  - ROLE_SUPPORT / ROLE_USER  : refusé (ne pilotent pas le workflow)
     */
    private function canTransition(Ticket $ticket, User $user): bool
    {
        if ($ticket->getStatus()->isReadOnly()) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if (!$this->sameTenant($ticket, $user)) {
            return false;
        }

        if ($this->isManager()) {
            return true;
        }

        // Agent : uniquement le ticket qui lui est assigné
        if ($this->isAgent()) {
            return $ticket->getAssignee()?->getId() === $user->getId();
        }

        return false;
    }

    /**
     * Commenter un ticket :
     *  - Ticket terminal  : bloqué pour tous
     *  - Visibilité       : doit pouvoir voir le ticket (canView)
     *
     * La gestion des notes internes (isInternal) est déléguée au
     * TicketCommentVoter qui connaît l'objet TicketComment.
     */
    private function canComment(Ticket $ticket, User $user): bool
    {
        if ($ticket->getStatus()->isReadOnly()) {
            return false;
        }

        return $this->canView($ticket, $user);
    }

    // -------------------------------------------------------------------------
    // Helpers internes
    // -------------------------------------------------------------------------

    /**
     * Vérifie que l'utilisateur et le ticket appartiennent au même tenant.
     * Garantie fondamentale de l'isolation multi-tenant.
     */
    private function sameTenant(Ticket $ticket, User $user): bool
    {
        $ticketTenantId = $ticket->getTenant()?->getId();
        $userTenantId   = $user->getTenant()?->getId();

        return $ticketTenantId !== null
            && $userTenantId   !== null
            && $ticketTenantId === $userTenantId;
    }

    /**
     * Super-admin global : ROLE_ADMIN sans tenant associé.
     * Cas d'usage : administration système multi-tenant.
     */
    private function isSuperAdmin(User $user): bool
    {
        return $this->isAdmin() && $user->getTenant() === null;
    }

    /** Vérifie ROLE_ADMIN (inclut tout par hiérarchie) */
    private function isAdmin(): bool
    {
        return $this->authChecker->isGranted('ROLE_ADMIN');
    }

    /** Vérifie ROLE_MANAGER (inclut ROLE_AGENT, ROLE_SUPPORT, ROLE_USER) */
    private function isManager(): bool
    {
        return $this->authChecker->isGranted('ROLE_MANAGER');
    }

    /** Vérifie ROLE_AGENT (inclut ROLE_SUPPORT, ROLE_USER) */
    private function isAgent(): bool
    {
        return $this->authChecker->isGranted('ROLE_AGENT');
    }

    /** Vérifie ROLE_SUPPORT (inclut ROLE_USER) — niveau minimum du staff */
    private function isSupport(): bool
    {
        return $this->authChecker->isGranted('ROLE_SUPPORT');
    }

    /** L'utilisateur est le reporter OU l'agent assigné au ticket */
    private function isOwnerOrAssignee(Ticket $ticket, User $user): bool
    {
        return $ticket->getReporter()?->getId() === $user->getId()
            || $ticket->getAssignee()?->getId() === $user->getId();
    }
}
