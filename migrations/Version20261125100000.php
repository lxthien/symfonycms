<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;

class Version20261125100000 extends MigrationHelper
{
    public function up(Schema $schema): void
    {
        $this->addColumnIfMissing($schema, 'rating', 'target_type', "VARCHAR(32) NOT NULL DEFAULT 'news'");
        if ($schema->hasTable('rating') && !$schema->getTable('rating')->hasIndex('idx_rating_target')) {
            $this->addSql('CREATE INDEX idx_rating_target ON `rating` (`target_type`, `news_id`)');
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->hasTable('rating')) {
            if ($schema->getTable('rating')->hasIndex('idx_rating_target')) {
                $this->addSql('DROP INDEX idx_rating_target ON `rating`');
            }
            if ($schema->getTable('rating')->hasColumn('target_type')) {
                $this->addSql('ALTER TABLE `rating` DROP COLUMN `target_type`');
            }
        }
    }
}
