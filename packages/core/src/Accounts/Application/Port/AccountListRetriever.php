<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\SharedKernel\Domain\Search\Slice;

interface AccountListRetriever
{
    /**
     * The newest first (ADR 0049).
     *
     * @return Slice<string>
     */
    public function sliceOf(?string $after, int $max): Slice;
}
