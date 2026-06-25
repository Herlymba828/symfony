<?php

namespace App\Message;

/**
 * Dispatché quand la priorité d'un ticket change.
 * CRITICAL : traitement prioritaire (queue urgent).
 */
final class TicketPriorityChangedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly string $oldPriority,
        public readonly string $newPriority,
        public readonly int $changedByUserId,
    ) {
    }
}
