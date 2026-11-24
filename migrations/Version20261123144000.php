<?php

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;

class Version20261123144000 extends MigrationHelper
{
    public function up(Schema $schema): void
    {
        $this->addColumnIfMissing($schema, 'contact', 'sourcePage', 'VARCHAR(255) DEFAULT NULL');
        if ($schema->hasTable('contact') && $schema->getTable('contact')->hasColumn('email')) {
            $this->addSql('ALTER TABLE `contact` MODIFY `email` VARCHAR(255) DEFAULT NULL');
        }
    }

    public function down(Schema $schema): void
    {
        if ($schema->hasTable('contact') && $schema->getTable('contact')->hasColumn('sourcePage')) {
            $this->addSql('ALTER TABLE `contact` DROP COLUMN `sourcePage`');
        }
    }
}
