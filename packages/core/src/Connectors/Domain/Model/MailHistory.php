<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;

final readonly class MailHistory
{
    public function __construct(
        public Email $correspondent,
        public MailCatchUpPeriod $period,
    ) {
    }
}
