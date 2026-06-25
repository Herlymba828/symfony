<?php

namespace App\Entity;

use App\Repository\StockMovementRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * Entité représentant un mouvement de stock.
 *
 * Chaque modification de quantité d'un produit est enregistrée comme
 * un mouvement immuable (lignes de journal). Cela permet de retracer
 * l'historique complet du stock d'un produit.
 *
 * Trois champs complémentaires capturent l'état du stock :
 *   - quantity         : delta du mouvement (positif ou négatif selon le type)
 *   - previousQuantity : stock avant le mouvement
 *   - newQuantity      : stock après le mouvement
 *
 * Un index sur created_at (é idx_stock_movement_created) accélère les
 * requêtes d'historique triées par date.
 *
 * La relation ManyToOne vers Product utilise onDelete='CASCADE' :
 * si le produit est supprimé, tous ses mouvements sont supprimés.
 */
#[ORM\Entity(repositoryClass: StockMovementRepository::class)]
#[ORM\Index(columns: ['created_at'], name: 'idx_stock_movement_created')]
class StockMovement
{
    /** Entrée de stock (approvisionnement, réception de commande) */
    public const TYPE_IN         = 'IN';
    /** Sortie de stock (vente, consommation) */
    public const TYPE_OUT        = 'OUT';
    /** Ajustement manuel du stock (inventaire, correction) */
    public const TYPE_ADJUSTMENT = 'ADJUSTMENT';
    /** Retour produit (retour client, retour fournisseur) */
    public const TYPE_RETURN     = 'RETURN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['stock:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['stock:read'])]
    private ?Product $product = null;

    #[ORM\Column(length: 20)]
    #[Groups(['stock:read'])]
    private ?string $type = null;

    #[ORM\Column]
    #[Groups(['stock:read'])]
    private ?int $quantity = null;

    #[ORM\Column]
    private ?int $previousQuantity = null;

    #[ORM\Column]
    private ?int $newQuantity = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reason = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['stock:read'])]
    private ?User $user = null;

    #[ORM\Column]
    #[Groups(['stock:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    /** Initialise createdAt à la date courante à la création. */
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /** @return int|null Identifiant auto-incrémenté */
    public function getId(): ?int { return $this->id; }

    /** @return Product|null Produit concerné par le mouvement */
    public function getProduct(): ?Product { return $this->product; }

    /** @param Product|null $product Produit associé (non null en pratique) */
    public function setProduct(?Product $product): static
    {
        $this->product = $product;
        return $this;
    }

    /** @return string|null Type de mouvement (utiliser les constantes TYPE_*) */
    public function getType(): ?string { return $this->type; }

    /** @param string $type Type de mouvement (IN, OUT, ADJUSTMENT, RETURN) */
    public function setType(string $type): static
    {
        $this->type = $type;
        return $this;
    }

    /**
     * Retourne le delta de quantité du mouvement.
     *
     * Pour les entrées et retours : valeur positive.
     * Pour les sorties : valeur positive représentant la quantité retirée.
     *
     * @return int|null Delta de quantité
     */
    public function getQuantity(): ?int { return $this->quantity; }

    /** @param int $quantity Delta de quantité */
    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;
        return $this;
    }

    /** @return int|null Quantité en stock avant ce mouvement */
    public function getPreviousQuantity(): ?int { return $this->previousQuantity; }

    /** @param int $previousQuantity Stock avant le mouvement */
    public function setPreviousQuantity(int $previousQuantity): static
    {
        $this->previousQuantity = $previousQuantity;
        return $this;
    }

    /** @return int|null Quantité en stock après ce mouvement */
    public function getNewQuantity(): ?int { return $this->newQuantity; }

    /** @param int $newQuantity Stock après le mouvement */
    public function setNewQuantity(int $newQuantity): static
    {
        $this->newQuantity = $newQuantity;
        return $this;
    }

    /** @return string|null Motif ou commentaire du mouvement (libre) */
    public function getReason(): ?string { return $this->reason; }

    /** @param string|null $reason Motif ou null */
    public function setReason(?string $reason): static
    {
        $this->reason = $reason;
        return $this;
    }

    /** @return User|null Utilisateur ayant effectué le mouvement */
    public function getUser(): ?User { return $this->user; }

    /** @param User|null $user Utilisateur responsable */
    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    /** @return \DateTimeImmutable|null Date et heure du mouvement */
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    /** @param \DateTimeImmutable $createdAt Date du mouvement */
    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /**
     * Retourne le libellé lisible du type de mouvement pour l'affichage.
     *
     * @return string Libellé (ex: 'Entrée', 'Sortie', 'Ajustement', 'Retour')
     */
    public function getTypeLabel(): string
    {
        return match($this->type) {
            self::TYPE_IN         => 'Entrée',
            self::TYPE_OUT        => 'Sortie',
            self::TYPE_ADJUSTMENT => 'Ajustement',
            self::TYPE_RETURN     => 'Retour',
            default               => 'Inconnu',
        };
    }

    /**
     * Retourne la classe CSS Bootstrap pour le badge du type de mouvement.
     *
     * @return string Classe Bootstrap (success, danger, warning, info, secondary)
     */
    public function getTypeBadgeClass(): string
    {
        return match($this->type) {
            self::TYPE_IN         => 'success',
            self::TYPE_OUT        => 'danger',
            self::TYPE_ADJUSTMENT => 'warning',
            self::TYPE_RETURN     => 'info',
            default               => 'secondary',
        };
    }

    /**
     * Retourne la classe d'icône Bootstrap Icons pour le type de mouvement.
     *
     * @return string Classe Bootstrap Icons (ex: 'bi-arrow-down-circle')
     */
    public function getTypeIcon(): string
    {
        return match($this->type) {
            self::TYPE_IN         => 'bi-arrow-down-circle',
            self::TYPE_OUT        => 'bi-arrow-up-circle',
            self::TYPE_ADJUSTMENT => 'bi-sliders',
            self::TYPE_RETURN     => 'bi-arrow-counterclockwise',
            default               => 'bi-question-circle',
        };
    }
}