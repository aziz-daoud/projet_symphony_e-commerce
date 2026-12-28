<?php
namespace App\Service;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Coupon;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class CartService
{
    public function __construct(
        private EntityManagerInterface $em,
        private RequestStack $requests,
        private TokenStorageInterface $tokens
    ) {}

    public function cart(): Cart
    {
        $session = $this->requests->getSession();
        if (!$session->isStarted()) {
            $session->start();
        }
        $key = $session->get('shop_cart_key');
        if (!$key) {
            $key = bin2hex(random_bytes(16));
            $session->set('shop_cart_key', $key);
        }
        $user = $this->tokens->getToken()?->getUser();
        $user = $user instanceof User ? $user : null;

        if ($user) {
            $userCart = $this->em->getRepository(Cart::class)->findOneBy(['user' => $user]);
            $guestCart = $this->em->getRepository(Cart::class)->findOneBy(['sessionId' => $key, 'user' => null]);

            if ($guestCart && $userCart && $guestCart->getId() !== $userCart->getId()) {
                foreach ($this->em->getRepository(CartItem::class)->findBy(['cart' => $guestCart]) as $guestItem) {
                    $existing = $this->em->getRepository(CartItem::class)->findOneBy([
                        'cart'    => $userCart,
                        'product' => $guestItem->getProduct(),
                    ]);
                    if ($existing) {
                        $maxStock = $guestItem->getProduct()->getStock();
                        $existing->setQuantity(min($maxStock, $existing->getQuantity() + $guestItem->getQuantity()));
                        $this->em->remove($guestItem);
                    } else {
                        $guestItem->setCart($userCart);
                    }
                }
                $this->em->remove($guestCart);
                $this->em->flush();
                return $userCart;
            }

            if ($guestCart && !$userCart) {
                $guestCart->setUser($user);
                $this->em->flush();
                return $guestCart;
            }

            if ($userCart) {
                if ($userCart->getSessionId() !== $key) {
                    $userCart->setSessionId($key);
                }
                return $userCart;
            }
        }

        $cart = $this->em->getRepository(Cart::class)->findOneBy(['sessionId' => $key]);
        if (!$cart) {
            $cart = (new Cart())->setSessionId($key)->setUser($user);
            $this->em->persist($cart);
            $this->em->flush();
        }
        return $cart;
    }

    public function count(): int
    {
        return array_reduce(
            $this->items(),
            fn(int $sum, CartItem $item) => $sum + $item->getQuantity(),
            0
        );
    }

    /** @return CartItem[] */
    public function items(): array
    {
        return $this->em->getRepository(CartItem::class)->findBy(['cart' => $this->cart()]);
    }

    public function subtotal(): float
    {
        return array_reduce(
            $this->items(),
            fn(float $sum, CartItem $item) => $sum + (float)$item->getProduct()->getPrice() * $item->getQuantity(),
            0.0
        );
    }

    public function getAppliedCoupon(): ?Coupon
    {
        $session = $this->requests->getSession();
        $code = $session->get('shop_coupon_code');
        if (!$code) {
            return null;
        }
        $coupon = $this->em->getRepository(Coupon::class)->findOneBy(['code' => $code]);
        if (!$coupon || !$coupon->isValid($this->subtotal())) {
            $session->remove('shop_coupon_code');
            return null;
        }
        return $coupon;
    }

    public function applyCoupon(string $code): Coupon
    {
        $code = strtoupper(trim($code));
        $coupon = $this->em->getRepository(Coupon::class)->findOneBy(['code' => $code]);
        if (!$coupon || !$coupon->isValid($this->subtotal())) {
            throw new ConflictHttpException('This coupon code is invalid, expired, or does not meet the minimum order amount.');
        }
        $this->requests->getSession()->set('shop_coupon_code', $coupon->getCode());
        return $coupon;
    }

    public function removeCoupon(): void
    {
        $this->requests->getSession()->remove('shop_coupon_code');
    }

