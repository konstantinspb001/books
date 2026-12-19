<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261219154623 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE section ADD source_id INT DEFAULT NULL, ADD locale VARCHAR(5) DEFAULT \'ru\'');
        $this->addSql('ALTER TABLE section ADD CONSTRAINT FK_2D737AEF953C1C61 FOREIGN KEY (source_id) REFERENCES section (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_2D737AEF953C1C61 ON section (source_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE section DROP FOREIGN KEY FK_2D737AEF953C1C61');
        $this->addSql('DROP INDEX IDX_2D737AEF953C1C61 ON section');
        $this->addSql('ALTER TABLE section DROP source_id, DROP locale');
    }
}
