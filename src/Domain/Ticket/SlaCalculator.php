<?php

namespace App\Domain\Ticket;

use App\Entity\Sla;
use App\Entity\Ticket;
use App\Entity\TicketCategory;
use App\Enum\TicketPriority;
use App\Repository\SlaRepository;

class SlaCalculator
{
    public function __construct(private SlaRepository $slaRepository)
    {
    }

    public function resolveSlaForTicket(Ticket $ticket): ?Sla
    {
        $category = $ticket->getCategory();
        if ($category instanceof TicketCategory && $category->getDefaultSla() instanceof Sla) {
            return $category->getDefaultSla();
        }

        $tenant = $ticket->getTenant();
        if ($tenant === null) {
            return null;
        }

        return $this->slaRepository->findDefaultForPriority($tenant, $ticket->getPriority());
    }

    public function calculateDueAt(\DateTimeImmutable $createdAt, Sla $sla): \DateTimeImmutable
    {
        return $createdAt->modify(sprintf('+%d minutes', $sla->getResolutionTimeMinutes()));
    }

    public function defaultPriority(): TicketPriority
    {
        return TicketPriority::MEDIUM;
    }
}
