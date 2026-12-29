<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Tables for the FOSUser / FOSOAuthServer replacements. Only creates new
 * tables; nothing existing is changed, so the 3.4 site can keep running on
 * the same database (it never reads these tables).
 *
 * - reset_password_request: pending password resets (reset-password-bundle).
 *   Deleting a user deletes their requests (ON DELETE CASCADE).
 * - league_oauth2_*: league/oauth2-server-bundle clients and tokens. The
 *   'league_' prefix keeps them apart from FOSOAuthServer's oauth2_* tables;
 *   the client identifier is 80 characters to fit the FOS client ids
 *   (see App\Doctrine\LeagueClientIdentifierListener).
 *
 * After this, copy the OAuth clients with app:oauth:import-fos-clients.
 */
final class Version20261214000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create reset_password_request and league_oauth2_* tables';
    }

    // MySQL commits DDL statements implicitly.
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on MySQL.');

        $this->addSql('CREATE TABLE reset_password_request (id INT AUTO_INCREMENT NOT NULL, selector VARCHAR(20) NOT NULL, hashed_token VARCHAR(100) NOT NULL, requested_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX IDX_7CE748AA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb3');
        $this->addSql('CREATE TABLE league_oauth2_client (name VARCHAR(128) NOT NULL, secret VARCHAR(128) DEFAULT NULL, redirect_uris TEXT DEFAULT NULL, grants TEXT DEFAULT NULL, scopes TEXT DEFAULT NULL, active TINYINT NOT NULL, allow_plain_text_pkce TINYINT DEFAULT 0 NOT NULL, identifier VARCHAR(80) NOT NULL, PRIMARY KEY (identifier)) DEFAULT CHARACTER SET utf8mb3');
        $this->addSql('CREATE TABLE league_oauth2_access_token (identifier CHAR(80) NOT NULL, expiry DATETIME NOT NULL, user_identifier VARCHAR(128) DEFAULT NULL, scopes TEXT DEFAULT NULL, revoked TINYINT NOT NULL, client VARCHAR(80) NOT NULL, INDEX IDX_9E93F67BC7440455 (client), PRIMARY KEY (identifier)) DEFAULT CHARACTER SET utf8mb3');
        $this->addSql('CREATE TABLE league_oauth2_refresh_token (identifier CHAR(80) NOT NULL, expiry DATETIME NOT NULL, revoked TINYINT NOT NULL, access_token CHAR(80) DEFAULT NULL, INDEX IDX_43D95160B6A2DD68 (access_token), PRIMARY KEY (identifier)) DEFAULT CHARACTER SET utf8mb3');
        $this->addSql('CREATE TABLE league_oauth2_authorization_code (identifier CHAR(80) NOT NULL, expiry DATETIME NOT NULL, user_identifier VARCHAR(128) DEFAULT NULL, scopes TEXT DEFAULT NULL, revoked TINYINT NOT NULL, client VARCHAR(80) NOT NULL, INDEX IDX_62A90E04C7440455 (client), PRIMARY KEY (identifier)) DEFAULT CHARACTER SET utf8mb3');
        $this->addSql('ALTER TABLE reset_password_request ADD CONSTRAINT FK_7CE748AA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE league_oauth2_access_token ADD CONSTRAINT FK_9E93F67BC7440455 FOREIGN KEY (client) REFERENCES league_oauth2_client (identifier) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE league_oauth2_refresh_token ADD CONSTRAINT FK_43D95160B6A2DD68 FOREIGN KEY (access_token) REFERENCES league_oauth2_access_token (identifier) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE league_oauth2_authorization_code ADD CONSTRAINT FK_62A90E04C7440455 FOREIGN KEY (client) REFERENCES league_oauth2_client (identifier) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE league_oauth2_authorization_code');
        $this->addSql('DROP TABLE league_oauth2_refresh_token');
        $this->addSql('DROP TABLE league_oauth2_access_token');
        $this->addSql('DROP TABLE league_oauth2_client');
        $this->addSql('DROP TABLE reset_password_request');
    }
}
