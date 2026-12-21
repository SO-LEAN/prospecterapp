<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Port;

use Prospecter\Core\Connectors\Domain\Model\MailImport;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the e-mail imports without restoring their connections (ADR 0088, 0154): every active import, as their daily
 * renewal sees them, and a member's import, as the offer to catch up their e-mails sees it.
 */
interface MailImportsRetriever
{
    /**
     * The members of every account whose import is active. Their mailbox watch is to be renewed.
     *
     * @return list<string>
     */
    public function active(): array;

    /**
     * Off while the member has no connection at the provider.
     */
    public function of(MemberId $member, Provider $provider): MailImport;
}
