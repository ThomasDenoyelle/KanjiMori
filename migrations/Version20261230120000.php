<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Aligne la visibilité des sous-dossiers existants sur celle de leur dossier racine';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            WITH RECURSIVE tree AS (
                SELECT id, is_public FROM folder WHERE parent_id IS NULL
                UNION ALL
                SELECT child.id, tree.is_public FROM folder child JOIN tree ON child.parent_id = tree.id
            )
            UPDATE folder SET is_public = tree.is_public
            FROM tree
            WHERE folder.id = tree.id AND folder.is_public <> tree.is_public
            SQL);
    }

    public function down(Schema $schema): void
    {
        // Correction de données : rien à annuler
    }
}
