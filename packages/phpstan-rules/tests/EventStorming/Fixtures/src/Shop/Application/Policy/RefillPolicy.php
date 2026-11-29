<?php

declare(strict_types=1);

namespace Prospecter\Core\Shop\Application\Policy;

use Prospecter\Core\SharedKernel\Application\Handler\Policy;
use Prospecter\Core\Shop\Application\Cart\AddItem\AddItem;
use Prospecter\Core\Shop\Domain\Event\CartAbandoned;
use Prospecter\Core\Shop\Domain\Event\CartPaid;

final readonly class RefillPolicy implements Policy
{
    public function __invoke(CartPaid|CartAbandoned $event): AddItem
    {
        return match (true) {
            $event instanceof CartPaid => new AddItem('a gift'),
            $event instanceof CartAbandoned => self::reminderOf($event),
        };
    }

    private static function reminderOf(CartAbandoned $event): AddItem
    {
        return new AddItem('a reminder');
    }
}
