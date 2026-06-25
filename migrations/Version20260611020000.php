<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour créer la table stock_movement
 */
final class Version20260611020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table stock_movement pour le suivi des mouvements de stock';
    }

    public function up(Schema $schema): void
    {
        // Création de la table stock_movement
        $this->addSql('CREATE TABLE stock_movement (
            id INT AUTO_INCREMENT NOT NULL,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            type VARCHAR(20) NOT NULL,
            quantity INT NOT NULL,
            previous_quantity INT NOT NULL,
            new_quantity INT NOT NULL,
            reason LONGTEXT DEFAULT NULL,
            created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
            INDEX IDX_4CA3F6484584665A (product_id),
            INDEX IDX_4CA3F648A76ED395 (user_id),
            INDEX idx_stock_movement_created (created_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Ajout des contraintes de clés étrangères
        $this->addSql('ALTER TABLE stock_movement 
            ADD CONSTRAINT FK_4CA3F6484584665A 
            FOREIGN KEY (product_id) 
            REFERENCES product (id) 
            ON DELETE CASCADE');

        $this->addSql('ALTER TABLE stock_movement 
            ADD CONSTRAINT FK_4CA3F648A76ED395 
            FOREIGN KEY (user_id) 
            REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // Suppression des contraintes de clés étrangères
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_4CA3F6484584665A');
        $this->addSql('ALTER TABLE stock_movement DROP FOREIGN KEY FK_4CA3F648A76ED395');
        
        // Suppression de la table
        $this->addSql('DROP TABLE stock_movement');
    }
}
