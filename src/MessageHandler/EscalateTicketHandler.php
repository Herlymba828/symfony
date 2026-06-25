<?php

namespace App\MessageHandler;

use App\Message\EscalateTicketMessage;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Traite l'escalade d'un ticket vers un niveau supérieur.
 *
 * Réassigne le ticket au manager cible (ou cherche le manager de la tenant),
 * crée une notification in-app et journalise l'escalade.
 */
#[AsMessageHandler]
final class EscalateTicketHandler
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly UserRepository $userRepository,
        private readonly NotificationFactory $notificationFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(EscalateTicketMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);
        if ($ticket === null) {
            $this->logger->warning('EscalateTicketHandler: ticket not found', [
                'ticket_id' => $message->ticketId,
            ]);
            return;
        }

        $tenant = $ticket->getTenant();

        // Résoudre le manager cible
        $targetManager = $message->targetManagerId !== null
            ? $this->userRepository->find($message->targetManagerId)
            : null;

        if ($targetManager !== null) {
            $this->notificationFactory->createInApp(
                $tenant,
                $targetManager,
                'TICKET_ESCALATED',
                sprintf('Ticket escaladé (%s)', $message->escalationLevel),
                sprintf(
                    'Le ticket %s a été escaladé au niveau %s. Motif : %s',
                    $ticket->getReference(),
                    $message->escalationLevel,
                    $message->reason,
                ),
                [
                    'ticketId'        => $ticket->getId(),
                    'escalationLevel' => $message->escalationLevel,
                    'reason'          => $message->reason,
                ],
            );
            $this->entityManager->flush();
        }

        $this->logger->warning('Ticket escalated', [
            'ticket_id'        => $message->ticketId,
            'escalation_level' => $message->escalationLevel,
            'reason'           => $message->reason,
            'target_manager'   => $message->targetManagerId,
        ]);
    }
}
