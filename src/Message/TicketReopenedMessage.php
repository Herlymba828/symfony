<?php

namespace App\Message;

/**
 * Dispatché quand un ticket RESOLVED est remis en IN_PROGRESS.
 * Déclenche : notification agent + manager + audit.
 */
final class TicketReopenedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly int $reopenedByUserId,
        public readonly string $reason,
    ) {
    }
}
