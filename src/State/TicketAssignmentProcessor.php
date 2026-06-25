<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Domain\Ticket\TicketStatusTransitionService;
use App\Dto\AssignTicketInput;
use App\Entity\Ticket;
use App\Entity\TicketAssignment;
use App\Entity\TicketHistory;
use App\Entity\User;
use App\Enum\TicketStatus;
use App\Message\TicketAssignedMessage;
use App\Repository\TicketAssignmentRepository;
use App\Repository\TicketRepository;
use App\Service\TicketHistoryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @implements ProcessorInterface<AssignTicketInput, Ticket>
 */
final class TicketAssignmentProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private TicketRepository $ticketRepository,
        private TicketAssignmentRepository $assignmentRepository,
        private TicketStatusTransitionService $transitionService,
        private TicketHistoryService $historyService,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Ticket
    {
        if (!$data instanceof AssignTicketInput) {
            throw new BadRequestHttpException('Données d\'assignation invalides.');
        }

        $ticket = $context['previous_data'] ?? null;
        if (!$ticket instanceof Ticket) {
            $ticketId = (int) ($uriVariables['id'] ?? 0);
            $ticket = $this->ticketRepository->find($ticketId);
        }

        if (!$ticket instanceof Ticket) {
            throw new NotFoundHttpException('Ticket introuvable.');
        }

        if ($ticket->getStatus()->isReadOnly()) {
            throw new BadRequestHttpException('Ce ticket est en lecture seule.');
        }

        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new BadRequestHttpException('Utilisateur non authentifié.');
        }

        $tenant = $ticket->getTenant();
        if ($tenant === null || $data->assigneeId === null) {
            throw new BadRequestHttpException('Assignation invalide.');
        }

        $agent = $this->ticketRepository->findAgentForAssignment($data->assigneeId, $tenant);
        if (!$agent instanceof User || !$agent->hasAgentRole()) {
            throw new BadRequestHttpException('Agent invalide ou inactif.');
        }

        $previousStatus = $ticket->getStatus();
        if ($previousStatus === TicketStatus::OPEN) {
            $this->transitionService->assertCanTransition($previousStatus, TicketStatus::ASSIGNED);
            $ticket->setStatus(TicketStatus::ASSIGNED);
        }

        $this->assignmentRepository->deactivateCurrentForTicket((int) $ticket->getId());

        $assignment = new TicketAssignment();
        $assignment->setTicket($ticket);
        $assignment->setAssignedTo($agent);
        $assignment->setAssignedBy($actor);
        $assignment->setReason($data->reason);
        $assignment->setIsCurrent(true);
        $assignment->setAssignedAt(new \DateTimeImmutable());

        $ticket->setAssignee($agent);
        $ticket->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($assignment);
        $this->historyService->record(
            $ticket,
            TicketHistory::ACTION_ASSIGNED,
            $actor,
            'assignee',
            $ticket->getAssignee()?->getId(),
            $agent->getId(),
            ['reason' => $data->reason],
        );

        if ($previousStatus !== $ticket->getStatus()) {
            $this->historyService->record(
                $ticket,
                TicketHistory::ACTION_STATUS_CHANGED,
                $actor,
                'status',
                $previousStatus->value,
                $ticket->getStatus()->value,
            );
        }

        $this->entityManager->flush();
        $this->messageBus->dispatch(new TicketAssignedMessage((int) $ticket->getId(), (int) $agent->getId()));

        return $ticket;
    }
}
