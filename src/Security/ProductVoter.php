<?php

namespace App\Security;

use App\Entity\Product;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter d'autorisation sur les ressources Product.
 *
 * Hiérarchie des rôles (security.yaml) :
 *   ROLE_ADMIN > ROLE_MANAGER > ROLE_AGENT > ROLE_SUPPORT > ROLE_USER
 *
 * Attributs supportés :
 *   - VIEW          : consulter la fiche d'un produit
 *   - CREATE        : créer un nouveau produit
 *   - EDIT          : modifier un produit
 *   - DELETE        : supprimer un produit
 *   - MANAGE_STOCK  : créer des mouvements de stock (entrée, sortie, ajustement)
 *   - EXPORT        : exporter la liste des produits (CSV, PDF)
 *
 * Matrice des permissions :
 * ┌──────────────┬────────┬─────────┬───────┬─────────┬───────────┐
 * │ Attribut     │ USER   │ SUPPORT │ AGENT │ MANAGER │ ADMIN     │
 * ├──────────────┼────────┼─────────┼───────┼─────────┼───────────┤
 * │ VIEW         │ ✓      │ ✓       │ ✓     │ ✓       │ ✓         │
 * │ CREATE       │ ✗      │ ✗       │ ✗     │ ✓       │ ✓         │
 * │ EDIT         │ ✗      │ ✗       │ ✗     │ ✓       │ ✓         │
 * │ DELETE       │ ✗      │ ✗       │ ✗     │ ✗       │ ✓         │
 * │ MANAGE_STOCK │ ✗      │ ✗       │ ✓     │ ✓       │ ✓         │
 * │ EXPORT       │ ✗      │ ✗       │ ✓     │ ✓       │ ✓         │
 * └──────────────┴────────┴─────────┴───────┴─────────┴───────────┘
 */
class ProductVoter extends Voter
{
    public const VIEW         = 'VIEW';
    public const CREATE       = 'CREATE';
    public const EDIT         = 'EDIT';
    public const DELETE       = 'DELETE';
    public const MANAGE_STOCK = 'MANAGE_STOCK';
    public const EXPORT       = 'EXPORT';

    private const SUPPORTED_ATTRIBUTES = [
        self::VIEW, self::CREATE, self::EDIT,
        self::DELETE, self::MANAGE_STOCK, self::EXPORT,
    ];

    public function __construct(
        private readonly AuthorizationCheckerInterface $authChecker
    ) {
    }

    /**
     * Déclare les combinaisons (attribut, sujet) prises en charge.
     * Accepte une instance Product ou la classe Product::class (pour CREATE).
     */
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
            self::VIEW         => $this->canView(),
            self::CREATE       => $this->canCreate(),
            self::EDIT         => $this->canEdit(),
            self::DELETE       => $this->canDelete(),
            self::MANAGE_STOCK => $this->canManageStock(),
            self::EXPORT       => $this->canExport(),
            default            => false,
        };
    }

    // -------------------------------------------------------------------------
    // Règles métier
    // -------------------------------------------------------------------------

    /**
     * Consultation : tout utilisateur authentifié et actif.
     * Le niveau minimum ROLE_USER est garanti par le firewall.
     */
    private function canView(): bool
    {
        return $this->authChecker->isGranted('ROLE_USER');
    }

    /**
     * Création : réservée aux managers et admins.
     * Ajouter un produit au catalogue est une opération de gestion.
     */
    private function canCreate(): bool
    {
        return $this->authChecker->isGranted('ROLE_MANAGER');
    }

    /**
     * Modification : réservée aux managers et admins.
     * Modifier le prix, la description ou la catégorie d'un produit.
     */
    private function canEdit(): bool
    {
        return $this->authChecker->isGranted('ROLE_MANAGER');
    }

    /**
     * Suppression : exclusivement pour les admins.
     * Opération irréversible → principe du moindre privilège.
     */
    private function canDelete(): bool
    {
        return $this->authChecker->isGranted('ROLE_ADMIN');
    }

    /**
     * Gestion de stock : agents, managers et admins.
     * Permet de créer des mouvements de stock (réception, sortie, ajustement).
     * Le personnel de terrain (agent) doit pouvoir enregistrer les mouvements.
     */
    private function canManageStock(): bool
    {
        return $this->authChecker->isGranted('ROLE_AGENT');
    }

    /**
     * Export : agents et au-dessus.
     * Génère des exports CSV/PDF du catalogue ou du stock.
     * Les utilisateurs standards n'ont pas accès aux exports complets.
     */
    private function canExport(): bool
    {
        return $this->authChecker->isGranted('ROLE_AGENT');
    }
}
