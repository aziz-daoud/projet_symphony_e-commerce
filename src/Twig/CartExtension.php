<?php

namespace App\Twig;

use App\Service\CartService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class CartExtension extends AbstractExtension
{
    public function __construct(private readonly CartService $cart) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cart_count', [$this->cart, 'count']),
            new TwigFunction('cart_items', [$this->cart, 'items']),
            new TwigFunction('cart_subtotal', [$this->cart, 'subtotal']),
        ];
    }
}
