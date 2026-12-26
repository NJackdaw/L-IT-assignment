<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261226000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create customers, orders, order_items, and notification_logs tables for PostgreSQL';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE customers (id SERIAL NOT NULL, email VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_customers_email ON customers (email)');
        $this->addSql("COMMENT ON COLUMN customers.created_at IS '(DC2Type:datetime_immutable)'");

        $this->addSql('CREATE TABLE orders (id SERIAL NOT NULL, customer_id INT NOT NULL, total_cents BIGINT NOT NULL, status VARCHAR(32) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_orders_customer_id ON orders (customer_id)');
        $this->addSql("COMMENT ON COLUMN orders.created_at IS '(DC2Type:datetime_immutable)'");

        $this->addSql('CREATE TABLE order_items (id SERIAL NOT NULL, order_id INT NOT NULL, product_code VARCHAR(100) NOT NULL, quantity INT NOT NULL, unit_price_cents BIGINT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_order_items_order_id ON order_items (order_id)');

        $this->addSql('CREATE TABLE notification_logs (id SERIAL NOT NULL, order_id INT NOT NULL, channel VARCHAR(64) NOT NULL, recipient VARCHAR(255) NOT NULL, message TEXT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_notification_logs_order_id ON notification_logs (order_id)');
        $this->addSql("COMMENT ON COLUMN notification_logs.created_at IS '(DC2Type:datetime_immutable)'");

        $this->addSql('ALTER TABLE orders ADD CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE order_items ADD CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE notification_logs ADD CONSTRAINT fk_notification_logs_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE notification_logs DROP CONSTRAINT fk_notification_logs_order');
        $this->addSql('ALTER TABLE order_items DROP CONSTRAINT fk_order_items_order');
        $this->addSql('ALTER TABLE orders DROP CONSTRAINT fk_orders_customer');
        $this->addSql('DROP TABLE notification_logs');
        $this->addSql('DROP TABLE order_items');
        $this->addSql('DROP TABLE orders');
        $this->addSql('DROP TABLE customers');
    }
}
