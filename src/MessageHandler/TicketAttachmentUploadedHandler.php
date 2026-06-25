<?php

namespace App\MessageHandler;

use App\Message\TicketAttachmentUploadedMessage;
use App\Repository\TicketRepository;
use App\Service\NotificationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class TicketAttachmentUploadedHandler
{
    public function __construct(
        private TicketRepository $ticketRepository,
        private NotificationFactory $notificationFactory,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(TicketAttachmentUploadedMessage $message): void
    {
        $ticket = $this->ticketRepository->find($message->ticketId);
        if ($ticket === null) {
            return;
        }

        $tenant = $ticket->getTenant();
        $assignee = $ticket->getAssignee();

        // Notifier l'agent assigné qu'une pièce jointe a été ajoutée
        if ($assignee !== null && $assignee->getId() !== $message->uploadedById) {
            $this->notificationFactory->createInApp(
                $tenant,
                $assignee,
                'TICKET_ATTACHMENT_UPLOADED',
                'Pièce jointe ajoutée',
                sprintf(
                    'Une pièce jointe "%s" a été ajoutée au ticket %s.',
                    $message->originalName,
                    $ticket->getReference(),
                ),
                [
                    'ticketId'     => $ticket->getId(),
                    'attachmentId' => $message->attachmentId,
                    'fileName'     => $message->originalName,
                    'mimeType'     => $message->mimeType,
                ],
            );

            $this->entityManager->flush();
        }
    }
}
