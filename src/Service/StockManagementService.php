<?php

namespace App\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Responsabilité : analyse du niveau de stock, alertes, prédictions de rupture et recommandations
 * de réapprovisionnement. N'enregistre pas de mouvements traçables.
 *
 * @see StockService pour les opérations de stock avec historique (entrées, sorties, retours).
 */
class StockManagementService
{
    /** Seuil en dessous duquel le stock est considéré faible (alerte jaune) */
    public const LOW_STOCK_THRESHOLD = 10;

    /** Seuil en dessous duquel le stock est considéré critique (alerte rouge) */
    public const CRITICAL_STOCK_THRESHOLD = 5;

    /**
     * @param ProductRepository      $productRepository Accès aux données produits
     * @param EntityManagerInterface $entityManager     Persistance Doctrine
     * @param AuditLogService        $auditLogService   Traçabilité des changements de stock
     */
    public function __construct(
        private ProductRepository $productRepository,
        private EntityManagerInterface $entityManager,
        private AuditLogService $auditLogService
    ) {}

    /**
     * Retourne les produits classés par niveau d'alerte stock.
     *
     * Distingue les produits en stock faible (entre CRITICAL et LOW) des produits
     * en stock critique (sous CRITICAL). Le filtre array_filter isole les "faibles"
     * en excluant les "critiques" déjà comptés séparément.
     *
     * @return array{
     *     low_stock: Product[],
     *     critical_stock: Product[],
     *     total_low_stock: int,
     *     total_critical_stock: int
     * }
     */
    public function getStockAlerts(): array
    {
        // Tous les produits sous le seuil faible (inclut les critiques)
        $lowStockProducts      = $this->productRepository->findByQuantityBelow(self::LOW_STOCK_THRESHOLD);
        // Uniquement les produits sous le seuil critique
        $criticalStockProducts = $this->productRepository->findByQuantityBelow(self::CRITICAL_STOCK_THRESHOLD);

        return [
            // Faibles = sous LOW mais au-dessus de CRITICAL (exclut les critiques)
            'low_stock'            => array_filter($lowStockProducts, fn($p) => $p->getQuantity() >= self::CRITICAL_STOCK_THRESHOLD),
            'critical_stock'       => $criticalStockProducts,
            'total_low_stock'      => count($lowStockProducts),
            'total_critical_stock' => count($criticalStockProducts),
        ];
    }

    /**
     * Prédit la date de rupture de stock d'un produit.
     *
     * Utilise une estimation simplifiée du taux d'usage quotidien basée sur le prix.
     * Dans une implémentation complète, ce taux serait calculé depuis l'historique
     * réel des sorties de stock (StockMovement::TYPE_OUT).
     *
     * @param Product $product         Le produit à analyser
     * @param int     $daysToForecast  Horizon de prévision en jours (non utilisé actuellement)
     * @return array{
     *     product_id: int,
     *     product_name: string,
     *     current_stock: int,
     *     daily_usage_rate: float,
     *     predicted_stock_out_date: string|null,
     *     days_until_stock_out: int|null,
     *     status: string
     * }
     */
    public function predictStockOut(Product $product, int $daysToForecast = 30): array
    {
        $currentStock    = $product->getQuantity();
        $dailyUsageRate  = $this->estimateDailyUsageRate($product);

        // Si le taux d'usage est nul, le stock ne se consomme pas — statut stable
        if ($dailyUsageRate <= 0) {
            return [
                'product_id'               => $product->getId(),
                'product_name'             => $product->getName(),
                'current_stock'            => $currentStock,
                'daily_usage_rate'         => 0,
                'predicted_stock_out_date' => null,
                'days_until_stock_out'     => null,
                'status'                   => 'stable',
            ];
        }

        // Calcule le nombre de jours avant épuisement complet
        $daysUntilStockOut = (int) floor($currentStock / $dailyUsageRate);
        $stockOutDate      = $daysUntilStockOut > 0
            ? (new \DateTime())->modify('+' . $daysUntilStockOut . ' days')
            : new \DateTime(); // Rupture immédiate ou déjà en cours

        $status = $this->determineStockStatus($daysUntilStockOut);

        return [
            'product_id'               => $product->getId(),
            'product_name'             => $product->getName(),
            'current_stock'            => $currentStock,
            'daily_usage_rate'         => $dailyUsageRate,
            'predicted_stock_out_date' => $stockOutDate->format('Y-m-d'),
            'days_until_stock_out'     => $daysUntilStockOut,
            'status'                   => $status,
        ];
    }

