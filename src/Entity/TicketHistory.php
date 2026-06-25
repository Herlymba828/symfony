<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use App\Repository\TicketHistoryRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TicketHistoryRepository::class)]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_AGENT')"),
        new Get(security: "is_granted('ROLE_AGENT')"),
    ],
    normalizationContext: ['groups' => ['history:read']],
    order: ['createdAt' => 'DESC'],
)]
#[ApiFilter(SearchFilter::class, properties: ['ticket' => 'exact', 'action' => 'exact'])]
class TicketHistory
{
    public const ACTION_CREATED = 'CREATED';
    public const ACTION_STATUS_CHANGED = 'STATUS_CHANGED';
    public const ACTION_ASSIGNED = 'ASSIGNED';
    public const ACTION_PRIORITY_CHANGED = 'PRIORITY_CHANGED';
    public const ACTION_COMMENT_ADDED = 'COMMENT_ADDED';
    public const ACTION_RESOLVED = 'RESOLVED';
    public const ACTION_CLOSED = 'CLOSED';
    public const ACTION_REJECTED = 'REJECTED';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['history:read', 'ticket:detail'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Ticket::class, inversedBy: 'historyEntries')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ticket $ticket = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['history:read', 'ticket:detail'])]
    private ?User $actor = null;

    #[ORM\Column(length: 50)]
    #[Groups(['history:read', 'ticket:detail'])]
    private ?string $action = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['history:read'])]
    private ?string $fieldName = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['history:read', 'ticket:detail'])]
    private ?array $oldValue = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['history:read', 'ticket:detail'])]
    private ?array $newValue = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups(['history:read'])]
    private ?array $metadata = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['history:read', 'ticket:detail'])]
    private ?\DateTimeImmutable $createdAt = null;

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

    public function getActor(): ?User
    {
        return $this->actor;
    }

    public function setActor(?User $actor): static
    {
        $this->actor = $actor;

        return $this;
    }

    public function getAction(): ?string
    {
        return $this->action;
    }

    public function setAction(string $action): static
    {
        $this->action = $action;

        return $this;
    }

    public function getFieldName(): ?string
    {
        return $this->fieldName;
    }

    public function setFieldName(?string $fieldName): static
    {
        $this->fieldName = $fieldName;

        return $this;
    }

    public function getOldValue(): ?array
    {
        return $this->oldValue;
    }

    public function setOldValue(?array $oldValue): static
    {
        $this->oldValue = $oldValue;

        return $this;
    }

    public function getNewValue(): ?array
    {
        return $this->newValue;
    }

    public function setNewValue(?array $newValue): static
    {
        $this->newValue = $newValue;

        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): static
    {
        $this->metadata = $metadata;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}
