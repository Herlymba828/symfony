<?php

namespace App\Message;

/**
 * Dispatché pour déclencher l'escalade d'un ticket.
 * Priorité HAUTE : queue urgent.
 * Réassigne vers le manager ou niveau supérieur.
 */
final class EscalateTicketMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly string $escalationLevel, // 'L1' | 'L2' | 'L3'
        public readonly string $reason,
        public readonly ?int $targetManagerId = null,
    ) {
    }
}
