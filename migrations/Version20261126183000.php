<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;

class Version20261126183000 extends MigrationHelper
{
    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('activity_album')) {
            $this->addSql('CREATE TABLE `activity_album` (
                `id` INT AUTO_INCREMENT NOT NULL,
                `cover_media_id` INT DEFAULT NULL,
                `title` VARCHAR(255) NOT NULL,
                `slug` VARCHAR(255) NOT NULL,
                `category` VARCHAR(64) NOT NULL DEFAULT \'ky-ket-hop-dong\',
                `location` VARCHAR(255) DEFAULT NULL,
                `event_date` VARCHAR(100) DEFAULT NULL,
                `description` LONGTEXT DEFAULT NULL,
                `ordering` INT NOT NULL DEFAULT 0,
                `published` TINYINT(1) NOT NULL DEFAULT 1,
                `createdAt` DATETIME NOT NULL,
                `updatedAt` DATETIME NOT NULL,
                UNIQUE INDEX `uniq_activity_album_slug` (`slug`),
                INDEX `idx_activity_album_category` (`category`),
                INDEX `idx_activity_album_pub_order` (`published`, `ordering`, `createdAt`),
                INDEX `idx_activity_album_cover` (`cover_media_id`),
                PRIMARY KEY(`id`)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

            if ($schema->hasTable('media')) {
                $this->addSql('ALTER TABLE `activity_album` ADD CONSTRAINT `FK_ACTIVITY_ALBUM_COVER` FOREIGN KEY (`cover_media_id`) REFERENCES `media` (`id`) ON DELETE SET NULL');
            }
        }

        if (!$schema->hasTable('activity_album_media')) {
            $this->addSql('CREATE TABLE `activity_album_media` (
                `id` INT AUTO_INCREMENT NOT NULL,
                `album_id` INT NOT NULL,
                `media_id` INT NOT NULL,
                `ordering` INT NOT NULL DEFAULT 0,
                `altOverride` VARCHAR(255) DEFAULT NULL,
                `captionOverride` LONGTEXT DEFAULT NULL,
                `createdAt` DATETIME NOT NULL,
                `updatedAt` DATETIME NOT NULL,
                INDEX `idx_activity_album_media_album` (`album_id`),
                INDEX `idx_activity_album_media_media` (`media_id`),
                INDEX `idx_activity_album_media_order` (`ordering`),
                PRIMARY KEY(`id`)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

            $this->addSql('ALTER TABLE `activity_album_media` ADD CONSTRAINT `FK_ACTIVITY_ALBUM_MEDIA_ALBUM` FOREIGN KEY (`album_id`) REFERENCES `activity_album` (`id`) ON DELETE CASCADE');
            if ($schema->hasTable('media')) {
                $this->addSql('ALTER TABLE `activity_album_media` ADD CONSTRAINT `FK_ACTIVITY_ALBUM_MEDIA_MEDIA` FOREIGN KEY (`media_id`) REFERENCES `media` (`id`) ON DELETE CASCADE');
            }
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->hasTable('activity_album_media')) {
            $this->addSql('DROP TABLE `activity_album_media`');
        }

        if ($schema->hasTable('activity_album')) {
            $this->addSql('DROP TABLE `activity_album`');
        }
    }
}
