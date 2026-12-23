<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewContactToAttach;

final readonly class ViewContactToAttach
{
    public function __construct(
        public string $prospectorId,
        public string $personId,
    ) {
    }
}
