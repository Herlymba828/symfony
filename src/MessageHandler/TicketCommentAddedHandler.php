<?php

namespace App\MessageHandler;

use App\Message\TicketCommentAddedMessage;
use App\Repository\TicketCommentRepository;
use App\Repository\TicketRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

#[AsMessageHandler]
final class TicketCommentAddedHandler
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private TicketCommentRepository $commentRepository,
        private NotificationFactory $notificationFactory,
        private EntityManagerInterface $entityManager,
        private MailerInterface $mailer,
    ) {
    }

    public function __invoke(TicketCommentAddedMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);
        if ($ticket === null) {
            return;
        }

        $comment = $this->commentRepository->find($message->commentId);
        if ($comment === null) {
            return;
        }

        $tenant = $ticket->getTenant();
        $author = $comment->getAuthor();
        $reporter = $ticket->getReporter();
        $assignee = $ticket->getAssignee();

        // Notifier le reporter si ce n'est pas lui l'auteur du commentaire
        if ($reporter !== null && $author?->getId() !== $reporter->getId()) {
            $this->notificationFactory->createInApp(
                $tenant,
                $reporter,
                'TICKET_COMMENT_ADDED',
                'Nouveau commentaire',
                sprintf('Un commentaire a été ajouté à votre ticket %s.', $ticket->getReference()),
                ['ticketId' => $ticket->getId(), 'commentId' => $comment->getId()],
            );

            $email = (new Email())
                ->to((string) $reporter->getEmail())
                ->subject(sprintf('[Helpdesk] Nouveau commentaire sur %s', $ticket->getReference()))
                ->text(sprintf(
                    "Bonjour,\n\nUn nouveau commentaire a été ajouté à votre ticket \"%s\" :\n\n%s\n",
                    $ticket->getTitle(),
                    $comment->getContent(),
                ));
            $this->mailer->send($email);
        }

        // Notifier l'agent assigné si ce n'est pas lui l'auteur
        if ($assignee !== null && $author?->getId() !== $assignee->getId()) {
            $this->notificationFactory->createInApp(
                $tenant,
                $assignee,
                'TICKET_COMMENT_ADDED',
                'Nouveau commentaire',
                sprintf('Un commentaire a été ajouté au ticket %s qui vous est assigné.', $ticket->getReference()),
                ['ticketId' => $ticket->getId(), 'commentId' => $comment->getId()],
            );
        }

        $this->entityManager->flush();
    }
}
