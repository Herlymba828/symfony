<?php

namespace App\Command;

use App\Service\StockAlertEmailService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Commande console de vérification et d'envoi des alertes de stock.
 *
 * Usage : php bin/console app:check-stock-alerts
 *
 * Destinée à être exécutée en tâche planifiée (cron) pour alerter
 * l'administrateur par email lorsque des produits atteignent les seuils
 * critique (< 5 unités) ou faible (< 10 unités).
 *
 * Affiche un tableau récapitulatif des produits concernés et du nombre
 * d'emails envoyés. Retourne Command::SUCCESS ou Command::FAILURE selon
 * le résultat de l'opération.
 */
#[AsCommand(
    name: 'app:check-stock-alerts',
    description: 'Vérifie les niveaux de stock et envoie des alertes par email si nécessaire',
)]
class CheckStockAlertsCommand extends Command
{
    /**
     * @param StockAlertEmailService $stockAlertEmailService Service d'envoi des emails d'alerte stock
     */
    public function __construct(
        private StockAlertEmailService $stockAlertEmailService
    ) {
        // Appel obligatoire au constructeur parent pour initialiser la commande
        parent::__construct();
    }

    /**
     * Exécute la vérification des stocks et l'envoi des alertes.
     *
     * Délègue l'intégralité de la logique à StockAlertEmailService::checkAndSendAlerts()
     * et affiche un tableau récapitulatif via SymfonyStyle.
     *
     * @param InputInterface  $input  Arguments et options de la commande
     * @param OutputInterface $output Canal de sortie console
     * @return int Command::SUCCESS (0) ou Command::FAILURE (1)
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // SymfonyStyle fournit des helpers visuels (titre, tableau, messages colorés)
        $io = new SymfonyStyle($input, $output);

        $io->title('Vérification des alertes de stock');

        try {
            // Déclenche la vérification et l'envoi des emails d'alerte
            $alerts = $this->stockAlertEmailService->checkAndSendAlerts();

            // Affiche le récapitulatif sous forme de tableau console
            $io->section('Résultats');
            $io->table(
                ['Type', 'Nombre'],
                [
                    ['Produits en stock critique', $alerts['critical']],
                    ['Produits en stock faible',   $alerts['low']],
                    ['Emails envoyés',             $alerts['emails_sent']],
                ]
            );

            // Message de synthèse selon le résultat
            if ($alerts['emails_sent'] > 0) {
                $io->success('Des alertes ont été envoyées par email.');
            } else {
                $io->info('Aucune alerte à envoyer. Tous les stocks sont corrects.');
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            // Capture toute exception inattendue et retourne un code d'échec
            $io->error('Erreur lors de la vérification des stocks : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
