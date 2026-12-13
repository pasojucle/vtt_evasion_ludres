<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261213104900 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE link CHANGE order_by order_by INT DEFAULT NULL');
        $this->addSql('ALTER TABLE registration_step_group CHANGE order_by order_by INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE link CHANGE order_by order_by INT NOT NULL');
        $this->addSql('ALTER TABLE registration_step_group CHANGE order_by order_by INT NOT NULL');
    }
}
