<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter d'autorisation sur les ressources User.
 *
 * Attributs supportés :
 *   - VIEW            : consulter le profil d'un utilisateur
 *   - EDIT            : modifier un compte utilisateur
 *   - DELETE          : désactiver / supprimer un compte
 *   - MANAGE_ROLES    : changer les rôles d'un utilisateur
 *   - IMPERSONATE     : usurper l'identité (debug / support niveau admin)
 *
 * Principes appliqués :
 *  1. Tout utilisateur peut consulter et modifier son propre profil.
 *  2. Un utilisateur ne peut pas élever ses propres rôles.
 *  3. La suppression d'un admin ne peut être faite que par un autre admin.
 *  4. L'impersonnification est exclusivement réservée aux admins.
 *
 * Matrice des permissions :
 * ┌──────────────┬────────┬─────────┬───────┬─────────┬───────────┐
 * │ Attribut     │ USER   │ SUPPORT │ AGENT │ MANAGER │ ADMIN     │
 * ├──────────────┼────────┼─────────┼───────┼─────────┼───────────┤
 * │ VIEW         │ own    │ tenant  │ all   │ all     │ all       │
 * │ EDIT         │ own    │ own     │ own   │ tenant  │ all       │
 * │ DELETE       │ ✗      │ ✗       │ ✗     │ non-adm │ all       │
 * │ MANAGE_ROLES │ ✗      │ ✗       │ ✗     │ partial │ all       │
 * │ IMPERSONATE  │ ✗      │ ✗       │ ✗     │ ✗       │ ✓         │
 * └──────────────┴────────┴─────────┴───────┴─────────┴───────────┘
 */
class UserVoter extends Voter
{
    public const VIEW         = 'VIEW';
    public const EDIT         = 'EDIT';
    public const DELETE       = 'DELETE';
    public const MANAGE_ROLES = 'MANAGE_ROLES';
    public const IMPERSONATE  = 'IMPERSONATE';

    private const SUPPORTED_ATTRIBUTES = [
        self::VIEW, self::EDIT, self::DELETE,
        self::MANAGE_ROLES, self::IMPERSONATE,
    ];

    public function __construct(
        private readonly AuthorizationCheckerInterface $authChecker
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, self::SUPPORTED_ATTRIBUTES, true)
            && $subject instanceof User;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $currentUser = $token->getUser();

        if (!$currentUser instanceof User) {
            return false;
        }

        if (!$currentUser->isActive()) {
            return false;
        }

        /** @var User $targetUser */
        $targetUser = $subject;

