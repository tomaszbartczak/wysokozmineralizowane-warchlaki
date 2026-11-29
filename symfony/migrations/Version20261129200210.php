<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129200210 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE town ADD COLUMN type VARCHAR(10) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__town AS SELECT id, teryt_simc, name, name_search, voivodeship, county, latitude, longitude, population FROM town');
        $this->addSql('DROP TABLE town');
        $this->addSql('CREATE TABLE town (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, teryt_simc VARCHAR(7) DEFAULT NULL, name VARCHAR(100) NOT NULL, name_search VARCHAR(100) NOT NULL, voivodeship VARCHAR(50) NOT NULL, county VARCHAR(50) DEFAULT NULL, latitude DOUBLE PRECISION NOT NULL, longitude DOUBLE PRECISION NOT NULL, population INTEGER DEFAULT NULL)');
        $this->addSql('INSERT INTO town (id, teryt_simc, name, name_search, voivodeship, county, latitude, longitude, population) SELECT id, teryt_simc, name, name_search, voivodeship, county, latitude, longitude, population FROM __temp__town');
        $this->addSql('DROP TABLE __temp__town');
        $this->addSql('CREATE INDEX idx_town_name_search ON town (name_search)');
        $this->addSql('CREATE UNIQUE INDEX uniq_town_teryt_simc ON town (teryt_simc)');
    }
}
