<?php

namespace App\Message;

final class TicketClosedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly int $actorId,
    ) {
    }
}
