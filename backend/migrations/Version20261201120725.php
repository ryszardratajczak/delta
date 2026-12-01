<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201120725 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Orders and their items';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE orders (
                id INT AUTO_INCREMENT NOT NULL,
                vat_rate INT NOT NULL,
                total_net BIGINT NOT NULL,
                total_gross BIGINT NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci`
            SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE order_items (
                id INT AUTO_INCREMENT NOT NULL,
                quantity INT NOT NULL,
                unit_net_price INT NOT NULL,
                order_id INT NOT NULL,
                product_id INT NOT NULL,
                UNIQUE INDEX uniq_order_items_order_product (order_id, product_id),
                INDEX IDX_62809DB08D9F6D38 (order_id),
                INDEX IDX_62809DB04584665A (product_id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_0900_ai_ci`
            SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items
                ADD CONSTRAINT FK_62809DB08D9F6D38 FOREIGN KEY (order_id) REFERENCES orders (id)
            SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE order_items
                ADD CONSTRAINT FK_62809DB04584665A FOREIGN KEY (product_id) REFERENCES products (id)
            SQL);
        // Written by hand: Doctrine does not generate CHECK constraints.
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT chk_orders_vat_rate CHECK (vat_rate >= 0)');
        $this->addSql('ALTER TABLE orders ADD CONSTRAINT chk_orders_total_net CHECK (total_net >= 0)');
        $this->addSql('ALTER TABLE order_items ADD CONSTRAINT chk_order_items_quantity CHECK (quantity > 0)');
        $this->addSql(
            'ALTER TABLE order_items ADD CONSTRAINT chk_order_items_unit_net_price CHECK (unit_net_price >= 0)',
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE order_items');
        $this->addSql('DROP TABLE orders');
    }
}
