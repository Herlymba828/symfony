<?php

namespace App\Repository;

use App\Entity\Tenant;
use App\Entity\Ticket;
use App\Entity\User;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ticket>
 */
class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    public function save(Ticket $ticket, bool $flush = false): void
    {
        $this->getEntityManager()->persist($ticket);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function countForTenantAndYear(Tenant $tenant, int $year): int
    {
        $start = new \DateTimeImmutable(sprintf('%d-01-01 00:00:00', $year));
        $end = new \DateTimeImmutable(sprintf('%d-12-31 23:59:59', $year));

        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.tenant = :tenant')
            ->andWhere('t.createdAt BETWEEN :start AND :end')
            ->setParameter('tenant', $tenant)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<string, int>
     */
    public function countByStatusForTenant(Tenant $tenant): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('t.status AS status, COUNT(t.id) AS total')
            ->andWhere('t.tenant = :tenant')
            ->setParameter('tenant', $tenant)
            ->groupBy('t.status')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach (TicketStatus::cases() as $status) {
            $result[$status->value] = 0;
        }
        foreach ($rows as $row) {
            $status = $row['status'] instanceof TicketStatus ? $row['status']->value : (string) $row['status'];
            $result[$status] = (int) $row['total'];
        }

        return $result;
    }

    public function countOpenCriticalForTenant(Tenant $tenant): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.tenant = :tenant')
            ->andWhere('t.priority = :critical')
            ->andWhere('t.status NOT IN (:closedStatuses)')
            ->setParameter('tenant', $tenant)
            ->setParameter('critical', TicketPriority::CRITICAL)
            ->setParameter('closedStatuses', [TicketStatus::CLOSED, TicketStatus::REJECTED])
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countResolvedTodayForTenant(Tenant $tenant): int
    {
        $today = (new \DateTimeImmutable('today'))->setTime(0, 0);
        $tomorrow = $today->modify('+1 day');

        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.tenant = :tenant')
            ->andWhere('t.resolvedAt >= :today')
            ->andWhere('t.resolvedAt < :tomorrow')
            ->setParameter('tenant', $tenant)
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findAgentForAssignment(int $agentId, Tenant $tenant): ?User
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->andWhere('u.id = :id')
            ->andWhere('u.tenant = :tenant')
            ->andWhere('u.isActive = true')
            ->setParameter('id', $agentId)
            ->setParameter('tenant', $tenant)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Retourne les tickets visibles pour un utilisateur donné.
     *
     * - Staff (ROLE_SUPPORT+) : tous les tickets du tenant
     * - Utilisateur standard  : uniquement reporter ou assigné
     *
     * @param User     $user    Utilisateur courant
     * @param bool     $isStaff true si l'utilisateur est staff (ROLE_SUPPORT+)
     * @return Ticket[]
     */
    public function findVisibleForUser(User $user, bool $isStaff): array
    {
        $qb = $this->createQueryBuilder('t')
            ->orderBy('t.createdAt', 'DESC');

        if ($user->getTenant() === null) {
            // Super-admin sans tenant : tous les tickets
            return $qb->getQuery()->getResult();
        }

        $qb->andWhere('t.tenant = :tenant')
           ->setParameter('tenant', $user->getTenant());

        if (!$isStaff) {
            // Utilisateur standard : uniquement reporter ou assigné
            $qb->andWhere('t.reporter = :user OR t.assignee = :user')
               ->setParameter('user', $user);
        }

        return $qb->getQuery()->getResult();
    }

    public function remove(Ticket $ticket, bool $flush = false): void
    {
        $this->getEntityManager()->remove($ticket);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
    
    /**
     * @return Ticket[]
     */
    public function findOpenTickets(int $limit = 10): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.status NOT IN (:closedStatuses)')
            ->setParameter('closedStatuses', [TicketStatus::CLOSED, TicketStatus::REJECTED])
            ->orderBy('t.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
    
    public function getTicketStatistics(): array
    {
        $total = $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->getQuery()
            ->getSingleScalarResult();
            
        $open = $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.status NOT IN (:closedStatuses)')
            ->setParameter('closedStatuses', [TicketStatus::CLOSED, TicketStatus::REJECTED])
            ->getQuery()
            ->getSingleScalarResult();
            
        return [
            'total' => $total,
            'open' => $open
        ];
    }

    /**
     * Retourne les tickets actifs dont le SLA est marqué comme dépassé.
     *
     * Utilisé par CheckSlaDeadlinesHandler pour détecter les breaches.
     * Retourne un tableau de tuples ['ticket' => Ticket, 'breach_type' => string, 'due_at' => DateTimeImmutable].
     *
     * @param \DateTimeImmutable $now Date de référence pour la comparaison
     * @return array<int, array{ticket: \App\Entity\Ticket, breach_type: string, due_at: \DateTimeImmutable}>
     */
    public function findSlaBreachedTickets(\DateTimeImmutable $now): array
    {
        // Tickets actifs dont le SLA est marqué comme dépassé mais pas encore fermés
        $tickets = $this->createQueryBuilder('t')
            ->andWhere('t.status NOT IN (:closedStatuses)')
            ->andWhere('t.slaBreached = :breached')
            ->setParameter('closedStatuses', [TicketStatus::CLOSED, TicketStatus::REJECTED])
            ->setParameter('breached', true)
            ->getQuery()
            ->getResult();

        $results = [];
        foreach ($tickets as $ticket) {
            $results[] = [
                'ticket'      => $ticket,
                'breach_type' => 'resolution',
                'due_at'      => $now, // La deadline réelle serait dans Sla::getResolutionTime()
            ];
        }

        return $results;
    }

    /**
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('t.status AS status, COUNT(t.id) AS total')
            ->groupBy('t.status')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach (TicketStatus::cases() as $status) {
            $result[$status->value] = 0;
        }
        foreach ($rows as $row) {
            $status = $row['status'] instanceof TicketStatus ? $row['status']->value : (string) $row['status'];
            $result[$status] = (int) $row['total'];
        }

        return $result;
    }

    public function countOpenCritical(): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.priority = :critical')
            ->andWhere('t.status NOT IN (:closedStatuses)')
            ->setParameter('critical', TicketPriority::CRITICAL)
            ->setParameter('closedStatuses', [TicketStatus::CLOSED, TicketStatus::REJECTED])
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countResolvedToday(): int
    {
        $today = (new \DateTimeImmutable('today'))->setTime(0, 0);
        $tomorrow = $today->modify('+1 day');

        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.resolvedAt >= :today')
            ->andWhere('t.resolvedAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
