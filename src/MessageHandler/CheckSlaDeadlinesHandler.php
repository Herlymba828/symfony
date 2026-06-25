<?php

namespace App\MessageHandler;

use App\Message\CheckSlaDeadlinesMessage;
use App\Message\SlaBreachMessage;
use App\Repository\TicketRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Vérifie les SLA expirés sur l'ensemble des tickets actifs.
 *
 * Dispatché régulièrement (par un scheduler ou cron), ce handler scanne
 * les tickets dont la date de résolution SLA est dépassée et dispatche
 * un SlaBreachMessage pour chaque breach détecté.
 */
#[AsMessageHandler]
final class CheckSlaDeadlinesHandler
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(CheckSlaDeadlinesMessage $message): void
    {
        $now = new \DateTimeImmutable();

        $this->logger->info('SLA deadline check started', [
            'checked_at' => $message->checkedAt->format(\DateTimeInterface::ATOM),
        ]);

        // Récupère les tickets actifs dont le SLA de résolution est dépassé
        $breachedTickets = $this->ticketRepository->findSlaBreachedTickets($now);

        foreach ($breachedTickets as ['ticket' => $ticket, 'breach_type' => $breachType, 'due_at' => $dueAt]) {
            $this->messageBus->dispatch(new SlaBreachMessage(
                ticketId:   (int) $ticket->getId(),
                breachType: $breachType,
                dueAt:      $dueAt,
                detectedAt: $now,
            ));
        }

        $this->logger->info('SLA deadline check completed', [
            'breaches_found' => count($breachedTickets),
        ]);
    }
}