        return match ($attribute) {
            self::VIEW         => $this->canView($targetUser, $currentUser),
            self::EDIT         => $this->canEdit($targetUser, $currentUser),
            self::DELETE       => $this->canDelete($targetUser, $currentUser),
            self::MANAGE_ROLES => $this->canManageRoles($targetUser, $currentUser),
            self::IMPERSONATE  => $this->canImpersonate(),
            default            => false,
        };
    }

    // -------------------------------------------------------------------------
    // Règles métier
    // -------------------------------------------------------------------------

    /**
     * Consultation d'un profil utilisateur :
     *  - Profil propre        : toujours autorisé
     *  - ROLE_SUPPORT+        : tous les utilisateurs du même tenant
     *  - ROLE_AGENT+          : tous les utilisateurs
     *  - ROLE_ADMIN sans tenant : global (super-admin)
     */
    private function canView(User $targetUser, User $currentUser): bool
    {
        // Toujours accès à son propre profil
        if ($this->isSelf($targetUser, $currentUser)) {
            return true;
        }

        // Super-admin global
        if ($this->isAdmin() && $currentUser->getTenant() === null) {
            return true;
        }

        // Agent et au-dessus : accès libre aux profils
        if ($this->isAgent()) {
            return true;
        }

        // Support : uniquement le même tenant
        if ($this->isSupport()) {
            return $this->sameTenant($targetUser, $currentUser);
        }

        return false;
    }

    /**
     * Modification d'un profil :
     *  - Profil propre        : toujours autorisé (hors rôles)
     *  - ROLE_MANAGER         : utilisateurs du même tenant
     *  - ROLE_ADMIN           : tous les utilisateurs
     *
     * Note : un manager ne peut pas modifier un compte admin du même tenant.
     */
    private function canEdit(User $targetUser, User $currentUser): bool
    {
        // Modification de son propre profil
        if ($this->isSelf($targetUser, $currentUser)) {
            return true;
        }

        // Admin : modification libre
        if ($this->isAdmin()) {
            return true;
        }

        // Manager : modification des utilisateurs du tenant (sauf autres admins)
        if ($this->isManager()) {
            if (!$this->sameTenant($targetUser, $currentUser)) {
                return false;
            }

            // Un manager ne peut pas modifier un compte plus privilégié
            return !$this->targetIsAdmin($targetUser);
        }

        return false;
    }

    /**
     * Désactivation / suppression d'un compte :
     *  - ROLE_ADMIN     : peut supprimer n'importe quel compte (y compris autres admins)
     *  - ROLE_MANAGER   : peut désactiver les comptes du tenant, SAUF les comptes admin
     *
     * Un utilisateur ne peut jamais supprimer son propre compte.
     */
    private function canDelete(User $targetUser, User $currentUser): bool
    {
        // Autoprotection : pas d'auto-suppression
        if ($this->isSelf($targetUser, $currentUser)) {
            return false;
        }

        // Admin : suppression libre
        if ($this->isAdmin()) {
            return true;
        }

        // Manager : uniquement les utilisateurs non-admin du même tenant
        if ($this->isManager()) {
            return $this->sameTenant($targetUser, $currentUser)
                && !$this->targetIsAdmin($targetUser);
        }

        return false;
    }

    /**
     * Gestion des rôles :
     *  - ROLE_ADMIN     : peut attribuer n'importe quel rôle
     *  - ROLE_MANAGER   : peut attribuer des rôles jusqu'à ROLE_AGENT
     *                     (ne peut pas créer d'autres managers ni admins)
     *
     * Un utilisateur ne peut JAMAIS modifier ses propres rôles.
     */
    private function canManageRoles(User $targetUser, User $currentUser): bool
    {
        // Autoprotection : pas de modification de ses propres rôles
        if ($this->isSelf($targetUser, $currentUser)) {
            return false;
        }

        // Admin : gestion complète des rôles
        if ($this->isAdmin()) {
            return true;
        }

        // Manager : peut gérer les rôles jusqu'à ROLE_AGENT uniquement
        // (ne peut pas promouvoir quelqu'un à ROLE_MANAGER ou ROLE_ADMIN)
        if ($this->isManager()) {
            return $this->sameTenant($targetUser, $currentUser)
                && !$this->targetIsAdmin($targetUser)
                && !$this->targetIsManager($targetUser);
        }

        return false;
    }

    /**
     * Usurpation d'identité (switch_user) :
     * Réservée exclusivement aux admins.
     * Utilisée pour le support de niveau 3 et le debug en production.
     */
    private function canImpersonate(): bool
    {
        return $this->isAdmin();
    }

    // -------------------------------------------------------------------------
    // Helpers internes
    // -------------------------------------------------------------------------

    /** L'utilisateur courant est le même que la cible */
    private function isSelf(User $targetUser, User $currentUser): bool
    {
        return $targetUser->getId() !== null
            && $targetUser->getId() === $currentUser->getId();
    }

    /** Les deux utilisateurs appartiennent au même tenant */
    private function sameTenant(User $targetUser, User $currentUser): bool
    {
        $targetTenantId  = $targetUser->getTenant()?->getId();
        $currentTenantId = $currentUser->getTenant()?->getId();

        return $targetTenantId !== null
            && $currentTenantId !== null
            && $targetTenantId === $currentTenantId;
    }

    /** L'utilisateur cible possède le rôle ROLE_ADMIN */
    private function targetIsAdmin(User $targetUser): bool
    {
        return in_array('ROLE_ADMIN', $targetUser->getRoles(), true);
    }

    /** L'utilisateur cible possède le rôle ROLE_MANAGER */
    private function targetIsManager(User $targetUser): bool
    {
        return in_array('ROLE_MANAGER', $targetUser->getRoles(), true);
    }

    private function isAdmin(): bool
    {
        return $this->authChecker->isGranted('ROLE_ADMIN');
    }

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
