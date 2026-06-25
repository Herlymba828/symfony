<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour ajouter les catégories et la relation avec les produits
 */
final class Version20260611000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout de la table category et de la relation product-category';
    }

    public function up(Schema $schema): void
    {
        // Création de la table category
        $this->addSql('CREATE TABLE category (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(255) NOT NULL,
            description LONGTEXT DEFAULT NULL,
            color VARCHAR(7) DEFAULT NULL,
            icon VARCHAR(50) DEFAULT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            position INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE INDEX UNIQ_64C19C1989D9B62 (slug),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Ajout de la colonne category_id dans product
        $this->addSql('ALTER TABLE product ADD category_id INT DEFAULT NULL');
        
        // Ajout de la clé étrangère
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_PRODUCT_CATEGORY 
            FOREIGN KEY (category_id) REFERENCES category (id) ON DELETE SET NULL');
        
        // Ajout de l'index
        $this->addSql('CREATE INDEX IDX_PRODUCT_CATEGORY ON product (category_id)');
    }

    public function down(Schema $schema): void
    {
        // Suppression de la clé étrangère et de l'index
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_PRODUCT_CATEGORY');
        $this->addSql('DROP INDEX IDX_PRODUCT_CATEGORY ON product');
        
        // Suppression de la colonne category_id
        $this->addSql('ALTER TABLE product DROP category_id');
        
        // Suppression de la table category
        $this->addSql('DROP TABLE category');
    }
}