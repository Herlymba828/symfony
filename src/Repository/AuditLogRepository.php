<?php

namespace App\Repository;

use App\Entity\AuditLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository des journaux d'audit.
 *
 * Fournit des méthodes de consultation des entrées AuditLog avec filtrage
 * par action, utilisateur ou plage de dates. Toutes les requêtes retournent
 * les résultats triés par date décroissante (plus récent en premier).
 *
 * @extends ServiceEntityRepository<AuditLog>
 */
class AuditLogRepository extends ServiceEntityRepository
{
    /**
     * @param ManagerRegistry $registry Registre Doctrine injecté automatiquement
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLog::class);
    }

    /**
     * Retourne les $limit logs les plus récents, triés par date décroissante.
     *
     * Utilisé par le dashboard pour le widget "Activité récente".
     *
     * @param int $limit Nombre maximum de résultats (défaut : 50)
     * @return AuditLog[] Liste des logs récents
     */
    public function findRecentLogs(int $limit = 50): array
    {
        return $this->createQueryBuilder('al')
            ->orderBy('al.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les logs filtrés par type d'action.
     *
     * Utiliser les constantes AuditLog::ACTION_* comme valeur du paramètre.
     *
     * @param string $action  Type d'action (ex: 'create', 'login', 'export')
     * @param int    $limit   Nombre maximum de résultats (défaut : 100)
     * @return AuditLog[] Liste filtrée par action
     */
    public function findByAction(string $action, int $limit = 100): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.action = :action')
            ->setParameter('action', $action)
            ->orderBy('al.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les logs associés à un utilisateur donné.
     *
     * Le champ userId est stocké en string pour conserver la traçabilité
     * même après suppression du compte utilisateur.
     *
     * @param string $userId  Identifiant de l'utilisateur (string)
     * @param int    $limit   Nombre maximum de résultats (défaut : 100)
     * @return AuditLog[] Liste des logs de l'utilisateur
     */
    public function findByUser(string $userId, int $limit = 100): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.userId = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('al.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les logs compris dans une plage de dates (bornes incluses).
     *
     * @param \DateTimeInterface $start Date de début (borne inférieure incluse)
     * @param \DateTimeInterface $end   Date de fin (borne supérieure incluse)
     * @return AuditLog[] Liste des logs dans la plage
     */
    public function findByDateRange(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('al')
            ->where('al.createdAt >= :start')
            ->andWhere('al.createdAt <= :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('al.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne le nombre de logs groupés par type d'action.
     *
     * Utilisé pour les graphiques de répartition des actions dans l'interface d'audit.
     *
     * @return array<int, array{action: string, count: int}> Tableau de couples action/count
     */
    public function countByAction(): array
    {
        return $this->createQueryBuilder('al')
            ->select('al.action, COUNT(al.id) as count')
            ->groupBy('al.action')
            ->getQuery()
            ->getResult();
    }
}
