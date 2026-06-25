<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Enum\TicketPriority;
use App\Repository\SlaRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SlaRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_sla_tenant_priority', fields: ['tenant', 'priority'])]
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_MANAGER')"),
        new Get(security: "is_granted('ROLE_MANAGER')"),
        new Post(security: "is_granted('ROLE_ADMIN')"),
        new Patch(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    normalizationContext: ['groups' => ['sla:read']],
    denormalizationContext: ['groups' => ['sla:write']],
    order: ['priority' => 'ASC'],
)]
class Sla
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['sla:read', 'ticket:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Groups(['sla:read', 'sla:write', 'ticket:read'])]
    private ?string $name = null;

    #[ORM\Column(type: 'string', enumType: TicketPriority::class)]
    #[Groups(['sla:read', 'sla:write', 'ticket:read'])]
    private TicketPriority $priority = TicketPriority::MEDIUM;

    #[ORM\Column]
    #[Assert\Positive]
    #[Groups(['sla:read', 'sla:write'])]
    private int $responseTimeMinutes = 240;

    #[ORM\Column]
    #[Assert\Positive]
    #[Groups(['sla:read', 'sla:write'])]
    private int $resolutionTimeMinutes = 2880;

    #[ORM\Column]
    #[Groups(['sla:read', 'sla:write'])]
    private bool $businessHoursOnly = true;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['sla:read', 'sla:write'])]
    private ?string $escalationEmail = null;

    #[ORM\Column]
    #[Groups(['sla:read', 'sla:write'])]
    private bool $isDefault = true;

    #[ORM\Column]
    #[Groups(['sla:read', 'sla:write'])]
    private bool $isActive = true;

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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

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

    public function getResponseTimeMinutes(): int
    {
        return $this->responseTimeMinutes;
    }

    public function setResponseTimeMinutes(int $responseTimeMinutes): static
    {
        $this->responseTimeMinutes = $responseTimeMinutes;

        return $this;
    }

    public function getResolutionTimeMinutes(): int
    {
        return $this->resolutionTimeMinutes;
    }

    public function setResolutionTimeMinutes(int $resolutionTimeMinutes): static
    {
        $this->resolutionTimeMinutes = $resolutionTimeMinutes;

        return $this;
    }

    public function isBusinessHoursOnly(): bool
    {
        return $this->businessHoursOnly;
    }

    public function setBusinessHoursOnly(bool $businessHoursOnly): static
    {
        $this->businessHoursOnly = $businessHoursOnly;

        return $this;
    }

    public function getEscalationEmail(): ?string
    {
        return $this->escalationEmail;
    }

    public function setEscalationEmail(?string $escalationEmail): static
    {
        $this->escalationEmail = $escalationEmail;

        return $this;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): static
    {
        $this->isDefault = $isDefault;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }
}
