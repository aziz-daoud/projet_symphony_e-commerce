<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Entity]
#[ORM\Table(name: 'customer_order')]
#[ORM\Index(name: 'idx_order_user_date', columns: ['user_id', 'created_at'])]
#[ORM\Index(name: 'idx_order_status', columns: ['status'])]
#[ORM\UniqueConstraint(name: 'uniq_order_number', columns: ['order_number'])]
class Order
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] private ?int $id = null;
    #[ORM\ManyToOne(targetEntity: User::class)] #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')] private ?User $user = null;
    #[ORM\Column(length: 24)] private string $orderNumber = '';
    #[ORM\Column(length: 30)] private string $status = 'pending';
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)] private string $subtotal = '0.00';
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, options: ['default' => '0.00'])] private string $discountAmount = '0.00';
    #[ORM\Column(length: 50, nullable: true)] private ?string $couponCode = null;
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)] private string $shipping = '0.00';
    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)] private string $total = '0.00';
    #[ORM\Column(length: 30)] private string $paymentMethod = 'cash_on_delivery';
    #[ORM\Column(length: 30)] private string $paymentStatus = 'unpaid';
    #[ORM\Column(length: 300)] private string $shippingAddress = '';
    #[ORM\Column] private \DateTimeImmutable $createdAt;
    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }
    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $v): static { $this->user = $v; return $this; }
    public function getOrderNumber(): string { return $this->orderNumber; }
    public function setOrderNumber(string $v): static { $this->orderNumber = $v; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $v): static { $this->status = $v; return $this; }
    public function getSubtotal(): string { return $this->subtotal; }
    public function setSubtotal(string|float $v): static { $this->subtotal = number_format((float)$v, 2, '.', ''); return $this; }
    public function getDiscountAmount(): string { return $this->discountAmount; }
    public function setDiscountAmount(string|float $v): static { $this->discountAmount = number_format((float)$v, 2, '.', ''); return $this; }
    public function getCouponCode(): ?string { return $this->couponCode; }
    public function setCouponCode(?string $v): static { $this->couponCode = $v; return $this; }
    public function getShipping(): string { return $this->shipping; }
    public function setShipping(string|float $v): static { $this->shipping = number_format((float)$v, 2, '.', ''); return $this; }
    public function getTotal(): string { return $this->total; }
    public function setTotal(string|float $v): static { $this->total = number_format((float)$v, 2, '.', ''); return $this; }
    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function setPaymentMethod(string $v): static { $this->paymentMethod = $v; return $this; }
    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function setPaymentStatus(string $v): static { $this->paymentStatus = $v; return $this; }
    public function getShippingAddress(): string { return $this->shippingAddress; }
    public function setShippingAddress(string $v): static { $this->shippingAddress = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
