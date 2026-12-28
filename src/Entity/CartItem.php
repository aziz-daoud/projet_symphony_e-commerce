<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'cart_item')]
#[ORM\UniqueConstraint(name: 'uniq_cart_product', columns: ['cart_id', 'product_id'])]
class CartItem
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne(targetEntity: Cart::class)] #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')] private ?Cart $cart = null;
    #[ORM\ManyToOne(targetEntity: Product::class)] #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')] private ?Product $product = null;
    #[ORM\Column] private int $quantity = 1;
    public function getId(): ?int { return $this->id; }
    public function getCart(): ?Cart { return $this->cart; }
    public function setCart(?Cart $v): static { $this->cart = $v; return $this; }
    public function getProduct(): ?Product { return $this->product; }
    public function setProduct(?Product $v): static { $this->product = $v; return $this; }
    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $v): static { $this->quantity = max(1, $v); return $this; }
}
