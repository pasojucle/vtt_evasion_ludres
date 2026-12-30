<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261220164126 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE content_article (id INT AUTO_INCREMENT NOT NULL, content_id VARCHAR(255) DEFAULT NULL, title VARCHAR(255) DEFAULT NULL, text LONGTEXT NOT NULL, INDEX IDX_DD32D7D584A0A3ED (content_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE content_tmp (id VARCHAR(255) NOT NULL, parameters JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', youtube_embed LONGTEXT DEFAULT NULL, youtube_embed_url VARCHAR(255) DEFAULT NULL, media_type VARCHAR(255) DEFAULT \'none\' NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE content_tmp_background (content_tmp_id VARCHAR(255) NOT NULL, background_id INT NOT NULL, INDEX IDX_91A2715DDADA919A (content_tmp_id), INDEX IDX_91A2715DC93D69EA (background_id), PRIMARY KEY(content_tmp_id, background_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE content_widget (id INT AUTO_INCREMENT NOT NULL, content_id VARCHAR(255) DEFAULT NULL, disabled_by_id INT DEFAULT NULL, title VARCHAR(255) NOT NULL, text LONGTEXT NOT NULL, type VARCHAR(255) DEFAULT \'text\' NOT NULL, start_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', end_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', filename VARCHAR(255) DEFAULT NULL, url VARCHAR(255) DEFAULT NULL, button_label VARCHAR(30) DEFAULT NULL, order_by INT DEFAULT NULL, disabled_at DATETIME DEFAULT NULL, INDEX IDX_EDCF6E7C84A0A3ED (content_id), INDEX IDX_EDCF6E7C1688BE50 (disabled_by_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
 }

    public function postUp(Schema $schema): void
    {
        $this->connection->executeQuery('INSERT INTO content_tmp (id, parameters, youtube_embed, youtube_embed_url, media_type) SELECT route, parameters, youtube_embed, null, \'background\' FROM content WHERE kind LIKE \'%background%\' AND parent_id IS NULL') ;
        $this->connection->executeQuery('INSERT INTO content_tmp (id, parameters, youtube_embed, youtube_embed_url, media_type) SELECT route, parameters, youtube_embed, null, \'carrousel\' FROM content WHERE kind LIKE \'%carrousel%\' AND parent_id IS NULL'); 
        $this->connection->executeQuery('INSERT INTO content_tmp (id, parameters, youtube_embed, youtube_embed_url, media_type) SELECT route, parameters, youtube_embed, url, \'youtubeEmbed\' FROM content WHERE kind LIKE \'%video%\' AND parent_id IS NULL'); 

        $this->connection->executeQuery('INSERT INTO content_tmp_background (content_tmp_id, background_id) SELECT c.route, cb.background_id FROM content_background as cb INNER JOIN content as c ON c.id = cb.content_id WHERE c.id = cb.content_id');

        $this->connection->executeQuery('INSERT INTO content_article (content_id, title, text) SELECT route, title, content FROM content  WHERE content !=\'\' AND parent_id IS NULL'); 

        $this->connection->executeQuery('INSERT INTO content_widget (content_id, disabled_by_id, title, text, type, start_at, end_at, filename, url, button_label, order_by, disabled_at)
          SELECT route, disabled_by_id, title, COALESCE(content, \'\'), \'flash\', start_at, end_at, filename, url, button_label, order_by, disabled_at FROM content WHERE kind =\'home-flash\''); 
        $this->connection->executeQuery('INSERT INTO content_widget (content_id, disabled_by_id, title, text, type, start_at, end_at, filename, url, button_label, order_by, disabled_at)
          SELECT route, disabled_by_id, title, COALESCE(content, \'\'), \'text\', start_at, end_at, filename, url, button_label, order_by, disabled_at FROM content WHERE kind =\'home-content\''); 

        $schemaName = $this->connection->getDatabase();
        $fks = $this->connection->fetchAllAssociative("
            SELECT TABLE_NAME, CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE CONSTRAINT_SCHEMA = ?
              AND REFERENCED_TABLE_NAME IN ('content', 'content_background')
        ", [$schemaName]);

        $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($fks as $fk) {
            $this->connection->executeStatement(sprintf(
                'ALTER TABLE `%s` DROP FOREIGN KEY `%s`',
                $fk['TABLE_NAME'],
                $fk['CONSTRAINT_NAME']
            ));
        }

        $this->connection->executeQuery('DROP TABLE content;');
        $this->connection->executeQuery('DROP TABLE content_background;');

        $this->connection->executeQuery('RENAME TABLE content_tmp TO content;');
        $this->connection->executeQuery('RENAME TABLE content_tmp_background TO content_background;');

        $this->connection->executeQuery('ALTER TABLE content_background CHANGE content_tmp_id content_id VARCHAR(255) NOT NULL;');

        $this->connection->executeQuery('ALTER TABLE content_background ADD CONSTRAINT FK_255102A284A0A3ED FOREIGN KEY (content_id) REFERENCES content (id) ON DELETE CASCADE');
        $this->connection->executeQuery('ALTER TABLE content_background ADD CONSTRAINT FK_255102A2C93D69EA FOREIGN KEY (background_id) REFERENCES background (id) ON DELETE CASCADE');
        $this->connection->executeQuery('ALTER TABLE content_background RENAME INDEX idx_91a2715ddada919a TO IDX_255102A284A0A3ED');
        $this->connection->executeQuery('ALTER TABLE content_background RENAME INDEX idx_91a2715dc93d69ea TO IDX_255102A2C93D69EA');
        $this->connection->executeQuery('ALTER TABLE content_article ADD CONSTRAINT FK_DD32D7D584A0A3ED FOREIGN KEY (content_id) REFERENCES content (id)');
        $this->connection->executeQuery('ALTER TABLE content_widget ADD CONSTRAINT FK_EDCF6E7C84A0A3ED FOREIGN KEY (content_id) REFERENCES content (id)');
        $this->connection->executeQuery('ALTER TABLE content_widget ADD CONSTRAINT FK_EDCF6E7C1688BE50 FOREIGN KEY (disabled_by_id) REFERENCES user (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE content_background RENAME INDEX idx_255102a2c93d69ea TO IDX_91A2715DC93D69EA');
        $this->addSql('ALTER TABLE content_background RENAME INDEX idx_255102a284a0a3ed TO IDX_91A2715DDADA919A');
        $this->addSql('ALTER TABLE content_article DROP FOREIGN KEY FK_DD32D7D584A0A3ED');
        $this->addSql('ALTER TABLE content_background DROP FOREIGN KEY FK_91A2715DDADA919A');
        $this->addSql('ALTER TABLE content_background DROP FOREIGN KEY FK_91A2715DC93D69EA');
        $this->addSql('ALTER TABLE content_widget DROP FOREIGN KEY FK_EDCF6E7C1688BE50');
        $this->addSql('DROP TABLE content_article');
        $this->addSql('DROP TABLE content');
        $this->addSql('DROP TABLE content_background');
        $this->addSql('DROP TABLE content_widget');
    }
}
