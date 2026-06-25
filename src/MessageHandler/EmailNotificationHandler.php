<?php

namespace App\MessageHandler;

use App\Message\EmailNotificationMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Email;

/**
 * Envoie les emails de notification de manière asynchrone.
 *
 * Traite les EmailNotificationMessage en construisant un objet Email Symfony
 * et en le transmettant au Mailer. Le transport MAILER_DSN contrôle
 * la destination réelle (null:// en dev/test, smtp:// en prod).
 */
#[AsMessageHandler]
final class EmailNotificationHandler
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        private readonly string $adminEmail,
    ) {
    }

    public function __invoke(EmailNotificationMessage $message): void
    {
        $email = (new Email())
            ->from($this->adminEmail)
            ->to($message->to)
            ->subject($message->subject)
            ->text($message->body);

        try {
            $this->mailer->send($email);

            $this->logger->info('Email notification sent', [
                'to'       => $message->to,
                'subject'  => $message->subject,
                'priority' => $message->priority,
                'ticket_id'=> $message->ticketId,
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('Email notification failed', [
                'to'        => $message->to,
                'subject'   => $message->subject,
                'error'     => $e->getMessage(),
            ]);
            // Re-lancer pour déclencher le retry_strategy du transport async_email
            throw $e;
        }
    }
}
