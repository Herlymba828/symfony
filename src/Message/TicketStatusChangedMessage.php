<?php

namespace App\Message;

/**
 * Dispatché à chaque changement de statut du workflow.
 * Déclenche : audit, notification, SLA check.
 */
final class TicketStatusChangedMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly string $oldStatus,
        public readonly string $newStatus,
        public readonly int $changedByUserId,
        public readonly ?string $comment = null,
    ) {
    }
}
