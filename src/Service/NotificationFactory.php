<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\Tenant;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class NotificationFactory
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function createInApp(
        Tenant $tenant,
        User $user,
        string $type,
        string $title,
        string $body,
        ?array $payload = null,
    ): Notification {
        $notification = new Notification();
        $notification->setTenant($tenant);
        $notification->setUser($user);
        $notification->setType($type);
        $notification->setTitle($title);
        $notification->setBody($body);
        $notification->setPayload($payload);
        $notification->setChannel('IN_APP');
        $notification->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($notification);

        return $notification;
    }
}
