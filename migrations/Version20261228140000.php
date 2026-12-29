<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Indexes for two lookups that read the whole table every time: a card's
 * bonded cards (card.bonded_to) and the original of a duplicate decklist
 * (decklist.signature). They were added to the live database by hand on
 * 2026-12-28, so an index that is already there is skipped.
 */
final class Version20261228140000 extends AbstractMigration
{
    private const INDEXES = [
        'idx_perf_bonded_to' => ['card', 'bonded_to(100)'],
        'idx_perf_signature' => ['decklist', 'signature, date_creation'],
    ];

    public function getDescription(): string
    {
        return 'Index card.bonded_to and decklist.signature';
    }

    // MySQL commits DDL statements implicitly.
    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on MySQL.');

        foreach (self::INDEXES as $name => [$table, $columns]) {
            if ($this->indexExists($table, $name)) {
                $this->write("$name is already there");
                continue;
            }
            $this->addSql("ALTER TABLE $table ADD INDEX $name ($columns), ALGORITHM=INPLACE, LOCK=NONE");
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::INDEXES as $name => [$table, $columns]) {
            if ($this->indexExists($table, $name)) {
                $this->addSql("ALTER TABLE $table DROP INDEX $name");
            }
        }
    }

    private function indexExists(string $table, string $name): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
            [$table, $name]
        );
    }
}
