<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Entité utilisateur de l'application.
 *
 * Implémente UserInterface et PasswordAuthenticatedUserInterface pour
 * l'intégration avec le système de sécurité Symfony.
 *
 * L'email sert d'identifiant unique (contrainte UNIQ_IDENTIFIER_EMAIL).
 * Le rôle ROLE_USER est garanti à tous les utilisateurs via getRoles().
 *
 * La méthode __serialize() surcharge la sérialisation de session Symfony :
 * elle remplace le hash de mot de passe par son CRC32C pour éviter de
 * stocker un hash bcrypt/argon2 complet en session (sécurité + performance).
 *
 * eraseCredentials() est déprécié depuis Symfony 7 et doit être supprimé
 * lors du passage à Symfony 8.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['stock:read', 'ticket:list', 'ticket:read', 'ticket:detail', 'comment:read', 'assignment:read', 'user:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Groups(['stock:read', 'ticket:list', 'ticket:read', 'ticket:detail', 'comment:read', 'assignment:read', 'user:read'])]
    private ?string $email = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class, inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Tenant $tenant = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['ticket:read', 'ticket:detail', 'user:read'])]
    private ?string $firstName = null;

    #[ORM\Column(length: 100, nullable: true)]
    #[Groups(['ticket:read', 'ticket:detail', 'user:read'])]
    private ?string $lastName = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $department = null;

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $resetToken = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $resetTokenExpiresAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Groups(['ticket:read', 'ticket:detail', 'user:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['ticket:read', 'ticket:detail', 'user:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /** @return int|null Identifiant auto-incrémenté */
    #[Groups(['ticket:read', 'ticket:detail', 'user:read'])]
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTenant(): ?Tenant
    {
        return $this->tenant;
    }

    public function setTenant(?Tenant $tenant): static
    {
        $this->tenant = $tenant;

        return $this;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    #[Groups(['stock:read', 'ticket:read', 'ticket:detail', 'user:read'])]
    public function getFullName(): string
    {
        return trim(($this->firstName ?? '') . ' ' . ($this->lastName ?? '')) ?: $this->email ?? '';
    }

    #[Groups(['ticket:read', 'ticket:detail', 'user:read', 'conversation:read'])]
    public function getInitials(): string
    {
        $firstName = $this->firstName ?? '';
        $lastName = $this->lastName ?? '';

        $initials = '';
        if ($firstName) {
            $initials .= strtoupper(substr($firstName, 0, 1));
        }
        if ($lastName) {
            $initials .= strtoupper(substr($lastName, 0, 1));
        }

        return $initials ?: strtoupper(substr($this->email ?? '?', 0, 1));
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

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function setDepartment(?string $department): static
    {
        $this->department = $department;

        return $this;
    }

    public function hasAgentRole(): bool
    {
        $roles = $this->getRoles();

        return \in_array('ROLE_AGENT', $roles, true)
            || \in_array('ROLE_SUPPORT', $roles, true)
            || \in_array('ROLE_MANAGER', $roles, true)
            || \in_array('ROLE_ADMIN', $roles, true);
    }

    /** @return string|null Adresse email (identifiant de connexion) */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /** @param string $email Adresse email unique */
    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;
    }

    /**
     * Retourne l'identifiant visuel de l'utilisateur pour Symfony Security.
     *
     * Utilisé par le pare-feu pour identifier l'utilisateur dans la session.
     *
     * @see UserInterface
     * @return string Adresse email
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * Retourne les rôles de l'utilisateur.
     *
     * ROLE_USER est toujours inclus, même si le tableau est vide en base.
     * array_unique() évite les doublons si ROLE_USER était déjà présent.
     *
     * @see UserInterface
     * @return list<string> Liste de rôles uniques
     */
    public function getRoles(): array
    {
        $roles   = $this->roles;
        $roles[] = 'ROLE_USER'; // garanti à tous les utilisateurs
        return array_unique($roles);
    }

    /**
     * @param list<string> $roles Liste de rôles à assigner
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;
        return $this;
    }

    /**
     * Retourne le mot de passe haché (bcrypt ou argon2).
     *
     * @see PasswordAuthenticatedUserInterface
     * @return string|null Hash du mot de passe
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    /** @param string $password Hash du mot de passe (utiliser UserPasswordHasherInterface) */
    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    public function getResetToken(): ?string
    {
        return $this->resetToken;
    }

    public function setResetToken(?string $resetToken): static
    {
        $this->resetToken = $resetToken;
        return $this;
    }

    public function getResetTokenExpiresAt(): ?\DateTimeImmutable
    {
        return $this->resetTokenExpiresAt;
    }

    public function setResetTokenExpiresAt(?\DateTimeImmutable $resetTokenExpiresAt): static
    {
        $this->resetTokenExpiresAt = $resetTokenExpiresAt;
        return $this;
    }

    public function isResetTokenValid(): bool
    {
        return $this->resetToken !== null &&
               $this->resetTokenExpiresAt !== null &&
               $this->resetTokenExpiresAt > new \DateTimeImmutable();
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

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    /**
     * Surcharge la sérialisation de session pour ne pas stocker le hash complet.
     *
     * Remplace le champ password par son CRC32C, ce qui est suffisant pour
     * invalider la session si le mot de passe change, sans exposer le hash
     * complet bcrypt/argon2 dans la session PHP.
     *
     * @return array Tableau sérialisé avec password remplacé par CRC32C
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        // Remplace le hash par son CRC32C pour réduire la taille et améliorer la sécurité de session
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);
        return $data;
    }

    /**
     * @deprecated Méthode dépréciée depuis Symfony 7, à supprimer pour Symfony 8.
     *
     * @see UserInterface
     */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }
}
