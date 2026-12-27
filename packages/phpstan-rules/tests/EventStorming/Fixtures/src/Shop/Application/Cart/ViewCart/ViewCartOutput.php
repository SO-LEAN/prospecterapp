<?php

declare(strict_types=1);

namespace Prospecter\Core\Shop\Application\Cart\ViewCart;

interface ViewCartOutput
{
    public function present(CartView $cart): void;
}
