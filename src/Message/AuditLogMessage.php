<?php

namespace App\Message;

/**
 * Dispatché pour persister un log d'audit de manière asynchrone.
 * Évite de bloquer le thread principal pour les opérations d'écriture en base.
 */
final class AuditLogMessage
{
    public function __construct(
        public readonly string $entityType,
        public readonly int $entityId,
        public readonly string $action,
        public readonly ?int $userId,
        public readonly array $data = [],
        public readonly \DateTimeImmutable $occurredAt = new \DateTimeImmutable(),
    ) {
    }
}
