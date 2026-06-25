<?php

namespace App\Repository;

use App\Entity\Sla;
use App\Entity\Tenant;
use App\Enum\TicketPriority;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Sla>
 */
class SlaRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Sla::class);
    }

    public function findDefaultForPriority(Tenant $tenant, TicketPriority $priority): ?Sla
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.tenant = :tenant')
            ->andWhere('s.priority = :priority')
            ->andWhere('s.isDefault = true')
            ->andWhere('s.isActive = true')
            ->setParameter('tenant', $tenant)
            ->setParameter('priority', $priority)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
