<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;

/**
 * The e-mails that a mailbox exchanged with a correspondent's address over a period, which a catch-up reads (ADR 0176).
 */
final readonly class MailHistory
{
    public function __construct(
        public Email $correspondent,
        public MailCatchUpPeriod $period,
    ) {
    }
}
