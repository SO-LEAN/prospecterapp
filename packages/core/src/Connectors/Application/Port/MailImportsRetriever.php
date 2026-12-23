<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Port;

use Prospecter\Core\Connectors\Domain\Model\MailImport;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface MailImportsRetriever
{
    /**
     * @return list<string> the ids of the members whose import is active
     */
    public function active(): array;

    /**
     * Off while the member has no connection at the provider.
     */
    public function of(MemberId $member, Provider $provider): MailImport;
}
