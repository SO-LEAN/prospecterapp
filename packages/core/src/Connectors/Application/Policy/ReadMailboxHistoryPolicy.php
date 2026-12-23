<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Policy;

use Prospecter\Core\Connectors\Application\MailImport\ReadMailboxHistory\ReadMailboxHistory;
use Prospecter\Core\Connectors\Domain\Event\MailboxChanged;
use Prospecter\Core\Connectors\Domain\Event\MailWatchRenewed;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class ReadMailboxHistoryPolicy implements Policy
{
    public function __invoke(MailboxChanged|MailWatchRenewed $event): ReadMailboxHistory
    {
        return new ReadMailboxHistory($event->accountId->value, $event->by->value, $event->occurredAt);
    }
}
