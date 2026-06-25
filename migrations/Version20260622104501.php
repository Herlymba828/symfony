<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260622104501 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Helpdesk API: tenant, SLA, ticket enrichi, commentaires, historique, notifications';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE tenant (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(100) NOT NULL, is_active BOOLEAN NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX uniq_tenant_slug ON tenant (slug)');
        $this->addSql("INSERT INTO tenant (name, slug, is_active, created_at) VALUES ('Default Tenant', 'default', 1, datetime('now'))");

        $this->addSql('CREATE TABLE sla (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, priority VARCHAR(255) NOT NULL, response_time_minutes INTEGER NOT NULL, resolution_time_minutes INTEGER NOT NULL, business_hours_only BOOLEAN NOT NULL, escalation_email VARCHAR(180) DEFAULT NULL, is_default BOOLEAN NOT NULL, is_active BOOLEAN NOT NULL, tenant_id INTEGER NOT NULL, CONSTRAINT FK_5A0B7A7E9033212A FOREIGN KEY (tenant_id) REFERENCES tenant (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_5A0B7A7E9033212A ON sla (tenant_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_sla_tenant_priority ON sla (tenant_id, priority)');

        $this->addSql('CREATE TABLE ticket_tag (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(50) NOT NULL, color VARCHAR(7) NOT NULL, tenant_id INTEGER NOT NULL, CONSTRAINT FK_F06CAF9033212A FOREIGN KEY (tenant_id) REFERENCES tenant (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_F06CAF9033212A ON ticket_tag (tenant_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_tag_tenant_name ON ticket_tag (tenant_id, name)');

        $this->addSql('CREATE TABLE ticket_category (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(100) NOT NULL, description CLOB DEFAULT NULL, is_active BOOLEAN NOT NULL, sort_order INTEGER NOT NULL, tenant_id INTEGER NOT NULL, parent_id INTEGER DEFAULT NULL, default_sla_id INTEGER DEFAULT NULL, CONSTRAINT FK_8325E5409033212A FOREIGN KEY (tenant_id) REFERENCES tenant (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_8325E540727ACA70 FOREIGN KEY (parent_id) REFERENCES ticket_category (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_8325E5409D7DC397 FOREIGN KEY (default_sla_id) REFERENCES sla (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_8325E5409033212A ON ticket_category (tenant_id)');
        $this->addSql('CREATE INDEX IDX_8325E540727ACA70 ON ticket_category (parent_id)');
        $this->addSql('CREATE INDEX IDX_8325E5409D7DC397 ON ticket_category (default_sla_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_category_tenant_slug ON ticket_category (tenant_id, slug)');

        $this->addSql('CREATE TEMPORARY TABLE __temp__user AS SELECT id, email, roles, password, reset_token, reset_token_expires_at FROM user');
        $this->addSql('DROP TABLE user');
        $this->addSql('CREATE TABLE user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, reset_token VARCHAR(255) DEFAULT NULL, reset_token_expires_at DATETIME DEFAULT NULL, first_name VARCHAR(100) DEFAULT NULL, last_name VARCHAR(100) DEFAULT NULL, is_active BOOLEAN NOT NULL, department VARCHAR(100) DEFAULT NULL, tenant_id INTEGER DEFAULT NULL, CONSTRAINT FK_8D93D6499033212A FOREIGN KEY (tenant_id) REFERENCES tenant (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO user (id, email, roles, password, reset_token, reset_token_expires_at, is_active, tenant_id) SELECT id, email, roles, password, reset_token, reset_token_expires_at, 1, 1 FROM __temp__user');
        $this->addSql('DROP TABLE __temp__user');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL ON user (email)');
        $this->addSql('CREATE INDEX IDX_8D93D6499033212A ON user (tenant_id)');

        $this->addSql('CREATE TEMPORARY TABLE __temp__ticket AS SELECT id, title, description, status, priority, created_at, updated_at, reporter_id, assignee_id FROM ticket');
        $this->addSql('DROP TABLE ticket');
        $this->addSql('CREATE TABLE ticket (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description CLOB NOT NULL, status VARCHAR(255) NOT NULL, priority VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, reporter_id INTEGER NOT NULL, assignee_id INTEGER DEFAULT NULL, reference VARCHAR(20) NOT NULL, due_at DATETIME DEFAULT NULL, first_response_at DATETIME DEFAULT NULL, resolved_at DATETIME DEFAULT NULL, closed_at DATETIME DEFAULT NULL, sla_breached BOOLEAN NOT NULL, tenant_id INTEGER NOT NULL, category_id INTEGER DEFAULT NULL, sla_id INTEGER DEFAULT NULL, CONSTRAINT FK_97A0ADA3E1CFE6F5 FOREIGN KEY (reporter_id) REFERENCES user (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_97A0ADA359EC7D60 FOREIGN KEY (assignee_id) REFERENCES user (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_97A0ADA39033212A FOREIGN KEY (tenant_id) REFERENCES tenant (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_97A0ADA312469DE2 FOREIGN KEY (category_id) REFERENCES ticket_category (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_97A0ADA37A2CC8C4 FOREIGN KEY (sla_id) REFERENCES sla (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO ticket (id, title, description, status, priority, created_at, updated_at, reporter_id, assignee_id, reference, sla_breached, tenant_id) SELECT id, title, description, status, priority, created_at, updated_at, reporter_id, assignee_id, printf(\'TKT-LEGACY-%05d\', id), 0, 1 FROM __temp__ticket');
        $this->addSql('DROP TABLE __temp__ticket');
        $this->addSql("UPDATE ticket SET status = 'OPEN' WHERE lower(status) = 'open'");
        $this->addSql("UPDATE ticket SET priority = 'MEDIUM' WHERE lower(priority) IN ('normal', 'medium')");
        $this->addSql('CREATE INDEX IDX_97A0ADA3E1CFE6F5 ON ticket (reporter_id)');
        $this->addSql('CREATE INDEX IDX_97A0ADA39033212A ON ticket (tenant_id)');
        $this->addSql('CREATE INDEX IDX_97A0ADA312469DE2 ON ticket (category_id)');
        $this->addSql('CREATE INDEX IDX_97A0ADA37A2CC8C4 ON ticket (sla_id)');
        $this->addSql('CREATE INDEX idx_ticket_tenant_status ON ticket (tenant_id, status)');
        $this->addSql('CREATE UNIQUE INDEX uniq_ticket_tenant_reference ON ticket (tenant_id, reference)');
        $this->addSql('CREATE INDEX idx_ticket_assignee ON ticket (assignee_id)');

        $this->addSql('CREATE TABLE ticket_ticket_tag (ticket_id INTEGER NOT NULL, ticket_tag_id INTEGER NOT NULL, PRIMARY KEY (ticket_id, ticket_tag_id), CONSTRAINT FK_9663FEFB700047D2 FOREIGN KEY (ticket_id) REFERENCES ticket (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_9663FEFBC09009DA FOREIGN KEY (ticket_tag_id) REFERENCES ticket_tag (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_9663FEFB700047D2 ON ticket_ticket_tag (ticket_id)');
        $this->addSql('CREATE INDEX IDX_9663FEFBC09009DA ON ticket_ticket_tag (ticket_tag_id)');

        $this->addSql('CREATE TABLE ticket_assignment (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, reason CLOB DEFAULT NULL, is_current BOOLEAN NOT NULL, assigned_at DATETIME NOT NULL, unassigned_at DATETIME DEFAULT NULL, ticket_id INTEGER NOT NULL, assigned_to_id INTEGER NOT NULL, assigned_by_id INTEGER NOT NULL, CONSTRAINT FK_A656D6EE700047D2 FOREIGN KEY (ticket_id) REFERENCES ticket (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_A656D6EEF4BD7827 FOREIGN KEY (assigned_to_id) REFERENCES user (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_A656D6EE6E6F1246 FOREIGN KEY (assigned_by_id) REFERENCES user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_A656D6EE700047D2 ON ticket_assignment (ticket_id)');
        $this->addSql('CREATE INDEX IDX_A656D6EEF4BD7827 ON ticket_assignment (assigned_to_id)');
        $this->addSql('CREATE INDEX IDX_A656D6EE6E6F1246 ON ticket_assignment (assigned_by_id)');

        $this->addSql('CREATE TABLE ticket_attachment (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, original_name VARCHAR(255) NOT NULL, stored_name VARCHAR(255) NOT NULL, mime_type VARCHAR(100) NOT NULL, size_bytes INTEGER NOT NULL, storage_path VARCHAR(500) NOT NULL, created_at DATETIME NOT NULL, ticket_id INTEGER NOT NULL, uploaded_by_id INTEGER NOT NULL, CONSTRAINT FK_EFCC4BEF700047D2 FOREIGN KEY (ticket_id) REFERENCES ticket (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_EFCC4BEFA2B28FE8 FOREIGN KEY (uploaded_by_id) REFERENCES user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_EFCC4BEF700047D2 ON ticket_attachment (ticket_id)');
        $this->addSql('CREATE INDEX IDX_EFCC4BEFA2B28FE8 ON ticket_attachment (uploaded_by_id)');

        $this->addSql('CREATE TABLE ticket_comment (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, content CLOB NOT NULL, is_internal BOOLEAN NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, ticket_id INTEGER NOT NULL, author_id INTEGER NOT NULL, CONSTRAINT FK_98B80B3E700047D2 FOREIGN KEY (ticket_id) REFERENCES ticket (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_98B80B3EF675F31B FOREIGN KEY (author_id) REFERENCES user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_98B80B3E700047D2 ON ticket_comment (ticket_id)');
        $this->addSql('CREATE INDEX IDX_98B80B3EF675F31B ON ticket_comment (author_id)');

        $this->addSql('CREATE TABLE ticket_history (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, "action" VARCHAR(50) NOT NULL, field_name VARCHAR(50) DEFAULT NULL, old_value CLOB DEFAULT NULL, new_value CLOB DEFAULT NULL, metadata CLOB DEFAULT NULL, created_at DATETIME NOT NULL, ticket_id INTEGER NOT NULL, actor_id INTEGER DEFAULT NULL, CONSTRAINT FK_2B762919700047D2 FOREIGN KEY (ticket_id) REFERENCES ticket (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_2B76291910DAF24A FOREIGN KEY (actor_id) REFERENCES user (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_2B762919700047D2 ON ticket_history (ticket_id)');
        $this->addSql('CREATE INDEX IDX_2B76291910DAF24A ON ticket_history (actor_id)');

        $this->addSql('CREATE TABLE notification (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, type VARCHAR(50) NOT NULL, title VARCHAR(255) NOT NULL, body CLOB NOT NULL, payload CLOB DEFAULT NULL, channel VARCHAR(20) NOT NULL, is_read BOOLEAN NOT NULL, read_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, tenant_id INTEGER NOT NULL, user_id INTEGER NOT NULL, CONSTRAINT FK_BF5476CA9033212A FOREIGN KEY (tenant_id) REFERENCES tenant (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_BF5476CAA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_BF5476CA9033212A ON notification (tenant_id)');
        $this->addSql('CREATE INDEX IDX_BF5476CAA76ED395 ON notification (user_id)');

        $this->addSql('CREATE TABLE messenger_messages (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, body CLOB NOT NULL, headers CLOB NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL)');
        $this->addSql('CREATE INDEX IDX_75EA56E0FB7336F0 ON messenger_messages (queue_name)');
        $this->addSql('CREATE INDEX IDX_75EA56E0E3BD61CE ON messenger_messages (available_at)');
        $this->addSql('CREATE INDEX IDX_75EA56E016BA31DB ON messenger_messages (delivered_at)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE messenger_messages');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE ticket_history');
        $this->addSql('DROP TABLE ticket_comment');
        $this->addSql('DROP TABLE ticket_attachment');
        $this->addSql('DROP TABLE ticket_assignment');
        $this->addSql('DROP TABLE ticket_ticket_tag');

        $this->addSql('CREATE TEMPORARY TABLE __temp__ticket AS SELECT id, title, description, status, priority, created_at, updated_at, reporter_id, assignee_id FROM ticket');
        $this->addSql('DROP TABLE ticket');
        $this->addSql('CREATE TABLE ticket (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description CLOB NOT NULL, status VARCHAR(20) NOT NULL, priority VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, reporter_id INTEGER NOT NULL, assignee_id INTEGER DEFAULT NULL, CONSTRAINT FK_97A0ADA3E1CFE6F5 FOREIGN KEY (reporter_id) REFERENCES user (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_97A0ADA359EC7D60 FOREIGN KEY (assignee_id) REFERENCES user (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO ticket (id, title, description, status, priority, created_at, updated_at, reporter_id, assignee_id) SELECT id, title, description, status, priority, created_at, updated_at, reporter_id, assignee_id FROM __temp__ticket');
        $this->addSql('DROP TABLE __temp__ticket');
        $this->addSql('CREATE INDEX IDX_97A0ADA3E1CFE6F5 ON ticket (reporter_id)');
        $this->addSql('CREATE INDEX IDX_97A0ADA359EC7D60 ON ticket (assignee_id)');

        $this->addSql('CREATE TEMPORARY TABLE __temp__user AS SELECT id, email, roles, password, reset_token, reset_token_expires_at FROM user');
        $this->addSql('DROP TABLE user');
        $this->addSql('CREATE TABLE user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, reset_token VARCHAR(255) DEFAULT NULL, reset_token_expires_at DATETIME DEFAULT NULL)');
        $this->addSql('INSERT INTO user (id, email, roles, password, reset_token, reset_token_expires_at) SELECT id, email, roles, password, reset_token, reset_token_expires_at FROM __temp__user');
        $this->addSql('DROP TABLE __temp__user');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL ON user (email)');

        $this->addSql('DROP TABLE ticket_category');
        $this->addSql('DROP TABLE ticket_tag');
        $this->addSql('DROP TABLE sla');
        $this->addSql('DROP TABLE tenant');
    }
}