    /**
     * Génère les prévisions de rupture pour l'ensemble du catalogue.
     *
     * Résultats triés par urgence croissante (les ruptures imminentes en premier).
     * Les produits sans prévision (taux d'usage = 0) sont relégués en fin de liste.
     *
     * @param int $daysToForecast Horizon de prévision transmis à predictStockOut()
     * @return array[] Tableau de prévisions trié par urgence
     */
    public function getAllStockPredictions(int $daysToForecast = 30): array
    {
        $products    = $this->productRepository->findAll();
        $predictions = [];

        foreach ($products as $product) {
            $predictions[] = $this->predictStockOut($product, $daysToForecast);
        }

        // Tri par urgence : null (stable) en dernier, puis par jours croissants
        usort($predictions, function ($a, $b) {
            if ($a['days_until_stock_out'] === null) return 1;
            if ($b['days_until_stock_out'] === null) return -1;
            return $a['days_until_stock_out'] <=> $b['days_until_stock_out'];
        });

        return $predictions;
    }

    /**
     * Génère des recommandations de réapprovisionnement priorisées.
     *
     * Produits critiques → priorité 'urgent', produits faibles → priorité 'high'.
     * La quantité recommandée est calculée pour couvrir 30 jours + marge 20%.
     *
     * @return array[] Tableau de recommandations avec product, priority, current_stock, recommended_quantity, reason
     */
    public function generateReplenishmentRecommendations(): array
    {
        $alerts          = $this->getStockAlerts();
        $recommendations = [];

        // Produits critiques : réapprovisionnement immédiat requis
        foreach ($alerts['critical_stock'] as $product) {
            $recommendations[] = [
                'product'              => $product,
                'priority'             => 'urgent',
                'current_stock'        => $product->getQuantity(),
                'recommended_quantity' => $this->calculateReorderQuantity($product),
                'reason'               => 'Stock critique - réapprovisionnement immédiat requis',
            ];
        }

        // Produits en stock faible : réapprovisionnement recommandé sous peu
        foreach ($alerts['low_stock'] as $product) {
            $recommendations[] = [
                'product'              => $product,
                'priority'             => 'high',
                'current_stock'        => $product->getQuantity(),
                'recommended_quantity' => $this->calculateReorderQuantity($product),
                'reason'               => 'Stock faible - réapprovisionnement recommandé',
            ];
        }

        return $recommendations;
    }

    /**
     * Met à jour directement la quantité d'un produit (correction manuelle).
     *
     * Persiste le changement, logue l'opération via AuditLogService, et déclenche
     * une alerte si le nouveau stock franchit un seuil d'alerte.
     *
     * @param Product $product     Le produit à mettre à jour
     * @param int     $newQuantity Nouvelle quantité cible (doit être >= 0)
     * @param string  $reason      Raison de la mise à jour (défaut : 'manual_update')
     * @return Product Le produit avec la quantité mise à jour
     */
    public function updateStock(Product $product, int $newQuantity, string $reason = 'manual_update'): Product
    {
        $oldQuantity = $product->getQuantity();
        $product->setQuantity($newQuantity);
        $product->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        // Archive la modification dans le journal d'audit avec le diff
        $this->auditLogService->log(
            'stock_update',
            'Product',
            $product->getId(),
            [
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity,
                'difference'   => $newQuantity - $oldQuantity,
                'reason'       => $reason,
            ]
        );

        // Génère une alerte si le stock descend sous un seuil
        if ($newQuantity < self::CRITICAL_STOCK_THRESHOLD) {
            $this->generateStockAlert($product, 'critical');
        } elseif ($newQuantity < self::LOW_STOCK_THRESHOLD) {
            $this->generateStockAlert($product, 'low');
        }

        return $product;
    }

    /**
     * Applique un ajustement relatif au stock actuel.
     *
     * La quantité résultante ne peut pas être négative (plancher à 0).
     * Délègue la persistance et le log à updateStock().
     *
     * @param Product $product    Le produit à ajuster
     * @param int     $adjustment Valeur positive (ajout) ou négative (retrait)
     * @param string  $reason     Raison de l'ajustement
     * @return Product Le produit mis à jour
     */
    public function adjustStock(Product $product, int $adjustment, string $reason = 'adjustment'): Product
    {
        // max(0, ...) empêche une quantité négative
        $newQuantity = max(0, $product->getQuantity() + $adjustment);
        return $this->updateStock($product, $newQuantity, $reason);
    }

    /**
     * Retourne l'historique des entrées d'audit liées au stock d'un produit.
     *
     * Délègue la requête à AuditLogService — retourne les logs de type 'Product'
     * filtrés par ID, qui incluent les stock_update et stock_alert.
     *
     * @param Product $product Le produit dont on veut l'historique
     * @param int     $limit   Nombre maximum d'entrées (défaut : 50)
     * @return AuditLog[]
     */
    public function getStockHistory(Product $product, int $limit = 50): array
    {
        return $this->auditLogService->getLogsForEntity('Product', $product->getId(), $limit);
    }

