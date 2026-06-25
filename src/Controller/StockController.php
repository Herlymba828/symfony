<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\StockMovement;
use App\Entity\User;
use App\Service\StockService;
use App\Repository\StockMovementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur de gestion des mouvements de stock.
 *
 * Gère les opérations de stock (ajout, retrait, ajustement, retour) et
 * l'affichage de l'historique des mouvements. Toutes les actions de
 * modification passent par StockService pour garantir la traçabilité.
 *
 * Toutes les routes sont protégées par #[IsGranted('ROLE_USER')].
 * Les mutations (POST) sont protégées par un token CSRF.
 */
#[Route('/stock')]
#[IsGranted('ROLE_USER')]
class StockController extends AbstractController
{
    /**
     * @param StockService             $stockService             Opérations métier de stock
     * @param StockMovementRepository  $stockMovementRepository  Accès direct aux mouvements (pour filtrage)
     */
    public function __construct(
        private StockService $stockService,
        private StockMovementRepository $stockMovementRepository
    ) {}

    /**
     * Liste l'historique global des mouvements de stock.
     *
     * Accepte un paramètre de filtre par type (?type=in|out|adjustment|return)
     * et une limite (?limit=N, défaut 50).
     * Utilise findRecentWithDetails() pour un JOIN FETCH product+user en une seule
     * requête SQL (évite le problème N+1 sur les colonnes Produit et Utilisateur).
     *
     * @param Request $request Requête HTTP avec query params optionnels
     * @return Response Rendu de stock/index.html.twig
     */
    #[Route('/', name: 'stock_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $type  = $request->query->get('type') ?: null;
        $limit = $request->query->getInt('limit', 50);

        // JOIN FETCH product + user en une requête pour éviter N+1
        $movements  = $this->stockService->getRecentMovementsWithDetails($limit, $type);
        $statistics = $this->stockService->getEnrichedMovementStatistics();

