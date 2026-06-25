<?php

namespace App\Service;

use App\Entity\Product;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Repository\StockMovementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Responsabilité : gestion des mouvements de stock traçables (entrées, sorties, ajustements, retours).
 * Chaque opération crée un StockMovement persisté et notifie l'utilisateur.
 *
 * @see StockManagementService pour les alertes, prédictions et recommandations de réapprovisionnement.
 */
class StockService
{
    /**
     * @param EntityManagerInterface    $entityManager            Persistence Doctrine
     * @param StockMovementRepository   $stockMovementRepository  Accès à l'historique des mouvements
     * @param NotificationService       $notificationService      Notifications utilisateur en session
     * @param LoggerInterface           $logger                   Canal de log applicatif
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private StockMovementRepository $stockMovementRepository,
        private NotificationService $notificationService,
        private LoggerInterface $logger,
        private RealTimeUpdateService $realTimeUpdateService
    ) {}

    /**
     * Enregistre une entrée de stock (approvisionnement).
     *
     * Crée un StockMovement de type TYPE_IN, met à jour la quantité du produit,
     * persiste le tout et notifie l'utilisateur via une notification 'success'.
     *
     * @param Product     $product  Produit à réapprovisionner
     * @param int         $quantity Nombre d'unités à ajouter (doit être > 0)
     * @param string|null $reason   Motif de l'entrée (ex: 'commande fournisseur')
     * @param User        $user     Utilisateur ayant effectué l'opération
     * @return StockMovement Le mouvement créé et persisté
     * @throws \InvalidArgumentException Si la quantité est nulle ou négative
     */
    public function addStock(Product $product, int $quantity, ?string $reason, User $user): StockMovement
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('La quantité doit être positive');
        }

        $previousQuantity = $product->getQuantity();
        $newQuantity      = $previousQuantity + $quantity;

        // Met à jour l'entité produit avec la nouvelle quantité
        $product->setQuantity($newQuantity);
        $product->setUpdatedAt(new \DateTimeImmutable());

        // Construit le mouvement de stock pour traçabilité
        $movement = new StockMovement();
        $movement->setProduct($product);
        $movement->setType(StockMovement::TYPE_IN);
        $movement->setQuantity($quantity);
        $movement->setPreviousQuantity($previousQuantity);
        $movement->setNewQuantity($newQuantity);
        $movement->setReason($reason);
        $movement->setUser($user);

        $this->entityManager->persist($movement);
        $this->entityManager->flush();

        $this->logger->info('Stock ajouté', [
            'product_id'   => $product->getId(),
            'product_name' => $product->getName(),
            'quantity'     => $quantity,
            'previous'     => $previousQuantity,
            'new'          => $newQuantity,
            'user'         => $user->getEmail(),
        ]);

        $this->notificationService->success(
            'Stock ajouté',
            sprintf('%d unités ajoutées au produit "%s"', $quantity, $product->getName())
        );

        // Send real-time update
        if ($product->getTenant()) {
            $this->realTimeUpdateService->sendStockMovementAlert($product->getTenant(), [
                'id' => $movement->getId(),
                'type' => $movement->getType(),
                'productId' => $product->getId(),
                'productName' => $product->getName(),
                'quantity' => $quantity,
                'previousQuantity' => $previousQuantity,
                'newQuantity' => $newQuantity,
                'userId' => $user->getId(),
                'userEmail' => $user->getEmail(),
                'timestamp' => $movement->getCreatedAt()->format(\DateTimeInterface::ATOM)
            ]);
        }

        return $movement;
    }

    /**
     * Enregistre une sortie de stock (vente ou prélèvement).
     *
     * Vérifie que le stock disponible est suffisant avant de procéder.
     * Déclenche une notification 'warning' supplémentaire si le stock
     * passe sous le seuil faible (10 unités) suite à l'opération.
     *
     * @param Product     $product  Produit dont le stock diminue
     * @param int         $quantity Nombre d'unités à prélever (doit être > 0)
     * @param string|null $reason   Motif de la sortie (ex: 'vente', 'casse')
     * @param User        $user     Utilisateur ayant effectué l'opération
     * @return StockMovement Le mouvement créé et persisté
     * @throws \InvalidArgumentException Si la quantité est nulle/négative ou si le stock est insuffisant
     */
    public function removeStock(Product $product, int $quantity, ?string $reason, User $user): StockMovement
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('La quantité doit être positive');
        }

        $previousQuantity = $product->getQuantity();

        // Empêche le stock négatif : vérifie la disponibilité avant tout changement
        if ($previousQuantity < $quantity) {
            throw new \InvalidArgumentException(
                sprintf('Stock insuffisant. Disponible: %d, Demandé: %d', $previousQuantity, $quantity)
            );
        }

        $newQuantity = $previousQuantity - $quantity;

        $product->setQuantity($newQuantity);
        $product->setUpdatedAt(new \DateTimeImmutable());

        // Construit le mouvement TYPE_OUT pour traçabilité
        $movement = new StockMovement();
        $movement->setProduct($product);
        $movement->setType(StockMovement::TYPE_OUT);
        $movement->setQuantity($quantity);
        $movement->setPreviousQuantity($previousQuantity);
        $movement->setNewQuantity($newQuantity);
        $movement->setReason($reason);
        $movement->setUser($user);

        $this->entityManager->persist($movement);
        $this->entityManager->flush();

        $this->logger->info('Stock retiré', [
            'product_id'   => $product->getId(),
            'product_name' => $product->getName(),
            'quantity'     => $quantity,
            'previous'     => $previousQuantity,
            'new'          => $newQuantity,
            'user'         => $user->getEmail(),
        ]);

        $this->notificationService->warning(
            'Stock retiré',
            sprintf('%d unités retirées du produit "%s"', $quantity, $product->getName())
        );

        // Alerte supplémentaire si le seuil faible est franchi à la baisse
        if ($newQuantity < 10 && $previousQuantity >= 10) {
            $this->notificationService->warning(
                'Stock faible',
                sprintf('Le produit "%s" a maintenant un stock faible (%d unités)', $product->getName(), $newQuantity)
            );
        }

        // Send real-time update
        if ($product->getTenant()) {
            $this->realTimeUpdateService->sendStockMovementAlert($product->getTenant(), [
                'id' => $movement->getId(),
                'type' => $movement->getType(),
                'productId' => $product->getId(),
                'productName' => $product->getName(),
                'quantity' => $quantity,
                'previousQuantity' => $previousQuantity,
                'newQuantity' => $newQuantity,
                'userId' => $user->getId(),
                'userEmail' => $user->getEmail(),
                'timestamp' => $movement->getCreatedAt()->format(\DateTimeInterface::ATOM)
            ]);
        }

        return $movement;
    }

    /**
     * Applique une correction manuelle du stock (ajustement inventaire).
     *
     * Fixe directement la nouvelle valeur absolue du stock (contrairement à
     * addStock/removeStock qui opèrent en relatif). La différence est enregistrée
     * en valeur absolue dans le StockMovement pour neutralité d'affichage.
     *
     * @param Product $product     Produit à corriger
     * @param int     $newQuantity Nouvelle quantité absolue (doit être >= 0)
     * @param string  $reason      Motif de la correction (obligatoire pour traçabilité)
     * @param User    $user        Utilisateur ayant effectué la correction
     * @return StockMovement Le mouvement TYPE_ADJUSTMENT créé et persisté
     * @throws \InvalidArgumentException Si la nouvelle quantité est négative
     */
    public function adjustStock(Product $product, int $newQuantity, string $reason, User $user): StockMovement
    {
        if ($newQuantity < 0) {
            throw new \InvalidArgumentException('La quantité ne peut pas être négative');
        }

        $previousQuantity = $product->getQuantity();
        // Différence signée (positive = ajout, négative = retrait)
        $difference = $newQuantity - $previousQuantity;

        $product->setQuantity($newQuantity);
        $product->setUpdatedAt(new \DateTimeImmutable());

        // abs($difference) pour stocker la magnitude indépendamment du sens
        $movement = new StockMovement();
        $movement->setProduct($product);
        $movement->setType(StockMovement::TYPE_ADJUSTMENT);
        $movement->setQuantity(abs($difference));
        $movement->setPreviousQuantity($previousQuantity);
        $movement->setNewQuantity($newQuantity);
        $movement->setReason($reason);
        $movement->setUser($user);

        $this->entityManager->persist($movement);
        $this->entityManager->flush();

        // Utilise logger->warning car un ajustement est une anomalie potentielle
        $this->logger->warning('Stock ajusté', [
            'product_id'   => $product->getId(),
            'product_name' => $product->getName(),
            'previous'     => $previousQuantity,
            'new'          => $newQuantity,
            'difference'   => $difference,
            'reason'       => $reason,
            'user'         => $user->getEmail(),
        ]);

        $this->notificationService->info(
            'Stock ajusté',
            sprintf('Stock du produit "%s" ajusté: %d → %d', $product->getName(), $previousQuantity, $newQuantity)
        );

        return $movement;
    }

    /**
     * Enregistre un retour de marchandise (remise en stock).
     *
     * Similaire à addStock() mais distingue le motif "retour" dans l'historique.
     * Utilisé pour les retours clients ou les annulations de sortie.
     *
     * @param Product     $product  Produit retourné
     * @param int         $quantity Nombre d'unités retournées (doit être > 0)
     * @param string|null $reason   Motif du retour (ex: 'retour client', 'annulation')
     * @param User        $user     Utilisateur ayant enregistré le retour
     * @return StockMovement Le mouvement TYPE_RETURN créé et persisté
     * @throws \InvalidArgumentException Si la quantité est nulle ou négative
     */
    public function returnStock(Product $product, int $quantity, ?string $reason, User $user): StockMovement
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('La quantité doit être positive');
        }

        $previousQuantity = $product->getQuantity();
        $newQuantity      = $previousQuantity + $quantity;

        $product->setQuantity($newQuantity);
        $product->setUpdatedAt(new \DateTimeImmutable());

        // TYPE_RETURN différencie le retour d'un simple ajout d'approvisionnement
        $movement = new StockMovement();
        $movement->setProduct($product);
        $movement->setType(StockMovement::TYPE_RETURN);
        $movement->setQuantity($quantity);
        $movement->setPreviousQuantity($previousQuantity);
        $movement->setNewQuantity($newQuantity);
        $movement->setReason($reason);
        $movement->setUser($user);

        $this->entityManager->persist($movement);
        $this->entityManager->flush();

        $this->logger->info('Stock retourné', [
            'product_id'   => $product->getId(),
            'product_name' => $product->getName(),
            'quantity'     => $quantity,
            'previous'     => $previousQuantity,
            'new'          => $newQuantity,
            'user'         => $user->getEmail(),
        ]);

        $this->notificationService->success(
            'Retour enregistré',
            sprintf('%d unités retournées pour le produit "%s"', $quantity, $product->getName())
        );

        return $movement;
    }

    /**
     * Retourne l'historique paginé des mouvements d'un produit.
     *
     * @param Product $product Le produit dont on veut l'historique
     * @param int     $limit   Nombre maximum de résultats (défaut : 50)
     * @return StockMovement[] Tableau de mouvements triés du plus récent au plus ancien
     */
    public function getProductHistory(Product $product, int $limit = 50): array
    {
        return $this->stockMovementRepository->findByProduct($product, $limit);
    }

    /**
     * Retourne le résumé agrégé des mouvements d'un produit.
     *
     * Typiquement : totaux par type (IN, OUT, ADJUSTMENT, RETURN) sur toute la période.
     *
     * @param Product $product Le produit à analyser
     * @return array Résumé agrégé calculé par StockMovementRepository
     */
    public function getProductMovementSummary(Product $product): array
    {
        return $this->stockMovementRepository->getProductMovementSummary($product);
    }

    /**
     * Retourne les derniers mouvements de stock toutes entités confondues.
     *
     * Utilisé pour le tableau de bord (flux d'activité récente).
     *
     * @param int $limit Nombre de mouvements à retourner (défaut : 20)
     * @return StockMovement[]
     */
    public function getRecentMovements(int $limit = 20): array
    {
        return $this->stockMovementRepository->findRecent($limit);
    }

    /**
     * Retourne les derniers mouvements avec product et user pré-chargés (évite N+1).
     *
     * Utilise findRecentWithDetails() du repository qui fait un JOIN FETCH en une
     * seule requête SQL. Accepte un filtre optionnel par type de mouvement.
     *
     * @param int         $limit Nombre de mouvements à retourner (défaut : 50)
     * @param string|null $type  Filtre par type (IN, OUT, ADJUSTMENT, RETURN) ou null
     * @return StockMovement[] Mouvements avec product et user hydratés
     */
    public function getRecentMovementsWithDetails(int $limit = 50, ?string $type = null): array
    {
        return $this->stockMovementRepository->findRecentWithDetails($limit, $type);
    }

    /**
     * Retourne les statistiques enrichies pour la page stocks.
     *
     * Ajoute aux totaux par type des métriques d'activité récente :
     * mouvements des 24h, des 7 derniers jours, produits touchés aujourd'hui.
     *
     * @param \DateTimeInterface|null $from Date de début (null = toute la période)
     * @param \DateTimeInterface|null $to   Date de fin (null = aujourd'hui)
     * @return array Statistiques enrichies
     */
    public function getEnrichedMovementStatistics(\DateTimeInterface $from = null, \DateTimeInterface $to = null): array
    {
        return $this->stockMovementRepository->getEnrichedStatistics($from, $to);
    }

    /**
     * Retourne les statistiques de mouvements sur une période donnée.
     *
     * Si $from et $to sont null, les statistiques portent sur toute la période.
     *
     * @param \DateTimeInterface|null $from Date de début (inclusive)
     * @param \DateTimeInterface|null $to   Date de fin (inclusive)
     * @return array Statistiques calculées par StockMovementRepository
     */
    public function getMovementStatistics(\DateTimeInterface $from = null, \DateTimeInterface $to = null): array
    {
        return $this->stockMovementRepository->getStatistics($from, $to);
    }
}