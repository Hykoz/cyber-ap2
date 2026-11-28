<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128193614 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the password history table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE historique_mot_de_passe (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, hash VARCHAR(255) NOT NULL, date_creation DATETIME NOT NULL, INDEX IDX_9D876632A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE historique_mot_de_passe ADD CONSTRAINT FK_9D876632A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE historique_mot_de_passe DROP FOREIGN KEY FK_9D876632A76ED395');
        $this->addSql('DROP TABLE historique_mot_de_passe');
    }
}