    /**
     * Estime le taux d'utilisation quotidien d'un produit selon son prix.
     *
     * Heuristique simplifiée : les produits bon marché se consomment plus vite.
     * À remplacer par un calcul basé sur l'historique réel (StockMovement) en production.
     *
     * @param Product $product Le produit à évaluer
     * @return float Nombre d'unités consommées par jour (estimation)
     */
    private function estimateDailyUsageRate(Product $product): float
    {
        $price = (float) $product->getPrice();

        // Paliers de consommation estimés selon la gamme de prix
        if ($price < 10)  return 2.0;  // Produits bon marché : 2 unités/jour
        if ($price < 50)  return 1.0;  // Gamme moyenne : 1 unité/jour
        if ($price < 100) return 0.5;  // Gamme haute : 0.5 unité/jour
        return 0.2;                     // Premium : 0.2 unité/jour
    }

    /**
     * Traduit un nombre de jours avant rupture en statut textuel.
     *
     * @param int $daysUntilStockOut Jours restants avant épuisement
     * @return string 'out_of_stock' | 'critical' | 'warning' | 'stable'
     */
    private function determineStockStatus(int $daysUntilStockOut): string
    {
        if ($daysUntilStockOut <= 0)  return 'out_of_stock'; // Déjà en rupture
        if ($daysUntilStockOut <= 7)  return 'critical';     // Rupture dans moins d'une semaine
        if ($daysUntilStockOut <= 14) return 'warning';      // Rupture dans moins de deux semaines
        return 'stable';
    }

    /**
     * Calcule la quantité à commander pour couvrir 30 jours avec marge de sécurité.
     *
     * Formule : (taux quotidien × 30 jours) × 1.20 (marge 20%).
     *
     * @param Product $product Le produit à réapprovisionner
     * @return int Quantité arrondie à l'entier supérieur
     */
    private function calculateReorderQuantity(Product $product): int
    {
        $dailyUsageRate = $this->estimateDailyUsageRate($product);

        // Couverture 30 jours + 20% de marge de sécurité
        $baseQuantity  = $dailyUsageRate * 30;
        $safetyMargin  = $baseQuantity * 0.2;

        return (int) ceil($baseQuantity + $safetyMargin);
    }

    /**
     * Enregistre une alerte de stock dans le journal d'audit.
     *
     * Point d'extension : remplacer ou compléter par un dispatch d'événement
     * (ProductEvent::LOW_STOCK / STOCK_CRITICAL) pour notifier en temps réel.
     *
     * @param Product $product Le produit en alerte
     * @param string  $type    Type d'alerte : 'critical' ou 'low'
     */
    private function generateStockAlert(Product $product, string $type): void
    {
        $this->auditLogService->log(
            'stock_alert',
            'Product',
            $product->getId(),
            [
                'alert_type'    => $type,
                'current_stock' => $product->getQuantity(),
                // Enregistre le seuil qui a été franchi pour contexte
                'threshold'     => $type === 'critical' ? self::CRITICAL_STOCK_THRESHOLD : self::LOW_STOCK_THRESHOLD,
            ]
        );
    }

    /**
     * Retourne les statistiques agrégées de l'état du stock.
     *
     * Catégorise chaque produit en : rupture, critique, faible ou sain.
     * Calcule la valeur totale du stock (prix × quantité) et la moyenne par produit.
     *
     * @return array{
     *     total_products: int,
     *     total_stock: int,
     *     total_value: float,
     *     out_of_stock_count: int,
     *     critical_stock_count: int,
     *     low_stock_count: int,
     *     healthy_stock_count: int,
     *     average_stock_per_product: float
     * }
     */
    public function getStockStatistics(): array
    {
        $allProducts   = $this->productRepository->findAll();
        $totalProducts = count($allProducts);

        $totalStock        = 0;
        $totalValue        = 0;
        $lowStockCount     = 0;
        $criticalStockCount = 0;
        $outOfStockCount   = 0;

        // Parcours unique pour calculer tous les agrégats
        foreach ($allProducts as $product) {
            $quantity = $product->getQuantity();
            $price    = (float) $product->getPrice();

            $totalStock += $quantity;
            $totalValue += $quantity * $price;

            // Classification par seuil (mutuellement exclusif, ordre important)
            if ($quantity === 0) {
                $outOfStockCount++;
            } elseif ($quantity < self::CRITICAL_STOCK_THRESHOLD) {
                $criticalStockCount++;
            } elseif ($quantity < self::LOW_STOCK_THRESHOLD) {
                $lowStockCount++;
            }
            // else : stock sain — comptabilisé via healthy_stock_count
        }

        return [
            'total_products'           => $totalProducts,
            'total_stock'              => $totalStock,
            'total_value'              => $totalValue,
            'out_of_stock_count'       => $outOfStockCount,
            'critical_stock_count'     => $criticalStockCount,
            'low_stock_count'          => $lowStockCount,
            // Sains = total - (rupture + critique + faible)
            'healthy_stock_count'      => $totalProducts - $outOfStockCount - $criticalStockCount - $lowStockCount,
            'average_stock_per_product' => $totalProducts > 0 ? $totalStock / $totalProducts : 0,
        ];
    }
}
