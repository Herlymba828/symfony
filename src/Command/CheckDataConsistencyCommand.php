<?php

namespace App\Command;

use App\Entity\Product;
use App\Entity\StockMovement;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'app:check-data-consistency', description: 'Vérifie et corrige les incohérences de données')]
class CheckDataConsistencyCommand extends Command
{

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('fix', null, InputOption::VALUE_NONE, 'Corriger automatiquement les incohérences détectées')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $fix = $input->getOption('fix');

        $io->title('Vérification de cohérence des données');

        $this->checkStockConsistency($io, $fix);

        $io->success('Vérification terminée !');
        return Command::SUCCESS;
    }

    private function checkStockConsistency(SymfonyStyle $io, bool $fix): void
    {
        $io->section('Vérification de la cohérence stock');
        $productRepository = $this->entityManager->getRepository(Product::class);
        $products = $productRepository->findAll();
        $inconsistencies = 0;

        foreach ($products as $product) {
            /** @var Product $product */
            $calculatedStock = $this->calculateStockFromMovements($product);
            $actualStock = $product->getQuantity();

            if ($calculatedStock !== $actualStock) {
                $inconsistencies++;
                $io->warning(sprintf(
                    'Produit "%s" (ID: %d) - Stock calculé: %d, Stock enregistré: %d',
                    $product->getName(),
                    $product->getId(),
                    $calculatedStock,
                    $actualStock
                ));

                if ($fix) {
                    $product->setQuantity($calculatedStock);
                    $io->success(sprintf('Stock corrigé pour le produit "%s" vers %d', $product->getName(), $calculatedStock));
                }
            }
        }

        if ($inconsistencies === 0) {
            $io->success('Aucune incohérence de stock détectée !');
        } else {
            $io->warning(sprintf('%d incohérence(s) de stock détectée(s)', $inconsistencies));
        }

        if ($fix) {
            $this->entityManager->flush();
            $io->success('Corrections appliquées avec succès !');
        }
    }

    private function calculateStockFromMovements(Product $product): int
    {
        $movementRepository = $this->entityManager->getRepository(StockMovement::class);
        $movements = $movementRepository->findBy(['product' => $product], ['createdAt' => 'ASC']);

        if (empty($movements)) {
            return $product->getQuantity();
        }

        return end($movements)->getNewQuantity();
    }
}
