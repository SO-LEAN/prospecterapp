<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Policy;

use Prospecter\Core\Accounts\Application\Account\DiscardRemovedAccountLogo\DiscardRemovedAccountLogo;
use Prospecter\Core\Accounts\Domain\Event\AccountLogoRemoved;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/** The file leaves the storage only once the logo's removal is written (ADR 0101). */
final readonly class DiscardRemovedAccountLogoPolicy implements Policy
{
    public function __invoke(AccountLogoRemoved $event): DiscardRemovedAccountLogo
    {
        return new DiscardRemovedAccountLogo($event->logo, $event->occurredAt);
    }
}
