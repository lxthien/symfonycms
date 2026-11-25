<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;

/**
 * Migrate existing ratings (70 votes) and comments (29 rows, preserving reply threads)
 * from the merged post `bao-gia-xay-nha-tron-goi` to the landing category `xay-nha-tron-goi`.
 */
class Version20261125110000 extends MigrationHelper
{
    public function up(Schema $schema): void
    {
        // Ensure FK_COMMENT_CATEGORY exists against the real `newscategory` table
        if ($schema->hasTable('comment') && $schema->hasTable('newscategory')) {
            $commentTable = $schema->getTable('comment');
            $hasCategoryFk = false;
            foreach ($commentTable->getForeignKeys() as $fk) {
                if ($fk->getLocalColumns() === ['category_id']) {
                    $hasCategoryFk = true;
                    break;
                }
            }
            if (!$hasCategoryFk && $commentTable->hasColumn('category_id')) {
                $this->addSql('ALTER TABLE `comment` ADD CONSTRAINT FK_COMMENT_CATEGORY FOREIGN KEY (`category_id`) REFERENCES `newscategory` (`id`) ON DELETE CASCADE');
            }
        }

        // 1. Move all ratings from post `bao-gia-xay-nha-tron-goi` -> category `xay-nha-tron-goi`
        $this->addSql(
            "UPDATE `rating` r
             INNER JOIN `news` n ON n.id = r.news_id AND n.url = 'bao-gia-xay-nha-tron-goi'
             INNER JOIN `newscategory` c ON c.url = 'xay-nha-tron-goi'
             SET r.target_type = 'category', r.news_id = c.id
             WHERE r.target_type = 'news'"
        );

        // 2. Move all comments (keeping `comment_id` parent-child threads intact) -> category `xay-nha-tron-goi`
        $this->addSql(
            "UPDATE `comment` cm
             INNER JOIN `news` n ON n.id = cm.news_id AND n.url = 'bao-gia-xay-nha-tron-goi'
             INNER JOIN `newscategory` c ON c.url = 'xay-nha-tron-goi'
             SET cm.category_id = c.id, cm.news_id = NULL"
        );
    }

    public function down(Schema $schema): void
    {
        // Rollback ratings back to post `bao-gia-xay-nha-tron-goi`
        $this->addSql(
            "UPDATE `rating` r
             INNER JOIN `newscategory` c ON c.id = r.news_id AND c.url = 'xay-nha-tron-goi'
             INNER JOIN `news` n ON n.url = 'bao-gia-xay-nha-tron-goi'
             SET r.target_type = 'news', r.news_id = n.id
             WHERE r.target_type = 'category'"
        );

        // Rollback comments back to post `bao-gia-xay-nha-tron-goi`
        $this->addSql(
            "UPDATE `comment` cm
             INNER JOIN `newscategory` c ON c.id = cm.category_id AND c.url = 'xay-nha-tron-goi'
             INNER JOIN `news` n ON n.url = 'bao-gia-xay-nha-tron-goi'
             SET cm.news_id = n.id, cm.category_id = NULL"
        );
    }
}
