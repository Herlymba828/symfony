<?php

namespace App\Event;

use App\Entity\Product;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Événement métier déclenché lors des opérations CRUD sur un produit.
 *
 * Transporté via le EventDispatcher Symfony, il est écouté par ProductListener.
 * Lorsqu'il s'agit d'une mise à jour, $previousState contient le clone de l'entité
 * avant modification, permettant aux listeners de détecter les variations de stock et de prix.
 *
 * Noms d'événements disponibles (constantes) :
 *   - CREATED        : produit créé
 *   - UPDATED        : produit modifié
 *   - DELETED        : produit supprimé
 *   - LOW_STOCK      : stock passé sous le seuil faible (réservé pour usage futur)
 *   - STOCK_CRITICAL : stock passé sous le seuil critique (réservé pour usage futur)
 */
class ProductEvent extends Event
{
    /** Déclenché après la création d'un produit */
    public const CREATED = 'product.created';

    /** Déclenché après la modification d'un produit */
    public const UPDATED = 'product.updated';

    /** Déclenché avant la suppression physique d'un produit */
    public const DELETED = 'product.deleted';

    /** Réservé : déclenché lorsque le stock passe sous le seuil faible (< 10) */
    public const LOW_STOCK = 'product.low_stock';

    /** Réservé : déclenché lorsque le stock passe sous le seuil critique (< 5) */
    public const STOCK_CRITICAL = 'product.stock_critical';

    /**
     * @param Product      $product       Le produit concerné par l'événement
     * @param Product|null $previousState Clone de l'entité avant modification (null pour CREATED/DELETED)
     */
    public function __construct(
        private Product $product,
        private ?Product $previousState = null // Uniquement fourni pour UPDATED
    ) {}

    /**
     * Retourne le produit dans son état actuel (après modification).
     *
     * @return Product
     */
    public function getProduct(): Product
    {
        return $this->product;
    }

    /**
     * Retourne le clone du produit avant modification.
     *
     * Disponible uniquement pour l'événement UPDATED (null pour CREATED et DELETED).
     *
     * @return Product|null L'état précédent ou null si non applicable
     */
    public function getPreviousState(): ?Product
    {
        return $this->previousState;
    }

    /**
     * Indique si la quantité en stock a changé entre l'ancien et le nouvel état.
     *
     * Retourne false si previousState est null (événements CREATED/DELETED).
     *
     * @return bool true si la quantité a changé
     */
    public function hasStockChanged(): bool
    {
        // Pas de comparaison possible sans état précédent
        if (!$this->previousState) {
            return false;
        }

        return $this->product->getQuantity() !== $this->previousState->getQuantity();
    }

    /**
     * Indique si le prix du produit a changé entre l'ancien et le nouvel état.
     *
     * Retourne false si previousState est null (événements CREATED/DELETED).
     *
     * @return bool true si le prix a changé
     */
    public function hasPriceChanged(): bool
    {
        // Pas de comparaison possible sans état précédent
        if (!$this->previousState) {
            return false;
        }

        return $this->product->getPrice() !== $this->previousState->getPrice();
    }
}