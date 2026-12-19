<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMailboxPusher;

use Prospecter\Core\SharedKernel\Application\Handler\OutputPort;

interface ViewMailboxPusherOutput extends OutputPort
{
    /**
     * @param string|null $pushAccount the service account, null while the account has no topic
     */
    public function present(?string $pushAccount): void;
}
