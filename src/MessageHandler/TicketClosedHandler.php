<?php

namespace App\MessageHandler;

use App\Message\TicketClosedMessage;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final class TicketClosedHandler
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private UserRepository $userRepository,
        private NotificationFactory $notificationFactory,
        private EntityManagerInterface $entityManager,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(TicketClosedMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);
        if ($ticket === null) {
            return;
        }

        $reporter = $ticket->getReporter();
        if ($reporter === null) {
            return;
        }

        $tenant = $ticket->getTenant();

        // Notification in-app au reporter
        $this->notificationFactory->createInApp(
            $tenant,
            $reporter,
            'TICKET_CLOSED',
            'Ticket fermé',
            sprintf('Votre ticket %s a été fermé.', $ticket->getReference()),
            ['ticketId' => $ticket->getId()],
        );
        $this->entityManager->flush();

        // Notification email au reporter
        $email = (new Email())
            ->to((string) $reporter->getEmail())
            ->subject(sprintf('[Helpdesk] Ticket fermé %s', $ticket->getReference()))
            ->text(sprintf(
                "Bonjour,\n\nVotre ticket \"%s\" (réf: %s) a été fermé.\n\nMerci d'avoir utilisé notre support.\n",
                $ticket->getTitle(),
                $ticket->getReference(),
            ));

        $this->mailer->send($email);
    }
}
