<?php

namespace App\MessageHandler;

use App\Message\AuditLogMessage;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Persiste les logs d'audit de manière asynchrone.
 *
 * Reçoit un AuditLogMessage et écrit une entrée dans les logs applicatifs.
 * La persistance en base peut être ajoutée ici si une entité AuditLog existe.
 */
#[AsMessageHandler]
final class AuditLogHandler
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(AuditLogMessage $message): void
    {
        $this->logger->info('Audit log', [
            'entity_type' => $message->entityType,
            'entity_id'   => $message->entityId,
            'action'      => $message->action,
            'user_id'     => $message->userId,
            'occurred_at' => $message->occurredAt->format(\DateTimeInterface::ATOM),
            'data'        => $message->data,
        ]);
    }
}
