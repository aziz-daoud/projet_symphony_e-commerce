<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128000200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add brand, coupon tables, product.brand_id, and order coupon/discount columns.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE brand (id SERIAL NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(110) NOT NULL, description TEXT DEFAULT NULL, website VARCHAR(500) DEFAULT NULL, logo VARCHAR(500) DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BRAND_NAME ON brand (name)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_BRAND_SLUG ON brand (slug)');

        $this->addSql('CREATE TABLE coupon (id SERIAL NOT NULL, code VARCHAR(50) NOT NULL, discount_type VARCHAR(20) NOT NULL, discount_value NUMERIC(10, 2) NOT NULL, min_order_amount NUMERIC(10, 2) DEFAULT NULL, usage_limit INT DEFAULT NULL, usage_count INT NOT NULL, expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, is_active BOOLEAN NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_COUPON_CODE ON coupon (code)');

        $this->addSql('ALTER TABLE product ADD brand_id INT DEFAULT NULL');
        $this->addSql('CREATE INDEX idx_product_brand ON product (brand_id)');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_PRODUCT_BRAND FOREIGN KEY (brand_id) REFERENCES brand (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('ALTER TABLE customer_order ADD discount_amount NUMERIC(10, 2) NOT NULL DEFAULT 0.00');
        $this->addSql('ALTER TABLE customer_order ADD coupon_code VARCHAR(50) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE customer_order DROP COLUMN discount_amount');
        $this->addSql('ALTER TABLE customer_order DROP COLUMN coupon_code');
        $this->addSql('ALTER TABLE product DROP CONSTRAINT FK_PRODUCT_BRAND');
        $this->addSql('DROP INDEX idx_product_brand');
        $this->addSql('ALTER TABLE product DROP COLUMN brand_id');
        $this->addSql('DROP TABLE coupon');
        $this->addSql('DROP TABLE brand');
    }
}
