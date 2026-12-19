<?php

declare(strict_types=1);

namespace App\Shop;

use App\Shop\Resource\CartLinksResource;
use App\Shop\Resource\CartResource;
use Prospecter\Core\Shop\Application\Cart\ViewCart\CartView;
use Prospecter\Core\Shop\Application\Cart\ViewCart\ViewCartOutput;

final class CartResourcePresenter implements ViewCartOutput
{
    public ?CartResource $resource = null;

    public function present(CartView $cart): void
    {
        $this->resource = new CartResource(new CartLinksResource(self::linkTo('api_cart_add_item'), checkOut: self::offered(false, 'api_cart_check_out')));
    }

    private static function linkTo(string $route): string
    {
        return $route;
    }

    private static function offered(bool $possible, string $route): ?string
    {
        return $possible ? $route : null;
    }
}