        return $this->render('stock/index.html.twig', [
            'movements'     => $movements,
            'statistics'    => $statistics,
            'selected_type' => $type,
            'limit'         => $limit,
        ]);
    }

    /**
     * Affiche l'historique des mouvements de stock d'un produit spécifique.
     *
     * L'entité Product est résolue automatiquement par le ParamConverter Doctrine.
     *
     * @param Product $product Le produit dont on affiche l'historique
     * @return Response Rendu de stock/product_history.html.twig
     */
    #[Route('/product/{id}', name: 'stock_product_history', methods: ['GET'])]
    public function productHistory(Product $product): Response
    {
        $movements = $this->stockService->getProductHistory($product);
        $summary   = $this->stockService->getProductMovementSummary($product);

        return $this->render('stock/product_history.html.twig', [
            'product'   => $product,
            'movements' => $movements,
            'summary'   => $summary,
        ]);
    }

    /**
     * Traite une entrée de stock (approvisionnement).
     *
     * Vérifie le token CSRF avant toute opération. Délègue à StockService::addStock().
     * Redirige vers la fiche produit avec un flash de confirmation ou d'erreur.
     *
     * @param Request $request Requête POST avec quantity, reason et _token
     * @param Product $product Le produit à réapprovisionner
     * @return Response Redirection vers product_show
     */
    #[Route('/add/{id}', name: 'stock_add', methods: ['POST'])]
    #[IsGranted('ROLE_MANAGER', message: 'Accès refusé : vous devez être manager ou admin pour modifier le stock.')]
    public function add(Request $request, Product $product): Response
    {
        $quantity = $request->request->getInt('quantity');
        $reason   = $request->request->get('reason');

        // Protection CSRF : token spécifique au produit pour éviter les replays
        if (!$this->isCsrfTokenValid('stock_add_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide');
            return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->stockService->addStock($product, $quantity, $reason, $user);
            $this->addFlash('success', sprintf('%d unités ajoutées au stock', $quantity));
        } catch (\Exception $e) {
            // Capture les InvalidArgumentException (quantité invalide, etc.)
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
    }

    /**
     * Traite une sortie de stock (vente ou prélèvement).
     *
     * StockService::removeStock() lève une InvalidArgumentException si le
     * stock est insuffisant — capturée et affichée comme flash d'erreur.
     *
     * @param Request $request Requête POST avec quantity, reason et _token
     * @param Product $product Le produit dont le stock diminue
     * @return Response Redirection vers product_show
     */
    #[Route('/remove/{id}', name: 'stock_remove', methods: ['POST'])]
    #[IsGranted('ROLE_MANAGER', message: 'Accès refusé : vous devez être manager ou admin pour modifier le stock.')]
    public function remove(Request $request, Product $product): Response
    {
        $quantity = $request->request->getInt('quantity');
        $reason   = $request->request->get('reason');

        if (!$this->isCsrfTokenValid('stock_remove_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide');
            return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->stockService->removeStock($product, $quantity, $reason, $user);
            $this->addFlash('success', sprintf('%d unités retirées du stock', $quantity));
        } catch (\Exception $e) {
            // Inclut le cas "stock insuffisant"
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
    }

    /**
     * Traite un ajustement manuel du stock (correction d'inventaire).
     *
     * Reçoit la nouvelle quantité absolue (new_quantity), non relative.
     * Raison par défaut : 'Ajustement manuel' si non renseignée.
     *
     * @param Request $request Requête POST avec new_quantity, reason et _token
     * @param Product $product Le produit à corriger
     * @return Response Redirection vers product_show
     */
    #[Route('/adjust/{id}', name: 'stock_adjust', methods: ['POST'])]
    #[IsGranted('ROLE_MANAGER', message: 'Accès refusé : vous devez être manager ou admin pour ajuster le stock.')]
    public function adjust(Request $request, Product $product): Response
    {
        $newQuantity = $request->request->getInt('new_quantity');
        $reason      = $request->request->get('reason', 'Ajustement manuel');

        if (!$this->isCsrfTokenValid('stock_adjust_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide');
            return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->stockService->adjustStock($product, $newQuantity, $reason, $user);
            $this->addFlash('success', 'Stock ajusté avec succès');
        } catch (\Exception $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
    }

    /**
     * Enregistre un retour de marchandise (remise en stock).
     *
     * @param Request $request Requête POST avec quantity, reason et _token
     * @param Product $product Le produit concerné par le retour
     * @return Response Redirection vers product_show
     */
    #[Route('/return/{id}', name: 'stock_return', methods: ['POST'])]
    #[IsGranted('ROLE_MANAGER', message: 'Accès refusé : vous devez être manager ou admin pour enregistrer un retour.')]
    public function return(Request $request, Product $product): Response
    {
        $quantity = $request->request->getInt('quantity');
        $reason   = $request->request->get('reason');

        if (!$this->isCsrfTokenValid('stock_return_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Token CSRF invalide');
            return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->stockService->returnStock($product, $quantity, $reason, $user);
            $this->addFlash('success', sprintf('%d unités retournées', $quantity));
        } catch (\Exception $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('product_show', ['id' => $product->getId()]);
    }

    /**
     * Affiche le rapport de stock sur une période donnée.
     *
     * Période par défaut : 30 derniers jours (?from=YYYY-MM-DD&to=YYYY-MM-DD).
     * Les dates sont converties en DateTime pour les requêtes DQL.
     *
     * @param Request $request Requête GET avec params optionnels from et to
     * @return Response Rendu de stock/report.html.twig
     */
    #[Route('/report', name: 'stock_report', methods: ['GET'])]
    public function report(Request $request): Response
    {
        $from = $request->query->get('from');
        $to   = $request->query->get('to');

        // Valeurs par défaut : fenêtre glissante de 30 jours jusqu'à aujourd'hui
        $fromDate = $from ? new \DateTime($from) : new \DateTime('-30 days');
        $toDate   = $to   ? new \DateTime($to)   : new \DateTime();

        $movements  = $this->stockMovementRepository->findBetweenDates($fromDate, $toDate);
        $statistics = $this->stockService->getMovementStatistics($fromDate, $toDate);

        return $this->render('stock/report.html.twig', [
            'movements'  => $movements,
            'statistics' => $statistics,
            'from'       => $fromDate,
            'to'         => $toDate,
        ]);
    }
}