<?php

namespace App\Domain\Ticket\Exception;

use App\Enum\TicketStatus;

class InvalidStatusTransitionException extends \DomainException
{
    public static function fromTo(TicketStatus $from, TicketStatus $to): self
    {
        return new self(sprintf('Transition de statut interdite : %s → %s.', $from->value, $to->value));
    }
}
