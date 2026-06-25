<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository des catégories de produits.
 *
 * Fournit des méthodes de lecture orientées métier pour les catégories :
 * filtrage actif, comptage de produits, recherche par slug et statistiques
 * agrégées. Aucune méthode d'écriture : la persistance est gérée via
 * l'EntityManager dans CategoryController.
 *
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    /**
     * @param ManagerRegistry $registry Registre Doctrine injecté automatiquement
     */
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * Retourne toutes les catégories actives, triées par position puis par nom.
     *
     * Utilisé dans les formulaires produit et les menus de navigation.
     * Le tri secondaire par nom garantit un ordre déterministe si deux
     * catégories ont la même position.
     *
     * @return Category[] Catégories actives triées
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.active = :active')
            ->setParameter('active', true)
            ->orderBy('c.position', 'ASC')
            ->addOrderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne toutes les catégories avec leur nombre de produits associés.
     *
     * Utilise un LEFT JOIN pour inclure les catégories sans produits (count = 0).
     * Retourne des tableaux mixtes [0 => Category, 'productCount' => int].
     *
     * @return array<int, array{0: Category, productCount: int}> Catégories avec comptage
     */
    public function findWithProductCount(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c', 'COUNT(p.id) as productCount')
            ->leftJoin('c.products', 'p')
            ->groupBy('c.id')
            ->orderBy('c.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne une catégorie active identifiée par son slug.
     *
     * Retourne null si aucune catégorie active ne correspond au slug.
     * Les catégories inactives ne sont pas trouvées par cette méthode.
     *
     * @param string $slug Slug unique de la catégorie
     * @return Category|null Catégorie trouvée ou null
     */
    public function findOneBySlug(string $slug): ?Category
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.slug = :slug')
            ->andWhere('c.active = :active')
            ->setParameter('slug', $slug)
            ->setParameter('active', true)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Retourne les statistiques agrégées par catégorie.
     *
     * Calcule pour chaque catégorie : nombre de produits, quantité totale
     * en stock et valeur totale (prix × quantité). Trié par valeur décroissante
     * pour afficher les catégories les plus valorisées en premier.
     *
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     product_count: int,
     *     total_quantity: int,
     *     total_value: float
     * }> Statistiques par catégorie
     */
    public function getStatistics(): array
    {
        return $this->createQueryBuilder('c')
            ->select([
                'c.id',
                'c.name',
                'c.slug',
                'COUNT(p.id) as product_count',
                'SUM(p.quantity) as total_quantity',
                'SUM(p.price * p.quantity) as total_value'
            ])
            ->leftJoin('c.products', 'p')
            ->groupBy('c.id')
            ->orderBy('total_value', 'DESC')
            ->getQuery()
            ->getResult();
    }
}