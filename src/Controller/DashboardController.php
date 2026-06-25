<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Service\ProductService;
use App\Service\StockManagementService;
use App\Repository\AuditLogRepository;
use App\Repository\CategoryRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Contrôleur du tableau de bord principal.
 *
 * Agrège les données de plusieurs services pour alimenter le dashboard
 * et ses widgets AJAX indépendants. Chaque widget correspond à une route
 * dédiée pour permettre des rafraîchissements partiels côté client.
 *
 * Accès restreint aux utilisateurs authentifiés (#[IsGranted('ROLE_USER')]).
 */
#[IsGranted('ROLE_USER')]
class DashboardController extends AbstractController
{
    /**
     * @param ProductRepository      $productRepository       Accès direct aux produits
     * @param CategoryRepository     $categoryRepository      Accès aux catégories (données graphiques)
     * @param ProductService         $productService          Statistiques et top produits
     * @param StockManagementService $stockManagementService  Alertes et prédictions de stock
     * @param AuditLogRepository     $auditLogRepository      Logs d'audit récents
     * @param TicketRepository       $ticketRepository        Tickets pour support
     * @param UserRepository         $userRepository          Users pour admin
     */
    public function __construct(
        private ProductRepository $productRepository,
        private CategoryRepository $categoryRepository,
        private ProductService $productService,
        private StockManagementService $stockManagementService,
        private AuditLogRepository $auditLogRepository,
        private TicketRepository $ticketRepository,
        private UserRepository $userRepository
    ) {}

    /**
     * Page principale du tableau de bord.
     *
     * Agrège toutes les données nécessaires au rendu initial complet :
     * statistiques, alertes stock, prédictions critiques, logs récents.
     * Les widgets peuvent ensuite être rafraîchis individuellement via leurs routes dédiées.
     *
     * @return Response Rendu de dashboard/index.html.twig
     */
    #[Route('/dashboard', name: 'dashboard', methods: ['GET'])]
    public function index(): Response
    {
        // Statistiques agrégées du catalogue (total, valeur, moyenne, stocks faibles)
        $statistics      = $this->productService->getStatistics();
        $stockAlerts     = $this->stockManagementService->getStockAlerts();
        $stockStatistics = $this->stockManagementService->getStockStatistics();
        $recentProducts  = $this->productRepository->findRecentlyCreated(5);
        $topValueProducts = $this->productService->getTopValueProducts(5);
        $recentLogs      = $this->auditLogRepository->findRecentLogs(10);
        $actionCounts    = $this->auditLogRepository->countByAction();

        // Prédictions sur 30 jours — filtre uniquement les statuts urgents pour le widget
        $predictions         = $this->stockManagementService->getAllStockPredictions(30);
        $criticalPredictions = array_filter(
            $predictions,
            fn($p) => $p['status'] === 'critical' || $p['status'] === 'out_of_stock'
        );
        
        // Data pour rôle Support
        $openTickets = [];
        $ticketStats = [];
        
        // Data pour rôle Admin
        $userStats = [];
        $recentUsers = [];
        
        if ($this->isGranted('ROLE_SUPPORT')) {
            $openTickets = $this->ticketRepository->findOpenTickets(5);
            $ticketStats = $this->ticketRepository->getTicketStatistics();
        }
        
        if ($this->isGranted('ROLE_ADMIN')) {
            $userStats = $this->userRepository->getUserStatistics();
            $recentUsers = $this->userRepository->findRecentUsers(5);
        }

        return $this->render('dashboard/index.html.twig', [
            'statistics'           => $statistics,
            'stock_alerts'         => $stockAlerts,
            'stock_statistics'     => $stockStatistics,
            'recent_products'      => $recentProducts,
            'top_value_products'   => $topValueProducts,
            'recent_logs'          => $recentLogs,
            'action_counts'        => $actionCounts,
            'critical_predictions' => array_slice($criticalPredictions, 0, 5),
            'open_tickets'         => $openTickets,
            'ticket_stats'         => $ticketStats,
            'user_stats'           => $userStats,
            'recent_users'         => $recentUsers,
        ]);
    }

    /**
     * Widget AJAX : statistiques générales du catalogue.
     *
     * @return Response Rendu partiel dashboard/widgets/statistics.html.twig
     */
    #[Route('/dashboard/widgets/statistics', name: 'dashboard_widget_statistics', methods: ['GET'])]
    public function statisticsWidget(): Response
    {
        return $this->render('dashboard/widgets/statistics.html.twig', [
            'statistics' => $this->productService->getStatistics(),
        ]);
    }

    /**
     * Widget AJAX : alertes de stock (produits faibles et critiques).
     *
     * @return Response Rendu partiel dashboard/widgets/stock_alerts.html.twig
     */
    #[Route('/dashboard/widgets/stock-alerts', name: 'dashboard_widget_stock_alerts', methods: ['GET'])]
    public function stockAlertsWidget(): Response
    {
        return $this->render('dashboard/widgets/stock_alerts.html.twig', [
            'stock_alerts' => $this->stockManagementService->getStockAlerts(),
        ]);
    }

    /**
     * Widget AJAX : 5 derniers logs d'audit.
     *
     * @return Response Rendu partiel dashboard/widgets/recent_logs.html.twig
     */
    #[Route('/dashboard/widgets/recent-logs', name: 'dashboard_widget_recent_logs', methods: ['GET'])]
    public function recentLogsWidget(): Response
    {
        return $this->render('dashboard/widgets/recent_logs.html.twig', [
            'recent_logs' => $this->auditLogRepository->findRecentLogs(5),
        ]);
    }

    /**
     * Widget AJAX : 5 produits les plus récemment créés.
     *
     * @return Response Rendu partiel dashboard/widgets/recent_products.html.twig
     */
    #[Route('/dashboard/widgets/recent-products', name: 'dashboard_widget_recent_products', methods: ['GET'])]
    public function recentProductsWidget(): Response
    {
        return $this->render('dashboard/widgets/recent_products.html.twig', [
            'recent_products' => $this->productRepository->findRecentlyCreated(5),
        ]);
    }

    /**
     * Widget AJAX : top 5 recommandations de réapprovisionnement.
     *
     * @return Response Rendu partiel dashboard/widgets/recommendations.html.twig
     */
    #[Route('/dashboard/widgets/recommendations', name: 'dashboard_widget_recommendations', methods: ['GET'])]
    public function recommendationsWidget(): Response
    {
        $recommendations = $this->stockManagementService->generateReplenishmentRecommendations();

        return $this->render('dashboard/widgets/recommendations.html.twig', [
            // Limite à 5 pour ne pas surcharger le widget
            'recommendations' => array_slice($recommendations, 0, 5),
        ]);
    }

    /**
     * Endpoint JSON pour les données des graphiques Chart.js du dashboard.
     *
     * Retourne :
     *   - categories : labels, compteurs produits, valeurs totales et couleurs
     *   - stockDistribution : répartition des produits par tranche de stock
     *   - statistics : agrégats globaux du catalogue
     *
     * @return Response JSON consommé par les graphiques front-end
     */
    #[Route('/dashboard/api/charts-data', name: 'dashboard_charts_data', methods: ['GET'])]
    public function chartsData(): Response
    {
        $categories = $this->categoryRepository->findAll();

        // Construit les séries de données pour le graphique par catégorie
        $categoryData = [
            'labels'        => [],
            'productsCount' => [],
            'totalValue'    => [],
            'colors'        => [],
        ];

        foreach ($categories as $category) {
            $categoryData['labels'][]        = $category->getName();
            $categoryData['productsCount'][] = $category->getProductsCount();
            $categoryData['totalValue'][]    = (float) $category->getTotalValue();
            // Utilise la couleur définie sur la catégorie, ou génère une couleur aléatoire
            $categoryData['colors'][]        = $category->getColor() ?? $this->generateRandomColor();
        }

        // Répartition des produits en 4 tranches de stock pour le graphique donut
        $stockDistribution = [
            'critical' => count($this->productRepository->findLowStockProducts(5)),
            'low'      => count($this->productRepository->findBetweenQuantity(6, 10)),
            'normal'   => count($this->productRepository->findBetweenQuantity(11, 50)),
            'high'     => count($this->productRepository->findAboveQuantity(50)),
        ];

        return $this->json([
            'categories'        => $categoryData,
            'stockDistribution' => $stockDistribution,
            'statistics'        => $this->productService->getStatistics(),
        ]);
    }

    /**
     * Génère une couleur hexadécimale aléatoire pour les catégories sans couleur définie.
     *
     * @return string Couleur au format '#RRGGBB'
     */
    private function generateRandomColor(): string
    {
        return sprintf('#%06X', mt_rand(0, 0xFFFFFF));
    }
}