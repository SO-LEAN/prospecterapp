<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Contact\PushBackErasureOfContactToAttach\PushBackErasureOfContactToAttach;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeCorrected;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeMoved;
use Prospecter\Core\Prospecting\Domain\Event\ExchangeNoted;
use Prospecter\Core\Prospecting\Domain\Event\ExchangePlanned;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class PushBackErasureOfContactToAttachPolicy implements Policy
{
    public function __invoke(ExchangePlanned|ExchangeNoted|ExchangeMoved|ExchangeCorrected $event): PushBackErasureOfContactToAttach
    {
        return new PushBackErasureOfContactToAttach($event->exchange->value, $event->occurredAt);
    }
}
