<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'order_item')]
#[ORM\Index(name: 'idx_order_item_order', columns: ['order_id'])]
class OrderItem
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne(targetEntity: Order::class)] #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')] private ?Order $order = null;
    #[ORM\ManyToOne(targetEntity: Product::class)] #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')] private ?Product $product = null;
    #[ORM\Column(length: 180)] private string $productName = '';
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)] private string $unitPrice = '0.00';
    #[ORM\Column] private int $quantity = 1;
    public function getId(): ?int { return $this->id; }
    public function getOrder(): ?Order { return $this->order; }
    public function setOrder(?Order $v): static { $this->order = $v; return $this; }
    public function getProduct(): ?Product { return $this->product; }
    public function setProduct(?Product $v): static { $this->product = $v; return $this; }
    public function getProductName(): string { return $this->productName; }
    public function setProductName(string $v): static { $this->productName = $v; return $this; }
    public function getUnitPrice(): string { return $this->unitPrice; }
    public function setUnitPrice(string|float $v): static { $this->unitPrice = number_format((float)$v, 2, '.', ''); return $this; }
    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $v): static { $this->quantity = $v; return $this; }
}
