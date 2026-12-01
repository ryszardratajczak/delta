<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201110302 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Products';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE products (
                id INT AUTO_INCREMENT NOT NULL,
                name VARCHAR(255) NOT NULL,
                sku VARCHAR(64) NOT NULL,
                net_price INT NOT NULL,
                stock INT NOT NULL,
                UNIQUE INDEX UNIQ_B3BA5A5AF9038C4 (sku),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci`
            SQL);
        // Written by hand: Doctrine does not generate CHECK constraints. The last line of defence, so not even a bug
        // in the code saves a negative price or stock.
        $this->addSql('ALTER TABLE products ADD CONSTRAINT chk_products_net_price CHECK (net_price >= 0)');
        $this->addSql('ALTER TABLE products ADD CONSTRAINT chk_products_stock CHECK (stock >= 0)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE products');
    }
}
