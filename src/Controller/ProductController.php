<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Security\ProductVoter;
use App\Service\AuditLogService;
use App\Service\ProductService;
use App\Service\ImageService;
use App\Service\StockService;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur CRUD complet des produits (vue HTML).
 *
 * Gère la liste paginée/filtrée, l'affichage, la création, la modification,
 * la suppression, la duplication, l'export CSV et les analytics.
 * L'upload d'image est délégué à ImageService ; la logique métier à ProductService.
 *
 * Accès restreint aux utilisateurs authentifiés (#[IsGranted('ROLE_USER')]).
 * Les mutations POST sont protégées par token CSRF.
 */
#[IsGranted('ROLE_USER')]
class ProductController extends AbstractController
{
    /**
     * @param ProductService         $productService      Opérations métier produits
     * @param ProductRepository      $productRepository   Accès direct aux données
     * @param ImageService           $imageService        Upload et gestion des images
     * @param CategoryRepository     $categoryRepository  Données des catégories (filtres)
     * @param EntityManagerInterface $entityManager       Persistance Doctrine
     */
    public function __construct(
        private ProductService $productService,
        private ProductRepository $productRepository,
        private ImageService $imageService,
        private CategoryRepository $categoryRepository,
        private EntityManagerInterface $entityManager,
        private AuditLogService $auditLogService,
        private StockService $stockService
    ) {}

    /**
     * Liste paginée et filtrée des produits avec statistiques.
     *
     * Filtres acceptés (query params) : search, category, brand, model,
     * minPrice, maxPrice, stockStatus (critical|low|normal|high),
     * sortBy (name|price|quantity|createdAt), sortOrder (ASC|DESC).
     *
     * @param Request $request Requête GET avec filtres et pagination optionnels
     * @return Response Rendu de product/index.html.twig
     */
    #[Route('/products', name: 'product_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $page   = max(1, $request->query->getInt('page', 1));
        $search = $request->query->get('search');
        $limit  = 12; // 12 produits par page (grille 3x4)

        // Collecte de tous les critères de filtrage/tri
        $filters = [
            'search'      => $search,
            'category'    => $request->query->get('category'),
            'brand'       => $request->query->get('brand'),
            'model'       => $request->query->get('model'),
            'minPrice'    => $request->query->get('minPrice'),
            'maxPrice'    => $request->query->get('maxPrice'),
            'stockStatus' => $request->query->get('stockStatus'), // critical|low|normal|high
            'sortBy'      => $request->query->get('sortBy', 'name'),
            'sortOrder'   => $request->query->get('sortOrder', 'ASC'),
        ];

        $paginationData  = $this->productRepository->findPaginatedWithFilters($page, $limit, $filters);
        $statistics      = $this->productService->getStatistics();
        $recentProducts  = $this->productRepository->findRecentlyCreated(3);
        $lowStockProducts = $this->productService->getLowStockProducts();
        $topValueProducts = $this->productService->getTopValueProducts(3);

        // Seules les catégories actives sont proposées dans le filtre
        $categories = $this->categoryRepository->findBy(['active' => true], ['name' => 'ASC']);
        $brands     = $this->productRepository->findAllBrands();

        return $this->render('product/index.html.twig', [
            'products'           => $paginationData['products'],
            'pagination'         => $paginationData,
            'filters'            => $filters,
            'categories'         => $categories,
            'brands'             => $brands,
            'statistics'         => $statistics,
            'recent_products'    => $recentProducts,
            'low_stock_products' => $lowStockProducts,
            'top_value_products' => $topValueProducts,
        ]);
    }

    /**
     * Endpoint AJAX de recherche de produits en temps réel (autocomplete).
     *
     * Retourne un tableau JSON de produits correspondant à la chaîne
     * de recherche (?q=...). Minimum 2 caractères requis.
     *
     * @param Request $request Requête GET avec paramètre q
     * @return JsonResponse Liste de produits (id, name, price, quantity, url)
     */
    #[Route('/api/products/search', name: 'api_product_search', methods: ['GET'])]
    public function apiSearch(Request $request): JsonResponse
    {
        $query = $request->query->get('q', '');

        // En dessous de 2 caractères : trop de bruit, retourne un tableau vide
        if (strlen($query) < 2) {
            return $this->json([]);
        }

        $products = $this->productRepository->findByNameLike($query);

        // Projection minimale pour réduire la taille de la réponse JSON
        $results = [];
        foreach ($products as $product) {
            $results[] = [
                'id'       => $product->getId(),
                'name'     => $product->getName(),
                'price'    => $product->getPrice(),
                'quantity' => $product->getQuantity(),
                'url'      => $this->generateUrl('product_show', ['id' => $product->getId()]),
            ];
        }

        return $this->json($results);
    }

    /**
     * Page de recherche avancée avec filtres prix et quantité.
     *
     * Différente de apiSearch() : rendu HTML complet avec formulaire de filtres.
     * Les entrées vides sont éliminées avant d'être passées au service.
     *
     * @param Request $request Requête GET avec q et filtres optionnels
     * @return Response Rendu de product/search.html.twig
     */
    #[Route('/products/search', name: 'product_search', methods: ['GET'])]
    public function search(Request $request): Response
    {
        $query   = $request->query->get('q');
        $filters = [
            'min_price'    => $request->query->get('min_price'),
            'max_price'    => $request->query->get('max_price'),
            'min_quantity' => $request->query->get('min_quantity'),
            'max_quantity' => $request->query->get('max_quantity'),
            'order_by'     => $request->query->get('order_by', 'name'),
            'order_dir'    => $request->query->get('order_dir', 'ASC'),
        ];

        // Supprime les filtres vides pour ne pas polluer la requête DQL
        $filters  = array_filter($filters, fn($value) => $value !== null && $value !== '');
        $products = $this->productService->searchProducts($query, $filters);

        return $this->render('product/search.html.twig', [
            'products' => $products,
            'query'    => $query,
            'filters'  => $filters,
        ]);
    }

    /**
     * Affiche la fiche détail d'un produit.
     *
     * Calcule les produits similaires (±30 % du prix) et vérifie si
     * le produit peut être supprimé (géré par ProductService::canDeleteProduct()).
     *
     * @param Product $product Produit résolu par ParamConverter
     * @return Response Rendu de product/show.html.twig
     */
    #[Route('/products/{id}', name: 'product_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Product $product): Response
    {
        $this->denyAccessUnlessGranted(ProductVoter::VIEW, $product, 'Accès refusé : vous n\'avez pas le droit de consulter ce produit.');

        $similarProducts = $this->findSimilarProducts($product);

        return $this->render('product/show.html.twig', [
            'product'         => $product,
            'similar_products' => $similarProducts,
            'can_delete'      => $this->productService->canDeleteProduct($product),
        ]);
    }

    /**
     * Crée un nouveau produit.
     *
     * Flux : GET → affichage du formulaire vide.
     *        POST valide → upload image optionnel, puis délègue à ProductService::createProduct(),
     *        puis redirige vers la fiche du nouveau produit.
     *
     * L'upload d'image est traité avant la persistance pour éviter un produit
     * sans image en cas d'échec. Deux types d'exception sont gérés séparément
     * pour afficher des messages d'erreur précis.
     *
     * @param Request $request Requête GET ou POST (formulaire ProductType)
     * @return Response Rendu de product/new.html.twig ou redirection
     */
    #[Route('/products/new', name: 'product_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $this->denyAccessUnlessGranted(ProductVoter::CREATE, Product::class, 'Accès refusé : vous devez être manager ou admin pour créer un produit.');

        $product = new Product();
        $form    = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Étape 1 : upload de l'image si fournie
                $imageFile = $form->get('imageFile')->getData();
                if ($imageFile) {
                    try {
                        $filename = $this->imageService->uploadProductImage($imageFile);
                        $product->setImageFilename($filename);
                    } catch (\InvalidArgumentException $e) {
                        // Type MIME ou taille invalide
                        $this->addFlash('error', 'Erreur lors de l\'upload de l\'image: ' . $e->getMessage());
                        return $this->redirectToRoute('product_new');
                    } catch (\RuntimeException $e) {
                        // Échec disque ou permissions
                        $this->addFlash('error', 'Erreur lors de l\'upload de l\'image: ' . $e->getMessage());
                        return $this->redirectToRoute('product_new');
                    }
                }

                // Étape 2 : création du produit via le service (dispatch événement + audit)
                $product = $this->productService->createProduct([
                    'name'          => $product->getName(),
                    'description'   => $product->getDescription(),
                    'price'         => $product->getPrice(),
                    'quantity'      => $product->getQuantity(),
                    'imageFilename' => $product->getImageFilename(),
                ], $this->getUser());

                $this->addFlash('success', sprintf('Le produit "%s" a été créé avec succès.', $product->getName()));
                return $this->redirectToRoute('product_show', ['id' => $product->getId()]);

            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la création : ' . $e->getMessage());
            }
        }

        return $this->render('product/new.html.twig', [
            'form'    => $form,
            'product' => $product,
        ]);
    }

    /**
     * Modifie un produit existant.
     *
     * Cas spécial GET avec ?delete_image : supprime l'image actuelle
     * et redirige sur la même page sans traiter le formulaire.
     *
     * Sur POST valide : upload de la nouvelle image (remplace l'ancienne
     * si présente), puis mise à jour via ProductService::updateProduct().
     *
     * @param Request $request Requête GET, GET+delete_image, ou POST
     * @param Product $product Produit à modifier (résolu par ParamConverter)
     * @return Response Rendu de product/edit.html.twig ou redirection
     */
    #[Route('/products/{id}/edit', name: 'product_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Product $product): Response
    {
        $this->denyAccessUnlessGranted(ProductVoter::EDIT, $product, 'Accès refusé : vous devez être manager ou admin pour modifier un produit.');

        // Sous-action : suppression de l'image via ?delete_image (GET)
        if ($request->query->get('delete_image')) {
            try {
                $oldFilename = $product->getImageFilename();
                if ($oldFilename) {
                    $this->imageService->deleteProductImage($oldFilename);
                    $product->setImageFilename(null);
                    $this->entityManager->flush();
                    $this->addFlash('success', 'Image supprimée avec succès.');
                }
                return $this->redirectToRoute('product_edit', ['id' => $product->getId()]);
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la suppression de l\'image: ' . $e->getMessage());
                return $this->redirectToRoute('product_edit', ['id' => $product->getId()]);
            }
        }

        // Capturer la quantité AVANT que le formulaire ne la modifie
        $previousQuantity = $product->getQuantity();

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Upload de la nouvelle image si fournie
                $imageFile = $form->get('imageFile')->getData();
                if ($imageFile) {
                    try {
                        $oldFilename = $product->getImageFilename();
                        $filename    = $this->imageService->uploadProductImage($imageFile, $oldFilename);
                        $product->setImageFilename($filename);
                    } catch (\InvalidArgumentException | \RuntimeException $e) {
                        $this->addFlash('error', 'Erreur lors de l\'upload de l\'image: ' . $e->getMessage());
                        return $this->redirectToRoute('product_edit', ['id' => $product->getId()]);
                    }
                }

                $newQuantity = $product->getQuantity();

                // Créer un mouvement de stock si la quantité a changé
                if ($newQuantity !== $previousQuantity) {
                    $user = $this->getUser();
                    $diff = $newQuantity - $previousQuantity;

                    if ($diff > 0) {
                        $this->stockService->addStock(
                            $product,
                            $diff,
                            'Modification via formulaire produit',
                            $user
                        );
                    } else {
                        // removeStock a besoin que la quantité soit encore à l'ancienne valeur
                        // car il recalcule lui-même le nouveau stock
                        $product->setQuantity($previousQuantity);
                        $this->stockService->removeStock(
                            $product,
                            abs($diff),
                            'Modification via formulaire produit',
                            $user
                        );
                    }
                } else {
                    // Aucun changement de quantité : flush normal
                    $this->productService->updateProduct($product, [
                        'name'        => $product->getName(),
                        'description' => $product->getDescription(),
                        'price'       => $product->getPrice(),
                        'quantity'    => $product->getQuantity(),
                    ], $this->getUser());
                }

                $this->addFlash('success', sprintf('Le produit "%s" a été modifié avec succès.', $product->getName()));
                return $this->redirectToRoute('product_show', ['id' => $product->getId()]);

            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur lors de la modification : ' . $e->getMessage());
            }
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'form'    => $form,
        ]);
    }

    /**
     * Supprime un produit après validation CSRF.
     *
     * ProductService::deleteProduct() retourne false si le produit ne peut
     * pas être supprimé (ex : stock non nul, dépendances). Dans ce cas,
     * un flash 'warning' est affiché et l'utilisateur reste sur la fiche.
     *
     * @param Request $request Requête POST avec _token CSRF
     * @param Product $product Produit à supprimer
     * @return Response Redirection vers product_index (succès) ou product_show (échec)
     */
    #[Route('/products/{id}/delete', name: 'product_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Product $product): Response
    {
        $this->denyAccessUnlessGranted(ProductVoter::DELETE, $product, 'Accès refusé : seuls les administrateurs peuvent supprimer un produit.');

        $tokenValue = $request->getPayload()->getString('_token');

        if (!$this->isCsrfTokenValid('delete' . $product->getId(), $tokenValue)) {
            $this->addFlash('error', 'Token CSRF invalide. La suppression a échoué.');
            return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
        }

        try {
            if ($this->productService->deleteProduct($product)) {
                $this->addFlash('success', sprintf('Le produit "%s" a été supprimé avec succès.', $product->getName()));
            } else {
                // Suppression bloquée par la logique métier (définie dans ProductService)
                $this->addFlash('warning', 'Ce produit ne peut pas être supprimé pour le moment.');
                return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
            }
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la suppression : ' . $e->getMessage());
            return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
        }

        return $this->redirectToRoute('product_index');
    }

    /**
     * Exporte les produits au format CSV (défaut) ou autre.
     *
     * Seul le format 'csv' est implémenté — les autres formats déclenchent
     * une InvalidArgumentException capturée en flash d'erreur.
     *
     * @param Request $request Requête GET avec ?format=csv
     * @return Response Téléchargement CSV ou redirection vers product_index en cas d'erreur
     */
    #[Route('/products/export', name: 'product_export', methods: ['GET'])]
    public function export(Request $request): Response
    {
        $format = $request->query->get('format', 'csv');

        try {
            $data = $this->productService->exportProducts($format);

            if ($format === 'csv') {
                return $this->generateCsvResponse($data);
            }

            // Placeholder : d'autres formats (xlsx, json) peuvent être ajoutés ici
            throw new \InvalidArgumentException('Format non supporté');

        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de l\'export : ' . $e->getMessage());
            return $this->redirectToRoute('product_index');
        }
    }

    /**
     * Affiche la page d'analytics produits.
     *
     * Agrège statistiques globales, produits en stock faible, top valeur,
     * créations et modifications récentes (10 derniers pour chaque).
     *
     * @return Response Rendu de product/analytics.html.twig
     */
    #[Route('/products/analytics', name: 'product_analytics', methods: ['GET'])]
    public function analytics(): Response
    {
        return $this->render('product/analytics.html.twig', [
            'statistics'         => $this->productService->getStatistics(),
            'low_stock_products' => $this->productService->getLowStockProducts(),
            'top_value_products' => $this->productService->getTopValueProducts(10),
            'recent_products'    => $this->productRepository->findRecentlyCreated(10),
            'recent_updates'     => $this->productRepository->findRecentlyUpdated(10),
        ]);
    }

    /**
     * Duplique un produit existant.
     *
     * Crée une copie avec le même nom suffixé '(Copie)', même description
     * et même prix, mais stock à 0 (la copie part sans inventaire).
     * Redirige vers la page d'édition pour permettre la personnalisation immédiate.
     *
     * @param Request $request         Requête POST avec _token CSRF
     * @param Product $originalProduct Produit source à dupliquer
     * @return Response Redirection vers product_edit (succès) ou product_show (échec)
     */
    #[Route('/products/{id}/duplicate', name: 'product_duplicate', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function duplicate(Request $request, Product $originalProduct): Response
    {
        if (!$this->isCsrfTokenValid('duplicate' . $originalProduct->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide.');
            return $this->redirectToRoute('product_show', ['id' => $originalProduct->getId()]);
        }

        try {
            $newProduct = $this->productService->createProduct([
                'name'        => $originalProduct->getName() . ' (Copie)',
                'description' => $originalProduct->getDescription(),
                'price'       => $originalProduct->getPrice(),
                'quantity'    => 0, // La copie démarre sans stock
            ]);

            $this->addFlash('success', sprintf('Le produit "%s" a été dupliqué avec succès.', $originalProduct->getName()));
            return $this->redirectToRoute('product_edit', ['id' => $newProduct->getId()]);

        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la duplication : ' . $e->getMessage());
            return $this->redirectToRoute('product_show', ['id' => $originalProduct->getId()]);
        }
    }

    /**
     * Recherche les produits dans la même gamme de prix qu'un produit donné.
     *
     * Utilise une marge de ±30 % autour du prix de référence.
     * Le produit lui-même peut apparaître dans les résultats (filtré côté template).
     *
     * @param Product $product Le produit de référence
     * @param int     $limit   Nombre maximum de produits similaires (non utilisé par le repository)
     * @return Product[]
     */
    private function findSimilarProducts(Product $product, int $limit = 4): array
    {
        $price      = (float) $product->getPrice();
        // Fenêtre de ±30 % autour du prix de référence
        $priceRange = $price * 0.3;

        return $this->productRepository->findBySearchCriteria(null, [
            'min_price' => $price - $priceRange,
            'max_price' => $price + $priceRange,
        ]);
    }

    /**
     * Construit et retourne une réponse HTTP de téléchargement CSV.
     *
     * Chaque ligne est formatée selon le standard CSV RFC 4180 :
     * guillemets autour des champs texte, doubles guillemets pour l'échappement.
     *
     * @param array $data Tableau de lignes produit (issues de ProductService::exportProducts)
     * @return Response Réponse avec Content-Type text/csv et Content-Disposition attachment
     */
    private function generateCsvResponse(array $data): Response
    {
        $csv = "ID,Nom,Description,Prix,Quantité,Valeur Totale,Créé le,Modifié le\n";

        foreach ($data as $row) {
            // Encodage RFC 4180 : double les guillemets internes dans les champs texte
            $csv .= sprintf(
                "%d,\"%s\",\"%s\",%.2f,%d,%.2f,\"%s\",\"%s\"\n",
                $row['id'],
                str_replace('"', '""', $row['name']),
                str_replace('"', '""', $row['description']),
                (float) $row['price'],
                $row['quantity'],
                $row['total_value'],
                $row['created_at'],
                $row['updated_at']
            );
        }

        $response = new Response($csv);
        $response->headers->set('Content-Type', 'text/csv');
        // Nom de fichier horodaté pour faciliter l'archivage
        $response->headers->set('Content-Disposition', 'attachment; filename="produits_' . date('Y-m-d') . '.csv"');

        return $response;
    }
}