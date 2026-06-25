<?php

namespace App\Service;

use App\Entity\Ticket;
use App\Entity\TicketHistory;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class TicketHistoryService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function record(
        Ticket $ticket,
        string $action,
        ?User $actor = null,
        ?string $fieldName = null,
        mixed $oldValue = null,
        mixed $newValue = null,
        ?array $metadata = null,
    ): TicketHistory {
        $history = new TicketHistory();
        $history->setTicket($ticket);
        $history->setActor($actor);
        $history->setAction($action);
        $history->setFieldName($fieldName);
        $history->setOldValue($this->normalizeValue($oldValue));
        $history->setNewValue($this->normalizeValue($newValue));
        $history->setMetadata($metadata);
        $history->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($history);

        return $history;
    }

    private function normalizeValue(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (\is_array($value)) {
            return $value;
        }

        if ($value instanceof \BackedEnum) {
            return ['value' => $value->value];
        }

        if (\is_object($value) && method_exists($value, 'getId')) {
            return ['id' => $value->getId()];
        }

        return ['value' => (string) $value];
    }
}
