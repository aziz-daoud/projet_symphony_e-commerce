<?php

namespace App\Tests\Entity;

use App\Entity\Coupon;
use PHPUnit\Framework\TestCase;

final class CouponTest extends TestCase
{
    public function testPercentageDiscount(): void
    {
        $coupon = (new Coupon())
            ->setCode('summer20')
            ->setDiscountType(Coupon::TYPE_PERCENT)
            ->setDiscountValue(20);

        $this->assertSame('SUMMER20', $coupon->getCode());
        $this->assertTrue($coupon->isValid(100.0));
        $this->assertSame(20.0, $coupon->computeDiscount(100.0));
        $this->assertSame('20%', $coupon->getLabel());
    }

    public function testFixedDiscountCappedAtOrderTotal(): void
    {
        $coupon = (new Coupon())
            ->setCode('FLAT50')
            ->setDiscountType(Coupon::TYPE_FIXED)
            ->setDiscountValue(50);

        $this->assertSame(30.0, $coupon->computeDiscount(30.0));
        $this->assertSame(50.0, $coupon->computeDiscount(120.0));
    }

    public function testMinOrderAndUsageLimitValidation(): void
    {
        $coupon = (new Coupon())
            ->setCode('VIP10')
            ->setDiscountType(Coupon::TYPE_PERCENT)
            ->setDiscountValue(10)
            ->setMinOrderAmount(100)
            ->setUsageLimit(1);

        $this->assertFalse($coupon->isValid(80.0));
        $this->assertTrue($coupon->isValid(100.0));

        $coupon->incrementUsage();
        $this->assertFalse($coupon->isValid(150.0));
    }

    public function testExpiredCouponIsInvalid(): void
    {
        $coupon = (new Coupon())
            ->setCode('OLD10')
            ->setDiscountType(Coupon::TYPE_PERCENT)
            ->setDiscountValue(10)
            ->setExpiresAt(new \DateTimeImmutable('-1 day'));

        $this->assertFalse($coupon->isValid(100.0));
    }
}
