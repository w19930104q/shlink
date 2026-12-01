<?php

declare(strict_types=1);

namespace ShlinkMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261202000000 extends AbstractMigration
{
    #[Override]
    public function up(Schema $schema): void
    {
        $table = $schema->createTable('tag_renames');
        $table->addColumn('id', Types::BIGINT, [
            'unsigned' => true,
            'autoincrement' => true,
        ]);
        $table->addColumn('old_name', Types::STRING, ['length' => 255]);
        $table->addColumn('new_name', Types::STRING, ['length' => 255]);
        $table->addColumn('created_at', Types::DATETIME_IMMUTABLE, ['default' => 'CURRENT_TIMESTAMP']);
        $table->setPrimaryKey(['id']);
        $table->addIndex(['old_name'], 'IDX_tag_renames_old_name');
        $table->addIndex(['new_name'], 'IDX_tag_renames_new_name');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $schema->dropTable('tag_renames');
    }

    #[Override]
    public function isTransactional(): bool
    {
        return ! $this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;
    }
}
