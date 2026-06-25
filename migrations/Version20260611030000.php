<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260611030000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Synchronisation du schéma : types par défaut et index';
    }

    public function up(Schema $schema): void
    {
        // Corriger les colonnes nullable dans category
        $this->addSql("ALTER TABLE category CHANGE color color VARCHAR(7) DEFAULT NULL, CHANGE icon icon VARCHAR(50) DEFAULT NULL");

        // Corriger image_filename dans product
        $this->addSql("ALTER TABLE product CHANGE image_filename image_filename VARCHAR(255) DEFAULT NULL");

        // Corriger created_at dans stock_movement (DateTimeImmutable → DATETIME)
        $this->addSql("ALTER TABLE stock_movement CHANGE created_at created_at DATETIME NOT NULL");

        // Renommer les index dans product (MariaDB : DROP + ADD)
        $this->addSql("ALTER TABLE product DROP INDEX idx_product_category, ADD INDEX IDX_D34A04AD12469DE2 (category_id)");

        // Renommer les index dans stock_movement
        $this->addSql("ALTER TABLE stock_movement DROP INDEX IDX_4CA3F6484584665A, ADD INDEX IDX_BB1BC1B54584665A (product_id)");
        $this->addSql("ALTER TABLE stock_movement DROP INDEX IDX_4CA3F648A76ED395, ADD INDEX IDX_BB1BC1B5A76ED395 (user_id)");

        // Corriger le type JSON pour roles dans user
        $this->addSql("ALTER TABLE user CHANGE roles roles JSON NOT NULL");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE category CHANGE color color VARCHAR(7), CHANGE icon icon VARCHAR(50)");
        $this->addSql("ALTER TABLE product CHANGE image_filename image_filename VARCHAR(255)");
        $this->addSql("ALTER TABLE stock_movement CHANGE created_at created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)'");
        $this->addSql("ALTER TABLE product DROP INDEX IDX_D34A04AD12469DE2, ADD INDEX idx_product_category (category_id)");
        $this->addSql("ALTER TABLE stock_movement DROP INDEX IDX_BB1BC1B54584665A, ADD INDEX IDX_4CA3F6484584665A (product_id)");
        $this->addSql("ALTER TABLE stock_movement DROP INDEX IDX_BB1BC1B5A76ED395, ADD INDEX IDX_4CA3F648A76ED395 (user_id)");
        $this->addSql("ALTER TABLE user CHANGE roles roles LONGTEXT NOT NULL");
    }
}
