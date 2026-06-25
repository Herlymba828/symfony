<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Domain\Ticket\TicketStatusTransitionService;
use App\Dto\ResolveTicketInput;
use App\Entity\Ticket;
use App\Entity\TicketComment;
use App\Entity\TicketHistory;
use App\Entity\User;
use App\Enum\TicketStatus;
use App\Message\TicketResolvedMessage;
use App\Repository\TicketRepository;
use App\Service\TicketHistoryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @implements ProcessorInterface<ResolveTicketInput, Ticket>
 */
final class TicketResolutionProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private TicketRepository $ticketRepository,
        private TicketStatusTransitionService $transitionService,
        private TicketHistoryService $historyService,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Ticket
    {
        if (!$data instanceof ResolveTicketInput) {
            throw new BadRequestHttpException('Données de résolution invalides.');
        }

        $ticket = $context['previous_data'] ?? null;
        if (!$ticket instanceof Ticket) {
            $ticket = $this->ticketRepository->find((int) ($uriVariables['id'] ?? 0));
        }

        if (!$ticket instanceof Ticket) {
            throw new NotFoundHttpException('Ticket introuvable.');
        }

        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new BadRequestHttpException('Utilisateur non authentifié.');
        }

        $previousStatus = $ticket->getStatus();
        $this->transitionService->assertCanTransition($previousStatus, TicketStatus::RESOLVED);

        $now = new \DateTimeImmutable();
        $ticket->setStatus(TicketStatus::RESOLVED);
        $ticket->setResolvedAt($now);
        $ticket->setUpdatedAt($now);

        $comment = new TicketComment();
        $comment->setTicket($ticket);
        $comment->setAuthor($actor);
        $comment->setContent('[Résolution] ' . $data->resolutionNote);
        $comment->setIsInternal(false);
        $comment->setCreatedAt($now);
        $this->entityManager->persist($comment);

        $this->historyService->record(
            $ticket,
            TicketHistory::ACTION_RESOLVED,
            $actor,
            'status',
            $previousStatus->value,
            TicketStatus::RESOLVED->value,
            ['resolutionNote' => $data->resolutionNote],
        );

        $this->entityManager->flush();
        $this->messageBus->dispatch(new TicketResolvedMessage((int) $ticket->getId()));

        return $ticket;
    }
}
