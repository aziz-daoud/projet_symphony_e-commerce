<?php

namespace App\Tests\Entity;

use App\Entity\Brand;
use App\Entity\Category;
use App\Entity\Product;
use PHPUnit\Framework\TestCase;

final class ProductTest extends TestCase
{
    public function testImageUrlResolution(): void
    {
        $product = new Product();
        $this->assertStringStartsWith('https://', $product->getImageUrl());

        $product->setImage('mug-123.webp');
        $this->assertSame('/uploads/products/mug-123.webp', $product->getImageUrl());

        $product->setImage('https://example.com/photo.jpg');
        $this->assertSame('https://example.com/photo.jpg', $product->getImageUrl());
    }

    public function testCategoryAndBrandAssociation(): void
    {
        $category = (new Category())->setName('Objects')->setSlug('objects');
        $brand = (new Brand())->setName('Tekpup Studio')->setSlug('tekpup-studio');

        $product = (new Product())
            ->setName('Ceramic Mug')
            ->setCategory($category)
            ->setBrand($brand)
            ->setPrice(45.5)
            ->setStock(12);

        $this->assertSame('Objects', $product->getCategory()?->getName());
        $this->assertSame('Tekpup Studio', $product->getBrand()?->getName());
        $this->assertSame('45.50', $product->getPrice());
        $this->assertSame(12, $product->getStock());
    }
}
