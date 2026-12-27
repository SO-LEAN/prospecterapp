<?php

declare(strict_types=1);

namespace Prospecter\Core\Shop\Application\Cart\ViewCart;

use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class ViewCartHandler implements QueryHandler
{
    public function __invoke(ViewCart $query, ViewCartOutput $output): void
    {
        $output->present(new CartView());
    }
}
