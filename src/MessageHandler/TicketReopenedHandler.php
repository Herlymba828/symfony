<?php

namespace App\MessageHandler;

use App\Message\TicketReopenedMessage;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Notifie l'agent assigné et les managers quand un ticket résolu est rouvert.
 */
#[AsMessageHandler]
final class TicketReopenedHandler
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly UserRepository $userRepository,
        private readonly NotificationFactory $notificationFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(TicketReopenedMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);
        if ($ticket === null) {
            return;
        }

        $tenant   = $ticket->getTenant();
        $assignee = $ticket->getAssignee();
        $managers = $this->userRepository->findManagersByTenant($tenant);

        $label = sprintf(
            'Le ticket %s a été rouvert. Motif : %s',
            $ticket->getReference(),
            $message->reason,
        );

        // Notifier l'agent assigné
        if ($assignee !== null) {
            $this->notificationFactory->createInApp(
                $tenant,
                $assignee,
                'TICKET_REOPENED',
                'Ticket rouvert',
                $label,
                ['ticketId' => $ticket->getId(), 'reason' => $message->reason],
            );
        }

        // Notifier les managers
        foreach ($managers as $manager) {
            if ($manager->getId() === $assignee?->getId()) {
                continue; // évite la double notification
            }
            $this->notificationFactory->createInApp(
                $tenant,
                $manager,
                'TICKET_REOPENED',
                'Ticket rouvert',
                $label,
                ['ticketId' => $ticket->getId()],
            );
        }

        $this->entityManager->flush();

        $this->logger->info('Ticket reopened', [
            'ticket_id'          => $message->ticketId,
            'reopened_by_user_id'=> $message->reopenedByUserId,
            'reason'             => $message->reason,
        ]);
    }
}
