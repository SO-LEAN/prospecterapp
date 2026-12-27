<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMailboxPusher;

final class KeptMailboxPusher implements ViewMailboxPusherOutput
{
    public private(set) ?string $pushAccount = null;

    public function present(?string $pushAccount): void
    {
        $this->pushAccount = $pushAccount;
    }
}
