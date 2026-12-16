<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216221027 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Encje station_data i forecast zamiast wydań prognoz i wag triangulacji';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE forecast (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, valid_from DATETIME NOT NULL, temperature DOUBLE PRECISION NOT NULL, precipitation_mm DOUBLE PRECISION NOT NULL, precipitation_probability INTEGER NOT NULL, wind_speed DOUBLE PRECISION NOT NULL, humidity INTEGER NOT NULL, pressure INTEGER NOT NULL, weather_condition VARCHAR(20) NOT NULL, town_id INTEGER NOT NULL, CONSTRAINT FK_2A9C784475E23604 FOREIGN KEY (town_id) REFERENCES town (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX uniq_forecast_town_time ON forecast (town_id, valid_from)');
        $this->addSql('CREATE INDEX IDX_2A9C784475E23604 ON forecast (town_id)');
        $this->addSql('CREATE TABLE station_data (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, valid_from DATETIME NOT NULL, temperature DOUBLE PRECISION NOT NULL, precipitation_mm DOUBLE PRECISION NOT NULL, precipitation_probability INTEGER NOT NULL, wind_speed DOUBLE PRECISION NOT NULL, humidity INTEGER NOT NULL, pressure INTEGER NOT NULL, weather_condition VARCHAR(20) NOT NULL, station_id INTEGER NOT NULL, CONSTRAINT FK_43C0D45E21BDB235 FOREIGN KEY (station_id) REFERENCES station (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX uniq_station_data_time ON station_data (station_id, valid_from)');
        $this->addSql('CREATE INDEX IDX_43C0D45E21BDB235 ON station_data (station_id)');
        $this->addSql('DROP TABLE forecast_entry');
        $this->addSql('DROP TABLE forecast_issue');
        $this->addSql('DROP TABLE town_station_weight');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE TABLE forecast_entry (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, valid_from DATETIME NOT NULL, temperature DOUBLE PRECISION NOT NULL, precipitation_mm DOUBLE PRECISION NOT NULL, precipitation_probability SMALLINT NOT NULL, wind_speed DOUBLE PRECISION NOT NULL, wind_direction SMALLINT NOT NULL, cloud_cover SMALLINT NOT NULL, humidity SMALLINT NOT NULL, pressure SMALLINT NOT NULL, weather_condition VARCHAR(20) NOT NULL COLLATE "BINARY", issue_id INTEGER NOT NULL, CONSTRAINT FK_3E3E0FB25E7AA58C FOREIGN KEY (issue_id) REFERENCES forecast_issue (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_3E3E0FB25E7AA58C ON forecast_entry (issue_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_entry_issue_valid_from ON forecast_entry (issue_id, valid_from)');
        $this->addSql('CREATE TABLE forecast_issue (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, issue_date DATE NOT NULL, issued_at DATETIME NOT NULL, source VARCHAR(16) NOT NULL COLLATE "BINARY", station_id INTEGER NOT NULL, CONSTRAINT FK_7B2B1FC21BDB235 FOREIGN KEY (station_id) REFERENCES station (id) ON UPDATE NO ACTION ON DELETE NO ACTION NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_7B2B1FC21BDB235 ON forecast_issue (station_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_issue_station_date ON forecast_issue (station_id, issue_date)');
        $this->addSql('CREATE TABLE town_station_weight (weight DOUBLE PRECISION NOT NULL, method VARCHAR(16) NOT NULL COLLATE "BINARY", town_id INTEGER NOT NULL, station_id INTEGER NOT NULL, PRIMARY KEY (town_id, station_id), CONSTRAINT FK_C47AD85875E23604 FOREIGN KEY (town_id) REFERENCES town (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_C47AD85821BDB235 FOREIGN KEY (station_id) REFERENCES station (id) ON UPDATE NO ACTION ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_C47AD85821BDB235 ON town_station_weight (station_id)');
        $this->addSql('CREATE INDEX IDX_C47AD85875E23604 ON town_station_weight (town_id)');
        $this->addSql('DROP TABLE forecast');
        $this->addSql('DROP TABLE station_data');
    }
}
