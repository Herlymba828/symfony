<?php

namespace App\MessageHandler;

use App\Message\EscalateTicketMessage;
use App\Message\SlaBreachMessage;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Traite un dépassement de SLA détecté.
 *
 * Actions :
 *  1. Notifie les managers de la tenant du breach
 *  2. Dispatche une escalade automatique (EscalateTicketMessage)
 *  3. Journalise le breach avec tous les détails
 */
#[AsMessageHandler]
final class SlaBreachHandler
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

    public function __invoke(SlaBreachMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);
        if ($ticket === null) {
            $this->logger->warning('SlaBreachHandler: ticket not found', [
                'ticket_id' => $message->ticketId,
            ]);
            return;
        }

        $tenant   = $ticket->getTenant();
        $managers = $this->userRepository->findManagersByTenant($tenant);

        // Notifier tous les managers
        foreach ($managers as $manager) {
            $this->notificationFactory->createInApp(
                $tenant,
                $manager,
                'SLA_BREACH',
                'SLA dépassé',
                sprintf(
                    'Le ticket %s a dépassé son SLA de %s (échéance : %s).',
                    $ticket->getReference(),
                    $message->breachType,
                    $message->dueAt->format('d/m/Y H:i'),
                ),
                [
                    'ticketId'   => $ticket->getId(),
                    'breachType' => $message->breachType,
                    'dueAt'      => $message->dueAt->format(\DateTimeInterface::ATOM),
                ],
            );
        }

        $this->entityManager->flush();

        // Déclencher une escalade automatique L2
        $this->messageBus->dispatch(new EscalateTicketMessage(
            ticketId:        $message->ticketId,
            escalationLevel: 'L2',
            reason:          sprintf('SLA %s dépassé depuis le %s', $message->breachType, $message->dueAt->format('d/m/Y H:i')),
        ));

        $this->logger->critical('SLA breach processed', [
            'ticket_id'   => $message->ticketId,
            'breach_type' => $message->breachType,
            'due_at'      => $message->dueAt->format(\DateTimeInterface::ATOM),
            'detected_at' => $message->detectedAt->format(\DateTimeInterface::ATOM),
        ]);
    }
}
