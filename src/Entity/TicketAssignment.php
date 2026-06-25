<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Doctrine\Orm\Filter\BooleanFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use App\Repository\TicketAssignmentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TicketAssignmentRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_AGENT')"),
        new Get(security: "is_granted('ROLE_AGENT')"),
    ],
    normalizationContext: ['groups' => ['assignment:read']],
    order: ['assignedAt' => 'DESC'],
)]
#[ApiFilter(SearchFilter::class, properties: ['ticket' => 'exact'])]
#[ApiFilter(BooleanFilter::class, properties: ['isCurrent'])]
class TicketAssignment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['assignment:read', 'ticket:detail'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Ticket::class, inversedBy: 'assignments')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ticket $ticket = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['assignment:read', 'ticket:detail'])]
    private ?User $assignedTo = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['assignment:read'])]
    private ?User $assignedBy = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['assignment:read'])]
    private ?string $reason = null;

    #[ORM\Column]
    #[Groups(['assignment:read', 'ticket:detail'])]
    private bool $isCurrent = true;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['assignment:read', 'ticket:detail'])]
    private ?\DateTimeImmutable $assignedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['assignment:read'])]
    private ?\DateTimeImmutable $unassignedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTicket(): ?Ticket
    {
        return $this->ticket;
    }

    public function setTicket(Ticket $ticket): static
    {
        $this->ticket = $ticket;

        return $this;
    }

    public function getAssignedTo(): ?User
    {
        return $this->assignedTo;
    }

    public function setAssignedTo(User $assignedTo): static
    {
        $this->assignedTo = $assignedTo;

        return $this;
    }

    public function getAssignedBy(): ?User
    {
        return $this->assignedBy;
    }

    public function setAssignedBy(User $assignedBy): static
    {
        $this->assignedBy = $assignedBy;

        return $this;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): static
    {
        $this->reason = $reason;

        return $this;
    }

    public function isCurrent(): bool
    {
        return $this->isCurrent;
    }

    public function setIsCurrent(bool $isCurrent): static
    {
        $this->isCurrent = $isCurrent;

        return $this;
    }

    public function getAssignedAt(): ?\DateTimeImmutable
    {
        return $this->assignedAt;
    }

    public function setAssignedAt(\DateTimeImmutable $assignedAt): static
    {
        $this->assignedAt = $assignedAt;

        return $this;
    }

    public function getUnassignedAt(): ?\DateTimeImmutable
    {
        return $this->unassignedAt;
    }

    public function setUnassignedAt(?\DateTimeImmutable $unassignedAt): static
    {
        $this->unassignedAt = $unassignedAt;

        return $this;
    }
}
