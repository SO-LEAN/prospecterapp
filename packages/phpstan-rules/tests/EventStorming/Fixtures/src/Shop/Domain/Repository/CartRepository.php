<?php

declare(strict_types=1);

namespace Prospecter\Core\Shop\Domain\Repository;

use Prospecter\Core\Shop\Domain\Model\Cart;

interface CartRepository
{
    public function save(Cart $cart): void;

    public function remove(Cart $cart): void;
}
