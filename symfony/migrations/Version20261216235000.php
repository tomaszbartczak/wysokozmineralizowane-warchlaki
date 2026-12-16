<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216235000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Logowanie e-mailem i role: kolumna username -> email, stare konta dostają ROLE_ADMIN';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE admin_user RENAME COLUMN username TO email');
        $this->addSql('DROP INDEX uniq_admin_username');
        $this->addSql('CREATE UNIQUE INDEX uniq_admin_email ON admin_user (email)');
        $this->addSql('UPDATE admin_user SET roles = \'["ROLE_ADMIN"]\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE admin_user RENAME COLUMN email TO username');
        $this->addSql('DROP INDEX uniq_admin_email');
        $this->addSql('CREATE UNIQUE INDEX uniq_admin_username ON admin_user (username)');
    }
}
