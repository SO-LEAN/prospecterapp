<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges;

final readonly class ViewPlannedExchanges
{
    public function __construct(
        public string $accountId,
        public string $holderId,
        public \DateTimeImmutable $from,
    ) {
    }
}
