<?php

namespace App\EventListener;

use App\Event\ProductEvent;
use App\Service\NotificationService;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * Listener des événements métier liés aux produits.
 *
 * Réagit aux événements CREATED, UPDATED et DELETED dispatchés par ProductService.
 * Responsabilités : journalisation (LoggerInterface), notifications utilisateur (NotificationService),
 * et invalidation du cache pour garantir la cohérence des données.
 */
class ProductListener
{
    /**
     * @param NotificationService $notificationService Notifications en session
     * @param LoggerInterface     $logger              Canal de log applicatif
     * @param CacheInterface      $productSearchCache  Cache pour les recherches produits
     * @param CacheInterface      $dashboardCache      Cache pour les statistiques du dashboard
     * @param CacheInterface      $stockCache          Cache pour les données de stock
     */
    public function __construct(
        private NotificationService $notificationService,
        private LoggerInterface $logger,
        private CacheInterface $productSearchCache,
        private CacheInterface $dashboardCache,
        private CacheInterface $stockCache
    ) {}

    /**
     * Réagit à la création d'un produit.
     *
     * Journalise la création, génère une alerte si nécessaire, et invalide les caches concernés.
     *
     * @param ProductEvent $event Événement portant le produit créé
     */
    #[AsEventListener(event: ProductEvent::CREATED)]
    public function onProductCreated(ProductEvent $event): void
    {
        $product = $event->getProduct();
        
        // Journalise la création avec les données initiales
        $this->logger->info('Nouveau produit créé', [
            'product_id'   => $product->getId(),
            'product_name' => $product->getName(),
            'price'        => $product->getPrice(),
            'quantity'     => $product->getQuantity()
        ]);

        // Alerte immédiate si le stock de départ est déjà sous le seuil critique
        if ($product->getQuantity() < 5) {
            $this->notificationService->addNotification(
                'Stock critique',
                sprintf('Le produit "%s" a un stock critique (%d unités)', 
                    $product->getName(), 
                    $product->getQuantity()
                ),
                'warning'
            );
        }

        // Invalide les caches concernés
        $this->invalidateProductCaches();
    }

    /**
     * Réagit à la modification d'un produit.
     *
     * Compare l'état précédent et actuel pour détecter les changements, notifie l'utilisateur,
     * et invalide les caches concernés.
     *
     * @param ProductEvent $event Événement portant l'état actuel et le clone précédent
     */
    #[AsEventListener(event: ProductEvent::UPDATED)]
    public function onProductUpdated(ProductEvent $event): void
    {
        $product       = $event->getProduct();
        $previousState = $event->getPreviousState();
        
        // Accumule un résumé textuel des changements pour la journalisation
        $changes = [];
        
        // Détection du changement de prix via le helper de l'événement
        if ($event->hasPriceChanged()) {
            $changes[] = sprintf('Prix: %s → %s', 
                $previousState->getPrice(), 
                $product->getPrice()
            );
        }
        
        // Détection du changement de stock et notifications contextuelles
        if ($event->hasStockChanged()) {
            $oldQty = $previousState->getQuantity();
            $newQty = $product->getQuantity();
            
            $changes[] = sprintf('Stock: %d → %d', $oldQty, $newQty);
            
            // Franchissement du seuil critique (< 5 unités)
            if ($newQty < 5 && $oldQty >= 5) {
                $this->notificationService->addNotification(
                    'Stock critique',
                    sprintf('Le produit "%s" est maintenant en stock critique (%d unités)', 
                        $product->getName(), $newQty),
                    'danger'
                );
            // Franchissement du seuil faible (< 10 unités, mais pas encore critique)
            } elseif ($newQty < 10 && $oldQty >= 10) {
                $this->notificationService->addNotification(
                    'Stock faible',
                    sprintf('Le produit "%s" a un stock faible (%d unités)', 
                        $product->getName(), $newQty),
                    'warning'
                );
            // Reconstitution du stock (remontée au-dessus du seuil faible)
            } elseif ($newQty >= 10 && $oldQty < 10) {
                $this->notificationService->addNotification(
                    'Stock reconstitué',
                    sprintf('Le produit "%s" a un stock normal (%d unités)', 
                        $product->getName(), $newQty),
                    'success'
                );
            }
        }
        
        // Ne journalise que si des changements ont été détectés
        if (!empty($changes)) {
            $this->logger->info('Produit mis à jour', [
                'product_id'   => $product->getId(),
                'product_name' => $product->getName(),
                'changes'      => $changes
            ]);
        }

        // Invalide les caches concernés
        $this->invalidateProductCaches();
    }

    /**
     * Réagit à la suppression d'un produit.
     *
     * Journalise l'état final avant suppression, notifie l'utilisateur, et invalide les caches.
     *
     * @param ProductEvent $event Événement portant le produit sur le point d'être supprimé
     */
    #[AsEventListener(event: ProductEvent::DELETED)]
    public function onProductDeleted(ProductEvent $event): void
    {
        $product = $event->getProduct();
        
        // Journalise les données finales avant suppression pour archivage
        $this->logger->info('Produit supprimé', [
            'product_id'     => $product->getId(),
            'product_name'   => $product->getName(),
            'final_quantity' => $product->getQuantity(),
            'final_price'    => $product->getPrice()
        ]);

        // Notifie l'utilisateur de la suppression effective
        $this->notificationService->addNotification(
            'Produit supprimé',
            sprintf('Le produit "%s" a été supprimé du catalogue', $product->getName()),
            'info'
        );

        // Invalide les caches concernés
        $this->invalidateProductCaches();
    }

    /**
     * Invalide tous les caches liés aux produits et au dashboard.
     */
    private function invalidateProductCaches(): void
    {
        $this->productSearchCache->clear();
        $this->dashboardCache->clear();
        $this->stockCache->clear();
        
        $this->logger->info('Caches produits et dashboard invalidés');
    }
}