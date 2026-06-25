<?php

namespace App\MessageHandler;

use App\Entity\Ticket;
use App\Message\TicketAssignedMessage;
use App\Message\TicketCreatedMessage;
use App\Message\TicketResolvedMessage;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final class TicketNotificationHandler
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private UserRepository $userRepository,
        private NotificationFactory $notificationFactory,
        private EntityManagerInterface $entityManager,
        private MailerInterface $mailer,
        private string $adminEmail,
    ) {
    }

    public function __invoke(TicketCreatedMessage|TicketAssignedMessage|TicketResolvedMessage $message): void
    {
        match ($message::class) {
            TicketCreatedMessage::class => $this->handleCreated($message),
            TicketAssignedMessage::class => $this->handleAssigned($message),
            TicketResolvedMessage::class => $this->handleResolved($message),
        };
    }

    private function handleCreated(TicketCreatedMessage $message): void
    {
        $ticket = $this->loadTicket($message->ticketId);
        if ($ticket === null) {
            return;
        }

        $tenant = $ticket->getTenant();
        $managers = $this->userRepository->findManagersByTenant($tenant);
        foreach ($managers as $manager) {
            $this->notificationFactory->createInApp(
                $tenant,
                $manager,
                'TICKET_CREATED',
                'Nouveau ticket',
                sprintf('Ticket %s créé : %s', $ticket->getReference(), $ticket->getTitle()),
                ['ticketId' => $ticket->getId()],
            );
        }
        $this->entityManager->flush();
    }

    private function handleAssigned(TicketAssignedMessage $message): void
    {
        $ticket = $this->loadTicket($message->ticketId);
        $agent = $this->userRepository->find($message->agentId);
        if ($ticket === null || $agent === null) {
            return;
        }

        $tenant = $ticket->getTenant();
        $this->notificationFactory->createInApp(
            $tenant,
            $agent,
            'TICKET_ASSIGNED',
            'Ticket assigné',
            sprintf('Le ticket %s vous a été assigné.', $ticket->getReference()),
            ['ticketId' => $ticket->getId()],
        );
        $this->entityManager->flush();

        $email = (new Email())
            ->to((string) $agent->getEmail())
            ->subject(sprintf('[Helpdesk] Ticket assigné %s', $ticket->getReference()))
            ->text(sprintf("Bonjour,\n\nLe ticket \"%s\" vous a été assigné.\n", $ticket->getTitle()));
        $this->mailer->send($email);
    }

    private function handleResolved(TicketResolvedMessage $message): void
    {
        $ticket = $this->loadTicket($message->ticketId);
        $reporter = $ticket?->getReporter();
        if ($ticket === null || $reporter === null) {
            return;
        }

        $tenant = $ticket->getTenant();
        $this->notificationFactory->createInApp(
            $tenant,
            $reporter,
            'TICKET_RESOLVED',
            'Ticket résolu',
            sprintf('Votre ticket %s a été résolu.', $ticket->getReference()),
            ['ticketId' => $ticket->getId()],
        );
        $this->entityManager->flush();

        $email = (new Email())
            ->to((string) $reporter->getEmail())
            ->subject(sprintf('[Helpdesk] Ticket résolu %s', $ticket->getReference()))
            ->text(sprintf("Bonjour,\n\nVotre ticket \"%s\" a été résolu. Merci de le valider.\n", $ticket->getTitle()));
        $this->mailer->send($email);
    }

    private function loadTicket(int $ticketId): ?Ticket
    {
        return $this->ticketRepository->find($ticketId);
    }
}
