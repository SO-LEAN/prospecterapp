<?php

declare(strict_types=1);

namespace Prospecter\Core\Shop\Application\Policy;

use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\Shop\Application\Cart\AddItem\AddItem;
use Prospecter\Core\Shop\Domain\Event\CartAbandoned;

final readonly class AddEachAgainPolicy implements Policy
{
    /**
     * @return array<string, AddItem>
     */
    public function __invoke(CartAbandoned $event): array
    {
        return [];
    }
}
