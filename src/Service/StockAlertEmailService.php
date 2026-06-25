<?php

namespace App\Service;

use App\Repository\ProductRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

/**
 * Service d'envoi des alertes de stock par email.
 *
 * Interroge le catalogue pour détecter les produits en stock faible ou critique,
 * puis envoie un email récapitulatif à l'administrateur via le composant Mailer.
 *
 * Seuils utilisés :
 *   - CRITICAL_THRESHOLD (5)  : stock critique — réapprovisionnement immédiat
 *   - LOW_THRESHOLD (10)      : stock faible — réapprovisionnement recommandé
 *
 * L'email admin est injecté via le paramètre $adminEmail (bind dans services.yaml →
 * variable d'environnement ADMIN_EMAIL).
 */
class StockAlertEmailService
{
    /** Seuil en dessous duquel le stock est considéré critique */
    private const CRITICAL_THRESHOLD = 5;

    /** Seuil en dessous duquel le stock est considéré faible */
    private const LOW_THRESHOLD = 10;

    /**
     * @param ProductRepository $productRepository Accès aux données produits
     * @param MailerInterface   $mailer            Composant Symfony Mailer
     * @param string            $adminEmail        Adresse email de l'administrateur (injectée via services.yaml)
     */
    public function __construct(
        private ProductRepository $productRepository,
        private MailerInterface $mailer,
        private string $adminEmail
    ) {
    }

    /**
     * Vérifie les niveaux de stock et envoie un email d'alerte si nécessaire.
     *
     * Requête deux groupes de produits :
     *   1. Critiques  : quantité < CRITICAL_THRESHOLD
     *   2. Faibles    : quantité entre CRITICAL_THRESHOLD+1 et LOW_THRESHOLD
     *
     * Un seul email récapitulatif est envoyé si au moins un groupe est non vide.
     *
     * @return array{
     *     critical: int,
     *     low: int,
     *     emails_sent: int
     * } Nombre de produits concernés et d'emails envoyés (0 ou 1)
     */
    public function checkAndSendAlerts(): array
    {
        // Requête 1 : produits en dessous du seuil critique
        $criticalProducts = $this->productRepository->findLowStockProducts(self::CRITICAL_THRESHOLD);

        // Requête 2 : produits dans la zone faible (entre critique et faible exclus)
        $lowStockProducts = $this->productRepository->findBetweenQuantity(
            self::CRITICAL_THRESHOLD + 1,
            self::LOW_THRESHOLD
        );

        $alerts = [
            'critical'     => count($criticalProducts),
            'low'          => count($lowStockProducts),
            'emails_sent'  => 0,
        ];

        // N'envoie l'email que si au moins un produit est concerné
        if (count($criticalProducts) > 0 || count($lowStockProducts) > 0) {
            $this->sendStockAlertEmail($criticalProducts, $lowStockProducts);
            $alerts['emails_sent'] = 1;
        }

        return $alerts;
    }

    /**
     * Envoie l'email récapitulatif des alertes de stock à l'administrateur.
     *
     * Utilise un template Twig (emails/stock_alert.html.twig) pour le corps HTML.
     * Le contexte transmis au template inclut les deux listes de produits et
     * les seuils pour l'affichage conditionnel.
     *
     * @param Product[] $criticalProducts Produits en stock critique (< CRITICAL_THRESHOLD)
     * @param Product[] $lowStockProducts Produits en stock faible (< LOW_THRESHOLD)
     * @throws \Symfony\Component\Mailer\Exception\TransportExceptionInterface En cas d'échec d'envoi
     */
    private function sendStockAlertEmail(array $criticalProducts, array $lowStockProducts): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('noreply@symphony-project.com', 'Symphony - Gestion de Stock'))
            ->to(new Address($this->adminEmail))           // Destinataire injecté depuis .env
            ->subject('⚠️ Alerte Stock - Produits en stock faible ou critique')
            ->htmlTemplate('emails/stock_alert.html.twig') // Template Twig dédié aux alertes
            ->context([
                'criticalProducts'  => $criticalProducts,
                'lowStockProducts'  => $lowStockProducts,
                'criticalThreshold' => self::CRITICAL_THRESHOLD,
                'lowThreshold'      => self::LOW_THRESHOLD,
            ]);

        $this->mailer->send($email);
    }

    /**
     * Envoie une alerte immédiate pour un produit spécifique venant de passer en stock critique.
     *
     * Destinée à être appelée en temps réel depuis un événement ou un listener,
     * contrairement à checkAndSendAlerts() qui est utilisé en mode batch (cron).
     *
     * @param string $productName Nom du produit concerné
     * @param int    $quantity    Quantité actuelle en stock
     * @throws \Symfony\Component\Mailer\Exception\TransportExceptionInterface En cas d'échec d'envoi
     */
    public function sendImmediateAlert(string $productName, int $quantity): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('noreply@symphony-project.com', 'Symphony - Gestion de Stock'))
            ->to(new Address($this->adminEmail))
            ->subject('🚨 Alerte Stock Immédiate - ' . $productName)
            ->htmlTemplate('emails/immediate_stock_alert.html.twig') // Template dédié aux alertes instantanées
            ->context([
                'productName'       => $productName,
                'quantity'          => $quantity,
                'criticalThreshold' => self::CRITICAL_THRESHOLD,
            ]);

        $this->mailer->send($email);
    }
}
