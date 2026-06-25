<?php

namespace App\MessageHandler;

use App\Message\AuditLogMessage;
use App\Message\TicketStatusChangedMessage;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Réagit à tout changement de statut de ticket.
 *
 * Actions :
 *  1. Notifie le reporter et l'agent assigné
 *  2. Dispatche un AuditLogMessage pour traçabilité
 */
#[AsMessageHandler]
final class TicketStatusChangedHandler
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly UserRepository $userRepository,
        private readonly NotificationFactory $notificationFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(TicketStatusChangedMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);
        if ($ticket === null) {
            return;
        }

        $tenant   = $ticket->getTenant();
        $reporter = $ticket->getReporter();
        $assignee = $ticket->getAssignee();

        $label = sprintf(
            'Ticket %s : statut %s → %s',
            $ticket->getReference(),
            $message->oldStatus,
            $message->newStatus,
        );

        if ($reporter !== null) {
            $this->notificationFactory->createInApp(
                $tenant,
                $reporter,
                'TICKET_STATUS_CHANGED',
                'Statut modifié',
                $label,
                ['ticketId' => $ticket->getId(), 'newStatus' => $message->newStatus],
            );
        }

        if ($assignee !== null && $assignee->getId() !== $reporter?->getId()) {
            $this->notificationFactory->createInApp(
                $tenant,
                $assignee,
                'TICKET_STATUS_CHANGED',
                'Statut modifié',
                $label,
                ['ticketId' => $ticket->getId(), 'newStatus' => $message->newStatus],
            );
        }

        $this->entityManager->flush();

        // Audit asynchrone
        $this->messageBus->dispatch(new AuditLogMessage(
            entityType: 'Ticket',
            entityId:   $message->ticketId,
            action:     'status_changed',
            userId:     $message->changedByUserId,
            data:       [
                'old_status' => $message->oldStatus,
                'new_status' => $message->newStatus,
                'comment'    => $message->comment,
            ],
        ));

        $this->logger->info('Ticket status changed', [
            'ticket_id'  => $message->ticketId,
            'old_status' => $message->oldStatus,
            'new_status' => $message->newStatus,
        ]);
    }
}
