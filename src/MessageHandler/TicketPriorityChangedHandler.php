<?php

namespace App\MessageHandler;

use App\Message\AuditLogMessage;
use App\Message\EscalateTicketMessage;
use App\Message\TicketPriorityChangedMessage;
use App\Repository\TicketRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Réagit à un changement de priorité de ticket.
 *
 * Si la priorité passe à CRITICAL, déclenche automatiquement une escalade L1.
 * Dans tous les cas : notifie l'assigné et journalise en audit.
 */
#[AsMessageHandler]
final class TicketPriorityChangedHandler
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly NotificationFactory $notificationFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(TicketPriorityChangedMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);
        if ($ticket === null) {
            return;
        }

        $tenant   = $ticket->getTenant();
        $assignee = $ticket->getAssignee();

        if ($assignee !== null) {
            $this->notificationFactory->createInApp(
                $tenant,
                $assignee,
                'TICKET_PRIORITY_CHANGED',
                'Priorité modifiée',
                sprintf(
                    'La priorité du ticket %s a changé : %s → %s.',
                    $ticket->getReference(),
                    $message->oldPriority,
                    $message->newPriority,
                ),
                [
                    'ticketId'    => $ticket->getId(),
                    'oldPriority' => $message->oldPriority,
                    'newPriority' => $message->newPriority,
                ],
            );
            $this->entityManager->flush();
        }

        // Escalade automatique si la priorité monte à CRITICAL
        if (strtoupper($message->newPriority) === 'CRITICAL') {
            $this->messageBus->dispatch(new EscalateTicketMessage(
                ticketId:        $message->ticketId,
                escalationLevel: 'L1',
                reason:          sprintf('Priorité passée à CRITICAL (était %s)', $message->oldPriority),
            ));
        }

        $this->messageBus->dispatch(new AuditLogMessage(
            entityType: 'Ticket',
            entityId:   $message->ticketId,
            action:     'priority_changed',
            userId:     $message->changedByUserId,
            data:       ['old' => $message->oldPriority, 'new' => $message->newPriority],
        ));

        $this->logger->info('Ticket priority changed', [
            'ticket_id'    => $message->ticketId,
            'old_priority' => $message->oldPriority,
            'new_priority' => $message->newPriority,
        ]);
    }
}
