<?php

declare(strict_types=1);

namespace Prospecter\Core\Shop\Application\Cart;

use Prospecter\Core\Shop\Domain\Model\Cart;
use Prospecter\Core\Shop\Domain\Repository\CartRepository;

final readonly class CartKeeper
{
    public function __construct(private CartRepository $carts)
    {
    }

    public function keepANewCart(): void
    {
        $this->carts->save(Cart::open());
    }
}
