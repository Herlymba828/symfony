<?php

namespace App\MessageHandler;

use App\Message\TicketRejectedMessage;
use App\Repository\TicketRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final class TicketRejectedHandler
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private NotificationFactory $notificationFactory,
        private EntityManagerInterface $entityManager,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(TicketRejectedMessage $message): void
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
            'TICKET_REJECTED',
            'Ticket rejeté',
            sprintf('Votre ticket %s a été rejeté. Motif : %s', $ticket->getReference(), $message->reason),
            ['ticketId' => $ticket->getId(), 'reason' => $message->reason],
        );
        $this->entityManager->flush();

        // Notification email au reporter
        $email = (new Email())
            ->to((string) $reporter->getEmail())
            ->subject(sprintf('[Helpdesk] Ticket rejeté %s', $ticket->getReference()))
            ->text(sprintf(
                "Bonjour,\n\nVotre ticket \"%s\" (réf: %s) a été rejeté.\n\nMotif : %s\n\nN'hésitez pas à soumettre un nouveau ticket si nécessaire.\n",
                $ticket->getTitle(),
                $ticket->getReference(),
                $message->reason,
            ));

        $this->mailer->send($email);
    }
}
