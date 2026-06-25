<?php

namespace App\Message;

final class TicketRejectedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly int $actorId,
        public readonly string $reason,
    ) {
    }
}
