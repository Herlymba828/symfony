<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\TicketComment;
use App\Entity\User;
use App\Message\TicketCommentAddedMessage;
use App\Service\TicketHistoryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @implements ProcessorInterface<TicketComment, TicketComment>
 */
final class TicketCommentProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private TicketHistoryService $historyService,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): TicketComment
    {
        if (!$data instanceof TicketComment) {
            throw new BadRequestHttpException('Commentaire invalide.');
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedHttpException('Authentification requise.');
        }

        if ($data->isInternal() && !$this->security->isGranted('ROLE_SUPPORT')) {
            throw new AccessDeniedHttpException('Commentaire interne réservé au staff (ROLE_SUPPORT+).');
        }

        $ticket = $data->getTicket();
        if ($ticket === null) {
            throw new BadRequestHttpException('Ticket requis.');
        }

        if ($ticket->getStatus()->isReadOnly()) {
            throw new BadRequestHttpException('Ticket en lecture seule.');
        }

        $now = new \DateTimeImmutable();
        $data->setAuthor($user);
        $data->setCreatedAt($now);

        if ($user->hasAgentRole() && $ticket->getFirstResponseAt() === null) {
            $ticket->setFirstResponseAt($now);
            $ticket->setUpdatedAt($now);
        }

        $this->entityManager->persist($data);
        $this->historyService->record(
            $ticket,
            'COMMENT_ADDED',
            $user,
            metadata: ['isInternal' => $data->isInternal()],
        );
        $this->entityManager->flush();

        // Dispatch uniquement pour les commentaires publics (pas de notification sur les notes internes)
        if (!$data->isInternal()) {
            $this->messageBus->dispatch(new TicketCommentAddedMessage(
                (int) $ticket->getId(),
                (int) $data->getId(),
                (int) $user->getId(),
                false,
            ));
        }

        return $data;
    }
}
