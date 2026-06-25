<?php

namespace App\Message;

final class TicketAssignedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly int $agentId,
    ) {
    }
}
