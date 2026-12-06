<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129185147 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE admin_user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, username VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX uniq_admin_username ON admin_user (username)');
        $this->addSql('CREATE TABLE forecast_entry (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, valid_from DATETIME NOT NULL, temperature DOUBLE PRECISION NOT NULL, precipitation_mm DOUBLE PRECISION NOT NULL, precipitation_probability SMALLINT NOT NULL, wind_speed DOUBLE PRECISION NOT NULL, wind_direction SMALLINT NOT NULL, cloud_cover SMALLINT NOT NULL, humidity SMALLINT NOT NULL, pressure SMALLINT NOT NULL, weather_condition VARCHAR(20) NOT NULL, issue_id INTEGER NOT NULL, CONSTRAINT FK_3E3E0FB25E7AA58C FOREIGN KEY (issue_id) REFERENCES forecast_issue (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX uniq_entry_issue_valid_from ON forecast_entry (issue_id, valid_from)');
        $this->addSql('CREATE INDEX IDX_3E3E0FB25E7AA58C ON forecast_entry (issue_id)');
        $this->addSql('CREATE TABLE forecast_issue (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, issue_date DATE NOT NULL, issued_at DATETIME NOT NULL, source VARCHAR(16) NOT NULL, station_id INTEGER NOT NULL, CONSTRAINT FK_7B2B1FC21BDB235 FOREIGN KEY (station_id) REFERENCES station (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX uniq_issue_station_date ON forecast_issue (station_id, issue_date)');
        $this->addSql('CREATE INDEX IDX_7B2B1FC21BDB235 ON forecast_issue (station_id)');
        $this->addSql('CREATE TABLE station (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, code VARCHAR(20) NOT NULL, name VARCHAR(100) NOT NULL, meteorologist_name VARCHAR(100) NOT NULL, latitude DOUBLE PRECISION NOT NULL, longitude DOUBLE PRECISION NOT NULL, is_active BOOLEAN NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX uniq_station_code ON station (code)');
        $this->addSql('CREATE TABLE town (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, teryt_simc VARCHAR(7) DEFAULT NULL, name VARCHAR(100) NOT NULL, name_search VARCHAR(100) NOT NULL, voivodeship VARCHAR(50) NOT NULL, county VARCHAR(50) DEFAULT NULL, latitude DOUBLE PRECISION NOT NULL, longitude DOUBLE PRECISION NOT NULL, population INTEGER DEFAULT NULL)');
        $this->addSql('CREATE INDEX idx_town_name_search ON town (name_search)');
        $this->addSql('CREATE UNIQUE INDEX uniq_town_teryt_simc ON town (teryt_simc)');
        $this->addSql('CREATE TABLE town_station_weight (weight DOUBLE PRECISION NOT NULL, method VARCHAR(16) NOT NULL, town_id INTEGER NOT NULL, station_id INTEGER NOT NULL, PRIMARY KEY (town_id, station_id), CONSTRAINT FK_C47AD85875E23604 FOREIGN KEY (town_id) REFERENCES town (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_C47AD85821BDB235 FOREIGN KEY (station_id) REFERENCES station (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_C47AD85875E23604 ON town_station_weight (town_id)');
        $this->addSql('CREATE INDEX IDX_C47AD85821BDB235 ON town_station_weight (station_id)');
        $this->addSql('CREATE TABLE vote (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, rated_date DATE NOT NULL, is_positive BOOLEAN NOT NULL, voter_token_hash VARCHAR(64) NOT NULL, ip_hash VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, town_id INTEGER NOT NULL, CONSTRAINT FK_5A10856475E23604 FOREIGN KEY (town_id) REFERENCES town (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX idx_vote_ip_limit ON vote (ip_hash, town_id, rated_date)');
        $this->addSql('CREATE UNIQUE INDEX uniq_vote_town_date_voter ON vote (town_id, rated_date, voter_token_hash)');
        $this->addSql('CREATE INDEX IDX_5A10856475E23604 ON vote (town_id)');
        $this->addSql('CREATE TABLE vote_station_share (weight DOUBLE PRECISION NOT NULL, vote_id INTEGER NOT NULL, station_id INTEGER NOT NULL, PRIMARY KEY (vote_id, station_id), CONSTRAINT FK_A6ED5C2872DCDAFC FOREIGN KEY (vote_id) REFERENCES vote (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_A6ED5C2821BDB235 FOREIGN KEY (station_id) REFERENCES station (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_A6ED5C2872DCDAFC ON vote_station_share (vote_id)');
        $this->addSql('CREATE INDEX IDX_A6ED5C2821BDB235 ON vote_station_share (station_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE admin_user');
        $this->addSql('DROP TABLE forecast_entry');
        $this->addSql('DROP TABLE forecast_issue');
        $this->addSql('DROP TABLE station');
        $this->addSql('DROP TABLE town');
        $this->addSql('DROP TABLE town_station_weight');
        $this->addSql('DROP TABLE vote');
        $this->addSql('DROP TABLE vote_station_share');
    }
}
