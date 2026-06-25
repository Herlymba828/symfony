<?php

namespace App\Twig;

use App\Repository\ConversationRepository;
use App\Repository\NotificationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(
        private Security $security,
        private NotificationRepository $notificationRepository,
        private ConversationRepository $conversationRepository
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('unread_notifications_count', [$this, 'getUnreadNotificationsCount']),
            new TwigFunction('unread_messages_count', [$this, 'getUnreadMessagesCount']),
        ];
    }

    public function getUnreadNotificationsCount(): int
    {
        $user = $this->security->getUser();
        if (!$user) {
            return 0;
        }

        return $this->notificationRepository->countUnreadForUser($user);
    }

    public function getUnreadMessagesCount(): int
    {
        $user = $this->security->getUser();
        if (!$user) {
            return 0;
        }

        $conversations = $this->conversationRepository->findByUser($user);
        $total = 0;
        foreach ($conversations as $conversation) {
            $total += $conversation->getUnreadCountForUser($user);
        }

        return $total;
    }
}
