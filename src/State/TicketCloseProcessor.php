<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Domain\Ticket\TicketStatusTransitionService;
use App\Entity\Ticket;
use App\Entity\TicketHistory;
use App\Entity\User;
use App\Enum\TicketStatus;
use App\Message\TicketClosedMessage;
use App\Repository\TicketRepository;
use App\Service\TicketHistoryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @implements ProcessorInterface<Ticket, Ticket>
 */
final class TicketCloseProcessor implements ProcessorInterface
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
        $ticket = $context['previous_data'] ?? null;
        if (!$ticket instanceof Ticket) {
            $ticket = $this->ticketRepository->find((int) ($uriVariables['id'] ?? 0));
        }

        if (!$ticket instanceof Ticket) {
            throw new NotFoundHttpException('Ticket introuvable.');
        }

        if ($ticket->getStatus() !== TicketStatus::RESOLVED) {
            throw new BadRequestHttpException('Seuls les tickets résolus peuvent être fermés.');
        }

        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new BadRequestHttpException('Utilisateur non authentifié.');
        }

        $previousStatus = $ticket->getStatus();
        $this->transitionService->assertCanTransition($previousStatus, TicketStatus::CLOSED);

        $now = new \DateTimeImmutable();
        $ticket->setStatus(TicketStatus::CLOSED);
        $ticket->setClosedAt($now);
        $ticket->setUpdatedAt($now);

        $this->historyService->record(
            $ticket,
            TicketHistory::ACTION_CLOSED,
            $actor,
            'status',
            $previousStatus->value,
            TicketStatus::CLOSED->value,
        );

        $this->entityManager->flush();

        $this->messageBus->dispatch(new TicketClosedMessage(
            (int) $ticket->getId(),
            (int) $actor->getId(),
        ));

        return $ticket;
    }
}
