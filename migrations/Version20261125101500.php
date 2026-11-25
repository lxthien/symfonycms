<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;

class Version20261125101500 extends MigrationHelper
{
    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('comment')) {
            return;
        }

        $table = $schema->getTable('comment');

        if ($table->hasColumn('news_id') && $table->getColumn('news_id')->getNotnull()) {
            $this->addSql('ALTER TABLE `comment` MODIFY `news_id` INT DEFAULT NULL');
        }

        if ($table->hasColumn('phone') && $table->getColumn('phone')->getNotnull()) {
            $this->addSql("ALTER TABLE `comment` MODIFY `phone` VARCHAR(255) NOT NULL DEFAULT ''");
        }

        $this->addColumnIfMissing($schema, 'comment', 'category_id', 'INT DEFAULT NULL');

        if (!$table->hasIndex('idx_comment_category')) {
            $this->addSql('CREATE INDEX idx_comment_category ON `comment` (`category_id`)');
        }

        $hasCategoryFk = false;
        foreach ($table->getForeignKeys() as $fk) {
            if ($fk->getLocalColumns() === ['category_id']) {
                $hasCategoryFk = true;
                break;
            }
        }
        if (!$hasCategoryFk && $schema->hasTable('news_category')) {
            $this->addSql('ALTER TABLE `comment` ADD CONSTRAINT FK_COMMENT_CATEGORY FOREIGN KEY (`category_id`) REFERENCES `news_category` (`id`) ON DELETE CASCADE');
        }
    }

    public function down(Schema $schema): void
    {
        if (!$schema->hasTable('comment')) {
            return;
        }

        $table = $schema->getTable('comment');
        foreach ($table->getForeignKeys() as $fk) {
            if ($fk->getLocalColumns() === ['category_id']) {
                $this->addSql(sprintf('ALTER TABLE `comment` DROP FOREIGN KEY `%s`', $fk->getName()));
            }
        }
        if ($table->hasIndex('idx_comment_category')) {
            $this->addSql('DROP INDEX idx_comment_category ON `comment`');
        }
        if ($table->hasColumn('category_id')) {
            $this->addSql('ALTER TABLE `comment` DROP COLUMN `category_id`');
        }
    }
}
