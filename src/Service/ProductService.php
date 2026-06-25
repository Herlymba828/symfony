<?php

namespace App\Service;

use App\Entity\Product;
use App\Entity\User;
use App\Event\ProductEvent;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Service principal de gestion des produits.
 *
 * Centralise toute la logique métier liée aux produits : création, mise à jour,
 * suppression, statistiques, recherche et export. Chaque opération CRUD dispatche
 * un événement métier via EventDispatcher pour découpler les effets de bord
 * (notifications, logs) des listeners dédiés.
 */
class ProductService
{
    public function __construct(
        private ProductRepository $productRepository,       // Accès aux données produits
        private EntityManagerInterface $entityManager,      // Persistance Doctrine
        private AuditLogService $auditLogService,           // Traçabilité des actions
        private EventDispatcherInterface $eventDispatcher   // Déclenchement des événements métier
    ) {}

    /**
     * Calcule les statistiques agrégées du dashboard.
     *
     * Délègue le calcul agrégé au repository pour utiliser les requêtes SQL,
     * bien plus performantes que l'itération en PHP sur de grands catalogues.
     *
     * @return array{
     *     total_products: int,
     *     total_value: float,
     *     total_quantity: int,
     *     average_price: float,
     *     low_stock_products: int,
     *     low_stock_percentage: float
     * }
     */
    public function getStatistics(): array
    {
        $stats = $this->productRepository->getStatistics();
        
        // Convertir les valeurs décimales en floats et calculer le pourcentage de stock faible
        $result = [
            'total_products'      => (int) $stats['total_products'],
            'total_value'         => (float) $stats['total_value'],
            'total_quantity'      => (int) $stats['total_quantity'],
            'average_price'       => (float) $stats['average_price'],
            'low_stock_products'  => (int) $stats['low_stock_products'],
        ];
        
        $result['low_stock_percentage'] = $result['total_products'] > 0 
            ? ($result['low_stock_products'] / $result['total_products']) * 100 
            : 0;

        return $result;
    }

    /**
     * Recherche des produits avec filtres optionnels.
     *
     * Délègue entièrement la logique de filtrage au repository.
     *
     * @param string|null $query   Texte de recherche sur le nom/description
     * @param array       $filters Filtres additionnels (prix, quantité, tri…)
     * @return Product[]
     */
    public function searchProducts(?string $query = null, array $filters = []): array
    {
        return $this->productRepository->findBySearchCriteria($query, $filters);
    }

    /**
     * Crée un nouveau produit et déclenche l'événement ProductEvent::CREATED.
     *
     * Étapes : hydratation + persistance → audit log → dispatch événement.
     * Le listener ProductListener réagit à l'événement pour les notifications.
     *
     * @param array     $data  Données du produit (name, description, price, quantity, imageFilename)
     * @param User|null $user  Utilisateur à l'origine de la création (null = système)
     * @return Product Le produit persisté avec son ID
     */
    public function createProduct(array $data, ?User $user = null): Product
    {
        $product = new Product();
        
        // Hydrate l'entité et la persiste en base
        $product = $this->updateProductData($product, $data);
        
        // Trace la création dans le journal d'audit
        $this->auditLogService->logCreate($product, $user);
        
        // Notifie les listeners (ex: ProductListener pour les alertes de stock critique)
        $this->eventDispatcher->dispatch(new ProductEvent($product), ProductEvent::CREATED);
        
        return $product;
    }

    /**
     * Met à jour un produit existant et déclenche l'événement ProductEvent::UPDATED.
     *
     * Capture l'état précédent via clone avant modification, ce qui permet au
     * ProductListener de comparer l'ancien et le nouvel état (changement de stock, prix).
     *
     * @param Product   $product Entité à modifier
     * @param array     $data    Nouvelles valeurs à appliquer
     * @param User|null $user    Auteur de la modification
     * @return Product Le produit mis à jour
     */
    public function updateProduct(Product $product, array $data, ?User $user = null): Product
    {
        // Capture l'état avant modification pour comparaison et pour l'événement
        $previousState = clone $product;
        $oldData = $this->extractProductData($product);
        
        // Applique les modifications et flush
        $product = $this->updateProductData($product, $data);
        $newData = $this->extractProductData($product);
        
        // Ne logue que s'il y a eu des changements réels
        $changes = $this->calculateChanges($oldData, $newData);
        if (!empty($changes)) {
            $this->auditLogService->logUpdate($product, $changes, $user);
        }
        
        // Passe l'état précédent à l'événement pour que les listeners détectent les variations de stock/prix
        $this->eventDispatcher->dispatch(new ProductEvent($product, $previousState), ProductEvent::UPDATED);
        
        return $product;
    }

    /**
     * Supprime un produit après vérification des règles métier.
     *
     * L'événement DELETED est dispatché avant la suppression physique, permettant
     * aux listeners de réagir pendant que l'entité est encore accessible.
     *
     * @param Product   $product Le produit à supprimer
     * @param User|null $user    Auteur de la suppression
     * @return bool true si supprimé, false si les règles métier l'interdisent
     */
    public function deleteProduct(Product $product, ?User $user = null): bool
    {
        // Vérifie les règles métier avant toute suppression
        if ($this->canDeleteProduct($product)) {
            // Archive la suppression dans l'audit log
            $this->auditLogService->logDelete($product, $user);
            
            // Notifie les listeners avant la suppression physique (entité encore disponible)
            $this->eventDispatcher->dispatch(new ProductEvent($product), ProductEvent::DELETED);
            
            $this->entityManager->remove($product);
            $this->entityManager->flush();
            return true;
        }
        
        return false;
    }

