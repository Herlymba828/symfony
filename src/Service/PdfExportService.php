<?php

namespace App\Service;

use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\Response;

/**
 * Service de génération de rapports PDF (actuellement en HTML).
 *
 * Génère des rapports exportables sous forme de documents HTML stylisés
 * prêts à l'impression ou à la conversion PDF. L'architecture est prévue
 * pour une migration vers DomPDF ou TCPDF : il suffira de remplacer le
 * retour HTML par un appel à la librairie choisie.
 *
 * Deux types de rapports sont disponibles :
 *   - generateProductsPdf()   : liste des produits avec statistiques résumées
 *   - generateStatisticsPdf() : rapport analytique (stock faible, top valeurs,
 *                               derniers produits créés)
 *
 * Le HTML est généré par concaténation de chaînes (pas Twig) pour conserver
 * l'indépendance vis-à-vis du moteur de template lors de la migration PDF.
 */
class PdfExportService
{
    /**
     * @param ProductRepository $productRepository Accès aux données produits
     */
    public function __construct(
        private ProductRepository $productRepository
    ) {}

    /**
     * Génère le rapport des produits (HTML/PDF simulé).
     *
     * Récupère les produits via findBySearchCriteria() pour appliquer des
     * filtres optionnels, puis génère le HTML via generatePdfHtml().
     * Le fichier est livré en Content-Disposition attachment.
     *
     * @param array $filters Filtres optionnels passés à findBySearchCriteria()
     * @return Response Réponse HTML avec Content-Disposition attachment
     */
    public function generateProductsPdf(array $filters = []): Response
    {
        $products = $this->productRepository->findBySearchCriteria(null, $filters);
        $statistics = $this->productRepository->getStatistics();
        
        // Génération du contenu HTML pour le PDF
        $html = $this->generatePdfHtml($products, $statistics);
        
        // Pour l'instant, on retourne le HTML
        // Dans un environnement de production, on utiliserait une librairie comme DomPDF ou TCPDF
        return new Response($html, Response::HTTP_OK, [
            'Content-Type' => 'text/html',
            'Content-Disposition' => 'attachment; filename="products_' . date('Y-m-d') . '.html"',
        ]);
    }

