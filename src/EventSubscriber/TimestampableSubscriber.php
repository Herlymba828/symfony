<?php

namespace App\EventSubscriber;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;

class TimestampableSubscriber implements EventSubscriber
{
    public function getSubscribedEvents(): array
    {
        return [
            Events::prePersist,
            Events::preUpdate,
        ];
    }

    public function prePersist(LifecycleEventArgs $args): void
    {
        $entity = $args->getObject();
        $now = new \DateTimeImmutable();

        if ($entity instanceof Product) {
            if ($entity->getCreatedAt() === null) {
                $entity->setCreatedAt($now);
            }
            $entity->setUpdatedAt($now);
        }

        if ($entity instanceof Category) {
            if ($entity->getCreatedAt() === null) {
                $entity->setCreatedAt($now);
            }
            $entity->setUpdatedAt($now);
        }

        if ($entity instanceof User) {
            if ($entity->getCreatedAt() === null) {
                $entity->setCreatedAt($now);
            }
        }
    }

    public function preUpdate(LifecycleEventArgs $args): void
    {
        $entity = $args->getObject();
        $now = new \DateTimeImmutable();

        if ($entity instanceof Product) {
            $entity->setUpdatedAt($now);
        }

        if ($entity instanceof Category) {
            $entity->setUpdatedAt($now);
        }

        if ($entity instanceof User) {
            $entity->setUpdatedAt($now);
        }
    }
}
