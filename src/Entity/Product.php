<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product:read', 'product:detail', 'stock:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom du produit est obligatoire')]
    #[Assert\Length(min: 2, max: 255, minMessage: 'Le nom doit comporter au moins {{ limit }} caractères', maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères')]
    #[Groups(['product:read', 'product:detail', 'product:write', 'stock:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'La marque ne peut pas dépasser {{ limit }} caractères')]
    #[Groups(['product:read', 'product:detail', 'product:write'])]
    private ?string $brand = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'Le modèle ne peut pas dépasser {{ limit }} caractères')]
    #[Groups(['product:read', 'product:detail', 'product:write'])]
    private ?string $model = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description du produit est obligatoire')]
    #[Groups(['product:read', 'product:detail', 'product:write'])]
    private ?string $description = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank(message: 'Le prix du produit est obligatoire')]
    #[Assert\Positive(message: 'Le prix doit être positif')]
    #[Groups(['product:read', 'product:detail', 'product:write'])]
    private ?string $price = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: 'La quantité du produit est obligatoire')]
    #[Assert\PositiveOrZero(message: 'La quantité ne peut pas être négative')]
    #[Groups(['product:read', 'product:detail', 'product:write'])]
    private ?int $quantity = null;

    #[ORM\Column]
    #[Groups(['product:read', 'product:detail'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    #[Groups(['product:read', 'product:detail'])]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['product:read', 'product:detail'])]
    private ?string $imageFilename = null;

    #[ORM\ManyToOne(targetEntity: Category::class, inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    #[Groups(['product:read', 'product:detail'])]
    private ?Category $category = null;

    #[ORM\ManyToOne(targetEntity: Tenant::class)]
    #[ORM\JoinColumn(nullable: true)]
    #[Groups(['product:read', 'product:detail'])]
    private ?Tenant $tenant = null;

    /** @return int|null Identifiant auto-incrémenté */
    public function getId(): ?int { return $this->id; }

    /** @return string|null Nom commercial du produit */
    public function getName(): ?string { return $this->name; }

    /** @param string $name Nom du produit */
    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    /** @return string|null Marque du produit (optionnelle) */
    public function getBrand(): ?string { return $this->brand; }

    /** @param string|null $brand Marque ou null */
    public function setBrand(?string $brand): static
    {
        $this->brand = $brand;
        return $this;
    }

    /** @return string|null Référence / modèle du produit (optionnel) */
    public function getModel(): ?string { return $this->model; }

    /** @param string|null $model Référence ou null */
    public function setModel(?string $model): static
    {
        $this->model = $model;
        return $this;
    }

    /** @return string|null Description longue du produit */
    public function getDescription(): ?string { return $this->description; }

    /** @param string $description Description longue */
    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    /**
     * Retourne le prix en tant que string (type DECIMAL Doctrine).
     *
     * Convertir en float pour les calculs : (float) $product->getPrice().
     *
     * @return string|null Prix au format décimal (ex: '199.99')
     */
    public function getPrice(): ?string { return $this->price; }

    /** @param string $price Prix en décimal (ex: '199.99') */
    public function setPrice(string $price): static
    {
        $this->price = $price;
        return $this;
    }

    /** @return int|null Quantité disponible en stock (0 = rupture) */
    public function getQuantity(): ?int { return $this->quantity; }

    /** @param int $quantity Nouvelle quantité en stock */
    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;
        return $this;
    }

    /** @return \DateTimeImmutable|null Date de création du produit */
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    /** @param \DateTimeImmutable $createdAt Date de création */
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /** @return \DateTimeImmutable|null Date de dernière modification */
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }

    /** @param \DateTimeImmutable $updatedAt Date de dernière modification */
    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    /** @return string|null Nom de fichier de l'image (stocke dans public/uploads/products/) */
    public function getImageFilename(): ?string { return $this->imageFilename; }

    /** @param string|null $imageFilename Nom de fichier ou null si pas d'image */
    public function setImageFilename(?string $imageFilename): static
    {
        $this->imageFilename = $imageFilename;
        return $this;
    }

    /** @return Category|null Catégorie associée (null si non catégorisé ou catégorie supprimée) */
    public function getCategory(): ?Category { return $this->category; }

    /** @param Category|null $category Catégorie ou null */
    public function setCategory(?Category $category): static
    {
        $this->category = $category;
        return $this;
    }

    /** @return Tenant|null Tenant associé */
    public function getTenant(): ?Tenant { return $this->tenant; }

    /** @param Tenant|null $tenant Tenant ou null */
    public function setTenant(?Tenant $tenant): static
    {
        $this->tenant = $tenant;
        return $this;
    }
}
