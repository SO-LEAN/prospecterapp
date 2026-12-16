<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\ListTheAccounts;

/**
 * A super administrator lists the accounts of the organizations that use Prospecter, to attach a sign-up to one.
 */
final readonly class ListTheAccounts
{
    public function __construct(
        public ?string $after,
        public int $max,
    ) {
    }
}
