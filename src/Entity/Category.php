<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    normalizationContext: ['groups' => ['category:read', 'category:list']],
    denormalizationContext: ['groups' => ['category:create', 'category:update']],
    order: ['position' => 'ASC', 'name' => 'ASC']
)]

/**
 * Entité représentant une catégorie de produits.
 *
 * Une catégorie regroupe des produits sous un même libelé. Elle dispose
 * d'un slug unique utilisé dans les URLs, d'une couleur hexadécimale et
 * d'une icône Bootstrap Icons pour l'affichage visuel.
 *
 * La suppression d'une catégorie est bloquée au niveau applicatif si elle
 * contient des produits (voir CategoryController). La relation OneToMany
 * avec Product utilise onDelete='SET NULL' (la FK devient null côté produit).
 *
 * Les méthodes getProductsCount(), getActiveProductsCount() et getTotalValue()
 * calculent des agrégats directement depuis la collection Doctrine en mémoire.
 */
#[ORM\Entity(repositoryClass: CategoryRepository::class)]
#[UniqueEntity(fields: ['slug'], message: 'Ce slug est déjà utilisé')]
class Category
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['category:read', 'category:list'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom est requis')]
    #[Assert\Length(
        min: 2,
        max: 255,
        minMessage: 'Le nom doit faire au moins {{ limit }} caractères',
        maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères'
    )]
    #[Groups(['category:read', 'category:list', 'category:create', 'category:update'])]
    private ?string $name = null;

    #[ORM\Column(length: 255, unique: true)]
    #[Assert\NotBlank(message: 'Le slug est requis')]
    #[Assert\Regex(
        pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
        message: 'Le slug doit contenir uniquement des lettres minuscules, des chiffres et des tirets simples'
    )]
    #[Groups(['category:read', 'category:list', 'category:create', 'category:update'])]
    private ?string $slug = null;

    #[ORM\Column(type: 'text', nullable: true)]
    #[Groups(['category:read', 'category:list', 'category:create', 'category:update'])]
    private ?string $description = null;

    #[ORM\Column(length: 7, nullable: true)]
    #[Assert\Regex(
        pattern: '/^#[0-9A-Fa-f]{6}$/',
        message: 'Le code couleur doit être au format hexadécimal (#RRGGBB)'
    )]
    #[Groups(['category:read', 'category:list', 'category:create', 'category:update'])]
    private ?string $color = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Length(max: 50, maxMessage: 'L\'icône ne peut pas dépasser {{ limit }} caractères')]
    #[Groups(['category:read', 'category:list', 'category:create', 'category:update'])]
    private ?string $icon = null;

    #[ORM\Column]
    #[Groups(['category:read', 'category:list', 'category:create', 'category:update'])]
    private bool $active = true;

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'La position ne peut pas être négative')]
    #[Groups(['category:read', 'category:list', 'category:create', 'category:update'])]
    private int $position = 0;

    /**
     * @var Collection<int, Product>
     */
    #[ORM\OneToMany(targetEntity: Product::class, mappedBy: 'category')]
    private Collection $products;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * Initialise la collection de produits et les timestamps à la création.
     */
    public function __construct()
    {
        $this->products  = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * Représentation textuelle : retourne le nom de la catégorie.
     *
     * @return string Nom ou chaîne vide si non renseigné
     */
    public function __toString(): string
    {
        return $this->name ?? '';
    }

    /** @return int|null Identifiant auto-incrémenté */
    public function getId(): ?int { return $this->id; }

    /** @return string|null Nom de la catégorie */
    public function getName(): ?string { return $this->name; }

    /** @param string $name Nom de la catégorie */
    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    /** @return string|null Slug unique utilisé dans les URLs */
    public function getSlug(): ?string { return $this->slug; }

    /** @param string $slug Slug généré depuis le nom (unique en base) */
    public function setSlug(string $slug): static
    {
        $this->slug = $slug;
        return $this;
    }

    /** @return string|null Description longue de la catégorie */
    public function getDescription(): ?string { return $this->description; }

    /** @param string|null $description Description optionnelle */
    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    /** @return string|null Couleur hexadécimale (#RRGGBB) pour l'affichage visuel */
    public function getColor(): ?string { return $this->color; }

    /** @param string|null $color Code couleur au format #RRGGBB */
    public function setColor(?string $color): static
    {
        $this->color = $color;
        return $this;
    }

    /** @return string|null Classe d'icône Bootstrap Icons (ex: 'bi-laptop') */
    public function getIcon(): ?string { return $this->icon; }

    /** @param string|null $icon Classe Bootstrap Icons */
    public function setIcon(?string $icon): static
    {
        $this->icon = $icon;
        return $this;
    }

    /** @return bool true si la catégorie est active et visible (défaut : true) */
    public function isActive(): bool { return $this->active; }

    /** @param bool $active true pour activer, false pour masquer */
    public function setActive(bool $active): static
    {
        $this->active = $active;
        return $this;
    }

    /** @return int Ordre d'affichage (plus petit = affiché en premier) */
    public function getPosition(): int { return $this->position; }

    /** @param int $position Ordre d'affichage (0 par défaut) */
    public function setPosition(int $position): static
    {
        $this->position = $position;
        return $this;
    }

    /**
     * Retourne tous les produits associés à cette catégorie.
     *
     * @return Collection<int, Product>
     */
    public function getProducts(): Collection
    {
        return $this->products;
    }

    /**
     * Associe un produit à cette catégorie (synchronise la relation inverse).
     *
     * @param Product $product Produit à ajouter
     * @return static
     */
    public function addProduct(Product $product): static
    {
        if (!$this->products->contains($product)) {
            $this->products->add($product);
            $product->setCategory($this);
        }
        return $this;
    }

    /**
     * Désasssocie un produit (met la FK category à null côté produit).
     *
     * @param Product $product Produit à retirer
     * @return static
     */
    public function removeProduct(Product $product): static
    {
        if ($this->products->removeElement($product)) {
            if ($product->getCategory() === $this) {
                $product->setCategory(null);
            }
        }
        return $this;
    }

    /**
     * Retourne le nombre total de produits dans cette catégorie.
     *
     * @return int Nombre de produits (actifs ou non)
     */
    public function getProductsCount(): int
    {
        return $this->products->count();
    }

    /**
     * Retourne le nombre de produits ayant un stock > 0.
     *
     * @return int Nombre de produits en stock
     */
    public function getActiveProductsCount(): int
    {
        return $this->products->filter(fn(Product $p) => $p->getQuantity() > 0)->count();
    }

    /**
     * Calcule la valeur totale du stock de la catégorie (prix × quantité).
     *
     * @return float Valeur totale en euros
     */
    public function getTotalValue(): float
    {
        $total = 0;
        foreach ($this->products as $product) {
            $total += (float) $product->getPrice() * $product->getQuantity();
        }
        return $total;
    }

    /** @return \DateTimeImmutable|null Date de création */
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
}