<?php

namespace App\MessageHandler;

use App\Message\TicketReassignedMessage;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

/**
 * Notifie les parties prenantes lors d'une réassignation de ticket.
 *
 * - Notifie le nouvel agent (in-app + email)
 * - Notifie l'ancien agent si présent (in-app)
 * - Journalise la réassignation
 */
#[AsMessageHandler]
final class TicketReassignedHandler
{
    public function __construct(
        private readonly TicketRepository $ticketRepository,
        private readonly UserRepository $userRepository,
        private readonly NotificationFactory $notificationFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(TicketReassignedMessage $message): void
    {
        $ticket   = $this->ticketRepository->find($message->ticketId);
        $newAgent = $this->userRepository->find($message->newAgentId);

        if ($ticket === null || $newAgent === null) {
            $this->logger->warning('TicketReassignedHandler: ticket or agent not found', [
                'ticket_id'    => $message->ticketId,
                'new_agent_id' => $message->newAgentId,
            ]);
            return;
        }

        $tenant = $ticket->getTenant();

        // Notifier le nouvel agent
        $this->notificationFactory->createInApp(
            $tenant,
            $newAgent,
            'TICKET_REASSIGNED',
            'Ticket réassigné',
            sprintf('Le ticket %s vous a été réassigné.', $ticket->getReference()),
            ['ticketId' => $ticket->getId(), 'reason' => $message->reason],
        );

        // Notifier l'ancien agent s'il existe
        if ($message->previousAgentId !== null) {
            $previousAgent = $this->userRepository->find($message->previousAgentId);
            if ($previousAgent !== null) {
                $this->notificationFactory->createInApp(
                    $tenant,
                    $previousAgent,
                    'TICKET_REASSIGNED',
                    'Ticket réassigné',
                    sprintf('Le ticket %s ne vous est plus assigné.', $ticket->getReference()),
                    ['ticketId' => $ticket->getId()],
                );
            }
        }

        $this->entityManager->flush();

        // Email au nouvel agent
        $email = (new Email())
            ->to((string) $newAgent->getEmail())
            ->subject(sprintf('[Helpdesk] Ticket réassigné %s', $ticket->getReference()))
            ->text(sprintf(
                "Bonjour,\n\nLe ticket \"%s\" (réf: %s) vous a été réassigné.%s\n",
                $ticket->getTitle(),
                $ticket->getReference(),
                $message->reason ? "\n\nMotif : " . $message->reason : '',
            ));

        $this->mailer->send($email);

        $this->logger->info('Ticket reassigned', [
            'ticket_id'         => $message->ticketId,
            'previous_agent_id' => $message->previousAgentId,
            'new_agent_id'      => $message->newAgentId,
        ]);
    }
}
