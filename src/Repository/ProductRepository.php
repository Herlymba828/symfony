<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Repository des produits du catalogue.
 *
 * Centralise toutes les requêtes métier sur les produits :
 * recherche avec cache, pagination, filtres avancés, statistiques et
 * récupération de valeurs uniques (marques, modèles).
 *
 * Le cache de recherche ($productSearchCache) est utilisé uniquement dans
 * findBySearchCriteria() avec un TTL de 3600 secondes. Les autres méthodes
 * interrogent directement la base pour garantir des données fraîches.
 *
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    /**
     * @param ManagerRegistry $registry           Registre Doctrine injecté automatiquement
     * @param CacheInterface  $productSearchCache Cache Symfony utilisé pour les recherches
     */
    public function __construct(
        ManagerRegistry $registry,
        private CacheInterface $productSearchCache
    ) {
        parent::__construct($registry, Product::class);
    }

    /**
     * Recherche des produits selon des critères avec mise en cache des résultats.
     *
     * Le cache utilise une clé dérivée du MD5 des critères (query + filters)
     * avec un TTL de 3600 secondes. Utilisé par l'autocomplétion et l'API search.
     *
     * Filtres acceptés dans $filters :
     *   - min_price    (float)  : prix minimum
     *   - max_price    (float)  : prix maximum
     *   - min_quantity (int)    : quantité minimum
     *   - max_quantity (int)    : quantité maximum
     *   - order_by     (string) : champ de tri (défaut : 'name')
     *   - order_dir    (string) : direction ASC|DESC (défaut : 'ASC')
     *
     * @param string|null $query   Terme de recherche (filtre sur name et description)
     * @param array       $filters Tableau de filtres optionnels
     * @return Product[] Produits correspondants (depuis cache ou base)
     */
    public function findBySearchCriteria(?string $query = null, array $filters = []): array
    {
        $cacheKey = $this->generateCacheKey($query, $filters);
        
        return $this->productSearchCache->get($cacheKey, function (ItemInterface $item) use ($query, $filters) {
            $item->expiresAfter(3600); // Cache pendant 1 heure
            
            $qb = $this->createQueryBuilder('p');

            if ($query) {
                $qb->andWhere('p.name LIKE :query OR p.description LIKE :query')
                   ->setParameter('query', '%' . $query . '%');
            }

            if (isset($filters['min_price'])) {
                $qb->andWhere('p.price >= :min_price')
                   ->setParameter('min_price', $filters['min_price']);
            }

            if (isset($filters['max_price'])) {
                $qb->andWhere('p.price <= :max_price')
                   ->setParameter('max_price', $filters['max_price']);
            }

            if (isset($filters['min_quantity'])) {
                $qb->andWhere('p.quantity >= :min_quantity')
                   ->setParameter('min_quantity', $filters['min_quantity']);
            }

            if (isset($filters['max_quantity'])) {
                $qb->andWhere('p.quantity <= :max_quantity')
                   ->setParameter('max_quantity', $filters['max_quantity']);
            }

            // Tri par défaut
            $orderBy = $filters['order_by'] ?? 'name';
            $orderDir = $filters['order_dir'] ?? 'ASC';
            
            $qb->orderBy('p.' . $orderBy, $orderDir);

            return $qb->getQuery()->getResult();
        });
    }

    /**
     * Génère une clé de cache déterministe à partir des critères de recherche.
     *
     * Utilise MD5(serialize()) pour produire une clé courte et unique même si
     * les filtres contiennent des valeurs composées. Le préfixe 'product_search_'
     * permet de purger facilement toutes les entrées de recherche produit.
     *
     * @param string|null $query   Terme de recherche
     * @param array       $filters Tableau de filtres
     * @return string Clé de cache unique (ex: 'product_search_a1b2c3d4...')
     */
    private function generateCacheKey(?string $query, array $filters): string
    {
        $keyParts = [
            'search' => $query ?? '',
            'filters' => json_encode($filters)
        ];
        
        return 'product_search_' . md5(serialize($keyParts));
    }

    /**
     * Retourne les produits dont la quantité est strictement inférieure au seuil.
     *
     * Inclut les produits en rupture (quantity = 0). Trié par quantité croissante
     * pour afficher les cas les plus critiques en premier.
     *
     * @param int $threshold Seuil de stock (ex: 10)
     * @return Product[] Produits en stock faible ou rupture
     */
    public function findByQuantityBelow(int $threshold): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.quantity < :threshold')
            ->setParameter('threshold', $threshold)
            ->orderBy('p.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les produits en stock faible ou critique (quantity entre 1 et $threshold inclus).
     *
     * Contrairement à findByQuantityBelow(), exclut les produits en rupture totale
     * (quantity = 0) pour ne garder que ceux qui sont "presque vides".
     *
     * @param int $threshold Seuil de stock faible (ex: 10)
     * @return Product[] Produits avec 1 ≤ quantity ≤ threshold
     */
    public function findLowStockProducts(int $threshold): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.quantity <= :threshold')
            ->andWhere('p.quantity > 0')
            ->setParameter('threshold', $threshold)
            ->orderBy('p.quantity', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les produits dont la quantité est comprise dans un intervalle [min, max].
     *
     * @param int $min Borne inférieure (incluse)
     * @param int $max Borne supérieure (incluse)
     * @return Product[] Produits dans l'intervalle de quantité
     */
    public function findBetweenQuantity(int $min, int $max): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.quantity >= :min')
            ->andWhere('p.quantity <= :max')
            ->setParameter('min', $min)
            ->setParameter('max', $max)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les produits dont la quantité est strictement supérieure au seuil.
     *
     * @param int $threshold Seuil minimal (exclu)
     * @return Product[] Produits avec quantity > threshold
     */
    public function findAboveQuantity(int $threshold): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.quantity > :threshold')
            ->setParameter('threshold', $threshold)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les $limit produits avec la valeur de stock la plus élevée.
     *
     * La valeur est calculée comme price × quantity et triée décroissante.
     * Retourne un tableau mixte [0 => Product, 'total_value' => string].
     *
     * @param int $limit Nombre de produits à retourner (défaut : 5)
     * @return array<int, array{0: Product, total_value: string}> Produits les plus valorisés
     */
    public function findTopValueProducts(int $limit = 5): array
    {
        return $this->createQueryBuilder('p')
            ->select('p', '(p.price * p.quantity) as total_value')
            ->orderBy('total_value', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les statistiques agrégées du catalogue produits.
     *
     * Effectue deux requêtes : une pour les agrégats globaux (COUNT, SUM, AVG, MIN, MAX)
     * et une pour le nombre de produits en stock faible (quantity < 10).
     *
     * @return array{
     *     total_products: int,
     *     total_quantity: int,
     *     total_value: float,
     *     average_price: float,
     *     min_price: float,
     *     max_price: float,
     *     low_stock_products: int
     * } Statistiques agrégées
     */
    public function getStatistics(): array
    {
        $cacheKey = 'product_statistics';
        
        return $this->productSearchCache->get($cacheKey, function (ItemInterface $item) {
            $item->expiresAfter(3600); // 1 hour
            
            $result = $this->createQueryBuilder('p')
                ->select([
                    'COUNT(p.id) as total_products',
                    'SUM(p.quantity) as total_quantity', 
                    'SUM(p.price * p.quantity) as total_value',
                    'AVG(p.price) as average_price',
                    'MIN(p.price) as min_price',
                    'MAX(p.price) as max_price'
                ])
                ->getQuery()
                ->getSingleResult();

            // Compter les produits en rupture de stock
            $lowStockCount = $this->createQueryBuilder('p')
                ->select('COUNT(p.id)')
                ->andWhere('p.quantity < :threshold')
                ->setParameter('threshold', 10)
                ->getQuery()
                ->getSingleScalarResult();

            $result['low_stock_products'] = $lowStockCount;

            return $result;
        });
    }

    /**
     * Retourne une page de produits avec le total pour la pagination.
     *
     * Effectue deux requêtes : une pour récupérer la page et une pour compter le total.
     * Trié par date de création décroissante (plus récent en premier).
     *
     * @param int         $page   Numéro de page (commence à 1)
     * @param int         $limit  Nombre de produits par page (défaut : 10)
     * @param string|null $search Terme de recherche optionnel (filtre name/description)
     * @param \App\Entity\Tenant|null $tenant Tenant pour filtrer les produits
     * @return array{
     *     products: Product[],
     *     total: int,
     *     page: int,
     *     limit: int,
     *     pages: int
     * } Résultat paginé
     */
    public function findPaginated(int $page = 1, int $limit = 10, ?string $search = null, ?\App\Entity\Tenant $tenant = null): array
    {
        $offset = ($page - 1) * $limit;
        
        $qb = $this->createQueryBuilder('p');
        
        if ($search) {
            $qb->andWhere('p.name LIKE :search OR p.description LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }
        
        if ($tenant) {
            $qb->andWhere('p.tenant = :tenant')
               ->setParameter('tenant', $tenant);
        }
        
        $qb->orderBy('p.createdAt', 'DESC')
           ->setFirstResult($offset)
           ->setMaxResults($limit);

        $products = $qb->getQuery()->getResult();
        
        // Compter le total pour la pagination
        $countQb = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)');
            
        if ($search) {
            $countQb->andWhere('p.name LIKE :search OR p.description LIKE :search')
                    ->setParameter('search', '%' . $search . '%');
        }
        
        if ($tenant) {
            $countQb->andWhere('p.tenant = :tenant')
                    ->setParameter('tenant', $tenant);
        }
        
        $total = $countQb->getQuery()->getSingleScalarResult();
        
        return [
            'products' => $products,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => (int) ceil($total / $limit)
        ];
    }

    /**
     * Recherche rapide de produits par nom (autocomplétion).
     *
     * Limité à 10 résultats pour les widgets de recherche. Trié par nom croissant.
     *
     * @param string $name Terme de recherche partiel
     * @return Product[] Au plus 10 produits correspondants
     */
    public function findByNameLike(string $name): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.name LIKE :name')
            ->setParameter('name', '%' . $name . '%')
            ->orderBy('p.name', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les $limit produits les plus récemment créés.
     *
     * @param int $limit Nombre de produits (défaut : 5)
     * @return Product[] Produits triés par createdAt décroissant
     */
    public function findRecentlyCreated(int $limit = 5): array
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les $limit produits les plus récemment modifiés.
     *
     * @param int $limit Nombre de produits (défaut : 5)
     * @return Product[] Produits triés par updatedAt décroissant
     */
    public function findRecentlyUpdated(int $limit = 5): array
    {
        return $this->createQueryBuilder('p')
            ->orderBy('p.updatedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne une page de produits avec filtres avancés et jointure catégorie.
     *
     * Clés acceptées dans $filters :
     *   - search      (string) : filtre texte sur name et description
     *   - category    (int)    : identifiant de catégorie
     *   - brand       (string) : marque exacte
     *   - model       (string) : modèle partiel (LIKE)
     *   - minPrice    (float)  : prix minimum
     *   - maxPrice    (float)  : prix maximum
     *   - stockStatus (string) : 'critical' (1-5), 'low' (6-10), 'normal' (11-50),
     *                            'high' (>50), 'out' (=0)
     *   - sortBy      (string) : champ de tri (name|price|quantity|createdAt, défaut : 'name')
     *   - sortOrder   (string) : direction ASC|DESC (défaut : 'ASC')
     *
     * Le comptage total est effectué en clonant le QueryBuilder avant pagination
     * pour éviter une deuxième requête avec les mêmes conditions.
     *
     * @param int   $page    Numéro de page (commence à 1)
     * @param int   $limit   Nombre de produits par page
     * @param array $filters Tableau de filtres optionnels
     * @return array{
     *     products: Product[],
     *     current_page: int,
     *     total_pages: int,
     *     total_items: int,
     *     per_page: int
     * } Résultat paginé avec métadonnées
     */
    public function findPaginatedWithFilters(int $page, int $limit, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->addSelect('c')
            ->groupBy('p.id');

        // Filtre recherche
        if (!empty($filters['search'])) {
            $qb->andWhere('p.name LIKE :search OR p.description LIKE :search')
               ->setParameter('search', '%' . $filters['search'] . '%');
        }

        // Filtre catégorie
        if (!empty($filters['category'])) {
            $qb->andWhere('p.category = :category')
               ->setParameter('category', $filters['category']);
        }

        // Filtre marque
        if (!empty($filters['brand'])) {
            $qb->andWhere('p.brand = :brand')
               ->setParameter('brand', $filters['brand']);
        }

        // Filtre modèle
        if (!empty($filters['model'])) {
            $qb->andWhere('p.model LIKE :model')
               ->setParameter('model', '%' . $filters['model'] . '%');
        }

        // Filtre prix minimum
        if (!empty($filters['minPrice'])) {
            $qb->andWhere('p.price >= :minPrice')
               ->setParameter('minPrice', $filters['minPrice']);
        }

        // Filtre prix maximum
        if (!empty($filters['maxPrice'])) {
            $qb->andWhere('p.price <= :maxPrice')
               ->setParameter('maxPrice', $filters['maxPrice']);
        }

        // Filtre statut de stock
        if (!empty($filters['stockStatus'])) {
            switch ($filters['stockStatus']) {
                case 'critical':
                    $qb->andWhere('p.quantity <= 5 AND p.quantity > 0');
                    break;
                case 'low':
                    $qb->andWhere('p.quantity > 5 AND p.quantity <= 10');
                    break;
                case 'normal':
                    $qb->andWhere('p.quantity > 10 AND p.quantity <= 50');
                    break;
                case 'high':
                    $qb->andWhere('p.quantity > 50');
                    break;
                case 'out':
                    $qb->andWhere('p.quantity = 0');
                    break;
            }
        }

        // Tri
        $sortField = $filters['sortBy'] ?? 'name';
        $sortOrder = $filters['sortOrder'] ?? 'ASC';
        
        if (in_array($sortField, ['name', 'price', 'quantity', 'createdAt'])) {
            $qb->orderBy('p.' . $sortField, $sortOrder);
        }

        // Comptage total : réinitialiser les parties select, orderBy et groupBy pour éviter les erreurs NonUniqueResult
        $totalQb = clone $qb;
        $totalQb->resetDQLPart('select')
                ->resetDQLPart('orderBy')
                ->resetDQLPart('groupBy')
                ->select('COUNT(DISTINCT p.id)'); // DISTINCT pour éviter les doublons liés aux jointures
        $total = $totalQb->getQuery()->getSingleScalarResult();

        // Pagination
        $offset = ($page - 1) * $limit;
        $qb->setFirstResult($offset)
           ->setMaxResults($limit);

        $products = $qb->getQuery()->getResult();

        return [
            'products' => $products,
            'current_page' => $page,
            'total_pages' => (int) ceil($total / $limit),
            'total_items' => $total,
            'per_page' => $limit,
        ];
    }

    /**
     * Retourne la liste de toutes les marques uniques non vides.
     *
     * Utilisé pour populer les filtres de recherche (dropdown marques).
     * Exclut les valeurs null et les chaînes vides. Trié alphabétiquement.
     *
     * @return string[] Liste des marques uniques
     */
    public function findAllBrands(): array
    {
        $results = $this->createQueryBuilder('p')
            ->select('DISTINCT p.brand')
            ->where('p.brand IS NOT NULL')
            ->andWhere('p.brand != :empty')
            ->setParameter('empty', '')
            ->orderBy('p.brand', 'ASC')
            ->getQuery()
            ->getResult();
        
        // Extraire les valeurs des tableaux
        return array_map(function($item) {
            return $item['brand'];
        }, $results);
    }

    /**
     * Retourne la liste de tous les modèles uniques non vides.
     *
     * Utilisé pour populer les filtres de recherche (dropdown modèles).
     * Exclut les valeurs null et les chaînes vides. Trié alphabétiquement.
     *
     * @return string[] Liste des modèles uniques
     */
    public function findAllModels(): array
    {
        $results = $this->createQueryBuilder('p')
            ->select('DISTINCT p.model')
            ->where('p.model IS NOT NULL')
            ->andWhere('p.model != :empty')
            ->setParameter('empty', '')
            ->orderBy('p.model', 'ASC')
            ->getQuery()
            ->getResult();
        
        // Extraire les valeurs des tableaux
        return array_map(function($item) {
            return $item['model'];
        }, $results);
    }

    public function countByTenant(\App\Entity\Tenant $tenant): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.tenant = :tenant')
            ->setParameter('tenant', $tenant)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function calculateTotalValueByTenant(\App\Entity\Tenant $tenant): float
    {
        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.price * p.quantity)')
            ->andWhere('p.tenant = :tenant')
            ->setParameter('tenant', $tenant)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    public function countLowStockByTenant(\App\Entity\Tenant $tenant): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.tenant = :tenant')
            ->andWhere('p.quantity <= 10')
            ->andWhere('p.quantity > 0')
            ->setParameter('tenant', $tenant)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countCriticalStockByTenant(\App\Entity\Tenant $tenant): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.tenant = :tenant')
            ->andWhere('p.quantity <= 5')
            ->andWhere('p.quantity > 0')
            ->setParameter('tenant', $tenant)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getValueByDayForTenant(\App\Entity\Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $results = $this->createQueryBuilder('p')
            ->select('DATE(p.updatedAt) as day, SUM(p.price * p.quantity) as value')
            ->andWhere('p.tenant = :tenant')
            ->andWhere('p.updatedAt BETWEEN :from AND :to')
            ->setParameter('tenant', $tenant)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('day')
            ->orderBy('day', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(function($item) {
            return [
                'day' => $item['day'],
                'value' => (float) $item['value']
            ];
        }, $results);
    }

    public function calculateTotalValue(): float
    {
        $result = $this->createQueryBuilder('p')
            ->select('SUM(p.price * p.quantity)')
            ->getQuery()
            ->getSingleScalarResult();

        return (float) ($result ?? 0);
    }

    public function countLowStock(): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.quantity <= 10')
            ->andWhere('p.quantity > 0')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countCriticalStock(): int
    {
        return $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.quantity <= 5')
            ->andWhere('p.quantity > 0')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getValueByDay(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $results = $this->createQueryBuilder('p')
            ->select('DATE(p.updatedAt) as day, SUM(p.price * p.quantity) as value')
            ->andWhere('p.updatedAt BETWEEN :from AND :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('day')
            ->orderBy('day', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(function($item) {
            return [
                'day' => $item['day'],
                'value' => (float) $item['value']
            ];
        }, $results);
    }
}
