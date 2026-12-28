<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'coupon')]
#[ORM\UniqueConstraint(name: 'uniq_coupon_code', columns: ['code'])]
class Coupon
{
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED   = 'fixed';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Coupon code is required.')]
    #[Assert\Length(max: 50)]
    #[Assert\Regex(pattern: '/^[A-Z0-9_\-]+$/', message: 'Code must be uppercase letters, digits, hyphens or underscores.')]
    private string $code = '';

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: [self::TYPE_PERCENT, self::TYPE_FIXED])]
    private string $discountType = self::TYPE_PERCENT;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    #[Assert\Positive(message: 'Discount value must be positive.')]
    private string $discountValue = '0.00';

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $minOrderAmount = null;

    #[ORM\Column(nullable: true)]
    private ?int $usageLimit = null;

    #[ORM\Column]
    private int $usageCount = 0;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column]
    private bool $isActive = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct() { $this->createdAt = new \DateTimeImmutable(); }

    public function getId(): ?int { return $this->id; }
    public function getCode(): string { return $this->code; }
    public function setCode(string $v): static { $this->code = strtoupper(trim($v)); return $this; }
    public function getDiscountType(): string { return $this->discountType; }
    public function setDiscountType(string $v): static { $this->discountType = $v; return $this; }
    public function getDiscountValue(): string { return $this->discountValue; }
    public function setDiscountValue(string|float $v): static { $this->discountValue = number_format((float)$v, 2, '.', ''); return $this; }
    public function getMinOrderAmount(): ?string { return $this->minOrderAmount; }
    public function setMinOrderAmount(string|float|null $v): static { $this->minOrderAmount = ($v === null || $v === '') ? null : number_format((float)$v, 2, '.', ''); return $this; }
    public function getUsageLimit(): ?int { return $this->usageLimit; }
    public function setUsageLimit(?int $v): static { $this->usageLimit = $v; return $this; }
    public function getUsageCount(): int { return $this->usageCount; }
    public function incrementUsage(): void { $this->usageCount++; }
    public function getExpiresAt(): ?\DateTimeImmutable { return $this->expiresAt; }
    public function setExpiresAt(?\DateTimeImmutable $v): static { $this->expiresAt = $v; return $this; }
    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $v): static { $this->isActive = $v; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function isValid(float $orderAmount = 0): bool
    {
        if (!$this->isActive) return false;
        if ($this->expiresAt && $this->expiresAt < new \DateTimeImmutable()) return false;
        if ($this->usageLimit !== null && $this->usageCount >= $this->usageLimit) return false;
        if ($this->minOrderAmount !== null && $orderAmount < (float)$this->minOrderAmount) return false;
        return true;
    }

    public function computeDiscount(float $orderAmount): float
    {
        if ($this->discountType === self::TYPE_PERCENT) {
            return min($orderAmount, round($orderAmount * (float)$this->discountValue / 100, 2));
        }
        return min($orderAmount, (float)$this->discountValue);
    }

    public function getLabel(): string
    {
        return $this->discountType === self::TYPE_PERCENT
            ? (float)$this->discountValue . '%'
            : number_format((float)$this->discountValue, 2) . ' TND';
    }
}
