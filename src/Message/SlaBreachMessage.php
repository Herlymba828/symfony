<?php

namespace App\Message;

/**
 * Dispatché quand un SLA est dépassé.
 * Priorité HAUTE : queue urgent, retry limité.
 * Déclenche : escalade automatique + notification manager.
 */
final class SlaBreachMessage
{
    public function __construct(
        public readonly int $ticketId,
        public readonly string $breachType, // 'response' | 'resolution'
        public readonly \DateTimeImmutable $dueAt,
        public readonly \DateTimeImmutable $detectedAt,
    ) {
    }
}
