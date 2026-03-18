<?php

declare(strict_types=1);

namespace ShipMonk\SortedLinkedList\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260318200000 extends AbstractMigration
{

    public function getDescription(): string
    {
        return 'Create sorted_list and sorted_list_item tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE sorted_list (
                id INT AUTO_INCREMENT NOT NULL,
                name VARCHAR(255) NOT NULL,
                value_type VARCHAR(6) NOT NULL,
                created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\',
                UNIQUE INDEX UNIQ_sorted_list_name (name),
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        ');

        $this->addSql('
            CREATE TABLE sorted_list_item (
                id INT AUTO_INCREMENT NOT NULL,
                list_id INT NOT NULL,
                value_int INT DEFAULT NULL,
                value_string VARCHAR(255) DEFAULT NULL,
                position INT NOT NULL,
                INDEX idx_list_position (list_id, position),
                INDEX IDX_sorted_list_item_list (list_id),
                PRIMARY KEY(id),
                CONSTRAINT FK_sorted_list_item_list FOREIGN KEY (list_id) REFERENCES sorted_list (id) ON DELETE CASCADE
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE sorted_list_item');
        $this->addSql('DROP TABLE sorted_list');
    }

}
