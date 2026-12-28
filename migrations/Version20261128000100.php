<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128000100 extends AbstractMigration
{
    public function getDescription(): string { return 'Create the Tekpup shop customer, catalog, cart and order schema.'; }
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE shop_user (id SERIAL NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, full_name VARCHAR(100) NOT NULL, roles JSON NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_shop_user_email ON shop_user (email)');
        $this->addSql('CREATE TABLE category (id SERIAL NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(110) NOT NULL, description TEXT DEFAULT NULL, image VARCHAR(500) DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_64C19C15E237E06 ON category (name)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_64C19C15D9893F17 ON category (slug)');
        $this->addSql('CREATE TABLE product (id SERIAL NOT NULL, category_id INT NOT NULL, name VARCHAR(180) NOT NULL, slug VARCHAR(200) NOT NULL, description TEXT NOT NULL, image VARCHAR(500) NOT NULL, price NUMERIC(10, 2) NOT NULL, compare_at_price NUMERIC(10, 2) DEFAULT NULL, stock INT NOT NULL, is_active BOOLEAN NOT NULL, is_featured BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_product_active ON product (is_active)');
        $this->addSql('CREATE INDEX idx_product_category ON product (category_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_D34A04AD989D9B62 ON product (slug)');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_D34A04AD12469DE2 FOREIGN KEY (category_id) REFERENCES category (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE TABLE customer_address (id SERIAL NOT NULL, user_id INT NOT NULL, label VARCHAR(100) NOT NULL, recipient VARCHAR(100) NOT NULL, street VARCHAR(200) NOT NULL, city VARCHAR(100) NOT NULL, postal_code VARCHAR(20) NOT NULL, country VARCHAR(100) NOT NULL, is_default BOOLEAN NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_address_user ON customer_address (user_id)');
        $this->addSql('ALTER TABLE customer_address ADD CONSTRAINT FK_ADDRESS_USER FOREIGN KEY (user_id) REFERENCES shop_user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE TABLE shopping_cart (id SERIAL NOT NULL, user_id INT DEFAULT NULL, session_id VARCHAR(64) NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_cart_user ON shopping_cart (user_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CART_SESSION ON shopping_cart (session_id)');
        $this->addSql('ALTER TABLE shopping_cart ADD CONSTRAINT FK_CART_USER FOREIGN KEY (user_id) REFERENCES shop_user (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE TABLE cart_item (id SERIAL NOT NULL, cart_id INT NOT NULL, product_id INT NOT NULL, quantity INT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_cart_product ON cart_item (cart_id, product_id)');
        $this->addSql('ALTER TABLE cart_item ADD CONSTRAINT FK_CART_ITEM_CART FOREIGN KEY (cart_id) REFERENCES shopping_cart (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE cart_item ADD CONSTRAINT FK_CART_ITEM_PRODUCT FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE TABLE customer_order (id SERIAL NOT NULL, user_id INT NOT NULL, order_number VARCHAR(24) NOT NULL, status VARCHAR(30) NOT NULL, subtotal NUMERIC(10, 2) NOT NULL, shipping NUMERIC(10, 2) NOT NULL, total NUMERIC(10, 2) NOT NULL, payment_method VARCHAR(30) NOT NULL, payment_status VARCHAR(30) NOT NULL, shipping_address VARCHAR(300) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_order_user_date ON customer_order (user_id, created_at)');
        $this->addSql('CREATE INDEX idx_order_status ON customer_order (status)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_ORDER_NUMBER ON customer_order (order_number)');
        $this->addSql('ALTER TABLE customer_order ADD CONSTRAINT FK_ORDER_USER FOREIGN KEY (user_id) REFERENCES shop_user (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE TABLE order_item (id SERIAL NOT NULL, order_id INT NOT NULL, product_id INT DEFAULT NULL, product_name VARCHAR(180) NOT NULL, unit_price NUMERIC(10, 2) NOT NULL, quantity INT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX idx_order_item_order ON order_item (order_id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_ORDER_ITEM_ORDER FOREIGN KEY (order_id) REFERENCES customer_order (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_ORDER_ITEM_PRODUCT FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');
    }
    public function down(Schema $schema): void { foreach (['order_item','customer_order','cart_item','shopping_cart','customer_address','product','category','shop_user'] as $table) $this->addSql('DROP TABLE '.$table); }
}