    /**
     * Détermine si un produit peut être supprimé selon les règles métier.
     *
     * Point d'extension : ajouter ici des contraintes métier (ex: refus si stock > 0,
     * si des commandes sont en cours, etc.).
     *
     * @param Product $product Le produit à vérifier
     * @return bool true si la suppression est autorisée
     */
    public function canDeleteProduct(Product $product): bool
    {
        // Logique métier : par exemple, ne pas supprimer si stock > 0
        // return $product->getQuantity() === 0;
        return true; // Pour l'instant, toutes les suppressions sont autorisées
    }

    /**
     * Retourne les produits dont la quantité est inférieure au seuil donné.
     *
     * @param int $threshold Seuil en dessous duquel le stock est considéré faible (défaut : 10)
     * @return Product[]
     */
    public function getLowStockProducts(int $threshold = 10): array
    {
        return $this->productRepository->findByQuantityBelow($threshold);
    }

    /**
     * Retourne les N produits ayant la valeur totale (prix × quantité) la plus élevée.
     *
     * @param int $limit Nombre de produits à retourner (défaut : 5)
     * @return Product[]
     */
    public function getTopValueProducts(int $limit = 5): array
    {
        return $this->productRepository->findTopValueProducts($limit);
    }

    /**
     * Prépare les données de tous les produits pour l'export.
     *
     * Retourne un tableau de tableaux associatifs normalisés.
     * Le paramètre $format est réservé pour une future gestion multi-format.
     *
     * @param string $format Format cible ('csv' par défaut)
     * @return array<int, array{id, name, description, price, quantity, total_value, created_at, updated_at}>
     */
    public function exportProducts(string $format = 'csv'): array
    {
        $products = $this->productRepository->findAll();
        
        $data = [];
        foreach ($products as $product) {
            // Calcule la valeur totale ligne par ligne
            $data[] = [
                'id'          => $product->getId(),
                'name'        => $product->getName(),
                'description' => $product->getDescription(),
                'price'       => $product->getPrice(),
                'quantity'    => $product->getQuantity(),
                'total_value' => (float) $product->getPrice() * $product->getQuantity(),
                'created_at'  => $product->getCreatedAt()->format('Y-m-d H:i:s'),
                'updated_at'  => $product->getUpdatedAt()->format('Y-m-d H:i:s')
            ];
        }
        
        return $data;
    }

    /**
     * Hydrate un produit avec les données fournies et le persiste.
     *
     * Gère automatiquement le timestamp createdAt (uniquement à la création)
     * et updatedAt (à chaque appel). Persiste l'entité si elle est nouvelle.
     *
     * @param Product $product L'entité à hydrater (nouvelle ou existante)
     * @param array   $data    Données à appliquer (champs optionnels)
     * @return Product L'entité hydratée et persistée
     */
    private function updateProductData(Product $product, array $data): Product
    {
        // Détermine si c'est une création (pas encore d'ID en base)
        $isNew = $product->getId() === null;
        
        // Application sélective des champs — seuls les champs présents sont modifiés
        if (isset($data['name']))          { $product->setName($data['name']); }
        if (isset($data['description']))   { $product->setDescription($data['description']); }
        if (isset($data['price']))         { $product->setPrice($data['price']); }
        if (isset($data['quantity']))      { $product->setQuantity($data['quantity']); }
        if (isset($data['imageFilename'])) { $product->setImageFilename($data['imageFilename']); }
        
        $now = new \DateTimeImmutable();
        
        // createdAt est défini une seule fois, à la création
        if ($isNew) {
            $product->setCreatedAt($now);
        }
        
        // updatedAt est mis à jour à chaque modification
        $product->setUpdatedAt($now);
        
        // Enregistre l'entité dans l'UnitOfWork Doctrine si elle est nouvelle
        if ($isNew) {
            $this->entityManager->persist($product);
        }
        
        $this->entityManager->flush();
        
        return $product;
    }

    /**
     * Extrait un snapshot des données scalaires d'un produit pour comparaison.
     *
     * Utilisé en binôme avec calculateChanges() pour détecter les modifications.
     *
     * @param Product $product Le produit à sérialiser
     * @return array{name: string, description: string, price: string, quantity: int}
     */
    private function extractProductData(Product $product): array
    {
        return [
            'name'        => $product->getName(),
            'description' => $product->getDescription(),
            'price'       => $product->getPrice(),
            'quantity'    => $product->getQuantity(),
        ];
    }

    /**
     * Compare deux snapshots de données et retourne uniquement les champs modifiés.
     *
     * Chaque entrée du tableau retourné contient les valeurs 'old' et 'new'.
     *
     * @param array $oldData Snapshot avant modification
     * @param array $newData Snapshot après modification
     * @return array<string, array{old: mixed, new: mixed}>
     */
    private function calculateChanges(array $oldData, array $newData): array
    {
        $changes = [];
        
        foreach ($oldData as $key => $oldValue) {
            // N'enregistre que les valeurs qui ont réellement changé
            if (isset($newData[$key]) && $newData[$key] !== $oldValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newData[$key],
                ];
            }
        }
        
        return $changes;
    }
}