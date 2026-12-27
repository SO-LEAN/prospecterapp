<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMyAccountClients;

final readonly class ViewMyAccountClients
{
    public function __construct(
        public string $memberId,
    ) {
    }
}
