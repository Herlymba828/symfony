<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Domain\Ticket\SlaCalculator;
use App\Domain\Ticket\TicketReferenceGenerator;
use App\Entity\Ticket;
use App\Entity\TicketHistory;
use App\Entity\User;
use App\Enum\TicketStatus;
use App\Message\TicketCreatedMessage;
use App\Service\TicketHistoryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @implements ProcessorInterface<Ticket, Ticket>
 */
final class TicketCreationProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security,
        private TicketReferenceGenerator $referenceGenerator,
        private SlaCalculator $slaCalculator,
        private TicketHistoryService $historyService,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Ticket
    {
        if (!$data instanceof Ticket) {
            throw new BadRequestHttpException('Données ticket invalides.');
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedHttpException('Authentification requise.');
        }

        $tenant = $user->getTenant();
        if ($tenant === null) {
            throw new BadRequestHttpException('Aucun tenant associé à l\'utilisateur.');
        }

        $now = new \DateTimeImmutable();
        $data->setTenant($tenant);
        $data->setReporter($user);
        $data->setStatus(TicketStatus::OPEN);
        $data->setReference($this->referenceGenerator->generate($tenant));
        $data->setCreatedAt($now);
        $data->setUpdatedAt($now);

        $sla = $this->slaCalculator->resolveSlaForTicket($data);
        if ($sla !== null) {
            $data->setSla($sla);
            $data->setDueAt($this->slaCalculator->calculateDueAt($now, $sla));
        }

        $this->entityManager->persist($data);
        $this->historyService->record($data, TicketHistory::ACTION_CREATED, $user);
        $this->entityManager->flush();

        $this->messageBus->dispatch(new TicketCreatedMessage($data->getId()));

        return $data;
    }
}
