<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour ajouter le champ imageFilename aux produits et créer la table audit_log
 */
final class Version20260611013000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add imageFilename to products and create audit_log table';
    }

    public function up(Schema $schema): void
    {
        // Ajouter le champ imageFilename à la table product
        $this->addSql('ALTER TABLE product ADD image_filename VARCHAR(255) DEFAULT NULL');
        
        // Créer la table audit_log
        $this->addSql('CREATE TABLE audit_log (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(255) NOT NULL, entity_type VARCHAR(255) NOT NULL, entity_id INT DEFAULT NULL, changes LONGTEXT DEFAULT NULL, user_id VARCHAR(255) NOT NULL, user_email VARCHAR(255) NOT NULL, ip_address VARCHAR(45) NOT NULL, user_agent LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_AUDIT_LOG_ENTITY (entity_type, entity_id), INDEX IDX_AUDIT_LOG_USER (user_id), INDEX IDX_AUDIT_LOG_CREATED_AT (created_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        // Supprimer le champ imageFilename de la table product
        $this->addSql('ALTER TABLE product DROP image_filename');
        
        // Supprimer la table audit_log
        $this->addSql('DROP TABLE audit_log');
    }
}
