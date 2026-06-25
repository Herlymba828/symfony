<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Contrôleur CRUD des catégories de produits.
 *
 * Gère l'affichage, la création, la modification et la suppression des
 * catégories. La suppression est bloquée si la catégorie contient des produits
 * pour garantir l'intégrité référentielle sans contrainte SQL stricte.
 *
 * Le slug est généré automatiquement depuis le nom via SluggerInterface
 * si aucun slug personnalisé n'est fourni.
 */
#[Route('/category')]
#[IsGranted('ROLE_USER')]
class CategoryController extends AbstractController
{
    /**
     * @param EntityManagerInterface $entityManager       Persistance Doctrine
     * @param CategoryRepository     $categoryRepository  Accès aux catégories
     * @param SluggerInterface       $slugger             Générateur de slug depuis le composant String
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CategoryRepository $categoryRepository,
        private SluggerInterface $slugger
    ) {
    }

    /**
     * Liste toutes les catégories avec statistiques agrégées.
     *
     * Triées par position ASC puis nom ASC. Les statistiques (total, actives,
     * produits, valeur) sont calculées en PHP depuis les propriétés de l'entité.
     *
     * @return Response Rendu de category/index.html.twig
     */
    #[Route('/', name: 'app_category_index', methods: ['GET'])]
    public function index(): Response
    {
        // Tri par position d'abord, puis par nom alphabetique pour les ex-aequo
        $categories = $this->categoryRepository->findBy([], ['position' => 'ASC', 'name' => 'ASC']);

        // Calcul des agrégats en un seul parcours (via array_map/array_filter)
        $stats = [
            'total'          => count($categories),
            'active'         => count(array_filter($categories, fn($c) => $c->isActive())),
            'total_products' => array_sum(array_map(fn($c) => $c->getProductsCount(), $categories)),
            'total_value'    => array_sum(array_map(fn($c) => $c->getTotalValue(), $categories)),
        ];

        return $this->render('category/index.html.twig', [
            'categories' => $categories,
            'stats'      => $stats,
        ]);
    }

    /**
     * Crée une nouvelle catégorie.
     *
     * Génère automatiquement le slug depuis le nom si le champ slug est vide.
     * Le formulaire CategoryType gère la validation des contraintes métier.
     *
     * @param Request $request Requête GET (affichage) ou POST (soumission formulaire)
     * @return Response Rendu de category/new.html.twig ou redirection vers index
     */
    #[Route('/new', name: 'app_category_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_MANAGER', message: 'Accès refusé : vous devez être manager ou admin pour créer une catégorie.')]
    public function new(Request $request): Response
    {
        $category = new Category();
        $form     = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Génère le slug uniquement si le champ n'a pas été renseigné manuellement
            if (!$category->getSlug()) {
                $slug = $this->slugger->slug($category->getName())->lower();
                $category->setSlug($slug);
            }

            $this->entityManager->persist($category);
            $this->entityManager->flush();

            $this->addFlash('success', 'Catégorie créée avec succès !');

            return $this->redirectToRoute('app_category_index');
        }

        return $this->render('category/new.html.twig', [
            'category' => $category,
            'form'     => $form,
        ]);
    }

    /**
     * Affiche le détail d'une catégorie avec ses produits et statistiques.
     *
     * @param Category $category Catégorie résolue par ParamConverter Doctrine
     * @return Response Rendu de category/show.html.twig
     */
    #[Route('/{id}', name: 'app_category_show', methods: ['GET'])]
    public function show(Category $category): Response
    {
        $products = $category->getProducts();

        $stats = [
            'total_products'  => $category->getProductsCount(),
            'active_products' => $category->getActiveProductsCount(),
            'total_value'     => $category->getTotalValue(),
            // Prix moyen calculé en PHP — évite la division par zéro si catalogue vide
            'avg_price'       => $products->count() > 0
                ? array_sum(array_map(fn($p) => (float) $p->getPrice(), $products->toArray())) / $products->count()
                : 0,
        ];

        return $this->render('category/show.html.twig', [
            'category' => $category,
            'products' => $products,
            'stats'    => $stats,
        ]);
    }

    /**
     * Modifie une catégorie existante.
     *
     * Régénère le slug depuis le nom si le champ slug est laissé vide.
     * Met à jour updatedAt avant flush pour la traçabilité.
     *
     * @param Request  $request  Requête GET ou POST
     * @param Category $category Catégorie à modifier (résolue par ParamConverter)
     * @return Response Rendu de category/edit.html.twig ou redirection vers index
     */
    #[Route('/{id}/edit', name: 'app_category_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_MANAGER', message: 'Accès refusé : vous devez être manager ou admin pour modifier une catégorie.')]
    public function edit(Request $request, Category $category): Response
    {
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Recalcule le slug si le champ slug a été vidé (réinitialisation)
            if ($form->get('slug')->getData() === null || $form->get('slug')->getData() === '') {
                $slug = $this->slugger->slug($category->getName())->lower();
                $category->setSlug($slug);
            }

            $category->setUpdatedAt(new \DateTimeImmutable());
            $this->entityManager->flush();

            $this->addFlash('success', 'Catégorie modifiée avec succès !');

            return $this->redirectToRoute('app_category_index');
        }

        return $this->render('category/edit.html.twig', [
            'category' => $category,
            'form'     => $form,
        ]);
    }

    /**
     * Supprime une catégorie après validation CSRF.
     *
     * Bloque la suppression si la catégorie contient encore des produits
     * (garde applicative, sans contrainte FK stricte en base).
     *
     * @param Request  $request  Requête POST avec _token CSRF
     * @param Category $category Catégorie à supprimer
     * @return Response Redirection vers app_category_index
     */
    #[Route('/{id}', name: 'app_category_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN', message: 'Accès refusé : seuls les administrateurs peuvent supprimer une catégorie.')]
    public function delete(Request $request, Category $category): Response
    {
        if ($this->isCsrfTokenValid('delete' . $category->getId(), $request->request->get('_token'))) {
            // Garde métier : empêche la suppression d'une catégorie non vide
            if ($category->getProductsCount() > 0) {
                $this->addFlash('error', 'Impossible de supprimer une catégorie contenant des produits.');
                return $this->redirectToRoute('app_category_index');
            }

            $this->entityManager->remove($category);
            $this->entityManager->flush();

            $this->addFlash('success', 'Catégorie supprimée avec succès !');
        }

        return $this->redirectToRoute('app_category_index');
    }
}
