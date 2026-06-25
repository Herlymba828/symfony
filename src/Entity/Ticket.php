<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\DateFilter;
use ApiPlatform\Doctrine\Orm\Filter\OrderFilter;
use ApiPlatform\Doctrine\Orm\Filter\SearchFilter;
use ApiPlatform\Metadata\ApiFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Dto\AssignTicketInput;
use App\Dto\RejectTicketInput;
use App\Dto\ResolveTicketInput;
use App\Enum\TicketPriority;
use App\Enum\TicketStatus;
use App\Repository\TicketRepository;
use App\State\TicketAssignmentProcessor;
use App\State\TicketCloseProcessor;
use App\State\TicketCreationProcessor;
use App\State\TicketRejectProcessor;
use App\State\TicketResolutionProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TicketRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_ticket_tenant_reference', fields: ['tenant', 'reference'])]
#[ORM\Index(name: 'idx_ticket_tenant_status', columns: ['tenant_id', 'status'])]
#[ORM\Index(name: 'idx_ticket_assignee', columns: ['assignee_id'])]
#[ApiResource(
    operations: [
        new GetCollection(
            security: "is_granted('ROLE_USER')",
            normalizationContext: ['groups' => ['ticket:list']],
        ),
        new Get(
            security: "is_granted('VIEW', object)",
            normalizationContext: ['groups' => ['ticket:read', 'ticket:detail']],
        ),
        new Post(
            processor: TicketCreationProcessor::class,
            security: "is_granted('ROLE_USER')",
            denormalizationContext: ['groups' => ['ticket:create']],
            validationContext: ['groups' => ['ticket:create']],
        ),
        new Patch(
            security: "is_granted('EDIT', object)",
            denormalizationContext: ['groups' => ['ticket:update']],
        ),
        new Delete(security: "is_granted('ROLE_MANAGER')"),
        new Post(
            uriTemplate: '/tickets/{id}/assign',
            input: AssignTicketInput::class,
            processor: TicketAssignmentProcessor::class,
            read: true,
            security: "is_granted('ASSIGN', object)",
            name: 'ticket_assign',
        ),
        new Post(
            uriTemplate: '/tickets/{id}/resolve',
            input: ResolveTicketInput::class,
            processor: TicketResolutionProcessor::class,
            read: true,
            security: "is_granted('TRANSITION', object)",
            name: 'ticket_resolve',
        ),
        new Post(
            uriTemplate: '/tickets/{id}/close',
            processor: TicketCloseProcessor::class,
            read: true,
            security: "is_granted('CLOSE', object)",
            name: 'ticket_close',
        ),
        new Post(
            uriTemplate: '/tickets/{id}/reject',
            input: RejectTicketInput::class,
            processor: TicketRejectProcessor::class,
            read: true,
            security: "is_granted('ROLE_MANAGER')",
            name: 'ticket_reject',
        ),
    ],
    order: ['createdAt' => 'DESC'],
    paginationItemsPerPage: 30,
    paginationMaximumItemsPerPage: 100,
)]
#[ApiFilter(SearchFilter::class, properties: [
    'title' => 'partial',
    'reference' => 'exact',
    'status' => 'exact',
    'priority' => 'exact',
    'assignee.email' => 'partial',
    'reporter.email' => 'partial',
])]
#[ApiFilter(DateFilter::class, properties: ['createdAt', 'dueAt', 'resolvedAt', 'closedAt'])]
#[ApiFilter(OrderFilter::class, properties: ['createdAt', 'priority', 'dueAt', 'status', 'updatedAt'])]
class Ticket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail', 'comment:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 20)]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail'])]
    private ?string $reference = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(groups: ['ticket:create'])]
    #[Assert\Length(min: 3, max: 255, groups: ['ticket:create', 'ticket:update'])]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail', 'ticket:create', 'ticket:update'])]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(groups: ['ticket:create'])]
    #[Groups(['ticket:read', 'ticket:detail', 'ticket:create', 'ticket:update'])]
    private ?string $description = null;

    #[ORM\Column(type: 'string', enumType: TicketStatus::class)]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail'])]
    private TicketStatus $status = TicketStatus::OPEN;

    #[ORM\Column(type: 'string', enumType: TicketPriority::class)]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail', 'ticket:create', 'ticket:update'])]
    private TicketPriority $priority = TicketPriority::MEDIUM;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail'])]
    private ?User $reporter = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail'])]
    private ?User $assignee = null;

    #[ORM\ManyToOne(targetEntity: TicketCategory::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['ticket:read', 'ticket:detail', 'ticket:create', 'ticket:update'])]
    private ?TicketCategory $category = null;

    #[ORM\ManyToOne(targetEntity: Sla::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['ticket:read', 'ticket:detail'])]
    private ?Sla $sla = null;

    /** @var Collection<int, TicketTag> */
    #[ORM\ManyToMany(targetEntity: TicketTag::class, inversedBy: 'tickets')]
    #[Groups(['ticket:read', 'ticket:detail', 'ticket:create', 'ticket:update'])]
    private Collection $tags;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail'])]
    private ?\DateTimeImmutable $dueAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['ticket:read', 'ticket:detail'])]
    private ?\DateTimeImmutable $firstResponseAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['ticket:read', 'ticket:detail'])]
    private ?\DateTimeImmutable $resolvedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['ticket:read', 'ticket:detail'])]
    private ?\DateTimeImmutable $closedAt = null;

    #[ORM\Column]
    #[Groups(['ticket:read', 'ticket:detail'])]
    private bool $slaBreached = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['ticket:list', 'ticket:read', 'ticket:detail'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['ticket:read', 'ticket:detail'])]
    private ?\DateTimeImmutable $updatedAt = null;

    /** @var Collection<int, TicketComment> */
    #[ORM\OneToMany(mappedBy: 'ticket', targetEntity: TicketComment::class, orphanRemoval: true)]
    private Collection $comments;

    /** @var Collection<int, TicketAttachment> */
    #[ORM\OneToMany(mappedBy: 'ticket', targetEntity: TicketAttachment::class, orphanRemoval: true)]
    #[Groups(['ticket:detail'])]
    private Collection $attachments;

    /** @var Collection<int, TicketHistory> */
    #[ORM\OneToMany(mappedBy: 'ticket', targetEntity: TicketHistory::class, orphanRemoval: true)]
    #[Groups(['ticket:detail'])]
    private Collection $historyEntries;

    /** @var Collection<int, TicketAssignment> */
    #[ORM\OneToMany(mappedBy: 'ticket', targetEntity: TicketAssignment::class, orphanRemoval: true)]
    #[Groups(['ticket:detail'])]
    private Collection $assignments;

    public function __construct()
    {
        $this->tags = new ArrayCollection();
        $this->comments = new ArrayCollection();
        $this->attachments = new ArrayCollection();
        $this->historyEntries = new ArrayCollection();
        $this->assignments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function setTenant(Tenant $tenant): static
    {
        $this->tenant = $tenant;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getStatus(): TicketStatus
    {
        return $this->status;
    }

    public function setStatus(TicketStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getPriority(): TicketPriority
    {
        return $this->priority;
    }

    public function setPriority(TicketPriority $priority): static
    {
        $this->priority = $priority;

        return $this;
    }

    public function getReporter(): ?User
    {
        return $this->reporter;
    }

    public function setReporter(User $reporter): static
    {
        $this->reporter = $reporter;

        return $this;
    }

    public function getAssignee(): ?User
    {
        return $this->assignee;
    }

    public function setAssignee(?User $assignee): static
    {
        $this->assignee = $assignee;

        return $this;
    }

    public function getCategory(): ?TicketCategory
    {
        return $this->category;
    }

    public function setCategory(?TicketCategory $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getSla(): ?Sla
    {
        return $this->sla;
    }

    public function setSla(?Sla $sla): static
    {
        $this->sla = $sla;

        return $this;
    }

    /** @return Collection<int, TicketTag> */
    public function getTags(): Collection
    {
        return $this->tags;
    }

    public function addTag(TicketTag $tag): static
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
        }

        return $this;
    }

    public function removeTag(TicketTag $tag): static
    {
        $this->tags->removeElement($tag);

        return $this;
    }

    public function getDueAt(): ?\DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function setDueAt(?\DateTimeImmutable $dueAt): static
    {
        $this->dueAt = $dueAt;

        return $this;
    }

    public function getFirstResponseAt(): ?\DateTimeImmutable
    {
        return $this->firstResponseAt;
    }

    public function setFirstResponseAt(?\DateTimeImmutable $firstResponseAt): static
    {
        $this->firstResponseAt = $firstResponseAt;

        return $this;
    }

    public function getResolvedAt(): ?\DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function setResolvedAt(?\DateTimeImmutable $resolvedAt): static
    {
        $this->resolvedAt = $resolvedAt;

        return $this;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function setClosedAt(?\DateTimeImmutable $closedAt): static
    {
        $this->closedAt = $closedAt;

        return $this;
    }

    public function isSlaBreached(): bool
    {
        return $this->slaBreached;
    }

    public function setSlaBreached(bool $slaBreached): static
    {
        $this->slaBreached = $slaBreached;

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    /** @return Collection<int, TicketComment> */
    public function getComments(): Collection
    {
        return $this->comments;
    }

    /** @return Collection<int, TicketAttachment> */
    public function getAttachments(): Collection
    {
        return $this->attachments;
    }

    /** @return Collection<int, TicketHistory> */
    public function getHistoryEntries(): Collection
    {
        return $this->historyEntries;
    }

    /** @return Collection<int, TicketAssignment> */
    public function getAssignments(): Collection
    {
        return $this->assignments;
    }
}
