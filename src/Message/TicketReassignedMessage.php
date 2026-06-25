<?php

namespace App\Message;

/**
 * Dispatché lors d'une réassignation de ticket.
 * Notifie l'ancien et le nouvel agent + le reporter.
 */
final class TicketReassignedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly ?int $previousAgentId,
        public readonly int $newAgentId,
        public readonly int $reassignedByUserId,
        public readonly ?string $reason = null,
    ) {
    }
}
