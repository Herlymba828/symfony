<?php

namespace App\Repository;

use App\Entity\Product;
use App\Entity\StockMovement;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository des mouvements de stock.
 *
 * Fournit des méthodes de consultation de l'historique des mouvements de stock
 * avec filtrage par produit, type, utilisateur ou plage de dates.
 *
 * Les mouvements étant immuables (journal d'audit du stock), aucune méthode
 * d'écriture n'est fournie ici. La création est gérée via StockService.
 *
 * @extends ServiceEntityRepository<StockMovement>
 */
class StockMovementRepository extends ServiceEntityRepository
{
    /**
     * @param ManagerRegistry $registry Registre Doctrine injecté automatiquement
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StockMovement::class);
    }

    /**
     * Retourne l'historique des mouvements d'un produit, du plus récent au plus ancien.
     *
     * @param Product $product Produit dont on veut l'historique
     * @param int     $limit   Nombre maximum de résultats (défaut : 50)
     * @return StockMovement[] Mouvements du produit
     */
    public function findByProduct(Product $product, int $limit = 50): array
    {
        return $this->createQueryBuilder('sm')
            ->andWhere('sm.product = :product')
            ->setParameter('product', $product)
            ->orderBy('sm.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les $limit mouvements les plus récents, tous produits confondus.
     *
     * Utilisé par le dashboard pour le widget "Derniers mouvements".
     *
     * @param int $limit Nombre maximum de résultats (défaut : 20)
     * @return StockMovement[] Mouvements récents
     */
    public function findRecent(int $limit = 20): array
    {
        return $this->createQueryBuilder('sm')
            ->orderBy('sm.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les $limit mouvements les plus récents avec JOIN FETCH sur product et user.
     *
     * Évite le problème N+1 lors de l'affichage du tableau des derniers mouvements :
     * product et user sont chargés en une seule requête SQL au lieu de déclencher
     * une requête supplémentaire par ligne.
     *
     * Accepte un filtre optionnel par type (IN, OUT, ADJUSTMENT, RETURN).
     *
     * @param int         $limit Nombre maximum de résultats (défaut : 50)
     * @param string|null $type  Type de mouvement pour filtrage (null = tous les types)
     * @return StockMovement[] Mouvements récents avec product et user pré-chargés
     */
    public function findRecentWithDetails(int $limit = 50, ?string $type = null): array
    {
        $qb = $this->createQueryBuilder('sm')
            ->leftJoin('sm.product', 'p')
            ->addSelect('p')
            ->leftJoin('sm.user', 'u')
            ->addSelect('u')
            ->orderBy('sm.createdAt', 'DESC')
            ->setMaxResults($limit);

        if ($type !== null) {
            $qb->andWhere('sm.type = :type')
               ->setParameter('type', strtoupper($type));
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Retourne les statistiques agrégées enrichies pour la page stocks.
     *
     * Combine les totaux par type avec des métriques d'activité récente :
     * - nombre de mouvements des dernières 24h
     * - nombre de mouvements des 7 derniers jours
     * - nombre de produits distincts ayant eu un mouvement aujourd'hui
     *
     * @param \DateTimeInterface|null $from Date de début (null = sans borne)
     * @param \DateTimeInterface|null $to   Date de fin (null = sans borne)
     * @return array Statistiques enrichies
     */
    public function getEnrichedStatistics(\DateTimeInterface $from = null, \DateTimeInterface $to = null): array
    {
        $stats = $this->getStatistics($from, $to);

        // Mouvements des dernières 24h
        $since24h = new \DateTimeImmutable('-24 hours');
        $stats['last_24h'] = (int) $this->createQueryBuilder('sm')
            ->select('COUNT(sm.id)')
            ->andWhere('sm.createdAt >= :since')
            ->setParameter('since', $since24h)
            ->getQuery()
            ->getSingleScalarResult();

        // Mouvements des 7 derniers jours
        $since7d = new \DateTimeImmutable('-7 days');
        $stats['last_7d'] = (int) $this->createQueryBuilder('sm')
            ->select('COUNT(sm.id)')
            ->andWhere('sm.createdAt >= :since')
            ->setParameter('since', $since7d)
            ->getQuery()
            ->getSingleScalarResult();

        // Produits distincts touchés aujourd'hui
        $today = new \DateTimeImmutable('today');
        $stats['products_moved_today'] = (int) $this->createQueryBuilder('sm')
            ->select('COUNT(DISTINCT sm.product)')
            ->andWhere('sm.createdAt >= :today')
            ->setParameter('today', $today)
            ->getQuery()
            ->getSingleScalarResult();

        return $stats;
    }

    /**
     * Retourne les mouvements filtrés par type.
     *
     * Utiliser les constantes StockMovement::TYPE_* comme valeur du paramètre.
     *
     * @param string $type  Type de mouvement (IN, OUT, ADJUSTMENT, RETURN)
     * @param int    $limit Nombre maximum de résultats (défaut : 50)
     * @return StockMovement[] Mouvements du type demandé
     */
    public function findByType(string $type, int $limit = 50): array
    {
        return $this->createQueryBuilder('sm')
            ->andWhere('sm.type = :type')
            ->setParameter('type', $type)
            ->orderBy('sm.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les mouvements effectués par un utilisateur donné.
     *
     * @param User $user  Utilisateur dont on veut l'historique
     * @param int  $limit Nombre maximum de résultats (défaut : 50)
     * @return StockMovement[] Mouvements de l'utilisateur
     */
    public function findByUser(User $user, int $limit = 50): array
    {
        return $this->createQueryBuilder('sm')
            ->andWhere('sm.user = :user')
            ->setParameter('user', $user)
            ->orderBy('sm.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les statistiques agrégées des mouvements groupées par type.
     *
     * Calcule pour chaque type : nombre de mouvements, quantité totale,
     * total des entrées (TYPE_IN) et total des sorties (TYPE_OUT) via CASE.
     * Les paramètres $from et $to permettent de restreindre la période d'analyse.
     *
     * @param \DateTimeInterface|null $from Date de début (null = sans borne)
     * @param \DateTimeInterface|null $to   Date de fin (null = sans borne)
     * @return array<int, array{
     *     type: string,
     *     count: int,
     *     total_quantity: int,
     *     total_in: int,
     *     total_out: int
     * }> Statistiques par type de mouvement
     */
    public function getStatistics(\DateTimeInterface $from = null, \DateTimeInterface $to = null): array
    {
        $qb = $this->createQueryBuilder('sm')
            ->select([
                'sm.type',
                'COUNT(sm.id) as count',
                'SUM(sm.quantity) as total_quantity',
            ])
            ->groupBy('sm.type');

        if ($from) {
            $qb->andWhere('sm.createdAt >= :from')
               ->setParameter('from', $from);
        }

        if ($to) {
            $qb->andWhere('sm.createdAt <= :to')
               ->setParameter('to', $to);
        }

        $rows = $qb->getQuery()->getResult();

        // Normalise en tableau associatif pour compatibilité avec les templates
        $stats = [
            'total_in'          => 0,
            'total_out'         => 0,
            'total_adjustments' => 0,
            'total_returns'     => 0,
            'total_count'       => 0,
        ];

        foreach ($rows as $row) {
            $qty   = (int) $row['total_quantity'];
            $count = (int) $row['count'];
            $stats['total_count'] += $count;

            switch ($row['type']) {
                case StockMovement::TYPE_IN:
                    $stats['total_in'] = $qty;
                    break;
                case StockMovement::TYPE_OUT:
                    $stats['total_out'] = $qty;
                    break;
                case StockMovement::TYPE_ADJUSTMENT:
                    $stats['total_adjustments'] = $qty;
                    break;
                case StockMovement::TYPE_RETURN:
                    $stats['total_returns'] = $qty;
                    break;
            }
        }

        return $stats;
    }

    /**
     * Retourne tous les mouvements compris dans un intervalle de dates (bornes incluses).
     *
     * @param \DateTimeInterface $from Date de début (borne inférieure incluse)
     * @param \DateTimeInterface $to   Date de fin (borne supérieure incluse)
     * @return StockMovement[] Mouvements dans l'intervalle
     */
    public function findBetweenDates(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        return $this->createQueryBuilder('sm')
            ->andWhere('sm.createdAt >= :from')
            ->andWhere('sm.createdAt <= :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('sm.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne le résumé des mouvements totalisés par type pour un produit.
     *
     * Agrège les quantités par type de mouvement en une seule requête DQL GROUP BY,
     * puis répartit les valeurs dans un tableau normalisé (clés fixes même si
     * certains types n'ont pas de mouvement : valeur 0 par défaut).
     *
     * @param Product $product Produit dont on veut le résumé
     * @return array{
     *     total_in: int,
     *     total_out: int,
     *     total_adjustments: int,
     *     total_returns: int
     * } Totaux par type de mouvement
     */
    public function getProductMovementSummary(Product $product): array
    {
        $rows = $this->createQueryBuilder('sm')
            ->select([
                'sm.type',
                'COUNT(sm.id) as count',
                'SUM(sm.quantity) as total_quantity'
            ])
            ->andWhere('sm.product = :product')
            ->setParameter('product', $product)
            ->groupBy('sm.type')
            ->getQuery()
            ->getResult();

        // Transformer en tableau clé => valeur lisible par le template
        $summary = [
            'total_in'          => 0,
            'total_out'         => 0,
            'total_adjustments' => 0,
            'total_returns'     => 0,
        ];

        foreach ($rows as $row) {
            $qty = (int) $row['total_quantity'];
            switch ($row['type']) {
                case StockMovement::TYPE_IN:
                    $summary['total_in'] = $qty;
                    break;
                case StockMovement::TYPE_OUT:
                    $summary['total_out'] = $qty;
                    break;
                case StockMovement::TYPE_ADJUSTMENT:
                    $summary['total_adjustments'] = $qty;
                    break;
                case StockMovement::TYPE_RETURN:
                    $summary['total_returns'] = $qty;
                    break;
            }
        }

        return $summary;
    }

    public function countMovementsTodayByTenant(\App\Entity\Tenant $tenant): int
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = new \DateTimeImmutable('tomorrow');

        return $this->createQueryBuilder('sm')
            ->select('COUNT(sm.id)')
            ->leftJoin('sm.product', 'p')
            ->andWhere('p.tenant = :tenant')
            ->andWhere('sm.createdAt >= :today')
            ->andWhere('sm.createdAt < :tomorrow')
            ->setParameter('tenant', $tenant)
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countInByTenant(\App\Entity\Tenant $tenant): int
    {
        return $this->createQueryBuilder('sm')
            ->select('SUM(sm.quantity)')
            ->leftJoin('sm.product', 'p')
            ->andWhere('p.tenant = :tenant')
            ->andWhere('sm.type = :type')
            ->setParameter('tenant', $tenant)
            ->setParameter('type', \App\Entity\StockMovement::TYPE_IN)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;
    }

    public function countOutByTenant(\App\Entity\Tenant $tenant): int
    {
        return $this->createQueryBuilder('sm')
            ->select('SUM(sm.quantity)')
            ->leftJoin('sm.product', 'p')
            ->andWhere('p.tenant = :tenant')
            ->andWhere('sm.type = :type')
            ->setParameter('tenant', $tenant)
            ->setParameter('type', \App\Entity\StockMovement::TYPE_OUT)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;
    }

    public function findRecentByTenantWithDetails(\App\Entity\Tenant $tenant, int $limit = 10): array
    {
        return $this->createQueryBuilder('sm')
            ->leftJoin('sm.product', 'p')
            ->addSelect('p')
            ->leftJoin('sm.user', 'u')
            ->addSelect('u')
            ->andWhere('p.tenant = :tenant')
            ->setParameter('tenant', $tenant)
            ->orderBy('sm.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function getMovementsByDayForTenant(\App\Entity\Tenant $tenant, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $results = $this->createQueryBuilder('sm')
            ->select('DATE(sm.createdAt) as day, sm.type, COUNT(sm.id) as count, SUM(sm.quantity) as quantity')
            ->leftJoin('sm.product', 'p')
            ->andWhere('p.tenant = :tenant')
            ->andWhere('sm.createdAt BETWEEN :from AND :to')
            ->setParameter('tenant', $tenant)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('day, sm.type')
            ->orderBy('day', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(function($item) {
            return [
                'day' => $item['day'],
                'type' => $item['type'],
                'count' => (int) $item['count'],
                'quantity' => (int) $item['quantity']
            ];
        }, $results);
    }

    public function countMovementsToday(): int
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = new \DateTimeImmutable('tomorrow');

        return $this->createQueryBuilder('sm')
            ->select('COUNT(sm.id)')
            ->andWhere('sm.createdAt >= :today')
            ->andWhere('sm.createdAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countIn(): int
    {
        return $this->createQueryBuilder('sm')
            ->select('SUM(sm.quantity)')
            ->andWhere('sm.type = :type')
            ->setParameter('type', \App\Entity\StockMovement::TYPE_IN)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;
    }

    public function countOut(): int
    {
        return $this->createQueryBuilder('sm')
            ->select('SUM(sm.quantity)')
            ->andWhere('sm.type = :type')
            ->setParameter('type', \App\Entity\StockMovement::TYPE_OUT)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;
    }

    public function getMovementsByDay(\DateTimeInterface $from, \DateTimeInterface $to): array
    {
        $results = $this->createQueryBuilder('sm')
            ->select('DATE(sm.createdAt) as day, sm.type, COUNT(sm.id) as count, SUM(sm.quantity) as quantity')
            ->andWhere('sm.createdAt BETWEEN :from AND :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->groupBy('day, sm.type')
            ->orderBy('day', 'ASC')
            ->getQuery()
            ->getResult();

        return array_map(function($item) {
            return [
                'day' => $item['day'],
                'type' => $item['type'],
                'count' => (int) $item['count'],
                'quantity' => (int) $item['quantity']
            ];
        }, $results);
    }
}