<?php

namespace App\Repository;

use App\Entity\TicketAssignment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TicketAssignment>
 */
class TicketAssignmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TicketAssignment::class);
    }

    public function deactivateCurrentForTicket(int $ticketId): void
    {
        $this->createQueryBuilder('a')
            ->update()
            ->set('a.isCurrent', ':false')
            ->set('a.unassignedAt', ':now')
            ->where('a.ticket = :ticketId')
            ->andWhere('a.isCurrent = true')
            ->setParameter('false', false)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('ticketId', $ticketId)
            ->getQuery()
            ->execute();
    }
}
