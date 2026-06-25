<?php

namespace App\Domain\Ticket;

use App\Entity\Tenant;
use App\Repository\TicketRepository;

class TicketReferenceGenerator
{
    public function __construct(private TicketRepository $ticketRepository)
    {
    }

    public function generate(Tenant $tenant): string
    {
        $year = (new \DateTimeImmutable())->format('Y');
        $count = $this->ticketRepository->countForTenantAndYear($tenant, (int) $year);

        return sprintf('TKT-%s-%05d', $year, $count + 1);
    }
}
