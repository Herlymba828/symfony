<?php

namespace App\Service;

use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Twig\Environment;

/**
 * Service d'export des données produits.
 *
 * Fournit quatre formats d'export :
 *   - CSV (StreamedResponse pour les grands catalogues)
 *   - JSON produits (liste complète avec métadonnées)
 *   - JSON statistiques (agrégats + top valeurs + stock faible)
 *   - HTML imprimable (rapport via template Twig)
 *
 * Le CSV utilise une StreamedResponse pour éviter de charger toute la
 * réponse en mémoire. Les exports JSON et HTML retournent une Response
 * classique. Le nom de fichier inclut toujours la date courante.
 */
class ExportService
{
    /**
     * @param ProductRepository $productRepository Accès aux données produits
     * @param Environment       $twig              Moteur de rendu Twig pour le rapport HTML
     */
    public function __construct(
        private ProductRepository $productRepository,
        private Environment $twig
    ) {}

    /**
     * Exporte tous les produits au format CSV en réponse streamée.
     *
     * Utilise php://output avec fputcsv() pour écrire directement dans la
     * réponse HTTP sans buffer mémoire. Le fichier est nommé
     * "produits_YYYY-MM-DD_HH-mm.csv". Les décimaux utilisent la virgule
     * comme séparateur (format français).
     *
     * Colonnes exportées : ID, Nom, Description, Prix, Quantité,
     * Valeur totale, Créé le, Modifié le, Statut stock.
     *
     * @return StreamedResponse Réponse HTTP streamée avec Content-Type text/csv
     */
    public function exportCsv(): StreamedResponse
    {
        $products = $this->productRepository->findAll();

        $response = new StreamedResponse(function() use ($products) {
            $handle = fopen('php://output', 'w');
            
            // Headers CSV
            fputcsv($handle, [
                'ID',
                'Nom',
                'Description', 
                'Prix (€)',
                'Quantité',
                'Valeur totale (€)',
                'Créé le',
                'Modifié le',
                'Statut stock'
            ]);

            // Données
            foreach ($products as $product) {
                $totalValue = (float) $product->getPrice() * $product->getQuantity();
                $stockStatus = $this->getStockStatus($product->getQuantity());
                
                fputcsv($handle, [
                    $product->getId(),
                    $product->getName(),
                    $product->getDescription(),
                    number_format((float) $product->getPrice(), 2, ',', ''),
                    $product->getQuantity(),
                    number_format($totalValue, 2, ',', ''),
                    $product->getCreatedAt()->format('d/m/Y H:i'),
                    $product->getUpdatedAt()->format('d/m/Y H:i'),
                    $stockStatus
                ]);
            }
            
            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="produits_' . date('Y-m-d_H-i') . '.csv"');
        
        return $response;
    }

    /**
     * Exporte tous les produits au format JSON (liste complète).
     *
     * La réponse inclut une enveloppe avec la date d'export, le total
     * et le tableau de produits. Chaque produit inclut id, name,
     * description, price (float), quantity, total_value, stock_status,
     * created_at et updated_at (format ISO 8601).
     *
     * @return Response Réponse JSON avec Content-Disposition attachment
     */
    public function exportJson(): Response
    {
        $products = $this->productRepository->findAll();
        
        $data = [
            'export_date' => date('c'),
            'total_products' => count($products),
            'products' => []
        ];

        foreach ($products as $product) {
            $data['products'][] = [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'description' => $product->getDescription(),
                'price' => (float) $product->getPrice(),
                'quantity' => $product->getQuantity(),
                'total_value' => (float) $product->getPrice() * $product->getQuantity(),
                'stock_status' => $this->getStockStatus($product->getQuantity()),
                'created_at' => $product->getCreatedAt()->format('c'),
                'updated_at' => $product->getUpdatedAt()->format('c')
            ];
        }

        $response = new Response(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $response->headers->set('Content-Type', 'application/json');
        $response->headers->set('Content-Disposition', 'attachment; filename="produits_' . date('Y-m-d_H-i') . '.json"');
        
        return $response;
    }

    /**
     * Exporte les statistiques agrégées du catalogue au format JSON.
     *
     * Inclut les agrégats globaux (getStatistics()), les produits en stock
     * faible (quantity < 10) et le top 10 des produits par valeur.
     *
     * @return Response Réponse JSON statistiques avec Content-Disposition attachment
     */
    public function exportStatistics(): Response
    {
        $stats = $this->productRepository->getStatistics();
        $lowStockProducts = $this->productRepository->findByQuantityBelow(10);
        $topValueProducts = $this->productRepository->findTopValueProducts(10);

        $data = [
            'export_date' => date('c'),
            'statistics' => $stats,
            'low_stock_products' => array_map(function($product) {
                return [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'quantity' => $product->getQuantity(),
                    'price' => (float) $product->getPrice()
                ];
            }, $lowStockProducts),
            'top_value_products' => array_map(function($result) {
                $product = $result[0]; // Le produit est dans l'index 0
                $totalValue = $result['total_value']; // La valeur calculée
                
                return [
                    'id' => $product->getId(),
                    'name' => $product->getName(),
                    'quantity' => $product->getQuantity(),
                    'price' => (float) $product->getPrice(),
                    'total_value' => (float) $totalValue
                ];
            }, $topValueProducts)
        ];

        $response = new Response(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $response->headers->set('Content-Type', 'application/json');
        $response->headers->set('Content-Disposition', 'attachment; filename="statistiques_' . date('Y-m-d_H-i') . '.json"');
        
        return $response;
    }

    /**
     * Génère un rapport HTML imprimable via le template Twig.
     *
     * Calcule en amont la valeur totale du stock et les comptages de
     * produits critiques (quantity < 5) et en stock faible (5 ≤ qty < 10)
     * avant de les passer au template exports/products_report.html.twig.
     *
     * @return Response Réponse HTML avec Content-Type text/html
     */
    public function exportHtmlReport(): Response
    {
        $products = $this->productRepository->findAll();

        $totalValue = 0;
        $criticalStock = 0;
        $lowStock = 0;

        foreach ($products as $product) {
            $qty = $product->getQuantity();
            $totalValue += (float) $product->getPrice() * $qty;
            if ($qty < 5) {
                $criticalStock++;
            } elseif ($qty < 10) {
                $lowStock++;
            }
        }

        $html = $this->twig->render('exports/products_report.html.twig', [
            'products'       => $products,
            'total_value'    => $totalValue,
            'critical_stock' => $criticalStock,
            'low_stock'      => $lowStock,
        ]);

        $response = new Response($html);
        $response->headers->set('Content-Type', 'text/html; charset=UTF-8');

        return $response;
    }
}