    /**
     * Génère le contenu HTML du rapport produits.
     *
     * Produit un document HTML autonome (CSS inline, pas de dépendances
     * externes) avec en-tête, cartes statistiques, placeholder graphique
     * et tableau des produits. Les lignes en stock faible (quantity < 10)
     * reçoivent la classe CSS 'low-stock' (fond jaune).
     * Les descriptions sont tronquées à 50 caractères.
     *
     * @param array $products   Liste des produits à afficher
     * @param array $statistics Statistiques agrégées du catalogue
     * @return string Document HTML complet
     */
    private function generatePdfHtml(array $products, array $statistics): string
    {
        $html = '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Produits - Symphony Project</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #007bff;
            margin: 0;
        }
        .header p {
            color: #666;
            margin: 5px 0 0 0;
        }
        .statistics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #007bff;
        }
        .stat-card h3 {
            margin: 0 0 10px 0;
            color: #666;
            font-size: 14px;
        }
        .stat-card .value {
            font-size: 24px;
            font-weight: bold;
            color: #007bff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        table th, table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        table th {
            background-color: #007bff;
            color: white;
            font-weight: bold;
        }
        table tr:hover {
            background-color: #f5f5f5;
        }
        .low-stock {
            background-color: #fff3cd !important;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
            font-size: 12px;
        }
        .chart-placeholder {
            background: #f8f9fa;
            border: 2px dashed #ccc;
            padding: 40px;
            text-align: center;
            margin: 20px 0;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rapport des Produits</h1>
        <p>Généré le ' . date('d/m/Y à H:i') . '</p>
    </div>

    <div class="statistics">
        <div class="stat-card">
            <h3>Total Produits</h3>
            <div class="value">' . ($statistics['total_products'] ?? 0) . '</div>
        </div>
        <div class="stat-card">
            <h3>Valeur Totale</h3>
            <div class="value">' . number_format($statistics['total_value'] ?? 0, 2) . ' €</div>
        </div>
        <div class="stat-card">
            <h3>Quantité Totale</h3>
            <div class="value">' . ($statistics['total_quantity'] ?? 0) . '</div>
        </div>
        <div class="stat-card">
            <h3>Prix Moyen</h3>
            <div class="value">' . number_format($statistics['average_price'] ?? 0, 2) . ' €</div>
        </div>
        <div class="stat-card">
            <h3>Stock Faible</h3>
            <div class="value">' . ($statistics['low_stock_products'] ?? 0) . '</div>
        </div>
    </div>

    <div class="chart-placeholder">
        <p>📊 Graphique des ventes par période (à implémenter avec Chart.js)</p>
    </div>

    <h2>Liste des Produits</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Description</th>
                <th>Prix</th>
                <th>Quantité</th>
                <th>Valeur Totale</th>
                <th>Créé le</th>
            </tr>
        </thead>
        <tbody>';

        foreach ($products as $product) {
            $isLowStock = $product->getQuantity() < 10;
            $rowClass = $isLowStock ? 'low-stock' : '';
            
            $html .= '
            <tr class="' . $rowClass . '">
                <td>' . $product->getId() . '</td>
                <td>' . htmlspecialchars($product->getName()) . '</td>
                <td>' . htmlspecialchars(substr($product->getDescription(), 0, 50)) . '...</td>
                <td>' . number_format($product->getPrice(), 2) . ' €</td>
                <td>' . $product->getQuantity() . '</td>
                <td>' . number_format($product->getPrice() * $product->getQuantity(), 2) . ' €</td>
                <td>' . $product->getCreatedAt()->format('d/m/Y H:i') . '</td>
            </tr>';
        }

        $html .= '
        </tbody>
    </table>

    <div class="footer">
        <p>Symphony Project - Rapport généré automatiquement</p>
        <p>Document confidentiel - Usage interne uniquement</p>
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Génère le rapport statistiques détaillé (HTML/PDF simulé).
     *
     * Consolide quatre sources de données :
     *   - getStatistics()         : agrégats globaux
     *   - findByQuantityBelow(10) : produits en stock faible
     *   - findTopValueProducts(10): top 10 par valeur
     *   - findRecentlyCreated(10) : 10 derniers produits créés
     *
     * @return Response Réponse HTML avec Content-Disposition attachment
     */
    public function generateStatisticsPdf(): Response
    {
        $statistics = $this->productRepository->getStatistics();
        $lowStockProducts = $this->productRepository->findByQuantityBelow(10);
        $topValueProducts = $this->productRepository->findTopValueProducts(10);
        $recentProducts = $this->productRepository->findRecentlyCreated(10);
        
        $html = $this->generateStatisticsHtml($statistics, $lowStockProducts, $topValueProducts, $recentProducts);
        
        return new Response($html, Response::HTTP_OK, [
            'Content-Type' => 'text/html',
            'Content-Disposition' => 'attachment; filename="statistics_' . date('Y-m-d') . '.html"',
        ]);
    }

    /**
     * Génère le contenu HTML du rapport statistiques.
     *
     * Produit un document HTML autonome avec quatre sections :
     *   1. Statistiques générales (tableau métrique/valeur)
     *   2. Alertes stock faible (affichée uniquement si count > 0)
     *   3. Top 10 produits par valeur
     *   4. 10 derniers produits créés
     *
     * @param array $statistics       Agrégats globaux du catalogue
     * @param array $lowStockProducts Produits en stock faible (qty < 10)
     * @param array $topValueProducts Top 10 produits par valeur (tableau mixte)
     * @param array $recentProducts   10 derniers produits créés
     * @return string Document HTML complet
     */
    private function generateStatisticsHtml(array $statistics, array $lowStockProducts, array $topValueProducts, array $recentProducts): string
    {
        $html = '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Statistiques - Symphony Project</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #007bff;
            margin: 0;
        }
        .section {
            margin-bottom: 30px;
        }
        .section h2 {
            color: #007bff;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th, table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        table th {
            background-color: #007bff;
            color: white;
        }
        .alert {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rapport Statistiques</h1>
        <p>Généré le ' . date('d/m/Y à H:i') . '</p>
    </div>

    <div class="section">
        <h2>📊 Statistiques Générales</h2>
        <table>
            <tr>
                <th>Métrique</th>
                <th>Valeur</th>
            </tr>
            <tr>
                <td>Total Produits</td>
                <td>' . ($statistics['total_products'] ?? 0) . '</td>
            </tr>
            <tr>
                <td>Valeur Totale</td>
                <td>' . number_format($statistics['total_value'] ?? 0, 2) . ' €</td>
            </tr>
            <tr>
                <td>Quantité Totale</td>
                <td>' . ($statistics['total_quantity'] ?? 0) . '</td>
            </tr>
            <tr>
                <td>Prix Moyen</td>
                <td>' . number_format($statistics['average_price'] ?? 0, 2) . ' €</td>
            </tr>
            <tr>
                <td>Prix Minimum</td>
                <td>' . number_format($statistics['min_price'] ?? 0, 2) . ' €</td>
            </tr>
            <tr>
                <td>Prix Maximum</td>
                <td>' . number_format($statistics['max_price'] ?? 0, 2) . ' €</td>
            </tr>
            <tr>
                <td>Produits en Stock Faible</td>
                <td>' . ($statistics['low_stock_products'] ?? 0) . '</td>
            </tr>
        </table>
    </div>';

        if (count($lowStockProducts) > 0) {
            $html .= '
    <div class="section">
        <h2>⚠️ Alertes Stock Faible</h2>
        <div class="alert">
            <strong>Attention:</strong> ' . count($lowStockProducts) . ' produits ont un stock inférieur à 10 unités.
        </div>
        <table>
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Prix</th>
                </tr>
            </thead>
            <tbody>';
            
            foreach ($lowStockProducts as $product) {
                $html .= '
                <tr>
                    <td>' . htmlspecialchars($product->getName()) . '</td>
                    <td>' . $product->getQuantity() . '</td>
                    <td>' . number_format($product->getPrice(), 2) . ' €</td>
                </tr>';
            }
            
            $html .= '
            </tbody>
        </table>
    </div>';
        }

        $html .= '
    <div class="section">
        <h2>🏆 Top 10 Produits par Valeur</h2>
        <table>
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Prix Unitaire</th>
                    <th>Valeur Totale</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($topValueProducts as $product) {
            $html .= '
            <tr>
                <td>' . htmlspecialchars($product->getName()) . '</td>
                <td>' . $product->getQuantity() . '</td>
                <td>' . number_format($product->getPrice(), 2) . ' €</td>
                <td>' . number_format($product->getPrice() * $product->getQuantity(), 2) . ' €</td>
            </tr>';
        }
        
        $html .= '
        </tbody>
    </table>
    </div>

    <div class="section">
        <h2>🆕 10 Derniers Produits Créés</h2>
        <table>
            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Prix</th>
                    <th>Quantité</th>
                    <th>Créé le</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($recentProducts as $product) {
            $html .= '
            <tr>
                <td>' . htmlspecialchars($product->getName()) . '</td>
                <td>' . number_format($product->getPrice(), 2) . ' €</td>
                <td>' . $product->getQuantity() . '</td>
                <td>' . $product->getCreatedAt()->format('d/m/Y H:i') . '</td>
            </tr>';
        }
        
        $html .= '
        </tbody>
    </table>
    </div>

    <div style="text-align: center; margin-top: 30px; color: #666; font-size: 12px;">
        <p>Symphony Project - Rapport statistiques généré automatiquement</p>
    </div>
</body>
</html>';

        return $html;
    }
}
