<?php

namespace App\Entity;

use App\Repository\AuditLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité de journal d'audit.
 *
 * Enregistre toutes les actions significatives effectuées dans l'application
 * (CRUD, authentification, import/export). Chaque ligne est immuable après
 * création : createdAt est initialisé dans le constructeur et ne change pas.
 *
 * Le champ changes stocke un diff JSON avant/après pour les actions UPDATE.
 * Les champs userId et userEmail capturent l'identité de l'auteur même si
 * le compte est supprimé ultérieurement.
 */
#[ORM\Entity(repositoryClass: AuditLogRepository::class)]
#[ORM\HasLifecycleCallbacks]
class AuditLog
{
    /** Action de création d'une entité */
    public const ACTION_CREATE = 'create';
    /** Action de mise à jour d'une entité */
    public const ACTION_UPDATE = 'update';
    /** Action de suppression d'une entité */
    public const ACTION_DELETE = 'delete';
    /** Action de consultation (lecture) */
    public const ACTION_READ   = 'read';
    /** Connexion utilisateur */
    public const ACTION_LOGIN  = 'login';
    /** Déconnexion utilisateur */
    public const ACTION_LOGOUT = 'logout';
    /** Export de données (CSV, PDF) */
    public const ACTION_EXPORT = 'export';
    /** Import de données */
    public const ACTION_IMPORT = 'import';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $action = null;

    #[ORM\Column(length: 255)]
    private ?string $entityType = null;

    #[ORM\Column(nullable: true)]
    private ?int $entityId = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $changes = null;

    #[ORM\Column(length: 255)]
    private ?string $userId = null;

    #[ORM\Column(length: 255)]
    private ?string $userEmail = null;

    #[ORM\Column(length: 45)]
    private ?string $ipAddress = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * Initialise createdAt à la date courante à la création de l'instance.
     */
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /** @return int|null Identifiant auto-incrémenté */
    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return string|null Type d'action (une des constantes ACTION_*) */
    public function getAction(): ?string
    {
        return $this->action;
    }

    /** @param string $action Type d'action (utiliser les constantes ACTION_*) */
    public function setAction(string $action): static
    {
        $this->action = $action;
        return $this;
    }

    /** @return string|null Nom court de l'entité concernée (ex: 'Product', 'User') */
    public function getEntityType(): ?string
    {
        return $this->entityType;
    }

    /** @param string $entityType Nom court de l'entité */
    public function setEntityType(string $entityType): static
    {
        $this->entityType = $entityType;
        return $this;
    }

    /** @return int|null Identifiant de l'entité concernée (null pour login/logout) */
    public function getEntityId(): ?int
    {
        return $this->entityId;
    }

    /** @param int|null $entityId Identifiant de l'entité */
    public function setEntityId(?int $entityId): static
    {
        $this->entityId = $entityId;
        return $this;
    }

    /** @return string|null Diff JSON avant/après pour les actions UPDATE (null sinon) */
    public function getChanges(): ?string
    {
        return $this->changes;
    }

    /** @param string|null $changes Diff JSON sérialisé */
    public function setChanges(?string $changes): static
    {
        $this->changes = $changes;
        return $this;
    }

    /** @return string|null Identifiant de l'utilisateur (conservé même après suppression du compte) */
    public function getUserId(): ?string
    {
        return $this->userId;
    }

    /** @param string $userId Identifiant de l'utilisateur (string pour supporter 'anonymous') */
    public function setUserId(string $userId): static
    {
        $this->userId = $userId;
        return $this;
    }

    /** @return string|null Email de l'utilisateur au moment de l'action */
    public function getUserEmail(): ?string
    {
        return $this->userEmail;
    }

    /** @param string $userEmail Email capturé à l'instant de l'action */
    public function setUserEmail(string $userEmail): static
    {
        $this->userEmail = $userEmail;
        return $this;
    }

    /** @return string|null Adresse IP de la requête (IPv4 ou IPv6, max 45 car.) */
    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    /** @param string $ipAddress Adresse IP (IPv4 ou IPv6) */
    public function setIpAddress(string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;
        return $this;
    }

    /** @return string|null User-Agent du navigateur (null si non disponible) */
    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    /** @param string|null $userAgent Chaîne User-Agent du navigateur */
    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;
        return $this;
    }

    /** @return \DateTimeImmutable|null Date de création du log (immuable après création) */
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @param \DateTimeImmutable $createdAt Date de création (ne devrait pas être modifiée) */
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }
}