    public function discountAmount(): float
    {
        $coupon = $this->getAppliedCoupon();
        if (!$coupon) {
            return 0.0;
        }
        return $coupon->computeDiscount($this->subtotal());
    }

    public function add(int $productId, int $quantity): void
    {
        $product = $this->em->getRepository(Product::class)->findOneBy(['id' => $productId, 'isActive' => true]);
        if (!$product) {
            throw new NotFoundHttpException('That product is no longer available.');
        }
        $cart = $this->cart();
        $item = $this->em->getRepository(CartItem::class)->findOneBy(['cart' => $cart, 'product' => $product]);
        $quantity = max(1, $quantity) + ($item?->getQuantity() ?? 0);
        if ($quantity > $product->getStock()) {
            throw new ConflictHttpException('The requested quantity is above available stock.');
        }
        if (!$item) {
            $item = (new CartItem())->setCart($cart)->setProduct($product);
            $this->em->persist($item);
        }
        $item->setQuantity($quantity);
        $cart->touch();
        $this->em->flush();
    }

    public function change(int $itemId, int $quantity): void
    {
        $item = $this->em->getRepository(CartItem::class)->findOneBy(['id' => $itemId, 'cart' => $this->cart()]);
        if (!$item) {
            throw new NotFoundHttpException();
        }
        if ($quantity < 1) {
            $this->em->remove($item);
        } else {
            if ($quantity > $item->getProduct()->getStock()) {
                throw new ConflictHttpException('Not enough stock is available.');
            }
            $item->setQuantity($quantity);
        }
        $this->em->flush();
    }

    public function remove(int $itemId): void
    {
        $item = $this->em->getRepository(CartItem::class)->findOneBy(['id' => $itemId, 'cart' => $this->cart()]);
        if ($item) {
            $this->em->remove($item);
            $this->em->flush();
        }
    }

    public function clear(): void
    {
        foreach ($this->items() as $item) {
            $this->em->remove($item);
        }
        $this->removeCoupon();
        $this->em->flush();
    }

    public function checkout(User $user, array $data): Order
    {
        $items = $this->items();
        if (!$items) {
            throw new ConflictHttpException('Your cart is empty.');
        }
        foreach ($items as $item) {
            if ($item->getQuantity() > $item->getProduct()->getStock()) {
                throw new ConflictHttpException('Stock changed for ' . $item->getProduct()->getName() . '.');
            }
        }
        $subtotal = $this->subtotal();
        $coupon = $this->getAppliedCoupon();
        $discount = $coupon ? $coupon->computeDiscount($subtotal) : 0.0;
        $afterDiscount = max(0.0, $subtotal - $discount);
        $shipping = $afterDiscount >= 150 ? 0.0 : 8.0;

        $order = (new Order())
            ->setUser($user)
            ->setOrderNumber('TP-' . strtoupper(bin2hex(random_bytes(4))))
            ->setSubtotal($subtotal)
            ->setDiscountAmount($discount)
            ->setCouponCode($coupon?->getCode())
            ->setShipping($shipping)
            ->setTotal($afterDiscount + $shipping)
            ->setShippingAddress(trim($data['address'] . ', ' . $data['city'] . ', ' . $data['postalCode'] . ', ' . $data['country']))
            ->setPaymentMethod('cash_on_delivery')
            ->setPaymentStatus('unpaid');

        $this->em->persist($order);

        if ($coupon) {
            $coupon->incrementUsage();
        }

        foreach ($items as $item) {
            $product = $item->getProduct();
            $this->em->persist(
                (new OrderItem())
                    ->setOrder($order)
                    ->setProduct($product)
                    ->setProductName($product->getName())
                    ->setUnitPrice($product->getPrice())
                    ->setQuantity($item->getQuantity())
            );
            $product->setStock($product->getStock() - $item->getQuantity());
            $this->em->remove($item);
        }

        $this->removeCoupon();
        $this->em->flush();
        return $order;
    }
}
